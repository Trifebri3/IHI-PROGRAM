@extends('errors.layout')

@section('title', 'Halaman Tidak Ditemukan')
@section('icon_file', 'development.webp')
@section('accent_bar', 'bg-gradient-to-r from-emerald-500 to-teal-600')
@section('badge_class', 'bg-emerald-50 text-emerald-700 border border-emerald-200')
@section('code_badge', 'Status 404 • Rute Tidak Ditemukan')
@section('headline', 'Oops! Halaman Ini Tidak Ditemukan')
@section('description', 'Tautan yang Anda buka mungkin sudah berpindah, salah ketik, atau fiturnya sedang dalam pengembangan tim kami.')
@section('actions')
    <button type="button" onclick="history.back()"
            class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold uppercase tracking-wider shadow-sm transition cursor-pointer">
        &larr; Kembali
    </button>
@endsection
