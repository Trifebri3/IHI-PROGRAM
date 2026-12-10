<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Form IHI - {{ $event->title }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif
</head>
<body class="bg-gradient-to-br from-emerald-50/70 via-slate-50 to-slate-100 min-h-screen text-slate-800 font-['Plus_Jakarta_Sans'] antialiased py-10 px-4 sm:px-6 lg:px-8">
    <div class="max-w-2xl mx-auto space-y-6">
        <div class="flex items-center justify-between">
            <a href="{{ route('public.events.show', $event->slug ?: $event->id) }}" class="text-xs font-extrabold uppercase tracking-wider text-slate-600 hover:text-emerald-700">&larr; Detail Acara</a>
            <span class="px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-black uppercase tracking-widest">Form Resmi IHI</span>
        </div>

        <div class="bg-white rounded-[2rem] border border-slate-200/80 shadow-xl overflow-hidden">
            <div class="h-2.5 bg-gradient-to-r from-emerald-600 via-teal-500 to-emerald-700"></div>
            <div class="p-6 sm:p-8 border-b border-slate-100 flex items-start justify-between gap-4">
                <div class="space-y-1.5">
                    <span class="inline-block px-2.5 py-0.5 rounded-md bg-slate-100 text-slate-700 text-[10px] font-black uppercase">
                        {{ strtoupper($event->event_category ?? 'EVENT') }} • {{ strtoupper($event->event_mode ?? 'OFFLINE') }}
                    </span>
                    <h1 class="text-xl sm:text-2xl font-black text-slate-900 leading-tight">{{ $event->title }}</h1>
                    <p class="text-xs text-slate-500">
                        {{ date('d M Y', strtotime($event->event_date)) }} ({{ $event->event_time }} WIB) &bull; {{ $event->location }}
                    </p>
                </div>
                <img src="{{ asset('images/icons/task.webp') }}" alt="Form IHI" width="56" height="56" decoding="async" class="w-14 h-14 object-contain shrink-0 ihi-icon-interactive">
            </div>

            <div class="p-6 sm:p-8">
                @if($myRegistration)
                    <div class="p-5 rounded-2xl bg-emerald-50 border border-emerald-200 text-center space-y-3">
                        <p class="text-xs font-bold text-emerald-800">Anda sudah terdaftar melalui Form IHI untuk acara ini.</p>
                        @if($myRegistration->payment_status === 'pending' || $myRegistration->payment_status === 'waiting_approval')
                            <a href="{{ route('public.events.checkout', $myRegistration->ticket_number) }}" class="inline-block px-5 py-2.5 rounded-xl bg-amber-500 text-white text-xs font-black uppercase">
                                Lanjutkan Pembayaran &rarr;
                            </a>
                        @else
                            <a href="{{ route('public.events.ticket', $myRegistration->ticket_number) }}" class="inline-block px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-xs font-black uppercase">
                                Lihat E-Tiket &amp; QR Code &rarr;
                            </a>
                        @endif
                    </div>
                @elseif($isFull)
                    <div class="p-5 rounded-2xl bg-rose-50 border border-rose-200 text-center text-xs font-bold text-rose-700">
                        Mohon maaf, kuota Form IHI untuk acara ini sudah penuh.
                    </div>
                @else
                    <form action="{{ route('public.events.register', $event->id) }}" method="POST" enctype="multipart/form-data" class="space-y-5">
                        @csrf
                        @if(auth()->check())
                            <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-900 space-y-1">
                                <div class="font-black">Akun Terdeteksi: {{ auth()->user()->name }}</div>
                                <div class="text-[11px] text-emerald-700">{{ auth()->user()->email }} (otomatis terhubung ke E-Tiket &amp; Piagam)</div>
                            </div>
                            <div>
                                <label class="block text-xs font-extrabold uppercase text-slate-700 mb-1.5">No. WhatsApp (Untuk Kirim E-Tiket &amp; Piagam)</label>
                                <input type="text" name="guest_phone" value="{{ old('guest_phone', $userPhone) }}" class="w-full p-3.5 bg-slate-50 border border-slate-200 rounded-xl text-xs" placeholder="Cth: 08123456789">
                            </div>
                        @else
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-extrabold uppercase text-slate-700 mb-1.5">Nama Lengkap <span class="text-rose-500">*</span></label>
                                    <input type="text" name="guest_name" value="{{ old('guest_name') }}" class="w-full p-3.5 bg-slate-50 border border-slate-200 rounded-xl text-xs" placeholder="Masukkan nama lengkap" required>
                                </div>
                                <div>
                                    <label class="block text-xs font-extrabold uppercase text-slate-700 mb-1.5">Email Aktif <span class="text-rose-500">*</span></label>
                                    <input type="email" name="guest_email" value="{{ old('guest_email') }}" class="w-full p-3.5 bg-slate-50 border border-slate-200 rounded-xl text-xs" placeholder="nama@email.com" required>
                                </div>
                                <div>
                                    <label class="block text-xs font-extrabold uppercase text-slate-700 mb-1.5">No. WhatsApp <span class="text-rose-500">*</span></label>
                                    <input type="text" name="guest_phone" value="{{ old('guest_phone') }}" class="w-full p-3.5 bg-slate-50 border border-slate-200 rounded-xl text-xs" placeholder="08123456789" required>
                                </div>
                            </div>
                        @endif

                        @if($event->form_schema && count($event->form_schema) > 0)
                            <div class="pt-4 border-t border-slate-100 space-y-4">
                                <span class="block text-[10px] font-black uppercase tracking-wider text-emerald-700">Pertanyaan Formulir IHI</span>
                                @foreach($event->form_schema as $idx => $field)
                                    @php
                                        $fieldName = 'field_' . $idx;
                                        $isRequired = !empty($field['required']);
                                        $type = $field['type'] ?? 'text';
                                    @endphp
                                    <div>
                                        <label class="block text-xs font-extrabold text-slate-800 mb-1.5">
                                            {{ $field['name'] }} @if($isRequired)<span class="text-rose-500">*</span>@endif
                                        </label>
                                        @if($type === 'file')
                                            <input type="file" name="{{ $fieldName }}" data-max-mb="5" class="w-full p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs" @if($isRequired) required @endif>
                                        @elseif($type === 'textarea')
                                            <textarea name="{{ $fieldName }}" rows="3" class="w-full p-3.5 bg-slate-50 border border-slate-200 rounded-xl text-xs" placeholder="Tuliskan jawaban Anda..." @if($isRequired) required @endif>{{ old($fieldName) }}</textarea>
                                        @elseif($type === 'select')
                                            <select name="{{ $fieldName }}" class="w-full p-3.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold" @if($isRequired) required @endif>
                                                <option value="">-- Pilih Jawaban --</option>
                                                @foreach($field['options'] ?? [] as $opt)
                                                    <option value="{{ $opt }}" @selected(old($fieldName) === $opt)>{{ $opt }}</option>
                                                @endforeach
                                            </select>
                                        @elseif($type === 'number')
                                            <input type="number" name="{{ $fieldName }}" value="{{ old($fieldName) }}" class="w-full p-3.5 bg-slate-50 border border-slate-200 rounded-xl text-xs" placeholder="Masukkan angka..." @if($isRequired) required @endif>
                                        @else
                                            <input type="text" name="{{ $fieldName }}" value="{{ old($fieldName) }}" class="w-full p-3.5 bg-slate-50 border border-slate-200 rounded-xl text-xs" placeholder="Jawaban Anda..." @if($isRequired) required @endif>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <button type="submit" class="w-full py-4 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white text-xs font-black uppercase tracking-wider shadow-lg transition cursor-pointer">
                            {{ ($event->ticket_price ?? 0) > 0 ? 'Kirim Form IHI & Lanjut ke Pembayaran →' : 'Kirim Form IHI & Dapatkan E-Tiket →' }}
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    <x-system-notifications />
</body>
</html>
