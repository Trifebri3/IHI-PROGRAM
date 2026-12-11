@extends('pesertabiasa.layouts.app')

@section('title', 'Formulir Berhasil Dikirim — ' . $program->name)

@section('content')
@include('components.program-theme-style', ['program' => $program])

<div class="program-theme-scope py-10 max-w-2xl mx-auto px-4 sm:px-6">
    <div class="bg-white rounded-3xl shadow-sm border border-slate-100 overflow-hidden" style="border-top: 5px solid {{ $program->resolved_theme_color }};">
        <div class="p-6 sm:p-8 space-y-5">
            <div class="flex items-center gap-3.5">
                <div class="h-12 w-12 rounded-2xl bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                </div>
                <div>
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-emerald-700 bg-emerald-50 px-2.5 py-0.5 rounded-full">Terkirim</span>
                    <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 mt-1">{{ $program->name }}</h1>
                    <p class="text-xs text-slate-500">Tahapan: <strong class="text-slate-700">{{ $stageName }}</strong></p>
                </div>
            </div>

            <div class="p-5 rounded-2xl bg-emerald-50/50 border border-emerald-100 text-sm text-slate-700 leading-relaxed prose prose-slate max-w-none">
                @if(!empty($closingMessage))
                    {!! $closingMessage !!}
                @else
                    <p class="font-semibold text-slate-800">Terima kasih! Jawaban dan berkas Anda untuk tahapan <strong>{{ $stageName }}</strong> telah berhasil kami terima.</p>
                    <p class="text-xs text-slate-600 mt-1">Silakan pantau perkembangan status seleksi Anda secara berkala melalui dashboard atau email terdaftar.</p>
                @endif
            </div>

            @if(!empty($emailCopyTo))
                <div class="flex items-center gap-2.5 p-3.5 rounded-2xl bg-blue-50 border border-blue-100 text-xs text-blue-900">
                    <svg class="w-4 h-4 text-blue-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                    <span>Salinan jawaban Anda telah dikirimkan ke <strong class="font-mono">{{ $emailCopyTo }}</strong>.</span>
                </div>
            @endif

            <div class="pt-3 border-t border-slate-100 flex flex-wrap gap-3">
                <a href="{{ route('programs.catalog') }}" class="px-5 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold shadow-xs transition">
                    Kembali ke Katalog Program
                </a>
                <a href="{{ route('dashboard') }}" class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                    Lihat Dashboard Saya
                </a>
            </div>
        </div>
    </div>
</div>
@endsection