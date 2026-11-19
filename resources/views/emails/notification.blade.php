@extends('emails.layouts.sifora')
@section('title', $title)
@section('content')
<h1 style="margin:0 0 18px;color:#12264a;font-size:23px;line-height:1.3">{{ $title }}</h1>
<p style="margin:0 0 14px;line-height:1.6">Yth. {{ $recipientName ?? 'Pemohon' }},</p>
@foreach($paragraphs as $paragraph)<p style="margin:0 0 14px;line-height:1.6">{{ $paragraph }}</p>@endforeach
@if(!empty($rows))<table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="margin:22px 0;border-top:1px solid #dfe7f1">@foreach($rows as $label => $value)<tr><td style="padding:11px 4px;border-bottom:1px solid #dfe7f1;color:#62718d;font-size:14px">{{ $label }}</td><td align="right" style="padding:11px 4px;border-bottom:1px solid #dfe7f1;color:#14213d;font-size:14px;font-weight:bold">{{ $value }}</td></tr>@endforeach</table>@endif
@foreach($actions as $action)<table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="margin:20px 0 0"><tr><td><a href="{{ $action['url'] }}" style="display:inline-block;background:{{ $loop->first ? '#2864e8' : '#eef3fc' }};color:{{ $loop->first ? '#ffffff' : '#173f83' }};padding:13px 18px;border-radius:8px;text-decoration:none;font-size:14px;font-weight:bold">{{ $action['label'] }}</a></td></tr></table>@endforeach
@if(!empty($note))<p style="margin:24px 0 0;padding-top:16px;border-top:1px solid #dfe7f1;color:#62718d;font-size:13px;line-height:1.6">{{ $note }}</p>@endif
@foreach($actions as $action)<p style="font-size:12px;line-height:1.5;color:#62718d;word-break:break-all">Jika tombol {{ $action['label'] }} tidak berfungsi, salin tautan ini:<br><a style="color:#245bb7" href="{{ $action['url'] }}">{{ $action['url'] }}</a></p>@endforeach
@endsection
