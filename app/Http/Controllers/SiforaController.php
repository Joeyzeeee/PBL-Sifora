<?php

namespace App\Http\Controllers;

use App\Models\Facility;
use App\Models\FacilityCategory;
use App\Support\FacilityAvailability;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class SiforaController
{
    public function home(): View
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

            $data['categories'] = FacilityCategory::query()->orderBy('name')->get(['id', 'name']);
            $data['featured'] = Facility::query()->active()->with($withImages)
                ->orderByDesc('capacity')->orderBy('name')->limit(3)->get();
            $data['facilityCount'] = Facility::query()->active()->count();
            $data['categoryCount'] = FacilityCategory::query()
                ->whereHas('facilities', fn ($q) => $q->active())->count();
            $data['todayFacilities'] = Facility::query()->active()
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


    public function mahasiswaDashboard(): View
    {
        return view('sifora.dashboard-mahasiswa');
    }

    public function fasilitasIndex(): View
    {
        return view('sifora.katalog');
    }

    public function fasilitasShow(Request $request, ?string $facility = null): View|RedirectResponse
    {
        if ($facility === null) {
            return redirect()->route('fasilitas.index');
        }

        $model = Facility::query()->active()
            ->with(['category:id,name', 'images:id,facility_id,image_path,is_primary,created_at'])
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

        return view('public.facility-show', [
            'facility' => $model,
            'window' => $window,
            'windowErrors' => $errors,
            'reason' => $window ? FacilityAvailability::reason($model, $window['start'], $window['end']) : null,
            'day' => $day,
            'busy' => FacilityAvailability::busyRanges($model, $day),
        ]);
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

    public function adminMaintenance(): View
    {
        return view('sifora.admin-maintenance');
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