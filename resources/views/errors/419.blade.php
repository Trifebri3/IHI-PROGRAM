@extends('errors.layout')

@section('title', 'Sesi Halaman Kedaluwarsa')
@section('icon_file', 'error.webp')
@section('accent_bar', 'bg-gradient-to-r from-sky-500 to-indigo-600')
@section('badge_class', 'bg-sky-50 text-sky-700 border border-sky-200')
@section('code_badge', 'Status 419 • Keamanan Sesi')
@section('headline', 'Sesi Formulir Telah Kedaluwarsa')
@section('description', 'Halaman dibiarkan terbuka terlalu lama tanpa aktivitas sehingga token keamanan berakhir. Muat ulang halaman untuk memperbarui sesi secara aman.')
@section('actions')
    <button type="button" onclick="window.location.reload()"
            class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold uppercase tracking-wider shadow-sm transition cursor-pointer">
        Muat Ulang Halaman
    </button>
@endsection
