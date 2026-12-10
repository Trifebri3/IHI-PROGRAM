@extends('errors.layout')

@section('title', 'Sedang Dalam Pemeliharaan')
@section('icon_file', 'development.webp')
@section('accent_bar', 'bg-gradient-to-r from-amber-500 to-emerald-600')
@section('badge_class', 'bg-amber-50 text-amber-800 border border-amber-200')
@section('code_badge', 'Status 503 • Pemeliharaan Sistem')
@section('headline', 'Sistem Sedang Kami Tingkatkan')
@section('description', 'Portal sedang menjalani pemeliharaan atau pembaruan berkala agar layanan semakin cepat dan stabil. Silakan kembali sebentar lagi.')
@section('actions')
    <button type="button" onclick="window.location.reload()"
            class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold uppercase tracking-wider shadow-sm transition cursor-pointer">
        Cek Kembali
    </button>
@endsection
