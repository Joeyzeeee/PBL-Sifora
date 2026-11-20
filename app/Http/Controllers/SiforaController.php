<?php

namespace App\Http\Controllers;

use App\Models\Facility;
use App\Models\FacilityCategory;
use App\Support\FacilityAvailability;
use App\Support\SimplePdf;
use App\Support\StagingDemoMode;
use Illuminate\Http\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class SiforaController
{
    public function home(Request $request, StagingDemoMode $demo): View
    {
        $data = [
            'categories' => collect(),
            'featured' => collect(),
            'todayFacilities' => collect(),
            'statusMap' => [],
            'facilityCount' => 0,
            'categoryCount' => 0,
            'dbError' => false,
        ];

        try {
            $withImages = ['category:id,name', 'images:id,facility_id,image_path,is_primary,created_at'];

            $categories = FacilityCategory::query();
            if ($demo->shouldHideGrahaFromVisitor($request)) {
                $categories->whereHas('facilities', function ($query) use ($demo, $request): void {
                    $query->active();
                    $demo->constrainVisitorFacilities($query, $request);
                });
            }
            $data['categories'] = $categories->orderBy('name')->get(['id', 'name']);
            $featured = Facility::query()->active()->with($withImages);
            $demo->constrainVisitorFacilities($featured, $request);
            $data['featured'] = $featured
                ->orderByDesc('capacity')->orderBy('name')->limit(3)->get();
            $facilityCount = Facility::query()->active();
            $demo->constrainVisitorFacilities($facilityCount, $request);
            $data['facilityCount'] = $facilityCount->count();
            $data['categoryCount'] = FacilityCategory::query()
                ->whereHas('facilities', function ($query) use ($demo, $request): void {
                    $query->active();
                    $demo->constrainVisitorFacilities($query, $request);
                })->count();
            $todayFacilities = Facility::query()->active();
            $demo->constrainVisitorFacilities($todayFacilities, $request);
            $data['todayFacilities'] = $todayFacilities
                ->orderBy('name')->limit(6)
                ->get(['id', 'code', 'name', 'location', 'capacity', 'opening_time', 'closing_time']);
            $data['statusMap'] = FacilityAvailability::statusMap($data['todayFacilities'], Carbon::now());
        } catch (QueryException $e) {
            report($e);
            $data['dbError'] = true;
        }

        return view('sifora.index', $data);
    }

    public function login(): View|RedirectResponse
    {
        return redirect()->route('login');
    }

    public function panduan(): View
    {
        return view('public.guide');
    }

    public function panduanPdf(): Response
    {
        $pdf = SimplePdf::render('Panduan Peminjaman SIFORA', [
            'PANDUAN APLIKASI - bukan dokumen SOP resmi kampus.',
            '',
            'Persyaratan umum:',
            '1. Sivitas internal memakai akun SIFORA; pihak eksternal mengajukan sebagai tamu.',
            '2. Pilih fasilitas yang sesuai dan periksa jadwal serta ketentuannya.',
            '3. Siapkan nama kegiatan, tujuan, jumlah peserta, tanggal dan jam.',
            '4. Form tamu tidak meminta unggahan PDF. Berkas internal mengikuti aturan masing-masing.',
            '',
            'Alur peminjaman:',
            '1. Buka katalog fasilitas dan pilih slot yang tersedia.',
            '2. Lengkapi formulir bertahap, periksa ringkasan, lalu kirim.',
            '3. Simpan PDF permohonan yang dibuat setelah pengajuan terkirim.',
            '4. Pantau proses persetujuan pada halaman Lacak Pengajuan.',
            '5. Surat Izin tersedia setelah seluruh persetujuan dan pembayaran wajib selesai.',
            '',
            'Pihak eksternal tamu: BAU meninjau, Wadir II memutuskan, lalu invoice dan pembayaran jika berbayar.',
            'Alur akun internal mengikuti tahapan persetujuan internal yang berlaku.',
            'Tarif dan syarat khusus mengikuti informasi fasilitas serta keputusan kampus.',
        ]);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="panduan-sifora.pdf"',
        ]);
    }

    public function mahasiswaDashboard(): View
    {
        return view('sifora.dashboard-mahasiswa');
    }

    public function fasilitasIndex(): View|RedirectResponse
    {
        if (auth()->check() && auth()->user()->hasRole('advisor')) {
            return redirect()->route('facility.approvals.index');
        }

        if (auth()->check() && auth()->user()->hasAnyRole(['student', 'leadership'])) {
            return view('dashboard.mahasiswa-katalog');
        }

        return view('sifora.katalog');
    }

    public function fasilitasShow(Request $request, StagingDemoMode $demo, ?string $facility = null): View|RedirectResponse
    {
        if (auth()->check() && auth()->user()->hasRole('advisor')) {
            return redirect()->route('facility.approvals.index');
        }

        if ($facility === null) {
            return redirect()->route('fasilitas.index');
        }

        $facilityQuery = Facility::query()->active()
            ->with(['category:id,name', 'images:id,facility_id,image_path,is_primary,created_at']);
        $demo->constrainVisitorFacilities($facilityQuery, $request);
        $model = $facilityQuery
            ->where('code', $facility)
            ->firstOrFail();

        [$window, $errors] = FacilityAvailability::parseWindow(
            $request->query('tanggal'), $request->query('mulai'), $request->query('selesai')
        );

        $day = $window['start'] ?? null;
        if ($day === null && $request->filled('tanggal') && ! isset($errors['date'])) {
            $day = Carbon::createFromFormat('Y-m-d', (string) $request->query('tanggal'), config('app.timezone'));
        }
        $day ??= Carbon::now();
        $busy = FacilityAvailability::busyRanges($model, $day);

        $data = [
            'facility' => $model,
            'window' => $window,
            'windowErrors' => $errors,
            'reason' => $window ? FacilityAvailability::reason($model, $window['start'], $window['end']) : null,
            'day' => $day,
            'busy' => $busy,
            'dailySlots' => FacilityAvailability::dailySlots($model, $day, $busy),
        ];

        if (auth()->check() && auth()->user()->hasAnyRole(['student', 'leadership'])) {
            return view('dashboard.mahasiswa-facility-show', $data);
        }

        return view('public.facility-show', $data);
    }

    public function peminjamanCreate(): View
    {
        return view('sifora.form-peminjaman');
    }

    public function peminjamanTrack(): View
    {
        return view('sifora.pelacakan-status');
    }

    public function suratIzin(): View
    {
        return view('sifora.surat-izin');
    }

    public function verifikasi(): View
    {
        return view('sifora.verifikasi');
    }

    public function mitraHome(): View
    {
        return view('sifora.mitra');
    }

    public function mitraTrack(): View
    {
        return view('sifora.mitra-lacak');
    }

    public function adminDashboard(): View
    {
        return view('sifora.admin-dashboard');
    }

    public function adminFasilitas(): View
    {
        return view('sifora.admin-fasilitas');
    }

    public function adminMaintenance(Request $request): View|Response
    {
        return app(\App\Http\Controllers\Admin\MaintenanceController::class)->calendar($request);
    }

    public function adminPengajuan(): View
    {
        return view('sifora.admin-pengajuan');
    }

    public function adminDisposisi(): View
    {
        return view('sifora.admin-disposisi');
    }

    public function adminLaporan(): View
    {
        return view('sifora.admin-laporan');
    }

    public function adminApproval(): View
    {
        return view('sifora.admin-approval');
    }
}
