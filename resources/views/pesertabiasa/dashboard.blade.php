@extends('pesertabiasa.layouts.app')

@section('title', 'Portal Peserta')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <!-- Notifikasi Global -->
    @if(session('success'))
        <div class="mb-8 p-4 bg-emerald-50 border-l-4 border-emerald-500 text-emerald-800 text-sm font-semibold shadow-sm rounded-r-2xl flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span>✅</span>
                <span>{{ session('success') }}</span>
            </div>
        </div>
    @endif
    @if(session('warning'))
        <div class="mb-8 p-4 bg-amber-50 border-l-4 border-amber-500 text-amber-800 text-sm font-semibold shadow-sm rounded-r-2xl flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span>⚠️</span>
                <span>{{ session('warning') }}</span>
            </div>
        </div>
    @endif
    @if(session('error'))
        <div class="mb-8 p-4 bg-rose-50 border-l-4 border-rose-500 text-rose-800 text-sm font-semibold shadow-sm rounded-r-2xl flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span>❌</span>
                <span>{{ session('error') }}</span>
            </div>
        </div>
    @endif

    <!-- Banner Selamat Datang Peserta -->
    <div class="mb-10 bg-gradient-to-br from-emerald-800 via-emerald-900 to-slate-900 rounded-3xl p-6 sm:p-8 text-white shadow-lg flex flex-col sm:flex-row items-center justify-between gap-6 overflow-hidden relative">
        <div class="space-y-2 text-center sm:text-left">
            <span class="inline-block px-3 py-1 rounded-full bg-white/15 text-emerald-200 text-[10px] font-black uppercase tracking-widest">Portal Peserta Aktif</span>
            <h1 class="text-2xl sm:text-3xl font-black tracking-tight">Selamat Datang, {{ auth()->user()->name }}!</h1>
            <p class="text-xs sm:text-sm text-emerald-100/80 max-w-xl">Pantau status pendaftaran program, agenda event, serta sertifikat resmi Anda dari satu tempat.</p>
        </div>
        <div class="w-24 h-24 sm:w-28 sm:h-28 shrink-0 rounded-2xl bg-white/10 border border-white/15 p-2 flex items-center justify-center">
            <img src="{{ asset('images/icons/welcome.webp') }}" alt="Selamat Datang" width="96" height="96" decoding="async" class="w-full h-full object-contain ihi-icon-interactive">
        </div>
    </div>

    <div class="mb-16">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-8 border-b border-slate-100 pb-4">
            <div>
                <h2 class="text-xl font-black text-slate-900 tracking-tight">Riwayat Aktivitas & Partisipasi</h2>
                <p class="text-xs text-slate-400 mt-0.5">Pemantauan global real-time terhadap seluruh keikutsertaan Anda.</p>
            </div>
            <div class="flex items-center gap-2 self-start sm:self-center">
                <span class="relative flex h-2 w-2">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                </span>
                <span class="text-[10px] font-mono font-black text-slate-400 uppercase tracking-widest">Global Tracking Active</span>
            </div>
        </div>

        @php
            $myPrograms = auth()->user()->registrations()->with('program')->latest()->get();
            $myEvents = auth()->user()->eventRegistrations()->with('event')->latest()->get();
        @endphp

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <div class="space-y-4">
                <div class="flex items-center gap-2 mb-2">
                    <span class="h-1 w-3 bg-emerald-600 rounded-full"></span>
                    <h3 class="text-xs font-black text-slate-400 uppercase tracking-widest">Program Kerja Intern</h3>
                </div>
                @forelse($myPrograms as $reg)
                    <div class="group bg-white p-4 rounded-2xl border border-slate-100 shadow-3xs flex items-center justify-between gap-4 {{ $reg->status !== 'passed' ? 'bg-slate-50/55 opacity-65' : 'hover:border-emerald-500/30' }} transition-all">
                        <div class="flex items-center gap-4 min-w-0">
                            <div class="w-16 h-16 rounded-xl overflow-hidden flex-shrink-0 bg-white border border-slate-100 p-1 flex items-center justify-center {{ $reg->status !== 'passed' ? 'grayscale' : '' }}">
                                @if($reg->program->logo_path)
                                    <img src="{{ asset('storage/' . $reg->program->logo_path) }}" alt="{{ $reg->program->name }}" class="w-full h-full object-contain rounded-lg">
                                @elseif($reg->program->banner_path)
                                    <img src="{{ asset('storage/' . $reg->program->banner_path) }}" alt="{{ $reg->program->name }}" class="w-full h-full object-cover rounded-lg">
                                @else
                                    <div class="w-full h-full rounded-lg bg-gradient-to-br from-emerald-600 to-teal-800 flex items-center justify-center text-white font-black text-xs uppercase">{{ substr($reg->program->name, 0, 2) }}</div>
                                @endif
                            </div>
                            <div class="min-w-0">
                                <h4 class="text-sm font-bold text-slate-800 truncate">{{ $reg->program->name }}</h4>
                                <div class="mt-1.5">
                                    @if($reg->status === 'passed')
                                        <span class="text-[9px] font-extrabold px-2 py-0.5 rounded-md uppercase tracking-wide bg-emerald-50 text-emerald-700">Lulus Seleksi</span>
                                    @elseif($reg->status === 'failed')
                                        <span class="text-[9px] font-extrabold px-2 py-0.5 rounded-md uppercase tracking-wide bg-rose-50 text-rose-700">Langkah Terhenti / Gugur</span>
                                    @else
                                        <span class="text-[9px] font-extrabold px-2 py-0.5 rounded-md uppercase tracking-wide bg-amber-50 text-amber-700">Proses Seleksi</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                        @if($reg->status === 'passed')
                            <a href="{{ route('programs.internal.dashboard', $reg->program_id) }}" class="p-2 rounded-xl bg-slate-50 text-slate-400 hover:bg-emerald-600 hover:text-white transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                            </a>
                        @else
                            <button type="button" class="p-2 rounded-xl bg-slate-100 text-slate-300 cursor-not-allowed border" title="Akses Dashboard Terkunci" disabled>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                            </button>
                        @endif
                    </div>
                @empty
                    <div class="p-6 text-center text-slate-500 bg-slate-50/70 rounded-2xl border border-dashed border-slate-200 flex flex-col items-center gap-2">
                        <img src="{{ asset('images/icons/empty-material.webp') }}" alt="Belum Ada Program" width="64" height="64" decoding="async" loading="lazy" class="w-16 h-16 object-contain ihi-icon-interactive">
                        <span class="text-xs font-semibold">Belum ada program kerja yang diikuti.</span>
                    </div>
                @endforelse
            </div>

            <div class="space-y-4">
                <div class="flex items-center gap-2 mb-2">
                    <span class="h-1 w-3 bg-slate-700 rounded-full"></span>
                    <h3 class="text-xs font-black text-slate-400 uppercase tracking-widest">Seminar & Pengembangan</h3>
                </div>
                @forelse($myEvents as $join)
                    <div class="group bg-white p-4 rounded-2xl border border-slate-100 shadow-3xs flex items-center justify-between gap-4 hover:border-slate-400/30 transition-all">
                        <div class="flex items-center gap-4 min-w-0">
                            <div class="w-16 h-16 rounded-xl overflow-hidden flex-shrink-0 bg-slate-50 border border-slate-100">
                                @if($join->event->banner_path)
                                    <img src="{{ asset('storage/' . $join->event->banner_path) }}" class="w-full h-full object-cover">
                                @else
                                    <div class="w-full h-full bg-slate-800 flex items-center justify-center text-white/20 font-black text-xs">EVT</div>
                                @endif
                            </div>
                            <div class="min-w-0">
                                <h4 class="text-sm font-bold text-slate-800 truncate">{{ $join->event->title }}</h4>
                                <span class="text-[10px] font-mono text-slate-400 block mt-0.5">{{ date('d M Y', strtotime($join->event->event_date)) }}</span>
                            </div>
                        </div>
                        <a href="{{ route('events.dashboard', $join->event->id) }}" class="p-2 rounded-xl bg-slate-50 text-slate-400 hover:bg-slate-900 hover:text-white transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                        </a>
                    </div>
                @empty
                    <div class="p-6 text-center text-slate-500 bg-slate-50/70 rounded-2xl border border-dashed border-slate-200 flex flex-col items-center gap-2">
                        <img src="{{ asset('images/icons/task.webp') }}" alt="Belum Ada Event" width="64" height="64" decoding="async" loading="lazy" class="w-16 h-16 object-contain ihi-icon-interactive">
                        <span class="text-xs font-semibold">Belum ada riwayat seminar atau pengembangan.</span>
                    </div>
                @endforelse
            </div>
        </div>
    </div>

<div class="mb-6 flex justify-end gap-3">
    <a href="{{ route('peserta.alumni.index') }}"
       class="inline-flex items-center gap-2 px-4 py-2.5 bg-emerald-600 text-white rounded-2xl text-xs font-bold hover:bg-emerald-700 transition-all shadow-lg hover:shadow-emerald-500/20">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z"/>
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/>
        </svg>
        Buka Portal Alumni
    </a>

    <a href="{{ route('forum.index') }}"
       class="inline-flex items-center gap-2 px-4 py-2.5 bg-slate-900 text-white rounded-2xl text-xs font-bold hover:bg-emerald-600 transition-all shadow-lg hover:shadow-emerald-500/20">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
        </svg>
        Buka Forum Diskusi
    </a>
</div>
</div>

<section class="mt-10 rounded-2xl border border-emerald-200 bg-gradient-to-r from-emerald-50 via-white to-teal-50 p-6 sm:p-8 flex flex-col md:flex-row items-start md:items-center justify-between gap-5 shadow-xs">
    <div class="space-y-1.5">
        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-extrabold uppercase tracking-wider">
            Pusat Layanan Terpadu
        </span>
        <h2 class="text-lg font-extrabold text-slate-900">Butuh Bantuan, Konsultasi, atau Pengaduan?</h2>
        <p class="text-xs text-slate-600 max-w-2xl leading-relaxed">
            Seluruh konsultasi program, kendala teknis akun/sistem, permohonan surat, dan pengaduan kini terpusat di <strong>CARE Melayani</strong> agar lebih cepat ditangani dan mudah dilacak.
        </p>
    </div>
    <a href="{{ route('sso.care') }}" target="_blank"
       class="shrink-0 inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-sm transition">
        <span>Buka CARE Melayani (SSO)</span>
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
        </svg>
    </a>
</section>

<style>
    .lms-support-section {
        margin-top: 56px;
        font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    }

    .lms-support-header {
        border-bottom: 1px solid var(--border-color, #e4e4e7);
        padding-bottom: 14px;
        margin-bottom: 28px;
    }

    .lms-support-title {
        font-size: 19px;
        font-weight: 800;
        letter-spacing: -0.3px;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 10px;
        color: var(--text-main, #18181b);
    }

    .lms-support-title-icon {
        width: 22px;
        height: 22px;
        color: var(--emerald-primary, #059669);
    }

    .lms-support-subtitle {
        font-size: 12.5px;
        color: var(--text-muted, #71717a);
        margin: 6px 0 0 0;
    }

    /* Grid Layout */
    .lms-support-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 24px;
    }

    @media (min-width: 768px) {
        .lms-support-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    /* Desain Kartu Kebersihan Tinggi */
    .lms-support-card {
        box-sizing: border-box;
        background-color: var(--bg-card, #ffffff);
        border: 1px solid var(--border-color, #e4e4e7);
        border-radius: 14px;
        position: relative;
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        padding: 40px 32px 32px 32px;
        transition: all 0.25s ease;
    }

    .lms-support-card:hover {
        transform: translateY(-3px);
        border-color: var(--emerald-primary, #059669);
        box-shadow: 0 12px 24px -10px rgba(5, 150, 105, 0.15);
    }

    .lms-support-card.it-combined-card {
        border: 1px solid rgba(5, 150, 105, 0.2);
        background-color: rgba(5, 150, 105, 0.01);
    }

    .badge-urgent-tag {
        position: absolute;
        top: 14px;
        right: 14px;
        font-size: 9px;
        font-weight: 800;
        text-transform: uppercase;
        background-color: var(--emerald-primary, #059669);
        color: #ffffff;
        padding: 3px 9px;
        border-radius: 50px;
        letter-spacing: 0.5px;
    }

    /* Aturan Icon Utama */
    .lms-support-icon {
        color: var(--emerald-primary, #059669);
        margin-bottom: 18px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .lms-support-icon svg {
        width: 30px;
        height: 30px;
    }

    /* Tipografi Label & Paragraf */
    .lms-support-label {
        font-size: 16px;
        font-weight: 750;
        color: var(--text-main, #18181b);
        margin: 0 0 10px 0;
    }

    .lms-support-text {
        font-size: 12.5px;
        color: var(--text-muted, #71717a);
        line-height: 1.6;
        margin: 0 0 24px 0;
        flex-grow: 1;
    }

    /* Grouping untuk Konten IT */
    .it-action-group {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 20px;
        width: 100%;
    }

    /* Desain Elegan Tautan/Email Link */
    .lms-support-link {
        font-size: 13.5px;
        font-weight: 600;
        color: var(--text-main, #18181b);
        text-decoration: none;
        border-bottom: 1px solid var(--border-color, #e4e4e7);
        padding-bottom: 2px;
        transition: all 0.2s ease;
        word-break: break-all;
    }

    .lms-support-link:hover {
        color: var(--emerald-primary, #059669);
        border-color: var(--emerald-primary, #059669);
    }

    /* Container Khusus Opsi WhatsApp */
    .wa-options-container {
        display: flex;
        flex-direction: column;
        gap: 8px;
        width: 100%;
        border-top: 1px dashed var(--border-color, #e4e4e7);
        padding-top: 16px;
    }

    .wa-options-title {
        font-size: 11px;
        font-weight: 700;
        color: var(--text-muted, #71717a);
        text-transform: uppercase;
        margin-bottom: 4px;
        letter-spacing: 0.3px;
    }

    /* Desain Tombol Opsi WhatsApp Sederhana Bersih */
    .wa-option-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        border: 1px solid var(--emerald-primary, #059669) !important;
        background-color: transparent;
        color: var(--emerald-primary, #059669) !important;
        font-size: 12.5px;
        font-weight: 700;
        padding: 8px 16px;
        border-radius: 8px;
        text-decoration: none;
        transition: all 0.2s ease;
        box-sizing: border-box;
        width: 100%;
    }

    .wa-option-btn:hover {
        background-color: var(--emerald-primary, #059669);
        color: #ffffff !important;
        transform: translateY(-1px);
        box-shadow: 0 4px 10px rgba(5, 150, 105, 0.15);
    }

    .wa-icon {
        width: 14px;
        height: 14px;
    }
</style>
@endsection
