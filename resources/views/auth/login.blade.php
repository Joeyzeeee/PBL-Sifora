<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="Masuk ke SIFORA Politeknik Negeri Malang untuk mengajukan dan memantau peminjaman fasilitas kampus.">
    <title>Masuk — SIFORA Polinema</title>
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}"/>
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('assets/sifora/favicon-32x32.png') }}"/>
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('assets/sifora/apple-touch-icon.png') }}"/>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/sifora/auth.css') }}">
</head>
<body class="sf-auth-page">
    <a href="#auth-content" class="sf-auth-skip">Lewati ke formulir masuk</a>

    <main id="auth-content" class="sf-auth-shell">
        <header class="sf-auth-header">
            <a href="{{ route('home') }}" class="sf-auth-brand" aria-label="SIFORA, kembali ke beranda">
                <img src="{{ asset('assets/sifora/logo.png') }}" alt="Logo SIFORA" class="sf-auth-brand-logo">
                <span><strong>SIFORA</strong><small>Sistem Informasi Fasilitas &amp; Sarana</small></span>
            </a>
            <a href="{{ route('home') }}" class="sf-auth-back"><span aria-hidden="true">←</span> Kembali ke Beranda</a>
        </header>

        <div class="sf-auth-grid">
            <section class="sf-auth-intro" aria-labelledby="auth-intro-title">
                <div>
                    <span class="sf-auth-eyebrow">Portal fasilitas Polinema</span>
                    <h1 id="auth-intro-title">Satu akses untuk fasilitas kampus.</h1>
                    <p>Cek jadwal, ajukan peminjaman, dan pantau persetujuan dalam satu layanan yang mudah digunakan.</p>
                </div>

                <div class="sf-auth-art" aria-hidden="true">
                    <span class="sf-auth-orb one"></span><span class="sf-auth-orb two"></span>
                    <img src="{{ asset('assets/sifora/landing/building-calendar.webp') }}" alt="">
                </div>

                <div class="sf-auth-benefits">
                    <article><span aria-hidden="true">✓</span><div><h2>Jadwal transparan</h2><p>Lihat ketersediaan sebelum mengajukan.</p></div></article>
                    <article><span aria-hidden="true">↗</span><div><h2>Status terarah</h2><p>Pantau proses sampai surat izin terbit.</p></div></article>
                </div>
            </section>

            <section class="sf-auth-form-column" aria-labelledby="login-title">
                @if (session('status'))
                    <div class="sf-auth-alert is-success" role="status"><span aria-hidden="true">✓</span><p>{{ session('status') }}</p></div>
                @endif

                @if ($errors->has('identifier'))
                    <div class="sf-auth-alert is-error" role="alert"><span aria-hidden="true">!</span><p>{{ $errors->first('identifier') }}</p></div>
                @endif

                <div class="sf-auth-card">
                    <div class="sf-auth-card-heading">
                        <span class="sf-auth-eyebrow">Akses akun</span>
                        <h2 id="login-title">Masuk ke Sistem Sarana Kampus</h2>
                        <p>Gunakan akun aktif Anda untuk melanjutkan ke layanan SIFORA.</p>
                    </div>

                    <div class="sf-auth-form-panel">
                        <form action="{{ route('login') }}" method="POST" class="sf-login-form" data-login-form>
                            @csrf

                            <label class="sf-auth-field" for="identifier">
                                <span>NIM / NIP / Email</span>
                                <input type="text" name="identifier" id="identifier" value="{{ old('identifier') }}" required autofocus autocomplete="username" placeholder="Masukkan NIM, NIP, atau email" @class(['has-error' => $errors->has('identifier')])>
                            </label>

                            <label class="sf-auth-field" for="password">
                                <span class="sf-field-label"><span>Kata Sandi</span><a href="{{ route('password.request') }}">Bantuan Sandi?</a></span>
                                <span class="sf-password-control">
                                    <input type="password" name="password" id="password" required autocomplete="current-password" placeholder="Masukkan kata sandi" @class(['has-error' => $errors->has('password')])>
                                    <button type="button" data-password-toggle aria-label="Tampilkan kata sandi" aria-pressed="false">
                                        <svg data-eye-open viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.1 12s3.6-6 9.9-6 9.9 6 9.9 6-3.6 6-9.9 6-9.9-6-9.9-6Z"/><circle cx="12" cy="12" r="3"/></svg>
                                        <svg data-eye-closed hidden viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="m3 3 18 18"/><path stroke-linecap="round" stroke-linejoin="round" d="M10.6 6.1A10 10 0 0 1 12 6c6.3 0 9.9 6 9.9 6a15 15 0 0 1-2.4 3.1M6.2 6.2C3.5 8 2.1 12 2.1 12s3.6 6 9.9 6c1.5 0 2.8-.3 4-.8"/></svg>
                                    </button>
                                </span>
                                @error('password')<small class="sf-field-error">{{ $message }}</small>@enderror
                            </label>

                            <label class="sf-remember"><input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}><span>Ingat saya di perangkat ini</span></label>

                            <button type="submit" class="sf-auth-submit"><span data-submit-text>Masuk Sekarang</span><span aria-hidden="true">→</span></button>
                        </form>

                        <p class="sf-auth-register">Belum memiliki akun? <a href="{{ route('register') }}">Daftar Akun</a></p>
                    </div>
                </div>

                <p class="sf-auth-support">Butuh bantuan untuk mengakses akun? <a href="{{ route('password.request') }}">Panduan Aktivasi</a></p>
            </section>
        </div>
    </main>

    <script>
    (() => {
        const toggle = document.querySelector('[data-password-toggle]');
        const password = document.getElementById('password');
        toggle?.addEventListener('click', () => {
            const visible = password.type === 'text';
            password.type = visible ? 'password' : 'text';
            toggle.setAttribute('aria-pressed', String(!visible));
            toggle.setAttribute('aria-label', visible ? 'Tampilkan kata sandi' : 'Sembunyikan kata sandi');
            toggle.querySelector('[data-eye-open]').hidden = !visible;
            toggle.querySelector('[data-eye-closed]').hidden = visible;
        });

        document.querySelector('[data-login-form]')?.addEventListener('submit', event => {
            const button = event.currentTarget.querySelector('.sf-auth-submit');
            const label = button.querySelector('[data-submit-text]');
            button.disabled = true;
            label.textContent = 'Memproses…';
        });
    })();
    </script>
</body>
</html>
