@extends('superadmin.layouts.app')

@section('title', 'Event Command Dashboard')

@section('content')
<div class="py-6 max-w-7xl mx-auto space-y-6 px-4 sm:px-6 lg:px-8">

    <!-- Header Acara -->
    <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-sm flex flex-col lg:flex-row justify-between lg:items-center gap-4">
        <div class="space-y-2">
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-[10px] font-black text-emerald-700 bg-emerald-50 border border-emerald-200 px-2.5 py-1 rounded-full uppercase tracking-wider">
                    {{ strtoupper($event->event_category ?? 'EVENT') }} • {{ strtoupper($event->event_mode ?? 'OFFLINE') }}
                </span>
                <span class="text-[10px] font-black px-2.5 py-1 rounded-full uppercase tracking-wider {{ ($event->status ?? 'published') === 'published' ? 'bg-sky-50 text-sky-700 border border-sky-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                    Status: {{ strtoupper($event->status ?? 'published') }}
                </span>
                <span class="text-[10px] font-bold text-slate-500 bg-slate-100 px-2.5 py-1 rounded-full">
                    {{ ($event->ticket_price ?? 0) > 0 ? 'Berbayar: Rp ' . number_format($event->ticket_price, 0, ',', '.') : 'Gratis' }}
                </span>
            </div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">{{ $event->title }}</h1>
            <p class="text-xs text-slate-500">
                Tanggal: {{ date('d M Y', strtotime($event->event_date)) }} &bull; Pukul {{ $event->event_time }} WIB &bull; Lokasi: {{ $event->location }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('public.events.show', $event->slug ?: $event->id) }}" target="_blank" class="inline-flex items-center px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 text-xs font-bold rounded-xl transition">
                Lihat Halaman Publik ↗
            </a>
            <a href="{{ route('superadmin.events.scanner', $event->id) }}" class="inline-flex items-center px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold rounded-xl transition shadow-sm">
                Scanner QR Check-In
            </a>
            <a href="{{ route('superadmin.events.index') }}" class="inline-flex items-center px-3.5 py-2 bg-slate-100 text-slate-700 hover:bg-slate-200 text-xs font-bold rounded-xl transition">
                &larr; Daftar Event
            </a>
        </div>
    </div>

    <!-- Ringkasan Statistik Singkat -->
    @if(isset($salesStats))
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            <div class="bg-white p-4 rounded-2xl border border-slate-200/70 shadow-3xs">
                <span class="text-[10px] font-black uppercase text-slate-400">Tiket Aktif</span>
                <div class="text-xl font-black text-slate-900 mt-0.5">{{ $salesStats['total_registrations'] }} <span class="text-xs font-bold text-slate-400">/ {{ $event->quota }}</span></div>
                <p class="text-[10px] text-slate-400 mt-1">Pendaftar selain dibatalkan</p>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-200/70 shadow-3xs">
                <span class="text-[10px] font-black uppercase text-slate-400">Lunas / Gratis</span>
                <div class="text-xl font-black text-emerald-700 mt-0.5">{{ $salesStats['paid_count'] + $salesStats['free_count'] }}</div>
                <p class="text-[10px] text-slate-400 mt-1">E-Tiket resmi sudah terbit</p>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-200/70 shadow-3xs">
                <span class="text-[10px] font-black uppercase text-slate-400">Menunggu ACC</span>
                <div class="text-xl font-black text-indigo-700 mt-0.5">{{ $salesStats['waiting_approval_count'] ?? 0 }}</div>
                <p class="text-[10px] text-slate-400 mt-1">Bukti bayar perlu dicek</p>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-200/70 shadow-3xs">
                <span class="text-[10px] font-black uppercase text-slate-400">Total Pendapatan</span>
                <div class="text-lg font-black text-emerald-800 mt-0.5">Rp {{ number_format($salesStats['total_revenue'], 0, ',', '.') }}</div>
                <p class="text-[10px] text-slate-400 mt-1">Akumulasi tiket lunas</p>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-200/70 shadow-3xs">
                <span class="text-[10px] font-black uppercase text-slate-400">Peserta Hadir</span>
                <div class="text-xl font-black text-sky-700 mt-0.5">{{ $salesStats['attended_count'] }}</div>
                <p class="text-[10px] text-slate-400 mt-1">Sudah check-in presensi</p>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-200/70 shadow-3xs">
                <span class="text-[10px] font-black uppercase text-slate-400">Piagam Terkirim</span>
                <div class="text-xl font-black text-amber-600 mt-0.5">{{ $salesStats['certificate_shared_count'] }}</div>
                <p class="text-[10px] text-slate-400 mt-1">Auto-share Email / WA</p>
            </div>
        </div>
    @endif

    <!-- Navigasi Tab Utama (Membuat Tampilan Rapi & Fokus) -->
    <div class="bg-white p-2 rounded-2xl border border-slate-200/80 shadow-3xs flex flex-wrap gap-2" role="tablist">
        <button type="button" data-tab-btn="peserta" onclick="switchEventTab('peserta')" class="evt-tab-btn px-4 py-2.5 rounded-xl text-xs font-extrabold transition cursor-pointer bg-emerald-600 text-white">
            1. Peserta &amp; ACC Pembayaran
            @if(($salesStats['waiting_approval_count'] ?? 0) > 0)
                <span class="ml-1.5 px-1.5 py-0.5 rounded-full bg-amber-400 text-slate-900 text-[10px] font-black">{{ $salesStats['waiting_approval_count'] }}</span>
            @endif
        </button>
        <button type="button" data-tab-btn="pengaturan" onclick="switchEventTab('pengaturan')" class="evt-tab-btn px-4 py-2.5 rounded-xl text-xs font-extrabold transition cursor-pointer text-slate-600 hover:bg-slate-100">
            2. Pengaturan Acara, Rekening &amp; Undangan
        </button>
        <button type="button" data-tab-btn="formulir" onclick="switchEventTab('formulir')" class="evt-tab-btn px-4 py-2.5 rounded-xl text-xs font-extrabold transition cursor-pointer text-slate-600 hover:bg-slate-100">
            3. Form IHI &amp; Evaluasi
        </button>
        <button type="button" data-tab-btn="absensi" onclick="switchEventTab('absensi')" class="evt-tab-btn px-4 py-2.5 rounded-xl text-xs font-extrabold transition cursor-pointer text-slate-600 hover:bg-slate-100">
            4. Absensi &amp; Piagam Digital
        </button>
    </div>

    <!-- TAB 1: PESERTA & ACC PEMBAYARAN -->
    <div id="evt-tab-peserta" class="evt-tab-panel space-y-4">
        <div class="bg-white p-6 rounded-3xl shadow-sm border border-slate-200/80 space-y-4">
            <div class="flex flex-col lg:flex-row justify-between lg:items-center gap-4 pb-4 border-b border-slate-100">
                <div>
                    <h2 class="text-base font-black text-slate-900">Daftar Peserta, Verifikasi Bukti Transfer &amp; Kehadiran ({{ count($recapSubmissions) }})</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Cek bukti transfer lalu klik <strong>ACC &amp; Kirim E-Tiket</strong> agar tiket otomatis terkirim ke Email &amp; WhatsApp peserta.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="button" onclick="toggleBatchInvitationPanel()" class="px-3.5 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-[11px] font-extrabold uppercase tracking-wider transition cursor-pointer">
                        Kirim Undangan Email (Batch)
                    </button>
                    <form action="{{ route('superadmin.events.certificate.bulk_share', $event->id) }}" method="POST">
                        @csrf
                        <button type="submit" class="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-extrabold uppercase tracking-wider transition cursor-pointer">
                            Auto-Share Piagam Hadir
                        </button>
                    </form>
                    <a href="{{ route('superadmin.events.recap.print', $event->id) }}" target="_blank" class="px-3.5 py-2 bg-slate-800 hover:bg-black text-white font-extrabold rounded-xl text-[11px] transition uppercase tracking-wider">
                        Cetak Rekap
                    </a>
                </div>
            </div>

            <!-- Panel Pengiriman Undangan Email Bertahap (Batch + Jeda Acak 8-15 Detik + Istirahat 30 Detik / 10 Akun) -->
            <div id="batch-invitation-panel" class="hidden p-5 rounded-2xl bg-sky-50/80 border border-sky-200 space-y-4">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 border-b border-sky-200/70 pb-3">
                    <div>
                        <h3 class="text-sm font-black text-sky-950">Pengiriman Undangan Email Bertahap (Anti-Spam)</h3>
                        <p class="text-xs text-sky-800/80 mt-0.5">
                            Setiap akun menunggu jeda acak <strong>8–15 detik</strong> sebelum terkirim, dan otomatis istirahat <strong>30 detik</strong> setiap <strong>10 akun</strong> terkirim.
                        </p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <select id="batch-size-select" class="p-2 border border-sky-200 rounded-xl text-xs font-bold bg-white text-slate-700">
                            <option value="10">Batch 10 Peserta</option>
                            <option value="20">Batch 20 Peserta</option>
                            <option value="50">Batch 50 Peserta</option>
                            <option value="all">Semua yang Belum Terkirim</option>
                        </select>
                        <button type="button" id="btn-start-batch" onclick="startBatchInvitation()" class="px-4 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-black uppercase tracking-wider cursor-pointer">
                            Mulai Kirim Batch
                        </button>
                        <button type="button" id="btn-stop-batch" onclick="stopBatchInvitation()" class="hidden px-3 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-black uppercase tracking-wider cursor-pointer">
                            Hentikan
                        </button>
                    </div>
                </div>

                <div id="batch-progress-box" class="hidden space-y-2">
                    <div class="flex items-center justify-between text-xs font-bold text-sky-900">
                        <span id="batch-status-text">Menyiapkan antrean...</span>
                        <span id="batch-counter-text">0 / 0</span>
                    </div>
                    <div class="w-full h-2.5 bg-white rounded-full overflow-hidden border border-sky-200">
                        <div id="batch-progress-bar" class="h-full bg-sky-600 transition-all duration-300" style="width: 0%"></div>
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto rounded-2xl border border-slate-100">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 text-slate-600 font-bold uppercase border-b border-slate-100 tracking-wider">
                            <th class="p-3.5">Peserta &amp; Nomor Tiket</th>
                            <th class="p-3.5">Pembayaran &amp; Bukti Transfer</th>
                            <th class="p-3.5">Jawaban Form IHI</th>
                            <th class="p-3.5 text-center">Kehadiran &amp; Piagam</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700 font-medium">
                        @forelse($recapSubmissions as $sub)
                            <tr class="hover:bg-slate-50/60 transition">
                                <td class="p-3.5 align-top">
                                    @if($sub->user)
                                        <div class="font-bold text-slate-900 text-sm">{{ $sub->user->name }}</div>
                                        <div class="text-[11px] text-slate-500">{{ $sub->user->email }}</div>
                                        <span class="inline-block px-2 py-0.5 rounded text-[9px] font-black bg-emerald-50 text-emerald-700 border border-emerald-200 uppercase mt-1">Akun Terdaftar</span>
                                    @else
                                        <div class="font-bold text-slate-900 text-sm">{{ $sub->guest_name }}</div>
                                        <div class="text-[11px] text-slate-500">{{ $sub->guest_email }}</div>
                                        @if($sub->guest_phone)
                                            <div class="text-[11px] text-slate-500">WA: {{ $sub->guest_phone }}</div>
                                        @endif
                                        <span class="inline-block px-2 py-0.5 rounded text-[9px] font-black bg-indigo-50 text-indigo-700 border border-indigo-200 uppercase mt-1">Peserta Publik</span>
                                    @endif
                                    <div class="mt-1.5 text-[10px] font-mono text-emerald-700 font-bold">{{ $sub->ticket_number }} • {{ $sub->created_at->format('d M Y H:i') }}</div>
                                </td>

                                <td class="p-3.5 align-top space-y-2">
                                    @if($sub->payment_status === 'paid')
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-emerald-50 text-emerald-700 border border-emerald-200">LUNAS (Rp {{ number_format($sub->total_amount, 0, ',', '.') }})</span>
                                    @elseif($sub->payment_status === 'free')
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-slate-100 text-slate-600">GRATIS</span>
                                    @elseif($sub->payment_status === 'waiting_approval')
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-indigo-50 text-indigo-700 border border-indigo-200">MENUNGGU ACC</span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-amber-50 text-amber-700 border border-amber-200">BELUM BAYAR</span>
                                    @endif

                                    @if($sub->payment_proof_path)
                                        <div>
                                            <a href="{{ asset('storage/' . $sub->payment_proof_path) }}" target="_blank" class="text-[11px] font-bold text-sky-700 underline hover:text-sky-900">
                                                Lihat Bukti Transfer &rarr;
                                            </a>
                                        </div>
                                    @endif

                                    @if(in_array($sub->payment_status, ['waiting_approval', 'pending']) && $sub->total_amount > 0)
                                        <div class="flex flex-wrap gap-1.5 pt-1">
                                            <form action="{{ route('superadmin.events.payment.confirm', [$event->id, $sub->id]) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[10px] font-extrabold cursor-pointer">
                                                    ACC &amp; Kirim E-Tiket
                                                </button>
                                            </form>
                                            @if($sub->payment_status === 'waiting_approval')
                                                <form action="{{ route('superadmin.events.payment.reject', [$event->id, $sub->id]) }}" method="POST">
                                                    @csrf
                                                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-[10px] font-extrabold cursor-pointer">
                                                        Tolak
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    @endif
                                </td>

                                <td class="p-3.5 align-top space-y-1.5 max-w-xs">
                                    @forelse($sub->form_values ?? [] as $val)
                                        <div class="p-2 bg-slate-50 rounded-xl border border-slate-100 text-[11px]">
                                            <span class="text-slate-400 font-extrabold block text-[9px] uppercase">{{ $val['label'] ?? 'Isian' }}</span>
                                            @if(($val['type'] ?? 'text') === 'file')
                                                @if(!empty($val['value']))
                                                    <a href="{{ asset('storage/' . $val['value']) }}" target="_blank" class="text-emerald-700 font-bold underline">Unduh Lampiran</a>
                                                @else
                                                    <span class="text-rose-500 italic">File Kosong</span>
                                                @endif
                                            @else
                                                <span class="text-slate-800 font-bold">{{ $val['value'] ?? '—' }}</span>
                                            @endif
                                        </div>
                                    @empty
                                        <span class="text-slate-400 italic text-[11px]">Tidak ada isian formulir tambahan.</span>
                                    @endforelse
                                </td>

                                <td class="p-3.5 align-top text-center space-y-2">
                                    @if($sub->attended_at)
                                        <span class="inline-block px-2.5 py-0.5 font-bold rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px]">
                                            HADIR ({{ date('H:i', strtotime($sub->attended_at)) }} WIB)
                                        </span>
                                    @else
                                        <span class="inline-block px-2.5 py-0.5 font-bold rounded-full bg-slate-100 text-slate-400 border border-slate-200 text-[11px]">
                                            BELUM PRESENSI
                                        </span>
                                    @endif

                                    <!-- Status Undangan Email & Tombol Kirim Manual Satu-Satu -->
                                    <div class="pt-1 space-y-1">
                                        @if($sub->invitation_sent_at)
                                            <span id="inv-badge-{{ $sub->id }}" class="inline-block px-2 py-0.5 rounded-full bg-sky-50 text-sky-700 border border-sky-200 text-[10px] font-bold">
                                                Undangan Terkirim ({{ $sub->invitation_sent_at->format('d M H:i') }})
                                            </span>
                                        @else
                                            <span id="inv-badge-{{ $sub->id }}" class="inline-block px-2 py-0.5 rounded-full bg-slate-100 text-slate-500 text-[10px] font-bold">
                                                Undangan Belum Dikirim
                                            </span>
                                        @endif

                                        @if(in_array($sub->payment_status, ['free', 'paid'], true))
                                            <div>
                                                <button type="button"
                                                        id="inv-btn-{{ $sub->id }}"
                                                        data-reg-id="{{ $sub->id }}"
                                                        data-reg-name="{{ $sub->user ? $sub->user->name : ($sub->guest_name ?? 'Peserta') }}"
                                                        data-sent="{{ $sub->invitation_sent_at ? '1' : '0' }}"
                                                        onclick="sendSingleInvitation({{ $sub->id }})"
                                                        class="inv-manual-btn px-2.5 py-1 rounded-lg {{ $sub->invitation_sent_at ? 'bg-slate-100 hover:bg-slate-200 text-slate-700' : 'bg-sky-600 hover:bg-sky-700 text-white' }} text-[10px] font-extrabold transition cursor-pointer">
                                                    {{ $sub->invitation_sent_at ? 'Kirim Ulang Undangan' : 'Kirim Undangan' }}
                                                </button>
                                            </div>
                                        @endif
                                    </div>

                                    @if($sub->certificate_token)
                                        <div>
                                            <a href="{{ route('public.events.certificate', $sub->certificate_token) }}" target="_blank" class="text-[10px] font-bold text-indigo-700 underline">
                                                Lihat Piagam ↗
                                            </a>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="p-10 text-center text-slate-400 italic">
                                    Belum ada peserta yang mendaftar atau membeli tiket untuk acara ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 2: PENGATURAN ACARA, REKENING & UNDANGAN ONLINE -->
    <div id="evt-tab-pengaturan" class="evt-tab-panel hidden">
        <form action="{{ route('superadmin.events.pricing.update', $event->id) }}" method="POST" class="space-y-5">
            @csrf

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                <!-- Kartu A: Status, Kategori & Harga -->
                <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-sm space-y-4">
                    <div class="border-b border-slate-100 pb-3">
                        <h3 class="text-sm font-black text-slate-900">A. Status, Kuota &amp; Harga Tiket</h3>
                        <p class="text-xs text-slate-400 mt-0.5">Atur apakah acara tampil ke publik (Published) atau disimpan dulu (Draft), harga tiket, dan cara daftar.</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Status Event</label>
                            <select name="status" class="w-full p-2.5 border border-slate-200 rounded-xl text-xs font-bold">
                                <option value="published" @selected(($event->status ?? 'published') === 'published')>Published (Tampil di Publik)</option>
                                <option value="draft" @selected(($event->status ?? '') === 'draft')>Draft (Disembunyikan)</option>
                                <option value="closed" @selected(($event->status ?? '') === 'closed')>Closed (Pendaftaran Tutup)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Jenis Kegiatan</label>
                            <select name="event_category" class="w-full p-2.5 border border-slate-200 rounded-xl text-xs font-bold">
                                @foreach(['event' => 'Event', 'seminar' => 'Seminar', 'sosialisasi' => 'Sosialisasi', 'workshop' => 'Workshop', 'webinar' => 'Webinar'] as $catVal => $catLabel)
                                    <option value="{{ $catVal }}" @selected(($event->event_category ?? 'event') === $catVal)>{{ $catLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Mode Pelaksanaan</label>
                            <select name="event_mode" class="w-full p-2.5 border border-slate-200 rounded-xl text-xs font-bold">
                                <option value="offline" @selected(($event->event_mode ?? 'offline') === 'offline')>Offline (Tatap Muka)</option>
                                <option value="online" @selected(($event->event_mode ?? '') === 'online')>Online (Kirim Undangan Email)</option>
                                <option value="hybrid" @selected(($event->event_mode ?? '') === 'hybrid')>Hybrid (Online &amp; Offline)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Tipe Pendaftaran</label>
                            <select name="registration_type" class="w-full p-2.5 border border-slate-200 rounded-xl text-xs font-bold">
                                <option value="public" @selected($event->registration_type === 'public')>Terbuka Umum</option>
                                <option value="form_ihi" @selected($event->registration_type === 'form_ihi')>Form IHI (Langsung Isi Form)</option>
                                <option value="identity_required" @selected($event->registration_type === 'identity_required')>Wajib Isi Identitas (NIK/Instansi)</option>
                                <option value="logged_in" @selected($event->registration_type === 'logged_in')>Wajib Daftar / Login Akun</option>
                                <option value="external" @selected($event->registration_type === 'external')>Link Eksternal</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Harga Tiket (Rp, 0 = Gratis)</label>
                            <input type="number" name="ticket_price" min="0" value="{{ (int) ($event->ticket_price ?? 0) }}" class="w-full p-2.5 border border-slate-200 rounded-xl text-xs font-bold">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Kuota Maksimal Peserta</label>
                            <input type="number" name="quota" min="1" value="{{ (int) $event->quota }}" class="w-full p-2.5 border border-slate-200 rounded-xl text-xs font-bold">
                        </div>
                    </div>
                </div>

                <!-- Kartu B: Info Rekening Pembayaran -->
                <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-sm space-y-4">
                    <div class="border-b border-slate-100 pb-3">
                        <h3 class="text-sm font-black text-slate-900">B. Info Rekening Pembayaran (Jika Berbayar)</h3>
                        <p class="text-xs text-slate-400 mt-0.5">Rekening ini tampil ke peserta di halaman checkout. Peserta wajib unggah bukti transfer dan menunggu ACC Anda.</p>
                    </div>

                    <div class="space-y-3">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Bank / E-Wallet Tujuan</label>
                                <input type="text" name="bank_name" value="{{ $event->bank_name }}" placeholder="Cth: BSI / Bank Mandiri" class="w-full p-2.5 border border-slate-200 rounded-xl text-xs font-semibold">
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Nomor Rekening</label>
                                <input type="text" name="bank_account_number" value="{{ $event->bank_account_number }}" placeholder="Cth: 7123456789" class="w-full p-2.5 border border-slate-200 rounded-xl text-xs font-mono font-bold">
                            </div>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Atas Nama Rekening</label>
                            <input type="text" name="bank_account_name" value="{{ $event->bank_account_name }}" placeholder="Cth: Yayasan Institut Hijau Indonesia" class="w-full p-2.5 border border-slate-200 rounded-xl text-xs font-semibold">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Catatan Pembayaran Tambahan (Opsional)</label>
                            <textarea name="payment_instructions" rows="2" placeholder="Cth: Harap cantumkan kode tiket di berita transfer." class="w-full p-2.5 border border-slate-200 rounded-xl text-xs">{{ $event->payment_instructions }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Kartu C: Undangan Email Online & Otomatisasi -->
            <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-sm space-y-4">
                <div class="border-b border-slate-100 pb-3">
                    <h3 class="text-sm font-black text-slate-900">C. Undangan Email Online &amp; Otomatisasi Notifikasi</h3>
                    <p class="text-xs text-slate-400 mt-0.5">Jika acara bertipe Online/Hybrid, sistem otomatis mengirim Email Undangan berisi link meeting &amp; kata-kata yang Anda tulis di bawah ini.</p>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Link Meeting Online (Zoom / GMeet)</label>
                        <input type="url" name="online_meeting_link" value="{{ $event->online_meeting_link }}" placeholder="https://zoom.us/j/..." class="w-full p-2.5 border border-slate-200 rounded-xl text-xs font-semibold">
                    </div>
                    <div class="lg:col-span-2">
                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Subjek Email Undangan</label>
                        <input type="text" name="invitation_subject" value="{{ $event->invitation_subject }}" placeholder="Undangan Resmi {judul_event}" class="w-full p-2.5 border border-slate-200 rounded-xl text-xs font-semibold">
                    </div>
                    <div class="lg:col-span-3">
                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">
                            Isi Kata-Kata Undangan Email <span class="text-slate-400 normal-case font-normal">(Placeholder: {nama}, {judul_event}, {tanggal}, {waktu}, {link_meeting}, {nomor_tiket})</span>
                        </label>
                        <textarea name="invitation_body" rows="3" placeholder="Halo {nama}, Anda diundang mengikuti {judul_event}..." class="w-full p-3 border border-slate-200 rounded-xl text-xs">{{ $event->invitation_body }}</textarea>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-4 pt-3 border-t border-slate-100">
                    <div class="flex flex-wrap gap-5 text-xs font-semibold text-slate-600">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="auto_share_certificate" value="1" @checked($event->auto_share_certificate ?? true) class="rounded text-emerald-600"> Auto-Share Piagam setelah hadir
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="whatsapp_notification_enabled" value="1" @checked($event->whatsapp_notification_enabled ?? true) class="rounded text-emerald-600"> Auto-Kirim WhatsApp (Fonnte)
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="email_notification_enabled" value="1" @checked($event->email_notification_enabled ?? true) class="rounded text-emerald-600"> Auto-Kirim Email
                        </label>
                    </div>

                    <button type="submit" class="px-6 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black uppercase tracking-wider shadow-sm transition cursor-pointer">
                        Simpan Semua Pengaturan
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- TAB 3: FORM IHI & EVALUASI -->
    <div id="evt-tab-formulir" class="evt-tab-panel hidden">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Kiri: Form IHI Pendaftaran -->
            <div class="bg-white p-6 rounded-3xl shadow-sm border border-slate-200/80 space-y-5">
                <div class="border-b border-slate-100 pb-3">
                    <h3 class="text-sm font-black text-slate-900 flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                        Form IHI Pendaftaran Peserta
                    </h3>
                    <p class="text-xs text-slate-400 mt-1">Pertanyaan tambahan yang diisi peserta saat mendaftar atau membeli tiket acara.</p>
                </div>

                <form action="{{ route('superadmin.events.form.store', $event->id) }}" method="POST" class="p-4 bg-slate-50 border border-slate-200/70 rounded-2xl space-y-3">
                    @csrf
                    <div>
                        <label class="text-[10px] font-bold text-slate-500 uppercase block mb-1">Label Pertanyaan</label>
                        <input type="text" name="field_name" placeholder="Cth: Asal Instansi / NIK / Ukuran Kaos" class="w-full p-2.5 border border-slate-200 rounded-xl text-xs bg-white" required>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <div>
                            <label class="text-[10px] font-bold text-slate-500 uppercase block mb-1">Tipe Input</label>
                            <select name="field_type" class="w-full p-2.5 border border-slate-200 rounded-xl text-xs bg-white font-semibold">
                                <option value="text">Teks Singkat</option>
                                <option value="textarea">Paragraf / Teks Panjang</option>
                                <option value="number">Angka</option>
                                <option value="select">Pilihan Dropdown (Pisah Koma)</option>
                                <option value="file">Upload File (PDF/Gambar)</option>
                            </select>
                        </div>
                        <div>
                            <label class="text-[10px] font-bold text-slate-500 uppercase block mb-1">Opsi Dropdown (Jika Select)</label>
                            <input type="text" name="field_options" placeholder="Mahasiswa, Umum, Dosen" class="w-full p-2.5 border border-slate-200 rounded-xl text-xs bg-white">
                        </div>
                    </div>
                    <div class="flex justify-between items-center pt-1">
                        <label class="flex items-center text-xs text-slate-600 font-bold cursor-pointer">
                            <input type="checkbox" name="is_required" value="1" class="rounded text-emerald-600 mr-1.5" checked> Wajib Diisi
                        </label>
                        <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs px-4 py-2 rounded-xl transition cursor-pointer">
                            + Tambah Kolom
                        </button>
                    </div>
                </form>

                <div class="space-y-2">
                    <span class="block text-[10px] font-black uppercase tracking-wider text-slate-400">Daftar Kolom Aktif ({{ count($event->form_schema ?? []) }})</span>
                    @forelse($event->form_schema ?? [] as $index => $sch)
                        <div class="p-3 bg-white rounded-xl border border-slate-200/80 flex justify-between items-center">
                            <div class="text-xs font-bold text-slate-800 flex flex-wrap items-center gap-1.5">
                                <span>{{ $sch['name'] }}</span>
                                <span class="text-[9px] font-black bg-slate-100 px-1.5 py-0.5 rounded text-slate-500 uppercase">{{ $sch['type'] }}</span>
                                @if(!empty($sch['required']))
                                    <span class="text-[9px] font-bold text-rose-600 bg-rose-50 px-1.5 py-0.5 rounded">Wajib</span>
                                @endif
                            </div>
                            <form action="{{ route('superadmin.events.form.delete', [$event->id, $index]) }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-rose-500 hover:text-rose-700 font-bold text-[11px] px-2 py-1 rounded-lg hover:bg-rose-50 cursor-pointer">Hapus</button>
                            </form>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400 italic text-center py-6 bg-slate-50 rounded-xl border border-dashed">Belum ada pertanyaan Form IHI tambahan.</p>
                    @endforelse
                </div>
            </div>

            <!-- Kanan: Form Angket / Survey Kepuasan & Evaluasi -->
            @php
                $formRoutePrefix = request()->routeIs('eventadmin.*') ? 'eventadmin' : 'superadmin';
            @endphp
            <div id="survey-builder-card" class="bg-white p-6 rounded-3xl shadow-sm border border-slate-200/80 space-y-5">
                <div class="border-b border-slate-100 pb-3">
                    <h3 class="text-sm font-black text-slate-900 flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
                        Form Angket / Survey Kepuasan &amp; Evaluasi
                    </h3>
                    <p class="text-xs text-slate-400 mt-1">Pertanyaan angket kepuasan yang diisi peserta saat redeem sertifikat atau presensi mandiri. Jika kosong, sistem memakai form rating (1-5) &amp; saran standar.</p>
                </div>

                <form action="{{ route($formRoutePrefix . '.events.attendance_form.store', $event->id) }}" method="POST" class="p-4 bg-slate-50 border border-slate-200/70 rounded-2xl space-y-3">
                    @csrf
                    <div>
                        <label class="text-[10px] font-bold text-slate-500 uppercase block mb-1">Pertanyaan Angket / Survey</label>
                        <input type="text" name="field_name" placeholder="Cth: Bagaimana kepuasan Anda terhadap pemateri?" class="w-full p-2.5 border border-slate-200 rounded-xl text-xs bg-white" required>
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-slate-500 uppercase block mb-1">Tipe Input</label>
                        <select name="field_type" onchange="document.getElementById('survey-options-wrap').classList.toggle('hidden', this.value !== 'select')" class="w-full p-2.5 border border-slate-200 rounded-xl text-xs bg-white font-semibold">
                            <option value="text">Teks Singkat</option>
                            <option value="textarea">Paragraf / Kesan &amp; Saran</option>
                            <option value="select">Pilihan / Skala Kepuasan</option>
                            <option value="number">Angka / Rating</option>
                            <option value="file">Upload Bukti / File</option>
                        </select>
                    </div>
                    <div id="survey-options-wrap" class="hidden">
                        <label class="text-[10px] font-bold text-slate-500 uppercase block mb-1">Opsi Pilihan (Pisahkan dengan koma)</label>
                        <input type="text" name="field_options" placeholder="Cth: Sangat Puas, Puas, Cukup, Kurang Puas" class="w-full p-2.5 border border-slate-200 rounded-xl text-xs bg-white">
                    </div>
                    <div class="flex justify-between items-center pt-1">
                        <label class="flex items-center text-xs text-slate-600 font-bold cursor-pointer">
                            <input type="checkbox" name="is_required" value="1" class="rounded text-amber-600 mr-1.5" checked> Wajib Diisi
                        </label>
                        <button type="submit" class="bg-amber-600 hover:bg-amber-700 text-white font-extrabold text-xs px-4 py-2 rounded-xl transition cursor-pointer">
                            + Tambah Pertanyaan Survey
                        </button>
                    </div>
                </form>

                <div class="space-y-2">
                    <span class="block text-[10px] font-black uppercase tracking-wider text-slate-400">Daftar Pertanyaan Survey Aktif ({{ count($event->attendance_form_schema ?? []) }})</span>
                    @forelse($event->attendance_form_schema ?? [] as $index => $sch)
                        <div class="p-3 bg-white rounded-xl border border-slate-200/80 flex justify-between items-center">
                            <div class="text-xs font-bold text-slate-800 flex flex-wrap items-center gap-1.5">
                                <span>{{ $sch['name'] }}</span>
                                <span class="text-[9px] font-black bg-slate-100 px-1.5 py-0.5 rounded text-slate-500 uppercase">{{ $sch['type'] }}</span>
                                @if(!empty($sch['required']))
                                    <span class="text-[9px] font-bold text-rose-600 bg-rose-50 px-1.5 py-0.5 rounded">Wajib</span>
                                @endif
                            </div>
                            <form action="{{ route($formRoutePrefix . '.events.attendance_form.delete', [$event->id, $index]) }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-rose-500 hover:text-rose-700 font-bold text-[11px] px-2 py-1 rounded-lg hover:bg-rose-50 cursor-pointer">Hapus</button>
                            </form>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400 italic text-center py-6 bg-slate-50 rounded-xl border border-dashed">Belum ada pertanyaan kustom (otomatis memakai Rating 1-5 &amp; Kesan/Saran standar).</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <!-- TAB 4: ABSENSI & PIAGAM DIGITAL -->
    <div id="evt-tab-absensi" class="evt-tab-panel hidden">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Metode Absensi -->
            <div class="bg-white p-6 rounded-3xl shadow-sm border border-slate-200/80 space-y-4">
                <div class="border-b border-slate-100 pb-3">
                    <h3 class="text-sm font-black text-slate-900">1. Metode Presensi Kehadiran</h3>
                    <p class="text-xs text-slate-400 mt-1">Pilih cara peserta mencatatkan kehadiran saat acara berlangsung.</p>
                </div>

                <form action="{{ route('superadmin.events.attendance.settings', $event->id) }}" method="POST" class="space-y-3">
                    @csrf
                    <div class="space-y-2">
                        <label class="flex items-start gap-2.5 p-3 rounded-xl border border-slate-200/80 hover:bg-slate-50 cursor-pointer">
                            <input type="radio" name="attendance_method" value="scan" class="text-emerald-600 mt-0.5" {{ $event->attendance_method === 'scan' ? 'checked' : '' }} onchange="toggleFormRequirement(this.value)">
                            <div>
                                <span class="text-xs font-bold text-slate-800 block">Scan QR Tiket (Panitia)</span>
                                <span class="text-[10px] text-slate-400">Petugas scan QR E-Tiket peserta di lokasi.</span>
                            </div>
                        </label>
                        <label class="flex items-start gap-2.5 p-3 rounded-xl border border-slate-200/80 hover:bg-slate-50 cursor-pointer">
                            <input type="radio" name="attendance_method" value="token" class="text-emerald-600 mt-0.5" {{ $event->attendance_method === 'token' ? 'checked' : '' }} onchange="toggleFormRequirement(this.value)">
                            <div>
                                <span class="text-xs font-bold text-slate-800 block">Token Mandiri (Peserta)</span>
                                <span class="text-[10px] text-slate-400">Peserta input kode token acak di dashboard.</span>
                            </div>
                        </label>
                        <label class="flex items-start gap-2.5 p-3 rounded-xl border border-slate-200/80 hover:bg-slate-50 cursor-pointer">
                            <input type="radio" name="attendance_method" value="form" class="text-emerald-600 mt-0.5" {{ $event->attendance_method === 'form' ? 'checked' : '' }} onchange="toggleFormRequirement(this.value)">
                            <div>
                                <span class="text-xs font-bold text-slate-800 block">Link Absen Mandiri</span>
                                <span class="text-[10px] text-slate-400">Peserta isi absen &amp; evaluasi via tautan publik.</span>
                            </div>
                        </label>
                    </div>

                    <div id="require-ticket-container" class="p-3 bg-slate-50 rounded-xl border border-slate-200 {{ $event->attendance_method === 'form' ? '' : 'hidden' }}">
                        <label class="flex items-center text-xs text-slate-700 font-bold cursor-pointer">
                            <input type="checkbox" name="attendance_require_ticket" value="1" class="rounded text-emerald-600 mr-2" {{ $event->attendance_require_ticket ? 'checked' : '' }}>
                            Wajib Punya Tiket Terdaftar
                        </label>
                    </div>

                    <button type="submit" class="w-full py-2.5 bg-slate-900 hover:bg-black text-white font-bold text-xs rounded-xl uppercase tracking-wider cursor-pointer">
                        Simpan Metode Absensi
                    </button>
                </form>

                @if($event->attendance_method === 'form')
                    <div class="pt-3 border-t border-slate-100 space-y-2">
                        <label class="text-[10px] font-bold text-slate-400 uppercase block">Link Absensi Publik</label>
                        <div class="flex items-center gap-1.5">
                            <input type="text" readonly id="public-attendance-link" value="{{ route('public.events.attendance', $event->id) }}" class="flex-1 p-2 bg-slate-50 border border-slate-200 rounded-xl text-[10px] font-mono text-slate-600">
                            <button type="button" onclick="copyAttendanceLink()" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold cursor-pointer">Salin</button>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Token Presensi Live -->
            <div class="bg-white p-6 rounded-3xl shadow-sm border border-slate-200/80 flex flex-col justify-between space-y-4">
                <div class="border-b border-slate-100 pb-3">
                    <h3 class="text-sm font-black text-slate-900">2. Saklar &amp; Token Presensi Live</h3>
                    <p class="text-xs text-slate-400 mt-1">Nyalakan saat sesi acara dimulai agar peserta bisa absen memakai token acak.</p>
                </div>

                <div class="p-5 rounded-2xl border text-center space-y-2 {{ $event->is_attendance_open ? 'bg-emerald-50 border-emerald-200' : 'bg-slate-50 border-slate-200' }}">
                    <span class="text-[10px] font-black uppercase tracking-widest block {{ $event->is_attendance_open ? 'text-emerald-700' : 'text-slate-400' }}">Status Gerbang Absen</span>
                    @if($event->is_attendance_open)
                        <span class="text-2xl font-mono font-black text-emerald-900 tracking-widest block bg-white py-2.5 px-5 rounded-xl border border-emerald-300 w-fit mx-auto select-all">
                            {{ $event->attendance_token }}
                        </span>
                        <span class="text-[11px] text-emerald-700 font-bold block">Tampilkan token ini ke peserta!</span>
                    @else
                        <span class="text-base font-black text-slate-400 block py-3 bg-white rounded-xl border border-dashed uppercase">Sesi Tertutup</span>
                    @endif
                </div>

                <form action="{{ route('superadmin.events.attendance.toggle', $event->id) }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full py-3 text-xs font-black text-white rounded-xl uppercase tracking-wider cursor-pointer {{ $event->is_attendance_open ? 'bg-rose-600 hover:bg-rose-700' : 'bg-emerald-600 hover:bg-emerald-700' }}">
                        {{ $event->is_attendance_open ? 'Tutup Gerbang Absen' : 'Buka Gerbang & Buat Token' }}
                    </button>
                </form>
            </div>

            <!-- Piagam Digital & Redeem Pasca-Kegiatan -->
            @php
                $certRoutePrefix = request()->routeIs('eventadmin.*') ? 'eventadmin' : 'superadmin';
                $redeemMode = $event->certificate_redeem_mode ?: 'both';
            @endphp
            <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-sm space-y-4">
                <div class="border-b border-slate-100 pb-3">
                    <h3 class="text-sm font-black text-slate-900">3. Rilis Sertifikat &amp; Syarat Redeem</h3>
                    <p class="text-xs text-slate-400 mt-1">Sertifikat hanya bisa diklaim setelah kegiatan selesai &amp; gerbang sertifikat dibuka.</p>
                </div>

                <!-- Status Rilis Sertifikat -->
                <div class="p-4 rounded-2xl border text-center space-y-2 {{ $event->is_certificate_open ? 'bg-emerald-50 border-emerald-200' : 'bg-amber-50/70 border-amber-200' }}">
                    <span class="text-[10px] font-black uppercase tracking-widest block {{ $event->is_certificate_open ? 'text-emerald-700' : 'text-amber-700' }}">
                        {{ $event->is_certificate_open ? 'Kegiatan Selesai — Klaim Sertifikat Dibuka' : 'Kegiatan Berlangsung — Sertifikat Terkunci' }}
                    </span>
                    @if($event->is_certificate_open && $event->certificate_redeem_token)
                        <div class="text-[10px] font-bold text-slate-500">Token Redeem Sertifikat:</div>
                        <span class="text-lg font-mono font-black text-emerald-900 tracking-widest block bg-white py-1.5 px-4 rounded-xl border border-emerald-300 w-fit mx-auto select-all">
                            {{ $event->certificate_redeem_token }}
                        </span>
                    @endif
                    <form action="{{ route($certRoutePrefix . '.events.certificate.toggle', $event->id) }}" method="POST" class="pt-1">
                        @csrf
                        <button type="submit" class="w-full py-2.5 text-[11px] font-black text-white rounded-xl uppercase tracking-wider cursor-pointer {{ $event->is_certificate_open ? 'bg-rose-600 hover:bg-rose-700' : 'bg-emerald-600 hover:bg-emerald-700' }}">
                            {{ $event->is_certificate_open ? 'Tutup Klaim Sertifikat' : 'Tandai Selesai & Buka Sertifikat' }}
                        </button>
                    </form>
                </div>

                <!-- Link Redeem Sertifikat Publik -->
                <div class="space-y-1.5">
                    <label class="text-[10px] font-bold text-slate-400 uppercase block">Tautan Redeem Sertifikat Peserta</label>
                    <div class="flex items-center gap-1.5">
                        <input type="text" readonly id="public-redeem-link" value="{{ route('public.events.attendance', $event->id) }}" class="flex-1 p-2 bg-slate-50 border border-slate-200 rounded-xl text-[10px] font-mono text-slate-600">
                        <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('public-redeem-link').value)" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold cursor-pointer">Salin</button>
                    </div>
                </div>

                <!-- Syarat Redeem (Token / Angket Survey Kepuasan / Keduanya / Salah Satu) -->
                <form action="{{ route($certRoutePrefix . '.events.certificate.redeem_settings', $event->id) }}" method="POST" class="space-y-2.5 pt-2 border-t border-slate-100">
                    @csrf
                    <input type="hidden" name="is_certificate_open" value="{{ $event->is_certificate_open ? '1' : '0' }}">
                    <label class="text-[10px] font-bold text-slate-500 uppercase block">Syarat Redeem Sertifikat</label>
                    <select name="certificate_redeem_mode" class="w-full p-2.5 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 bg-white">
                        <option value="token" {{ $redeemMode === 'token' ? 'selected' : '' }}>Wajib Masukkan Token</option>
                        <option value="survey" {{ $redeemMode === 'survey' ? 'selected' : '' }}>Wajib Isi Angket / Survey Kepuasan</option>
                        <option value="both" {{ $redeemMode === 'both' ? 'selected' : '' }}>Wajib Keduanya (Token + Angket/Survey)</option>
                        <option value="either" {{ $redeemMode === 'either' ? 'selected' : '' }}>Salah Satu (Token ATAU Angket/Survey)</option>
                    </select>
                    <div>
                        <label class="text-[10px] font-bold text-slate-400 uppercase block mb-1">Kode Token Redeem (Opsional/Auto)</label>
                        <input type="text" name="certificate_redeem_token" value="{{ $event->certificate_redeem_token }}" placeholder="Otomatis dibuat jika kosong" class="w-full p-2 border border-slate-200 rounded-xl text-xs font-mono uppercase bg-white">
                    </div>
                    <button type="submit" class="w-full py-2 bg-slate-800 hover:bg-black text-white font-bold text-[11px] rounded-xl uppercase tracking-wider cursor-pointer">
                        Simpan Syarat Redeem
                    </button>
                    <button type="button" onclick="if (typeof switchEventTab === 'function') { switchEventTab('formulir'); } else { document.querySelector('[data-tab-btn=formulir]')?.click(); } setTimeout(() => document.getElementById('survey-builder-card')?.scrollIntoView({behavior:'smooth'}), 100);" class="w-full py-2 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 font-bold text-[11px] rounded-xl cursor-pointer">
                        Atur Pertanyaan Angket / Survey Kepuasan ({{ count($event->attendance_form_schema ?? []) }})
                    </button>
                </form>

                <!-- Upload Template / Link Eksternal -->
                <form action="{{ route('superadmin.events.certificate.upload', $event->id) }}" method="POST" enctype="multipart/form-data" class="space-y-2.5 pt-2 border-t border-slate-100">
                    @csrf
                    <div>
                        <label class="text-[10px] font-bold text-slate-500 uppercase block mb-1">Base Template PNG (Opsional)</label>
                        <input type="file" name="certificate_template" class="w-full p-2 border border-slate-200 rounded-xl text-xs bg-white" accept=".png">
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-slate-500 uppercase block mb-1">Link Drive/PDF Piagam (Opsional)</label>
                        <input type="url" name="certificate_link" value="{{ $event->certificate_link }}" placeholder="https://drive.google.com/..." class="w-full p-2.5 border border-slate-200 rounded-xl text-xs bg-white">
                    </div>
                    <button type="submit" class="w-full py-2.5 bg-slate-900 hover:bg-black text-white font-bold text-xs rounded-xl uppercase tracking-wider cursor-pointer">
                        Simpan Pengaturan Piagam
                    </button>
                </form>
            </div>
        </div>
    </div>

</div>

<script>
    function switchEventTab(tabName) {
        document.querySelectorAll('.evt-tab-panel').forEach(function (panel) {
            panel.classList.add('hidden');
        });
        document.querySelectorAll('.evt-tab-btn').forEach(function (btn) {
            btn.classList.remove('bg-emerald-600', 'text-white');
            btn.classList.add('text-slate-600', 'hover:bg-slate-100');
        });

        const targetPanel = document.getElementById('evt-tab-' + tabName);
        const targetBtn = document.querySelector('[data-tab-btn="' + tabName + '"]');
        if (targetPanel) targetPanel.classList.remove('hidden');
        if (targetBtn) {
            targetBtn.classList.add('bg-emerald-600', 'text-white');
            targetBtn.classList.remove('text-slate-600', 'hover:bg-slate-100');
        }
        try {
            sessionStorage.setItem('ihi_event_dash_tab_{{ $event->id }}', tabName);
        } catch (e) {}
    }

    document.addEventListener('DOMContentLoaded', function () {
        try {
            const saved = sessionStorage.getItem('ihi_event_dash_tab_{{ $event->id }}');
            if (saved && document.getElementById('evt-tab-' + saved)) {
                switchEventTab(saved);
            }
        } catch (e) {}
    });

    function toggleFormRequirement(method) {
        const container = document.getElementById('require-ticket-container');
        if (!container) return;
        if (method === 'form') {
            container.classList.remove('hidden');
        } else {
            container.classList.add('hidden');
        }
    }

    function copyAttendanceLink() {
        const copyText = document.getElementById('public-attendance-link');
        if (copyText) {
            navigator.clipboard.writeText(copyText.value)
                .then(function () {
                    if (window.notifySuccess) {
                        window.notifySuccess('Link absensi berhasil disalin!');
                    }
                });
        }
    }

    let batchStopped = false;
    let batchRunning = false;

    function toggleBatchInvitationPanel() {
        const panel = document.getElementById('batch-invitation-panel');
        if (panel) panel.classList.toggle('hidden');
    }

    @php
        $sendOneTemplateUrl = request()->routeIs('eventadmin.*')
            ? route('eventadmin.events.invitations.send_one', [$event->id, '__REG_ID__'])
            : route('superadmin.events.invitations.send_one', [$event->id, '__REG_ID__']);
    @endphp
    function sendInvitationRequest(regId) {
        const templateUrl = @json($sendOneTemplateUrl);
        const url = templateUrl.replace('__REG_ID__', regId);
        return fetch(url, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': @json(csrf_token()),
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
        }).then(function (res) {
            return res.json();
        });
    }

    function markRowInvitationSent(regId, timestampText) {
        const badge = document.getElementById('inv-badge-' + regId);
        const btn = document.getElementById('inv-btn-' + regId);
        if (badge) {
            badge.className = 'inline-block px-2 py-0.5 rounded-full bg-sky-50 text-sky-700 border border-sky-200 text-[10px] font-bold';
            badge.textContent = 'Undangan Terkirim (' + (timestampText || 'Baru saja') + ')';
        }
        if (btn) {
            btn.dataset.sent = '1';
            btn.className = 'inv-manual-btn px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[10px] font-extrabold transition cursor-pointer';
            btn.textContent = 'Kirim Ulang Undangan';
        }
    }

    function sendSingleInvitation(regId) {
        const btn = document.getElementById('inv-btn-' + regId);
        if (!btn) return;
        const origText = btn.textContent;
        btn.disabled = true;
        btn.textContent = 'Mengirim...';

        sendInvitationRequest(regId)
            .then(function (data) {
                if (data && data.success) {
                    markRowInvitationSent(regId, data.invitation_sent_at);
                    if (window.notifySuccess) window.notifySuccess('Undangan email berhasil dikirim.');
                } else {
                    if (window.notifyError) window.notifyError((data && data.message) || 'Gagal mengirim undangan.');
                    btn.textContent = origText;
                }
            })
            .catch(function () {
                if (window.notifyError) window.notifyError('Gagal menghubungi server saat mengirim undangan.');
                btn.textContent = origText;
            })
            .finally(function () {
                btn.disabled = false;
            });
    }

    function waitWithCountdown(seconds, labelPrefix) {
        return new Promise(function (resolve) {
            let remaining = seconds;
            const statusText = document.getElementById('batch-status-text');
            if (statusText) statusText.textContent = labelPrefix + ' (' + remaining + ' detik lagi)...';

            const timer = setInterval(function () {
                if (batchStopped) {
                    clearInterval(timer);
                    resolve(false);
                    return;
                }
                remaining--;
                if (remaining <= 0) {
                    clearInterval(timer);
                    resolve(true);
                    return;
                }
                if (statusText) statusText.textContent = labelPrefix + ' (' + remaining + ' detik lagi)...';
            }, 1000);
        });
    }

    async function startBatchInvitation() {
        if (batchRunning) return;

        const allButtons = Array.from(document.querySelectorAll('.inv-manual-btn'));
        const unsentQueue = allButtons.filter(function (b) { return b.dataset.sent !== '1'; });
        const sizeVal = document.getElementById('batch-size-select').value;
        const queue = sizeVal === 'all' ? unsentQueue : unsentQueue.slice(0, parseInt(sizeVal, 10));

        if (queue.length === 0) {
            if (window.notifySuccess) window.notifySuccess('Semua peserta di daftar ini sudah dikirimi undangan!');
            return;
        }

        batchRunning = true;
        batchStopped = false;
        document.getElementById('batch-progress-box').classList.remove('hidden');
        document.getElementById('btn-start-batch').classList.add('hidden');
        document.getElementById('btn-stop-batch').classList.remove('hidden');

        const statusText = document.getElementById('batch-status-text');
        const counterText = document.getElementById('batch-counter-text');
        const progressBar = document.getElementById('batch-progress-bar');

        let sentInBatch = 0;
        for (let i = 0; i < queue.length; i++) {
            if (batchStopped) break;

            const btn = queue[i];
            const regId = btn.dataset.regId;
            const regName = btn.dataset.regName || 'Peserta';

            // Jeda acak wajib 8-15 detik sebelum mengirim setiap akun
            const randomDelay = Math.floor(Math.random() * (15 - 8 + 1)) + 8;
            const okToContinue = await waitWithCountdown(randomDelay, 'Menunggu jeda acak aman sebelum mengirim ke ' + regName);
            if (!okToContinue || batchStopped) break;

            if (statusText) statusText.textContent = 'Mengirim undangan email ke ' + regName + '...';
            try {
                const res = await sendInvitationRequest(regId);
                if (res && res.success) {
                    markRowInvitationSent(regId, res.invitation_sent_at);
                }
            } catch (e) {}

            sentInBatch++;
            if (counterText) counterText.textContent = sentInBatch + ' / ' + queue.length;
            if (progressBar) progressBar.style.width = Math.round((sentInBatch / queue.length) * 100) + '%';

            // Setiap 10 akun terkirim, istirahat 30 detik sebelum lanjut batch berikutnya
            if (sentInBatch % 10 === 0 && i < queue.length - 1 && !batchStopped) {
                const resumed = await waitWithCountdown(30, 'Istirahat 30 detik setelah 10 akun terkirim');
                if (!resumed || batchStopped) break;
            }
        }

        batchRunning = false;
        document.getElementById('btn-start-batch').classList.remove('hidden');
        document.getElementById('btn-stop-batch').classList.add('hidden');
        if (statusText) {
            statusText.textContent = batchStopped
                ? 'Pengiriman batch dihentikan (' + sentInBatch + ' terkirim).'
                : 'Selesai! ' + sentInBatch + ' undangan berhasil dikirim.';
        }
        if (!batchStopped && window.notifySuccess) {
            window.notifySuccess('Batch selesai! ' + sentInBatch + ' undangan email telah dikirim.');
        }
    }

    function stopBatchInvitation() {
        batchStopped = true;
    }
</script>
@endsection
