@extends('errors.layout')

@section('title', 'Gangguan Sistem Sementara')
@section('icon_file', 'error.webp')
@section('accent_bar', 'bg-gradient-to-r from-rose-500 to-orange-500')
@section('badge_class', 'bg-rose-50 text-rose-700 border border-rose-200')
@section('code_badge', 'Status 500 • Kendala Server')
@section('headline', 'Maaf, Sistem Sedang Mengalami Gangguan')
@section('description', 'Tim teknis kami sudah menerima laporan otomatis secara real-time dan sedang menanganinya. Silakan coba muat ulang beberapa saat lagi.')
@section('actions')
    <button type="button" onclick="window.location.reload()"
            class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold uppercase tracking-wider shadow-sm transition cursor-pointer">
        Muat Ulang Halaman
    </button>
@endsection
