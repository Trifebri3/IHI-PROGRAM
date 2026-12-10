@extends('errors.layout')

@section('title', 'Akses Memerlukan Login')
@section('icon_file', 'error.webp')
@section('accent_bar', 'bg-gradient-to-r from-amber-500 to-orange-500')
@section('badge_class', 'bg-amber-50 text-amber-800 border border-amber-200')
@section('code_badge', 'Status 401 • Belum Masuk Akun')
@section('headline', 'Yuk, Masuk ke Akun Anda Dulu')
@section('description', 'Halaman ini memerlukan autentikasi akun. Sesi login Anda mungkin belum aktif atau sudah berakhir demi keamanan akun.')
@section('actions')
    <a href="{{ route('login') }}"
       class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold uppercase tracking-wider shadow-sm transition">
        Masuk ke Akun
    </a>
@endsection
