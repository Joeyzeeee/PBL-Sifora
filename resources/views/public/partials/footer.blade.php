<footer class="sf-public-footer">
    <div class="sf-footer-brand">
        <span class="sf-brand-mark" aria-hidden="true"><span></span><span></span><span></span></span>
        <div><strong>SIFORA</strong><p>Sistem terpadu peminjaman fasilitas Politeknik Negeri Malang.</p></div>
    </div>
    <div><strong>Layanan</strong><a href="{{ route('fasilitas.index') }}">Daftar fasilitas</a><a href="{{ \App\Support\SafeRoute::to('peminjaman.track') }}">Lacak pengajuan</a><a href="{{ \App\Support\SafeRoute::to('verifikasi') }}">Verifikasi surat</a></div>
    <div><strong>Politeknik Negeri Malang</strong><p>Jl. Soekarno Hatta No. 9<br>Malang, Jawa Timur 65141</p></div>
    <div class="sf-footer-bottom"><span>&copy; {{ date('Y') }} SIFORA Politeknik Negeri Malang.</span><a href="#top">Kembali ke atas ↑</a></div>
</footer>
