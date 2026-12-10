@extends('layouts.public')

@section('title', 'Daftar Event & Tiket - Institut Hijau Indonesia')

@section('content')
<div class="bg-gradient-to-b from-emerald-50/60 via-white to-slate-50/40 min-h-screen py-14 px-4 sm:px-6 lg:px-8">
    <div class="max-w-7xl mx-auto space-y-10">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-6 border-b border-slate-200/80 pb-8">
            <div class="space-y-3 max-w-2xl">
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[11px] font-black uppercase tracking-widest">
                    Event &amp; Ticketing Center
                </span>
                <h1 class="text-3xl sm:text-4xl font-black text-slate-900 tracking-tight">Daftar Event &amp; Tiket Resmi</h1>
                <p class="text-sm text-slate-500 leading-relaxed">
                    Jelajahi seminar, workshop, dan kegiatan terbuka Institut Hijau Indonesia. Dapatkan E-Tiket QR otomatis ke Email &amp; WhatsApp Anda.
                </p>
            </div>
            <div class="shrink-0">
                <img src="{{ asset('images/icons/task.webp') }}" alt="Daftar Event" width="76" height="76" decoding="async" class="w-18 h-18 object-contain ihi-icon-interactive">
            </div>
        </div>

        @if($events->isEmpty())
            <div class="bg-white rounded-3xl border border-slate-200/80 p-12 text-center space-y-4 shadow-xs max-w-xl mx-auto">
                <img src="{{ asset('images/icons/empty-material.webp') }}" alt="Belum Ada Event" width="84" height="84" decoding="async" class="w-20 h-20 mx-auto object-contain ihi-icon-interactive">
                <h2 class="text-lg font-black text-slate-800">Belum Ada Event Terbuka Saat Ini</h2>
                <p class="text-xs text-slate-500 leading-relaxed">Nantikan jadwal seminar, webinar, dan workshop terbaru dari Institut Hijau Indonesia.</p>
                <a href="/" class="inline-block px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold uppercase tracking-wider transition">
                    Kembali ke Beranda
                </a>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-7">
                @foreach($events as $event)
                    @php
                        $registered = $event->activeRegistrationsCount();
                        $remaining = max(0, (int) $event->quota - $registered);
                        $isPaid = ($event->ticket_price ?? 0) > 0;
                    @endphp
                    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs hover:shadow-lg hover:-translate-y-1 transition-all duration-300 overflow-hidden flex flex-col justify-between group">
                        <div>
                            @if($event->banner_path)
                                <div class="h-48 w-full bg-slate-100 overflow-hidden" style="aspect-ratio: 16 / 9;">
                                    <x-responsive-banner
                                        :path="$event->banner_path"
                                        :alt="$event->title"
                                        :width="800"
                                        :height="450"
                                        sizes="(max-width: 768px) 100vw, 400px"
                                        imgClass="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" />
                                </div>
                            @else
                                <div class="h-48 w-full bg-gradient-to-br from-emerald-50 to-teal-50 flex items-center justify-center border-b border-slate-100">
                                    <img src="{{ asset('images/icons/announcement.webp') }}" alt="Event" width="72" height="72" decoding="async" class="w-18 h-18 object-contain ihi-icon-interactive">
                                </div>
                            @endif

                            <div class="p-6 space-y-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex items-center gap-1.5">
                                        <span class="px-2 py-0.5 rounded-md text-[9px] font-black uppercase bg-slate-100 text-slate-700">{{ strtoupper($event->event_category ?? 'EVENT') }}</span>
                                        <span class="px-2 py-0.5 rounded-md text-[9px] font-black uppercase {{ ($event->event_mode ?? 'offline') === 'online' ? 'bg-sky-50 text-sky-700 border border-sky-200' : 'bg-slate-50 text-slate-600 border border-slate-200' }}">{{ strtoupper($event->event_mode ?? 'OFFLINE') }}</span>
                                    </div>
                                    <span class="px-2.5 py-1 rounded-lg text-[10px] font-black uppercase tracking-wider {{ $isPaid ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' }}">
                                        {{ $isPaid ? 'Rp ' . number_format($event->ticket_price, 0, ',', '.') : 'Gratis' }}
                                    </span>
                                </div>
                                <div class="text-[11px] font-bold {{ $remaining > 0 ? 'text-slate-500' : 'text-rose-600' }}">
                                    {{ $remaining > 0 ? "Sisa {$remaining} / {$event->quota} kuota" : 'Kuota Penuh' }}
                                </div>

                                <h2 class="text-lg font-black text-slate-900 group-hover:text-emerald-700 transition-colors leading-snug line-clamp-2">{{ $event->title }}</h2>
                                <p class="text-xs text-slate-500 line-clamp-2 leading-relaxed">{!! strip_tags($event->description) !!}</p>

                                <div class="pt-2 space-y-1 text-[11px] font-semibold text-slate-600">
                                    <div>Jadwal: {{ date('d M Y', strtotime($event->event_date)) }} &bull; {{ $event->event_time }} WIB</div>
                                    <div class="truncate">Lokasi: {{ $event->location }}</div>
                                </div>
                            </div>
                        </div>

                        <div class="px-6 pb-6 pt-2">
                            <a href="{{ route('public.events.show', $event->slug ?: $event->id) }}" class="block w-full py-3 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white text-xs font-black uppercase tracking-wider text-center shadow-xs transition">
                                {{ $isPaid ? 'Beli Tiket / Daftar →' : 'Daftar Gratis →' }}
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
