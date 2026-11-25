<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Facility;
use App\Models\FacilityBlock;
use App\Models\FacilityCategory;
use App\Models\FacilityImage;
use App\Services\Maintenance\MaintenanceSchedulingService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FacilityCatalogController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'uuid', 'exists:facility_categories,id'],
            'status' => ['nullable', Rule::in(['available', 'maintenance', 'inactive'])],
            'external' => ['nullable', Rule::in(['0', '1'])],
            'min_capacity' => ['nullable', 'integer', 'min:1'],
            'view' => ['nullable', Rule::in(['table', 'grid'])],
        ]);

        $grahaCode = Facility::grahaCode();
        $configuredGraha = Facility::query()->where('code', $grahaCode)->first();
        $mismatchedExternalFacilities = Facility::query()
            ->where('allow_external', true)
            ->where('code', '!=', $grahaCode)
            ->where(fn ($query) => $query
                ->whereRaw('LOWER(code) LIKE ?', ['grh%'])
                ->orWhereRaw('LOWER(name) LIKE ?', ['%graha%']))
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'status']);

        $categories = FacilityCategory::query()->orderBy('name')->get();
        if ($request->filled('edit')) {
            $editFacility = Facility::with([
                'category',
                'images',
                'dailyRates' => fn ($query) => $query->with(['approver', 'proposer'])->orderByDesc('effective_date'),
                'blocks' => fn ($query) => $query->where('block_type', 'manual')->where('is_active', true)->whereNull('released_at'),
            ])->where('code', $request->query('edit'))->firstOrFail();

            return view('sifora.admin-fasilitas', compact(
                'categories',
                'editFacility',
                'filters',
                'grahaCode',
                'configuredGraha',
                'mismatchedExternalFacilities',
            ));
        }

        $query = Facility::query()->with(['category', 'images', 'blocks' => fn ($query) => $query
            ->where('is_active', true)->whereNull('released_at')->orderBy('start_at')]);
        if ($search = trim((string) ($filters['q'] ?? ''))) {
            $needle = '%'.strtolower($search).'%';
            $query->where(fn ($query) => $query->whereRaw('LOWER(name) LIKE ?', [$needle])
                ->orWhereRaw('LOWER(code) LIKE ?', [$needle])
                ->orWhereRaw('LOWER(location) LIKE ?', [$needle]));
        }
        if ($category = $filters['category'] ?? null) {
            $query->where('facility_category_id', $category);
        }
        if ($status = $filters['status'] ?? null) {
            $query->where('status', $status);
        }
        if (isset($filters['external']) && $filters['external'] !== '') {
            $query->where('allow_external', $filters['external'] === '1');
        }
        if ($capacity = $filters['min_capacity'] ?? null) {
            $query->where('capacity', '>=', $capacity);
        }

        $facilities = $query->orderBy('name')->paginate(10)->withQueryString();
        $counts = Facility::query()->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');
        $total = (int) $counts->sum();
        $editFacility = null;

        return view('sifora.admin-fasilitas', compact(
            'facilities',
            'categories',
            'counts',
            'total',
            'editFacility',
            'filters',
            'grahaCode',
            'configuredGraha',
            'mismatchedExternalFacilities',
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedFacility($request);

        $facility = DB::transaction(function () use ($request, $data): Facility {
            $facility = Facility::create($data);
            $this->handleUploadedImages($request, $facility);
            $this->recordCatalogChange($request, $facility, 'facility.created', $facility->status);

            return $facility;
        });

        return redirect()->route('admin.fasilitas', ['edit' => $facility->code])
            ->with('success', 'Fasilitas dan foto berhasil ditambahkan. Anda dapat memeriksa data dan mengatur blokir jadwal.');
    }

    public function update(Request $request, Facility $facility): RedirectResponse
    {
        $data = $this->validatedFacility($request, $facility);

        DB::transaction(function () use ($request, $facility, $data): void {
            $facility = Facility::whereKey($facility->id)->lockForUpdate()->firstOrFail();
            $previousStatus = $facility->status;
            $facility->update($data);
            $this->handleUploadedImages($request, $facility);
            $this->recordCatalogChange($request, $facility, 'facility.updated', $previousStatus.' → '.$facility->status);
        });

        return redirect()->route('admin.fasilitas', ['edit' => $data['code']])
            ->with('success', 'Data fasilitas dan foto berhasil diperbarui.');
    }

    private function recordCatalogChange(Request $request, Facility $facility, string $action, string $status): void
    {
        ActivityLog::create([
            'user_id' => $request->user()->id, 'action' => $action,
            'subject_type' => Facility::class, 'subject_id' => $facility->id,
            'description' => 'Fasilitas '.$facility->code.'. Status: '.$status.'.', 'ip_address' => $request->ip(),
        ]);
    }

    public function destroy(Request $request, Facility $facility): RedirectResponse
    {
        $imagePaths = DB::transaction(function () use ($request, $facility): array {
            $locked = Facility::whereKey($facility->id)->lockForUpdate()->firstOrFail();
            foreach (['bookings', 'facility_daily_rates', 'maintenance_tasks', 'maintenance_shifts', 'facility_blocks', 'approval_workflows'] as $table) {
                if (DB::table($table)->where('facility_id', $locked->id)->exists()) {
                    throw ValidationException::withMessages([
                        'facility' => 'Fasilitas sudah memiliki riwayat pengajuan, tarif, jadwal, atau blokir. Ubah status menjadi Nonaktif agar riwayat tetap tersimpan.',
                    ]);
                }
            }

            $paths = $locked->images()->pluck('image_path')->all();
            ActivityLog::create([
                'user_id' => $request->user()->id,
                'action' => 'facility.deleted',
                'subject_type' => Facility::class,
                'subject_id' => $locked->id,
                'description' => "Fasilitas {$locked->code} ({$locked->name}) dihapus oleh BAU sebelum memiliki riwayat operasional.",
                'ip_address' => $request->ip(),
            ]);
            $locked->delete();

            return $paths;
        });

        if ($imagePaths !== []) {
            try {
                if (! Storage::disk('public')->delete($imagePaths)) {
                    report(new \RuntimeException('File gambar fasilitas yang sudah dihapus perlu dibersihkan dari storage publik.'));
                }
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        return redirect()->route('admin.fasilitas')->with('success', 'Fasilitas berhasil dihapus.');
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('facility_categories', 'name')],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);
        FacilityCategory::create($data);

        return redirect()->route('admin.fasilitas')->with('success', 'Kategori fasilitas berhasil ditambahkan.');
    }

    public function uploadImage(Request $request, Facility $facility): RedirectResponse
    {
        $request->validate([
            'image' => ['required', 'file', 'mimes:jpeg,jpg,png,webp,gif,svg,bmp,avif,heic,heif,ico,tiff,tif', 'max:15360'],
            'is_primary' => ['nullable', 'boolean'],
        ], [
            'image.required' => 'Pilih berkas gambar terlebih dahulu.',
            'image.mimes' => 'Format berkas harus berupa gambar (JPG, PNG, WebP, GIF, SVG, BMP, AVIF).',
            'image.max' => 'Ukuran gambar maksimal 15 MB.',
        ]);

        $path = $request->file('image')->store('facilities', 'public');
        try {
            DB::transaction(function () use ($facility, $request, $path): void {
                $primary = $request->boolean('is_primary') || ! $facility->images()->exists();
                if ($primary) {
                    $facility->images()->update(['is_primary' => false]);
                }
                FacilityImage::create(['facility_id' => $facility->id, 'image_path' => $path, 'is_primary' => $primary]);
            });
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($path);
            throw $exception;
        }

        return redirect()->route('admin.fasilitas', ['edit' => $facility->code])
            ->with('success', 'Gambar fasilitas berhasil diunggah.');
    }

    public function destroyImage(Facility $facility, FacilityImage $image): RedirectResponse
    {
        abort_unless($image->facility_id === $facility->id, 404);

        DB::transaction(function () use ($facility, $image): void {
            $wasPrimary = $image->is_primary;
            Storage::disk('public')->delete($image->image_path);
            $image->delete();

            if ($wasPrimary) {
                $facility->images()->first()?->update(['is_primary' => true]);
            }
        });

        return redirect()->route('admin.fasilitas', ['edit' => $facility->code])
            ->with('success', 'Gambar fasilitas berhasil dihapus.');
    }

    public function setPrimaryImage(Facility $facility, FacilityImage $image): RedirectResponse
    {
        abort_unless($image->facility_id === $facility->id, 404);

        DB::transaction(function () use ($facility, $image): void {
            $facility->images()->update(['is_primary' => false]);
            $image->update(['is_primary' => true]);
        });

        return redirect()->route('admin.fasilitas', ['edit' => $facility->code])
            ->with('success', 'Gambar utama fasilitas berhasil diperbarui.');
    }

    public function storeBlock(Request $request, Facility $facility, MaintenanceSchedulingService $schedulingService): RedirectResponse
    {
        $data = $request->validate([
            'start_at' => ['required', 'date', 'after:now'],
            'end_at' => ['required', 'date', 'after:start_at'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);
        $tz = config('app.timezone', 'Asia/Jakarta');
        $schedulingService->createManualMaintenanceOrBlock(
            $facility,
            CarbonImmutable::parse($data['start_at'], $tz),
            CarbonImmutable::parse($data['end_at'], $tz),
            'manual',
            $data['reason'],
            $request->user(),
            false,
        );

        return redirect()->route('admin.fasilitas', ['edit' => $facility->code])
            ->with('success', 'Slot fasilitas berhasil diblokir.');
    }

    public function releaseBlock(Request $request, Facility $facility, FacilityBlock $block): RedirectResponse
    {
        abort_unless($block->facility_id === $facility->id && $block->block_type === 'manual'
            && $block->maintenance_task_id === null, 404);
        DB::transaction(function () use ($block, $request): void {
            $locked = FacilityBlock::whereKey($block->id)->lockForUpdate()->firstOrFail();
            if (! $locked->is_active || $locked->released_at !== null) {
                return;
            }
            $locked->update(['is_active' => false, 'released_at' => now(), 'released_by' => $request->user()->id]);
            ActivityLog::create([
                'user_id' => $request->user()->id,
                'action' => 'facility_block.released',
                'subject_type' => FacilityBlock::class,
                'subject_id' => $locked->id,
                'description' => 'Blokir manual pada fasilitas '.$locked->facility?->name.' dilepas oleh BAU.',
            ]);
        });

        return redirect()->route('admin.fasilitas', ['edit' => $facility->code])
            ->with('success', 'Blokir manual berhasil dilepas.');
    }

    public function export(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $output = fopen('php://output', 'wb');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['Kode', 'Nama', 'Kategori', 'Lokasi', 'Kapasitas', 'Status', 'Pihak Eksternal', 'Tarif', 'Jam Buka', 'Jam Tutup']);
            foreach (Facility::with('category')->orderBy('code')->lazy(100) as $facility) {
                $safe = fn (?string $value) => preg_match('/^[=+\-@]/', (string) $value) ? "'".$value : $value;
                fputcsv($output, [
                    $safe($facility->code), $safe($facility->name), $safe($facility->category?->name),
                    $safe($facility->location), $facility->capacity, $facility->status,
                    $facility->allow_external ? 'Ya' : 'Tidak', $facility->rental_price,
                    $facility->opening_time, $facility->closing_time,
                ]);
            }
            fclose($output);
        }, 'inventaris-fasilitas-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function validatedFacility(Request $request, ?Facility $facility = null): array
    {
        if (is_string($request->input('code'))) {
            $request->merge(['code' => strtoupper(trim($request->input('code')))]);
        }
        $rawPrice = $request->input('rental_price');
        if (is_string($rawPrice) || is_int($rawPrice)) {
            $rawPrice = trim((string) $rawPrice);
            if (preg_match('/^(?:\d+|\d{1,3}(?:\.\d{3})+)$/', $rawPrice)) {
                $request->merge(['rental_price' => str_replace('.', '', $rawPrice)]);
            }
        }
        $data = $request->validate([
            'facility_category_id' => ['required', 'uuid', Rule::exists('facility_categories', 'id')],
            'code' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('facilities', 'code')->ignore($facility?->id)],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'location' => ['nullable', 'string', 'max:255'],
            'capacity' => ['required', 'integer', 'min:1', 'max:100000'],
            'status' => ['required', Rule::in(['available', 'maintenance', 'inactive'])],
            'opening_time' => ['required', 'date_format:H:i'],
            'closing_time' => ['required', 'date_format:H:i', 'after:opening_time'],
            'allow_external' => ['nullable', 'boolean'],
            'requires_payment' => ['nullable', 'boolean'],
            'rental_price' => ['nullable', 'integer', 'min:0', 'max:9999999999999'],
            'terms' => ['nullable', 'string', 'max:5000'],
            'handover_minutes' => ['nullable', 'integer', 'min:0', 'max:240'],
            'maintenance_duration_minutes' => ['nullable', 'integer', 'min:15', 'max:1440'],
            'image' => ['nullable', 'file', 'mimes:jpeg,jpg,png,webp,gif,svg,bmp,avif,heic,heif,ico,tiff,tif', 'max:15360'],
            'images' => ['nullable', 'array'],
            'images.*' => ['file', 'mimes:jpeg,jpg,png,webp,gif,svg,bmp,avif,heic,heif,ico,tiff,tif', 'max:15360'],
            'is_primary' => ['nullable', 'boolean'],
        ], [
            'facility_category_id.required' => 'Kategori fasilitas wajib dipilih.',
            'code.required' => 'Kode fasilitas wajib diisi.',
            'name.required' => 'Nama fasilitas wajib diisi.',
            'capacity.required' => 'Kapasitas orang wajib diisi.',
            'image.mimes' => 'Format berkas harus berupa gambar (JPG, PNG, WebP, GIF, SVG, BMP, AVIF).',
            'image.max' => 'Ukuran berkas gambar maksimal 15 MB.',
            'images.*.mimes' => 'Setiap berkas harus berupa gambar (JPG, PNG, WebP, GIF, SVG, BMP, AVIF).',
            'images.*.max' => 'Ukuran setiap gambar maksimal 15 MB.',
        ]);

        unset($data['image'], $data['images'], $data['is_primary']);

        $data['code'] = strtoupper($data['code']);
        $data['allow_external'] = $request->boolean('allow_external');
        $amount = (int) ($data['rental_price'] ?? 0);

        $isGraha = ($data['code'] === config('sifora.graha_facility_code')) || ($facility?->code === config('sifora.graha_facility_code'));
        if ($isGraha) {
            $latestApproved = $facility?->dailyRates()
                ->where('status', 'approved')
                ->whereDate('effective_date', '<=', now()->toDateString())
                ->orderByDesc('effective_date')
                ->first();
            if ($latestApproved) {
                $amount = (int) $latestApproved->daily_amount;
            }
            $data['requires_payment'] = true;
            $data['allow_external'] = true;
        } elseif (! $data['allow_external']) {
            $amount = 0;
            $data['requires_payment'] = false;
        }

        if ($request->boolean('requires_payment') && $amount <= 0 && ! $isGraha) {
            throw ValidationException::withMessages(['rental_price' => 'Tarif harus lebih dari nol jika fasilitas berbayar.']);
        }
        $data['rental_price'] = $amount;
        if (! $isGraha) {
            $data['requires_payment'] = $amount > 0;
        }

        return $data;
    }

    protected function handleUploadedImages(Request $request, Facility $facility): void
    {
        $files = [];
        if ($request->hasFile('images')) {
            $uploaded = $request->file('images');
            $files = is_array($uploaded) ? $uploaded : [$uploaded];
        } elseif ($request->hasFile('image')) {
            $files = [$request->file('image')];
        }

        $files = array_filter($files, fn ($file) => $file && $file->isValid());

        if (empty($files)) {
            return;
        }

        $hasPrimary = $facility->images()->where('is_primary', true)->exists();

        foreach ($files as $index => $file) {
            $path = $file->store('facilities', 'public');
            $isPrimary = (! $hasPrimary && $index === 0) || $request->boolean('is_primary');
            if ($isPrimary) {
                $facility->images()->update(['is_primary' => false]);
                $hasPrimary = true;
            }

            FacilityImage::create([
                'facility_id' => $facility->id,
                'image_path' => $path,
                'is_primary' => $isPrimary,
            ]);
        }
    }
}
