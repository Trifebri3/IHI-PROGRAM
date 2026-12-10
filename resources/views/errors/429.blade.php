@extends('errors.layout')

@section('title', 'Terlalu Banyak Permintaan')
@section('icon_file', 'error.webp')
@section('accent_bar', 'bg-gradient-to-r from-amber-500 to-rose-500')
@section('badge_class', 'bg-amber-50 text-amber-800 border border-amber-200')
@section('code_badge', 'Status 429 • Batas Kecepatan')
@section('headline', 'Permintaan Terlalu Cepat')
@section('description', 'Sistem mendeteksi terlalu banyak permintaan dalam waktu singkat. Tunggu beberapa detik sebelum mencoba kembali.')
@section('actions')
    <button type="button" onclick="window.location.reload()"
            class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl bg-slate-900 hover:bg-black text-white text-xs font-extrabold uppercase tracking-wider shadow-sm transition cursor-pointer">
        Coba Lagi
    </button>
@endsection
