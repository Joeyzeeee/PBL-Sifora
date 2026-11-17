@extends('layouts.dashboard')

@section('title', 'Buat Pengajuan Peminjaman - SIFORA Polinema')
@section('breadcrumb', 'Buat Pengajuan Fasilitas')

@section('content')
    @if(auth()->user()?->hasRole('student'))
    <livewire:bookings.student-booking-wizard />
    @else
    <livewire:bookings.booking-create />
    @endif
@endsection
