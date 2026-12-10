<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Piagam Digital - {{ $registration->event->title }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif
</head>
<body class="bg-gradient-to-br from-slate-900 via-emerald-950 to-slate-900 min-h-screen text-slate-800 font-['Plus_Jakarta_Sans'] antialiased py-10 px-4 sm:px-6 lg:px-8">
    @php
        $attendeeName = $registration->user ? $registration->user->name : ($registration->guest_name ?? 'Peserta');
        $shareUrl = route('public.events.certificate', $registration->certificate_token);
        $waShareText = urlencode("Saya baru saja menyelesaikan kegiatan *{$registration->event->title}* dari Institut Hijau Indonesia! Lihat piagam resmi saya di: {$shareUrl}");
    @endphp

    <div class="max-w-2xl mx-auto space-y-6">
        <div class="flex items-center justify-between text-emerald-200">
            <a href="/" class="text-xs font-extrabold uppercase tracking-wider hover:text-white">&larr; Beranda Portal</a>
            <span class="px-3 py-1 rounded-full bg-emerald-500/20 border border-emerald-400/30 text-[10px] font-black uppercase tracking-widest">Piagam Terverifikasi</span>
        </div>

        <div class="bg-white rounded-[2.25rem] border-4 border-emerald-500/20 shadow-2xl overflow-hidden">
            <div class="bg-gradient-to-r from-emerald-700 via-teal-700 to-emerald-800 p-8 text-center text-white space-y-3">
                <img src="{{ asset('images/icons/success.webp') }}" alt="Piagam Terbit" width="72" height="72" decoding="async" class="w-18 h-18 mx-auto object-contain ihi-icon-interactive">
                <span class="inline-block px-3 py-1 rounded-full bg-white/15 text-[10px] font-black uppercase tracking-widest">Institut Hijau Indonesia</span>
                <h1 class="text-2xl sm:text-3xl font-black tracking-tight">Sertifikat &amp; Piagam Penghargaan</h1>
                <p class="text-xs text-emerald-100/80">Diberikan dengan bangga atas partisipasi aktif dalam kegiatan resmi</p>
            </div>

            <div class="p-8 sm:p-10 text-center space-y-6">
                <div class="space-y-1">
                    <span class="text-[10px] font-black uppercase tracking-widest text-slate-400">Diberikan Kepada</span>
                    <div class="text-2xl sm:text-3xl font-black text-slate-900">{{ $attendeeName }}</div>
                </div>

                <div class="p-5 rounded-2xl bg-slate-50 border border-slate-100 space-y-2">
                    <div class="text-base sm:text-lg font-extrabold text-emerald-800">{{ $registration->event->title }}</div>
                    <div class="text-xs text-slate-500 font-semibold">
                        {{ date('d M Y', strtotime($registration->event->event_date)) }} &bull; {{ $registration->event->location }}
                    </div>
                    <div class="pt-2 text-[11px] font-mono text-slate-500">
                        Kode Verifikasi: <strong class="text-emerald-700">{{ $registration->certificate_token }}</strong>
                    </div>
                </div>

                @if($registration->event->certificate_link)
                    <a href="{{ $registration->event->certificate_link }}" target="_blank" class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black uppercase tracking-wider shadow-md transition">
                        Unduh Dokumen Piagam Lengkap &rarr;
                    </a>
                @endif

                <div class="pt-4 border-t border-slate-100 space-y-3">
                    <div class="text-[10px] font-black uppercase tracking-widest text-slate-400">Bagikan Piagam Anda</div>
                    <div class="flex flex-wrap items-center justify-center gap-2.5">
                        <a href="https://wa.me/?text={{ $waShareText }}" target="_blank" class="px-4 py-2.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-bold transition">
                            Bagikan ke WhatsApp
                        </a>
                        <a href="https://www.linkedin.com/sharing/share-offsite/?url={{ urlencode($shareUrl) }}" target="_blank" class="px-4 py-2.5 rounded-xl bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-200 text-xs font-bold transition">
                            Bagikan ke LinkedIn
                        </a>
                        <button type="button" onclick="navigator.clipboard.writeText(@json($shareUrl)); window.notifySuccess && window.notifySuccess('Tautan piagam berhasil disalin ke clipboard!');" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition cursor-pointer">
                            Salin Tautan
                        </button>
                        <button type="button" onclick="window.print()" class="px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition cursor-pointer">
                            Cetak / Simpan PDF
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <x-system-notifications />
</body>
</html>
