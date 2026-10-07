<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class SiforaController
{
    public function home(): View
    {
        return view('sifora.index');
    }

    public function login(): View
    {
        return view('sifora.login');
    }

    public function mahasiswaDashboard(): View
    {
        return view('sifora.dashboard-mahasiswa');
    }

    public function fasilitasIndex(): View
    {
        return view('sifora.katalog');
    }

    public function fasilitasShow(): View
    {
        return view('sifora.fasilitas-detail');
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