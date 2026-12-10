@extends('pesertabiasa.layouts.app')

@section('title', 'Ruang Event - ' . $event->title)

@section('content')
<div class="py-6 max-w-6xl mx-auto space-y-6 px-4 sm:px-6">

    <!-- Header Acara -->
    <div class="bg-gradient-to-r from-slate-900 via-emerald-950 to-slate-900 text-white p-6 sm:p-8 rounded-3xl shadow-sm flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4">
        <div class="space-y-2">
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-[10px] font-black tracking-widest uppercase bg-emerald-500/20 text-emerald-300 px-3 py-1 rounded-full border border-emerald-500/30">
                    {{ strtoupper($event->event_category ?? 'EVENT') }} &bull; {{ strtoupper($event->event_mode ?? 'OFFLINE') }}
                </span>
                @if($myRegistration->ticket_number)
                    <span class="text-[10px] font-mono font-bold bg-white/10 text-white px-3 py-1 rounded-full">
                        Tiket: {{ $myRegistration->ticket_number }}
                    </span>
                @endif
            </div>
            <h1 class="text-2xl font-black tracking-tight">{{ $event->title }}</h1>
            <p class="text-xs text-slate-300">
                Jadwal: {{ date('d M Y', strtotime($event->event_date)) }} pukul {{ $event->event_time }} WIB &bull; Lokasi: {{ $event->location }}
            </p>
        </div>

        <div class="flex flex-wrap gap-2 shrink-0">
            @if(!empty($event->online_meeting_link) && in_array($myRegistration->payment_status, ['free', 'paid'], true))
                <a href="{{ $event->online_meeting_link }}" target="_blank" class="px-4 py-2.5 bg-emerald-500 hover:bg-emerald-600 text-white font-extrabold text-xs rounded-xl transition">
                    Masuk Meeting Online &rarr;
                </a>
            @endif
            <a href="{{ route('events.catalog') }}" class="px-4 py-2.5 bg-slate-700 hover:bg-slate-600 text-white font-bold text-xs rounded-xl border border-slate-600 transition">
                &larr; Kembali ke Katalog
            </a>
        </div>
    </div>

    @if(in_array($myRegistration->payment_status, ['pending', 'waiting_approval'], true))
        <div class="p-6 bg-amber-50 border border-amber-200 rounded-3xl flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div class="space-y-1">
                <h2 class="text-sm font-black text-amber-900">
                    {{ $myRegistration->payment_status === 'waiting_approval' ? 'Bukti Pembayaran Menunggu ACC Admin' : 'Pembayaran Tiket Belum Diselesaikan' }}
                </h2>
                <p class="text-xs text-amber-800/80">
                    E-Tiket QR, Link Meeting Online, dan Presensi akan aktif otomatis setelah pembayaran disetujui (ACC) oleh panitia.
                </p>
            </div>
            <a href="{{ route('public.events.checkout', $myRegistration->ticket_number) }}" class="px-5 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-black uppercase tracking-wider shrink-0">
                {{ $myRegistration->payment_status === 'waiting_approval' ? 'Lihat Status Verifikasi' : 'Bayar & Unggah Bukti' }} &rarr;
            </a>
        </div>
    @endif

    <!-- Layout Utama Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- KOLOM KIRI: E-TIKET QR, PRESENSI & PIAGAM -->
        <div class="lg:col-span-1 space-y-6">

            <!-- Kartu E-Tiket & QR Code -->
            @if(!empty($myRegistration->ticket_number) && in_array($myRegistration->payment_status, ['free', 'paid'], true))
                <div class="bg-white p-5 rounded-3xl border border-slate-200/80 shadow-2xs space-y-4 text-center">
                    <div class="border-b border-slate-100 pb-2 text-left">
                        <h3 class="text-sm font-black text-slate-900">E-Tiket &amp; QR Check-In</h3>
                        <p class="text-[11px] text-slate-400">Tunjukkan QR ini ke petugas saat hadir atau simpan nomor tiket Anda.</p>
                    </div>
                    @if(!empty($qrCodeUri))
                        <img src="{{ $qrCodeUri }}" alt="QR Code Tiket" class="w-40 h-40 mx-auto border border-slate-200 p-2 rounded-2xl bg-white">
                    @endif
                    <div class="font-mono font-black text-emerald-700 text-sm">{{ $myRegistration->ticket_number }}</div>
                    <a href="{{ route('public.events.ticket', $myRegistration->ticket_number) }}" target="_blank" class="block w-full py-2.5 bg-slate-900 hover:bg-black text-white font-bold rounded-xl text-xs uppercase tracking-wider transition">
                        Buka Halaman E-Tiket &rarr;
                    </a>
                </div>
            @endif

            <!-- Blok Presensi Kehadiran -->
            <div class="bg-white p-5 rounded-3xl border border-slate-200/80 space-y-4 shadow-2xs">
                <div>
                    <h3 class="text-sm font-black text-slate-900 border-b border-slate-100 pb-2">Presensi Kehadiran</h3>
                    <p class="text-xs text-slate-400 mt-2 leading-relaxed">Catat kehadiran Anda dengan memasukkan kode token dari panitia atau melalui tautan absensi.</p>
                </div>

                @if($myRegistration->attended_at)
                    <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-900 rounded-2xl text-center space-y-1">
                        <span class="block text-xs font-black uppercase tracking-wider text-emerald-800">Kehadiran Terverifikasi</span>
                        <span class="block text-[11px] text-emerald-700 font-mono">Tercatat pukul {{ date('H:i', strtotime($myRegistration->attended_at)) }} WIB</span>
                    </div>
                @elseif(in_array($myRegistration->payment_status, ['pending', 'waiting_approval'], true))
                    <div class="p-4 bg-slate-50 border rounded-xl text-center text-xs text-slate-400">
                        Presensi dibuka setelah status tiket lunas / di-ACC.
                    </div>
                @else
                    @if($event->is_attendance_open)
                        <form action="{{ route('events.attendance.verify', $event->id) }}" method="POST" class="space-y-3 bg-amber-50/50 p-4 rounded-2xl border border-amber-200">
                            @csrf
                            <label class="block text-[10px] font-black uppercase tracking-wide text-amber-900">Sesi Absensi Sedang Dibuka</label>
                            <input type="text" name="token_input" placeholder="Ketik Kode Token (Cth: EVT-X21)" class="w-full p-2.5 border border-amber-300 rounded-xl text-xs uppercase font-mono font-bold text-center bg-white" required>
                            <button type="submit" class="w-full py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs uppercase tracking-wider rounded-xl transition cursor-pointer">
                                Kunci Kehadiran Sekarang
                            </button>
                        </form>
                    @elseif($event->attendance_method === 'form')
                        <a href="{{ route('public.events.attendance', $event->id) }}" class="block w-full py-2.5 text-center bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs uppercase tracking-wider rounded-xl transition">
                            Isi Form Absensi Mandiri &rarr;
                        </a>
                    @else
                        <div class="p-4 bg-slate-50 border rounded-2xl text-center text-xs text-slate-500 space-y-1">
                            <span class="block">Sesi token absensi belum dibuka oleh panitia.</span>
                            @if(!empty($event->online_meeting_link))
                                <a href="{{ $event->online_meeting_link }}" target="_blank" class="font-bold text-emerald-700 underline block mt-1">Buka Link Meeting Online &rarr;</a>
                            @endif
                        </div>
                    @endif
                @endif
            </div>

            <!-- Blok Piagam Digital -->
            <div class="bg-white p-5 rounded-3xl border border-slate-200/80 shadow-2xs space-y-4">
                <h3 class="text-sm font-black text-slate-900 border-b border-slate-100 pb-2">Piagam Digital</h3>

                @if($myRegistration->attended_at)
                    @if($myRegistration->certificate_token)
                        <div class="p-4 bg-emerald-50/70 border border-emerald-200 rounded-2xl space-y-3 text-center">
                            <h5 class="text-xs font-black text-emerald-950 uppercase tracking-wider">Piagam Digital Anda Siap</h5>
                            <p class="text-[11px] text-slate-600 leading-relaxed">Kehadiran Anda telah terverifikasi. Anda dapat melihat, mengunduh, dan membagikan piagam resmi Anda.</p>
                            <a href="{{ route('public.events.certificate', $myRegistration->certificate_token) }}" target="_blank" class="block w-full py-2.5 bg-gradient-to-r from-emerald-600 to-teal-600 text-white font-extrabold rounded-xl text-xs uppercase tracking-wider hover:from-emerald-700 transition">
                                Lihat &amp; Bagikan Piagam &rarr;
                            </a>
                        </div>
                    @elseif($event->certificate_template_path)
                        <a href="{{ route('events.certificate.print', $event->id) }}" target="_blank" class="block w-full py-2.5 bg-emerald-600 text-white font-extrabold rounded-xl text-xs uppercase tracking-wider text-center">
                            Unduh Piagam Resmi &rarr;
                        </a>
                    @else
                        <div class="p-4 bg-amber-50/50 border border-amber-200 rounded-xl text-xs text-amber-800">
                            Kehadiran sudah tercatat. Piagam digital sedang disiapkan panitia.
                        </div>
                    @endif
                @else
                    <div class="p-4 text-slate-400 text-xs bg-slate-50 border border-dashed rounded-2xl text-center">
                        Piagam digital akan terbit otomatis setelah kehadiran Anda tercatat.
                    </div>
                @endif
            </div>

        </div>

        <!-- KOLOM KANAN: DETAIL ACARA & RESUME JAWABAN -->
        <div class="lg:col-span-2 space-y-6">

            <!-- Deskripsi Info Acara -->
            <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-2xs space-y-3">
                <h3 class="text-sm font-black text-slate-900 border-b border-slate-100 pb-2">Deskripsi &amp; Detail Kegiatan</h3>
                <div class="text-xs sm:text-sm text-slate-600 leading-relaxed pt-1">{!! $event->description ?? 'Tidak ada ringkasan deskripsi detail.' !!}</div>
            </div>

            <!-- Resume Jawaban Registrasi -->
            <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-2xs space-y-4">
                <h3 class="text-sm font-black text-slate-900 border-b border-slate-100 pb-2">Ringkasan Data Pendaftaran Anda</h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @forelse($myRegistration->form_values ?? [] as $val)
                        <div class="p-3.5 bg-slate-50 border border-slate-100 rounded-2xl text-xs">
                            <span class="text-slate-400 font-extrabold block text-[9px] uppercase tracking-wide mb-1">{{ $val['label'] ?? 'Isian' }}</span>
                            @if(($val['type'] ?? 'text') === 'file')
                                @if(!empty($val['value']))
                                    <a href="{{ asset('storage/' . $val['value']) }}" target="_blank" class="text-emerald-700 font-bold underline hover:text-emerald-900">Unduh Lampiran Berkas &rarr;</a>
                                @else
                                    <span class="text-slate-400 italic">Tidak ada berkas</span>
                                @endif
                            @else
                                <span class="text-slate-900 font-bold text-sm">{{ $val['value'] ?? '—' }}</span>
                            @endif
                        </div>
                    @empty
                        <p class="text-xs text-slate-400 italic col-span-2 py-2">Anda terdaftar langsung menggunakan data profil akun Anda.</p>
                    @endforelse
                </div>
            </div>

        </div>

    </div>

</div>
@endsection
