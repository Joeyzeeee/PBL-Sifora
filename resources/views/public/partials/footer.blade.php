<footer class="sf-public-footer" id="kontak">
    <div class="sf-footer-brand">
        <div class="sf-footer-brand-title">
            <img src="{{ asset('assets/sifora/logo.png') }}" alt="Logo SIFORA" class="sf-brand-logo">
            <div>
                <strong>SIFORA</strong>
                <small>Politeknik Negeri Malang</small>
            </div>
        </div>
        <p>Sistem terpadu informasi dan peminjaman fasilitas sarana &amp; prasarana Politeknik Negeri Malang.</p>
        @if(\App\Support\ProductionDemo::enabled())
            <x-demo-indicator variant="footer" />
        @else
            <span class="sf-footer-demo-pill">Layanan Peminjaman Fasilitas Kampus</span>
        @endif
    </div>

    <div class="sf-footer-nav-col">
        <strong>Layanan</strong>
        <a href="{{ route('home') }}">Beranda</a>
        <a href="{{ route('fasilitas.index') }}">Katalog Fasilitas</a>
        <a href="{{ route('panduan') }}">Panduan Peminjaman</a>
        <a href="{{ route('guest.track.index') }}">Lacak Pengajuan</a>
        <a href="{{ \App\Support\SafeRoute::to('verifikasi') }}">Verifikasi Surat</a>
    </div>

    <div class="sf-footer-special-col">
        <strong>Fasilitas Khusus &amp; Bantuan</strong>
        <p>Butuh fasilitas khusus atau laboratorium teknik bersama? Hubungi Tim Layanan Rumah Tangga &amp; Sarpras Gedung Pusat Polinema.</p>
        <div class="sf-footer-meta-item">
            <span class="sf-footer-meta-label">Jam Layanan:</span>
            <span>Senin – Jumat, 07.30 – 16.00 WIB</span>
        </div>
        <div class="sf-footer-meta-item">
            <span class="sf-footer-meta-label">Lokasi:</span>
            <span>Jl. Soekarno Hatta No. 9, Malang, Jawa Timur 65141</span>
        </div>
    </div>

    <div class="sf-footer-bottom">
        <span>&copy; {{ date('Y') }} SIFORA · Politeknik Negeri Malang.</span>
        <a href="#top" class="sf-footer-top-link">Kembali ke atas</a>
    </div>
</footer>
@include('public.partials.floating-borrow-button')
