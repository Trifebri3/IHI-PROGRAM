@extends('errors.layout')

@section('title', 'Area Terbatas')
@section('icon_file', 'error.webp')
@section('accent_bar', 'bg-gradient-to-r from-rose-500 to-red-600')
@section('badge_class', 'bg-rose-50 text-rose-700 border border-rose-200')
@section('code_badge', 'Status 403 • Hak Akses Dibatasi')
@section('headline', 'Maaf, Anda Tidak Memiliki Izin ke Area Ini')
@section('description', 'Halaman atau tindakan ini hanya tersedia untuk peran akun tertentu. Jika Anda merasa ini keliru, silakan hubungi Admin Program.')
@section('actions')
    <button type="button" onclick="history.back()"
            class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl bg-slate-900 hover:bg-black text-white text-xs font-extrabold uppercase tracking-wider shadow-sm transition cursor-pointer">
        &larr; Halaman Sebelumnya
    </button>
@endsection
