@extends('pesertabiasa.layouts.app')

@section('title', 'Katalog Agenda Event & Tiket')

@section('content')
<div class="py-6 max-w-7xl mx-auto space-y-6 px-4 sm:px-6 lg:px-8">

    <!-- Header & Filter Search/Sorting Area -->
    <div class="flex flex-col md:flex-row md:justify-between md:items-end gap-4 border-b border-slate-200 pb-5">
        <div>
            <span class="text-[11px] font-black text-emerald-700 bg-emerald-50 border border-emerald-200 px-3 py-1 rounded-full uppercase tracking-wider">Event &amp; Ticketing Center</span>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight mt-2">Katalog Event, Seminar &amp; Sosialisasi</h1>
            <p class="text-xs text-slate-500 mt-1">Pilih acara untuk mendaftar, mengunduh E-Tiket QR, atau memantau status pembayaran Anda.</p>
        </div>

        <form action="{{ route('events.catalog') }}" method="GET" class="flex flex-col sm:flex-row gap-2 w-full md:w-auto">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama acara..." class="p-2.5 border border-slate-200 rounded-xl text-xs bg-white focus:ring-1 focus:ring-emerald-500 w-full sm:w-48">
            <select name="sort" onchange="this.form.submit()" class="p-2.5 border border-slate-200 rounded-xl text-xs text-slate-700 bg-white cursor-pointer">
                <option value="">Urutkan: Terbaru</option>
                <option value="latest" {{ request('sort') == 'latest' ? 'selected' : '' }}>Baru Dibuat</option>
                <option value="soonest" {{ request('sort') == 'soonest' ? 'selected' : '' }}>Jadwal Terdekat</option>
            </select>
            @if(request()->filled('search') || request()->filled('sort'))
                <a href="{{ route('events.catalog') }}" class="px-3 py-2.5 bg-slate-100 text-slate-600 rounded-xl text-xs font-bold text-center hover:bg-slate-200">Reset</a>
            @endif
        </form>
    </div>

    <!-- Grid Katalog Event -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse($events as $event)
            @php
                $reg = $myRegistrations->get($event->id);
                $hasJoined = (bool) $reg;
                $isFull = $event->registrations_count >= $event->quota;
                $isPaidEvent = ($event->ticket_price ?? 0) > 0;
            @endphp
            <div class="bg-white rounded-3xl border border-slate-200/80 overflow-hidden flex flex-col justify-between hover:border-emerald-500 hover:shadow-md transition-all duration-300">
                <div>
                    @if($event->banner_path)
                        <div class="h-44 w-full bg-slate-100 overflow-hidden" style="aspect-ratio: 16 / 9;">
                            <x-responsive-banner
                                :path="$event->banner_path"
                                :alt="$event->title"
                                :width="800"
                                :height="450"
                                sizes="(max-width: 768px) 100vw, 400px"
                                imgClass="w-full h-full object-cover" />
                        </div>
                    @endif

                    <div class="p-5 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-1.5">
                                <span class="px-2 py-0.5 rounded-md text-[9px] font-black uppercase bg-slate-100 text-slate-700">{{ strtoupper($event->event_category ?? 'EVENT') }}</span>
                                <span class="px-2 py-0.5 rounded-md text-[9px] font-black uppercase {{ ($event->event_mode ?? 'offline') === 'online' ? 'bg-sky-50 text-sky-700 border border-sky-200' : 'bg-slate-50 text-slate-600 border border-slate-200' }}">{{ strtoupper($event->event_mode ?? 'OFFLINE') }}</span>
                            </div>

                            @if($hasJoined)
                                @if($reg->payment_status === 'waiting_approval')
                                    <span class="px-2 py-0.5 text-[9px] font-black bg-indigo-50 text-indigo-700 border border-indigo-200 rounded uppercase">Menunggu ACC</span>
                                @elseif($reg->payment_status === 'pending')
                                    <span class="px-2 py-0.5 text-[9px] font-black bg-amber-50 text-amber-700 border border-amber-200 rounded uppercase">Belum Bayar</span>
                                @else
                                    <span class="px-2 py-0.5 text-[9px] font-black bg-emerald-600 text-white rounded uppercase">Terdaftar</span>
                                @endif
                            @elseif($isFull)
                                <span class="px-2 py-0.5 text-[9px] font-black bg-slate-200 text-slate-500 rounded uppercase">Penuh</span>
                            @else
                                <span class="px-2 py-0.5 text-[9px] font-black {{ $isPaidEvent ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' }} rounded uppercase">
                                    {{ $isPaidEvent ? 'Rp ' . number_format($event->ticket_price, 0, ',', '.') : 'Gratis' }}
                                </span>
                            @endif
                        </div>

                        <h2 class="text-base font-black text-slate-900 leading-snug line-clamp-2">{{ $event->title }}</h2>
                        <p class="text-xs text-slate-500 line-clamp-2 leading-relaxed">{{ strip_tags($event->description ?? 'Tidak ada deskripsi detail agenda acara.') }}</p>

                        <div class="grid grid-cols-2 gap-2 pt-1 text-[10px] font-bold text-slate-600">
                            <div class="p-2.5 bg-slate-50 rounded-xl border border-slate-100">
                                <span class="text-slate-400 block text-[8px] uppercase">Jadwal</span>
                                {{ date('d M Y', strtotime($event->event_date)) }} &bull; {{ $event->event_time }} WIB
                            </div>
                            <div class="p-2.5 bg-slate-50 rounded-xl border border-slate-100">
                                <span class="text-slate-400 block text-[8px] uppercase">Kuota Terisi</span>
                                {{ $event->registrations_count }} / {{ $event->quota }} Slot
                            </div>
                        </div>
                    </div>
                </div>

                <div class="px-5 pb-5 space-y-2">
                    @if($hasJoined)
                        @if(in_array($reg->payment_status, ['pending', 'waiting_approval'], true))
                            <a href="{{ route('public.events.checkout', $reg->ticket_number) }}" class="block w-full py-2.5 text-center bg-amber-500 hover:bg-amber-600 text-white font-extrabold rounded-xl text-xs uppercase tracking-wider transition">
                                {{ $reg->payment_status === 'waiting_approval' ? 'Cek Status Verifikasi ACC' : 'Unggah Bukti Pembayaran' }} &rarr;
                            </a>
                        @else
                            <a href="{{ route('events.dashboard', $event->id) }}" class="block w-full py-2.5 text-center bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 text-white font-extrabold rounded-xl text-xs uppercase tracking-wider transition">
                                Masuk Ruang Event &rarr;
                            </a>
                            @if($reg->ticket_number)
                                <a href="{{ route('public.events.ticket', $reg->ticket_number) }}" target="_blank" class="block w-full py-2 text-center bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-[11px] uppercase tracking-wider transition">
                                    Lihat E-Tiket &amp; QR Code
                                </a>
                            @endif
                        @endif
                    @else
                        @if($isFull)
                            <button type="button" class="w-full py-2.5 bg-slate-100 text-slate-400 text-xs font-bold rounded-xl cursor-not-allowed uppercase border" disabled>Kuota Penuh</button>
                        @else
                            <a href="{{ route('events.register.form', $event->id) }}" class="block w-full py-2.5 text-center bg-slate-900 hover:bg-black text-white font-extrabold rounded-xl text-xs uppercase tracking-wider transition-colors">
                                {{ $isPaidEvent ? 'Beli Tiket & Daftar' : 'Daftar Sekarang' }} &rarr;
                            </a>
                        @endif
                    @endif
                </div>
            </div>
        @empty
            <div class="col-span-full bg-white rounded-3xl border border-slate-200 p-10 text-center space-y-3">
                <img src="{{ asset('images/icons/empty-material.webp') }}" alt="Belum Ada Acara" width="68" height="68" decoding="async" class="w-16 h-16 mx-auto object-contain ihi-icon-interactive">
                <p class="text-xs font-bold text-slate-500">Saat ini belum ada agenda event atau seminar yang tersedia.</p>
            </div>
        @endforelse
    </div>

</div>
@endsection
