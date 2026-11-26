<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>@yield('title', 'SIFORA')</title></head>
<body style="margin:0;padding:0;background:#f3f6fb;color:#14213d;font-family:Arial,Helvetica,sans-serif">
<table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="background:#f3f6fb"><tr><td align="center" style="padding:28px 12px">
<table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="max-width:600px;background:#fff;border:1px solid #e1e8f2;border-radius:12px">
<tr><td style="padding:24px 28px;background:#12264a;border-radius:12px 12px 0 0">
<table role="presentation" cellpadding="0" cellspacing="0"><tr><td style="padding-right:14px"><div style="background:#fff;border-radius:10px;padding:4px;display:inline-block"><img src="{{ asset('assets/sifora/logo.png') }}" alt="Logo SIFORA" width="44" height="44" style="display:block;border:0;width:44px;height:44px;object-fit:contain"></div></td><td style="color:#fff;font-size:20px;font-weight:bold;letter-spacing:.5px">SIFORA<br><span style="font-size:11px;font-weight:normal;letter-spacing:0;color:#cbd9f5">Peminjaman Fasilitas</span></td></tr></table>
</td></tr>
@if(! app()->environment('production'))<tr><td style="padding:9px 28px;background:#eaf2ff;color:#24569b;font-size:12px;font-weight:bold">LINGKUNGAN PENGUJIAN</td></tr>@elseif(\App\Support\ProductionDemo::enabled() || ($isProductionDemo ?? false))<tr><td style="padding:9px 28px;background:#fef9c3;color:#854d0e;font-size:12px;font-weight:bold">{{ \App\Support\ProductionDemo::TRANSACTION_LABEL }}</td></tr>@endif
<tr><td style="padding:30px 28px 24px">@yield('content')</td></tr>
<tr><td style="padding:20px 28px;background:#f8fafc;border-top:1px solid #e1e8f2;border-radius:0 0 12px 12px;color:#62718d;font-size:12px;line-height:1.6">@if(\App\Support\ProductionDemo::enabled() || ($isProductionDemo ?? false))<p style="margin:0 0 8px;color:#854d0e;font-weight:bold">{{ \App\Support\SiforaMail::DEMO_NOTICE }}</p>@endif
SIFORA · Politeknik Negeri Malang<br>Pesan otomatis terkait pengajuan Anda. Jika memerlukan bantuan, hubungi petugas BAU melalui kanal layanan kampus.</td></tr>
</table></td></tr></table>
</body></html>
