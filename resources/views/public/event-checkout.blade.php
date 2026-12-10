<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout Tiket - {{ $registration->event->title }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif
</head>
<body class="bg-gradient-to-br from-slate-50 via-emerald-50/40 to-slate-100 min-h-screen text-slate-800 font-['Plus_Jakarta_Sans'] antialiased py-10 px-4 sm:px-6 lg:px-8">
    <div class="max-w-xl mx-auto space-y-6">
        <div class="flex items-center justify-between">
            <a href="{{ route('public.events.show', $registration->event->id) }}" class="text-xs font-extrabold uppercase tracking-wider text-slate-600 hover:text-emerald-700">&larr; Kembali ke Event</a>
            <span class="px-3 py-1 rounded-full bg-amber-50 border border-amber-200 text-amber-700 text-[10px] font-black uppercase tracking-widest">Menunggu Pembayaran</span>
        </div>

        <div class="bg-white rounded-[2rem] border border-slate-200/80 shadow-xl overflow-hidden">
            <div class="bg-gradient-to-r from-emerald-700 to-teal-700 p-6 text-white flex items-center justify-between gap-4">
                <div>
                    <span class="text-[10px] font-black uppercase tracking-widest text-emerald-200">Checkout Tiket Publik</span>
                    <h1 class="text-lg sm:text-xl font-black mt-1">{{ $registration->event->title }}</h1>
                </div>
                <img src="{{ asset('images/icons/task.webp') }}" alt="Checkout Tiket" width="56" height="56" decoding="async" class="w-14 h-14 object-contain shrink-0 ihi-icon-interactive">
            </div>

            <div class="p-6 sm:p-8 space-y-6">
                <div class="grid grid-cols-2 gap-4 bg-slate-50 p-4 rounded-2xl border border-slate-100 text-xs">
                    <div>
                        <span class="block text-[9px] font-black uppercase text-slate-400">Kode Pemesanan</span>
                        <span class="font-mono font-extrabold text-emerald-700 text-sm">{{ $registration->ticket_number }}</span>
                    </div>
                    <div>
                        <span class="block text-[9px] font-black uppercase text-slate-400">Total Tagihan</span>
                        <span class="font-black text-slate-900 text-base">Rp {{ number_format($registration->total_amount, 0, ',', '.') }}</span>
                    </div>
                    <div>
                        <span class="block text-[9px] font-black uppercase text-slate-400">Peserta</span>
                        <span class="font-bold text-slate-800">{{ $registration->user ? $registration->user->name : $registration->guest_name }}</span>
                    </div>
                    <div>
                        <span class="block text-[9px] font-black uppercase text-slate-400">Kategori Tiket</span>
                        <span class="font-bold text-slate-800">{{ $registration->ticket_tier ?: 'Reguler' }}</span>
                    </div>
                </div>

                @if($registration->event->payment_instructions)
                    <div class="p-4 rounded-2xl bg-emerald-50/70 border border-emerald-200 text-xs text-emerald-900 space-y-1">
                        <div class="font-black uppercase tracking-wider text-[10px] text-emerald-700">Instruksi Pembayaran</div>
                        <p class="whitespace-pre-line leading-relaxed font-medium">{{ $registration->event->payment_instructions }}</p>
                    </div>
                @endif

                <form action="{{ route('public.events.checkout.confirm', $registration->ticket_number) }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-[10px] font-black uppercase tracking-wider text-slate-500 mb-1.5">Metode Pembayaran</label>
                        <select name="payment_method" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-xs font-semibold text-slate-700 focus:border-emerald-500 focus:ring-emerald-500">
                            <option value="qris">QRIS Instan (Otomatis)</option>
                            <option value="va_bca">Virtual Account BCA</option>
                            <option value="va_mandiri">Virtual Account Mandiri</option>
                            <option value="ewallet">E-Wallet (GoPay / OVO / DANA)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[10px] font-black uppercase tracking-wider text-slate-500 mb-1.5">Referensi / Catatan Pembayaran (Opsional)</label>
                        <input type="text" name="payment_reference" placeholder="Contoh: TRX-99812 atau nama pengirim" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-xs font-semibold text-slate-700 focus:border-emerald-500 focus:ring-emerald-500">
                    </div>

                    <button type="submit" class="w-full py-3.5 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white text-xs font-black uppercase tracking-wider shadow-lg transition cursor-pointer">
                        Konfirmasi Pembayaran &amp; Terbitkan E-Tiket &rarr;
                    </button>
                </form>

                <p class="text-[11px] text-center text-slate-400">Setelah pembayaran terkonfirmasi, E-Tiket &amp; QR Code akan otomatis dikirim ke Email dan WhatsApp Anda.</p>
            </div>
        </div>
    </div>

    <x-system-notifications />
</body>
</html>
