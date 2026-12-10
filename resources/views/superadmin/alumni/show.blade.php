@extends('superadmin.layouts.app')
@section('title', 'Detail & Piagam Alumni — Super Admin')

@section('content')
<div class="py-6 max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <a href="{{ route('superadmin.alumni.index') }}" class="text-xs font-bold text-emerald-700 hover:underline">&larr; Kembali ke Manajemen Alumni</a>
            <h1 class="text-2xl font-extrabold text-slate-900 mt-1">{{ $user->name }}</h1>
            <p class="text-xs text-slate-500">{{ $user->email }} &bull; User ID #{{ $user->id }}</p>
        </div>
        <span class="px-3 py-1.5 rounded-full bg-emerald-100 text-emerald-800 text-xs font-extrabold uppercase tracking-wider w-fit">
            Alumni Terverifikasi
        </span>
    </div>

    {{-- Nomor Induk Program (NIP) --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
        <div>
            <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider">Semua Nomor Induk Program (NIP)</h2>
            <p class="text-xs text-slate-500 mt-0.5">Daftar seluruh Nomor Induk Program yang dimiliki peserta dari setiap program yang diikuti.</p>
        </div>

        @if($registrations->isEmpty())
            <p class="text-xs text-slate-400">Belum ada catatan pendaftaran program.</p>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach($registrations as $reg)
                    <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/70">
                        <div class="text-xs font-bold text-slate-900">{{ $reg->program?->name ?? 'Program #' . $reg->program_id }}</div>
                        <div class="mt-2 font-mono text-sm font-extrabold text-emerald-800">
                            {{ $reg->final_id_number ?: 'Belum terbit NIP' }}
                        </div>
                        <div class="mt-1 flex items-center justify-between text-[11px] text-slate-500">
                            <span>Status: <strong class="uppercase">{{ $reg->status }}</strong></span>
                            @if($reg->batch) <span>Batch {{ $reg->batch }}</span> @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Piagam Resmi --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
        <div>
            <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider">Piagam Resmi &amp; Sertifikat Kelulusan</h2>
            <p class="text-xs text-slate-500 mt-0.5">Seluruh piagam resmi yang diterbitkan untuk alumni ini.</p>
        </div>

        @if($piagamCertificates->isEmpty() && $alumniCertificates->isEmpty())
            <p class="text-xs text-slate-400">Belum ada piagam resmi yang tercatat.</p>
        @else
            <div class="space-y-3">
                @foreach($piagamCertificates as $piagam)
                    <div class="p-4 rounded-xl border border-emerald-200 bg-emerald-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded-full bg-emerald-700 text-white text-[10px] font-bold uppercase">Piagam Resmi</span>
                                <span class="text-xs font-extrabold text-slate-900">{{ $piagam->program?->name ?? 'Program IHI' }}</span>
                            </div>
                            <div class="mt-1.5 text-xs text-slate-600 space-x-3">
                                <span>No. Piagam: <strong class="font-mono text-slate-900">{{ $piagam->certificate_number ?? '-' }}</strong></span>
                                @if($piagam->registration?->final_id_number)
                                    <span>NIP: <strong class="font-mono text-emerald-800">{{ $piagam->registration->final_id_number }}</strong></span>
                                @endif
                                @if($piagam->predicate)
                                    <span>Predikat: <strong>{{ $piagam->predicate }}</strong></span>
                                @endif
                            </div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            @if($piagam->qr_token)
                                <a href="{{ route('public.piagam.verify', $piagam->qr_token) }}" target="_blank"
                                   class="px-3 py-1.5 rounded-lg bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-bold">
                                    Lihat / Verifikasi Piagam &rarr;
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach

                @foreach($alumniCertificates as $cert)
                    <div class="p-4 rounded-xl border border-slate-200 bg-slate-50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded-full bg-slate-800 text-white text-[10px] font-bold uppercase">Sertifikat Alumni</span>
                                <span class="text-xs font-extrabold text-slate-900">{{ $cert->alumniProgram?->program?->name ?? $cert->alumniProgram?->name ?? 'Program IHI' }}</span>
                            </div>
                            <div class="mt-1 text-xs text-slate-600">
                                No: <strong class="font-mono">{{ $cert->certificate_number }}</strong>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <a href="{{ route('public.alumni.verify', $cert->uuid) }}" target="_blank"
                               class="px-3 py-1.5 rounded-lg bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-bold">
                                Verifikasi
                            </a>
                            <a href="{{ route('public.alumni.certificate.download', $cert->uuid) }}" target="_blank"
                               class="px-3 py-1.5 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold">
                                Unduh PDF
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Riwayat Pengajuan Verifikasi Mandiri --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
        <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider">Riwayat Pengajuan Verifikasi Mandiri</h2>
        @if($verificationRequests->isEmpty())
            <p class="text-xs text-slate-400">Tidak ada pengajuan verifikasi mandiri.</p>
        @else
            <div class="divide-y divide-slate-100">
                @foreach($verificationRequests as $vr)
                    <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                        <div>
                            <span class="font-bold text-slate-900">{{ $vr->alumniProgram?->name ?? $vr->legacy_program_name ?? 'Program IHI' }}</span>
                            @if($vr->legacy_year) <span class="text-slate-500">({{ $vr->legacy_year }})</span> @endif
                            <span class="ml-2 px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $vr->status === 'approved' ? 'bg-emerald-100 text-emerald-800' : ($vr->status === 'pending' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800') }}">
                                {{ $vr->status }}
                            </span>
                            @if($vr->notes)
                                <p class="text-slate-600 mt-1">Catatan Peserta: {{ $vr->notes }}</p>
                            @endif
                            @if($vr->admin_notes)
                                <p class="text-slate-500 mt-0.5">Catatan Admin: {{ $vr->admin_notes }}</p>
                            @endif
                        </div>
                        @if($vr->certificate_scan_path)
                            <a href="{{ \Illuminate\Support\Facades\Storage::url($vr->certificate_scan_path) }}" target="_blank"
                               class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold shrink-0">
                                Lihat Bukti Dokumen &rarr;
                            </a>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>

</div>
@endsection
