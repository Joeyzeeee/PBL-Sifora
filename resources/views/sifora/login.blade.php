<!DOCTYPE html>

<html lang="id"><head><meta charset="utf-8"/><meta content="width=device-width,initial-scale=1" name="viewport"/>
<title>Masuk - SIFORA Polinema</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&amp;display=swap" rel="stylesheet"/>
<style>
*{box-sizing:border-box}
body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px;color:#1b1b3a;font-family:"Plus Jakarta Sans",system-ui,sans-serif;
background:radial-gradient(800px 480px at 8% -6%,rgba(99,102,241,.20),transparent 62%),radial-gradient(700px 420px at 100% 100%,rgba(45,212,191,.18),transparent 60%),#f4f5fb;background-attachment:fixed}
.box{max-width:820px;width:100%;background:rgba(255,255,255,.72);-webkit-backdrop-filter:blur(18px);backdrop-filter:blur(18px);border:1px solid #e8eaf7;border-radius:28px;padding:40px;box-shadow:0 30px 70px -30px rgba(30,27,75,.30)}
h1{margin:0 0 8px;font-size:30px;font-weight:800;letter-spacing:-.02em}
p{margin:0 0 28px;color:#5a5c7c;line-height:1.6}
.g{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:16px}
a.c{display:block;background:#fff;border-radius:20px;padding:24px;text-decoration:none;color:inherit;border:1px solid #e8eaf7;box-shadow:0 1px 2px rgba(30,27,75,.04),0 12px 28px -16px rgba(30,27,75,.16);transition:transform .18s ease,border-color .18s ease,box-shadow .18s ease}
a.c:hover{border-color:#6366f1;transform:translateY(-3px);box-shadow:0 18px 36px -14px rgba(79,70,229,.35)}
a.c:focus-visible{outline:2px solid #6366f1;outline-offset:3px}
.e{display:inline-grid;place-items:center;width:52px;height:52px;border-radius:16px;background:linear-gradient(135deg,#e0e7ff,#ccfbf1);font-size:26px}
b{display:block;font-size:17px;margin:14px 0 4px}
small{color:#5a5c7c;line-height:1.5}
.back{display:inline-block;margin-top:24px;color:#4f46e5;font-weight:700;text-decoration:none}
.back:hover{text-decoration:underline}
@media(max-width:560px){.box{padding:24px;border-radius:22px}}
</style></head><body><div class="box">
<h1>Masuk ke SIFORA</h1><p>Simulasi SSO Polinema. Pilih peran untuk melihat tampilannya.</p>
<div class="g">
<a class="c" href="{{ route('mahasiswa.dashboard') }}"><span class="e">🎓</span><b>Mahasiswa / Ormawa</b><small>Ajukan &amp; lacak peminjaman fasilitas</small></a>
<a class="c" href="{{ route('admin.dashboard') }}"><span class="e">🏛️</span><b>Admin Sarpras (BAU)</b><small>Kelola fasilitas, pengajuan &amp; disposisi</small></a>
<a class="c" href="{{ route('mitra.home') }}"><span class="e">🤝</span><b>Mitra Eksternal</b><small>Sewa fasilitas (PNBP)</small></a>
</div><a class="back" href="{{ route('home') }}">← Kembali ke Beranda</a></div></body></html>
