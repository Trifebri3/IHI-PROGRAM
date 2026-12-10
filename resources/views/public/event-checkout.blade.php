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
            <a href="{{ route('public.events.show', $registration->event->slug ?: $registration->event->id) }}" class="text-xs font-extrabold uppercase tracking-wider text-slate-600 hover:text-emerald-700">&larr; Kembali ke Event</a>
            @if($registration->payment_status === 'waiting_approval')
                <span class="px-3 py-1 rounded-full bg-indigo-50 border border-indigo-200 text-indigo-700 text-[10px] font-black uppercase tracking-widest">Menunggu ACC Admin</span>
            @else
                <span class="px-3 py-1 rounded-full bg-amber-50 border border-amber-200 text-amber-700 text-[10px] font-black uppercase tracking-widest">Menunggu Pembayaran</span>
            @endif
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

                <!-- Informasi Rekening Tujuan -->
                <div class="p-5 rounded-2xl bg-emerald-50/70 border border-emerald-200 space-y-3 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="font-black uppercase tracking-wider text-[10px] text-emerald-800">Informasi Rekening Pembayaran</span>
                        <span class="px-2 py-0.5 rounded bg-white text-emerald-700 font-bold text-[10px] border border-emerald-200">Transfer / QRIS</span>
                    </div>

                    @if($registration->event->bank_name || $registration->event->bank_account_number)
                        <div class="bg-white rounded-xl p-3.5 border border-emerald-100 space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-slate-500 font-semibold">Bank / E-Wallet</span>
                                <span class="font-black text-slate-900">{{ $registration->event->bank_name ?: '-' }}</span>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-slate-500 font-semibold">Nomor Rekening</span>
                                <div class="flex items-center gap-2">
                                    <span class="font-mono font-black text-emerald-700 text-sm">{{ $registration->event->bank_account_number ?: '-' }}</span>
                                    @if($registration->event->bank_account_number)
                                        <button type="button" onclick="navigator.clipboard.writeText(@json($registration->event->bank_account_number)); window.notifySuccess && window.notifySuccess('Nomor rekening berhasil disalin!');" class="px-2 py-0.5 rounded bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-bold text-[10px] border border-emerald-200 cursor-pointer">
                                            Salin
                                        </button>
                                    @endif
                                </div>
                            </div>
                            @if($registration->event->bank_account_name)
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-slate-500 font-semibold">Atas Nama</span>
                                    <span class="font-bold text-slate-800">{{ $registration->event->bank_account_name }}</span>
                                </div>
                            @endif
                        </div>
                    @endif

                    @if($registration->event->payment_instructions)
                        <p class="whitespace-pre-line leading-relaxed font-medium text-emerald-900">{{ $registration->event->payment_instructions }}</p>
                    @elseif(!$registration->event->bank_name && !$registration->event->bank_account_number)
                        <p class="leading-relaxed font-medium text-emerald-900">Silakan lakukan transfer sesuai nominal tagihan ke rekening resmi panitia, lalu unggah bukti transfer pada form di bawah ini untuk diverifikasi admin.</p>
                    @endif
                </div>

                @if($registration->payment_rejection_note)
                    <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
                        <div class="font-black uppercase tracking-wider text-[10px]">Bukti Sebelumnya Ditolak</div>
                        <p class="font-semibold">{{ $registration->payment_rejection_note }}</p>
                    </div>
                @endif

                @if($registration->payment_status === 'waiting_approval')
                    <div class="p-6 rounded-2xl bg-indigo-50/70 border border-indigo-200 text-center space-y-4">
                        <img src="{{ asset('images/icons/announcement.webp') }}" alt="Menunggu ACC" width="64" height="64" decoding="async" class="w-16 h-16 mx-auto object-contain ihi-icon-interactive">
                        <div class="space-y-1">
                            <h2 class="text-base font-black text-indigo-950">Bukti Pembayaran Sedang Diverifikasi (Menunggu ACC)</h2>
                            <p class="text-xs text-indigo-800/80 leading-relaxed">
                                Diunggah pada {{ $registration->payment_submitted_at ? $registration->payment_submitted_at->format('d M Y H:i') : '-' }} WIB.
                                Begitu Admin menyetujui pembayaran Anda, <strong>E-Tiket &amp; QR Code resmi akan langsung dikirim otomatis ke Email dan WhatsApp Anda</strong>.
                            </p>
                        </div>
                        @if($registration->payment_proof_path)
                            <div class="pt-2">
                                <a href="{{ asset('storage/' . $registration->payment_proof_path) }}" target="_blank" class="inline-block px-4 py-2 rounded-xl bg-white border border-indigo-200 text-indigo-700 text-xs font-extrabold hover:bg-indigo-100 transition">
                                    Lihat Bukti Transfer yang Diunggah &rarr;
                                </a>
                            </div>
                        @endif
                    </div>
                @else
                    <form action="{{ route('public.events.checkout.confirm', $registration->ticket_number) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-[10px] font-black uppercase tracking-wider text-slate-500 mb-1.5">Metode Pembayaran</label>
                            <select name="payment_method" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-xs font-semibold text-slate-700 focus:border-emerald-500 focus:ring-emerald-500">
                                <option value="transfer_bank">Transfer Bank (Rekening Tertera)</option>
                                <option value="qris">QRIS</option>
                                <option value="ewallet">E-Wallet (GoPay / OVO / DANA)</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-[10px] font-black uppercase tracking-wider text-slate-500 mb-1.5">Nama Pengirim / Nomor Referensi Transfer (Opsional)</label>
                            <input type="text" name="payment_reference" value="{{ old('payment_reference') }}" placeholder="Contoh: A/N Budi Santoso - TRX9981" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-xs font-semibold text-slate-700 focus:border-emerald-500 focus:ring-emerald-500">
                        </div>

                        <div>
                            <label class="block text-[10px] font-black uppercase tracking-wider text-slate-700 mb-1.5">
                                Unggah Bukti Pembayaran (Wajib) <span class="text-rose-500">*</span>
                            </label>
                            <input type="file" name="payment_proof" accept="image/jpeg,image/png,image/webp" data-max-mb="4" data-label="Bukti Pembayaran" required class="w-full rounded-xl border border-slate-200 bg-slate-50 p-2.5 text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-emerald-600 file:text-white file:font-bold file:text-[11px] hover:file:bg-emerald-700 cursor-pointer">
                            <p class="text-[10px] text-slate-400 mt-1">Format JPG, PNG, atau WebP maksimal 4 MB.</p>
                        </div>

                        <button type="submit" class="w-full py-3.5 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white text-xs font-black uppercase tracking-wider shadow-lg transition cursor-pointer">
                            Kirim Bukti Pembayaran &amp; Ajukan ACC &rarr;
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    <x-system-notifications />
</body>
</html>
