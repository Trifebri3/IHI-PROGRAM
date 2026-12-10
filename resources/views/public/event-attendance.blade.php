<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $event->is_certificate_open ? 'Redeem Sertifikat & Survey' : 'Absensi & Evaluasi' }} - {{ $event->title }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gradient-to-br from-[#0c1a14] via-[#132c23] to-[#0a1510] min-h-screen text-slate-100 font-['Plus_Jakarta_Sans'] antialiased py-10 px-4 sm:px-6 lg:px-8 flex flex-col justify-between">
@php
    $isRedeemOpen = (bool) $event->is_certificate_open;
    $redeemMode = $event->certificate_redeem_mode ?: 'both';
    $isAccessible = $isRedeemOpen || $event->attendance_method === 'form';
    $schema = $event->attendance_form_schema ?? [];
    $modeLabels = [
        'token' => 'Masukkan Token Sertifikat',
        'survey' => 'Isi Angket / Survey Kepuasan',
        'both' => 'Token Sertifikat + Angket / Survey Kepuasan',
        'either' => 'Pilih Token ATAU Angket / Survey Kepuasan',
    ];
@endphp

    <div class="max-w-md mx-auto w-full space-y-6">

        <div class="text-center">
            <span class="text-xs font-black tracking-widest uppercase bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 px-4 py-2 rounded-full">
                Institut Hijau Indonesia
            </span>
        </div>

        @if(session('success'))
            <div class="p-4 bg-emerald-500/20 border border-emerald-500/50 rounded-2xl text-emerald-200 text-xs font-bold flex items-center gap-2.5">
                <svg class="w-4 h-4 shrink-0 text-emerald-400" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if(session('error') || $errors->any())
            <div class="p-4 bg-rose-500/20 border border-rose-500/50 rounded-2xl text-rose-200 text-xs font-bold text-left space-y-1">
                @if(session('error'))
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 shrink-0 text-rose-400" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                        </svg>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif
                @foreach($errors->all() as $error)
                    <div>- {{ $error }}</div>
                @endforeach
            </div>
        @endif

        <div class="bg-white text-slate-800 p-6 sm:p-8 rounded-[2rem] shadow-2xl relative border border-slate-100 text-left space-y-6">

            <div class="border-b border-slate-100 pb-3">
                <span class="text-[9px] font-black uppercase text-slate-400 tracking-wider">
                    {{ $isRedeemOpen ? 'Portal Redeem Sertifikat Pasca-Kegiatan' : 'Lembar Kehadiran & Penilaian' }}
                </span>
                <h2 class="text-base font-black text-emerald-800 leading-tight uppercase tracking-tight mt-0.5">{{ $event->title }}</h2>
                @if($isRedeemOpen)
                    <div class="mt-2 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-[10px] font-bold text-emerald-700">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        <span>Syarat: {{ $modeLabels[$redeemMode] ?? 'Redeem Sertifikat' }}</span>
                    </div>
                @endif
            </div>

            @if(!$isAccessible)
                <div class="py-4 text-center space-y-4">
                    <div class="w-12 h-12 mx-auto rounded-2xl bg-amber-50 border border-amber-200 flex items-center justify-center text-amber-600">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <h3 class="text-sm font-extrabold text-slate-800 uppercase tracking-wider">Kegiatan Belum Selesai</h3>
                    <p class="text-xs text-slate-500 leading-relaxed font-medium">
                        Tautan klaim &amp; redeem sertifikat akan otomatis aktif setelah kegiatan selesai dan dibuka oleh panitia.
                        @if($event->attendance_method === 'scan')
                            <br>Selama acara berlangsung, silakan tunjukkan QR Code E-Tiket Anda kepada petugas panitia di lokasi.
                        @elseif($event->attendance_method === 'token')
                            <br>Anda juga dapat mencatat kehadiran melalui Dashboard Peserta bila sesi absen token aktif.
                        @endif
                    </p>
                    <a href="/" class="block w-full py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl font-bold uppercase text-[10px] tracking-wider text-center transition">
                        Kembali ke Beranda
                    </a>
                </div>
            @else
                <!-- STEP 1: TICKET VERIFICATION FORM (Hanya untuk mode absen sebelum selesai yang mewajibkan tiket) -->
                @if(!$isRedeemOpen && $event->attendance_require_ticket)
                    <div id="step-verification" class="space-y-4 {{ session('claimed') ? 'hidden' : '' }}">
                        <p class="text-xs text-slate-500 leading-relaxed font-medium">Masukkan Nomor Tiket pendaftaran Anda untuk memvalidasi identitas sebelum melanjutkan:</p>

                        <div class="space-y-3">
                            <div>
                                <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Nomor Tiket Pendaftaran</label>
                                <input type="text" id="verify_ticket_input" value="{{ old('ticket_number') }}" placeholder="Cth: IHI-EVT-XXXXXX" class="w-full p-3 border border-slate-200 rounded-xl text-xs font-mono font-bold focus:ring-1 focus:ring-emerald-500 focus:border-emerald-500 outline-none uppercase" required>
                            </div>
                            <button type="button" onclick="verifyTicket()" class="w-full py-3 bg-gradient-to-r from-emerald-600 to-green-700 hover:from-emerald-700 text-white rounded-xl font-bold uppercase text-[10px] tracking-wider text-center transition shadow-md shadow-emerald-100 cursor-pointer inline-flex items-center justify-center gap-2">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                                </svg>
                                <span>Verifikasi Tiket</span>
                            </button>
                            <a href="/" class="block w-full py-2 bg-slate-100 hover:bg-slate-200 text-slate-500 rounded-xl font-bold uppercase text-[10px] tracking-wider text-center transition">
                                Batal
                            </a>
                        </div>
                    </div>
                @endif

                <!-- STEP 2: FILL REDEEM / ATTENDANCE FORM (Langsung tampil tanpa input kode tiket saat redeem) -->
                <div id="step-form" class="{{ ((!$isRedeemOpen && $event->attendance_require_ticket && !old('ticket_number')) || session('claimed')) ? 'hidden' : '' }} space-y-4">
                    <form action="{{ route('public.events.attendance.submit', $event->id) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        <input type="hidden" name="ticket_number" id="form_ticket_number" value="{{ old('ticket_number') }}">
                        <input type="hidden" name="redeem_choice" id="redeem_choice_input" value="{{ old('redeem_choice', $redeemMode === 'either' ? 'token' : $redeemMode) }}">

                        @if(!$isRedeemOpen && $event->attendance_require_ticket)
                            <div class="p-4 bg-emerald-50 border border-emerald-100 rounded-2xl text-xs text-slate-700 space-y-1">
                                <span class="block text-[9px] font-black uppercase text-slate-400">Peserta Terdaftar</span>
                                <div class="font-extrabold text-slate-800 text-sm" id="form_attendee_name">{{ old('ticket_number') }}</div>
                                <div class="text-slate-500 text-[10px]" id="form_attendee_email"></div>
                            </div>
                        @else
                            @auth
                                <div class="p-4 bg-emerald-50 border border-emerald-100 rounded-2xl text-xs text-slate-700 space-y-1">
                                    <span class="block text-[9px] font-black uppercase text-slate-400">Akun Teridentifikasi Otomatis</span>
                                    <div class="font-extrabold text-slate-800 text-sm">{{ auth()->user()->name }}</div>
                                    <div class="text-slate-500 text-[10px]">{{ auth()->user()->email }}</div>
                                </div>
                            @else
                                <div class="space-y-3 p-3.5 bg-slate-50 border border-slate-100 rounded-2xl">
                                    <span class="block text-[9px] font-black uppercase text-slate-500 tracking-wider">Data Penerima Sertifikat</span>
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Nama Lengkap (untuk di Sertifikat) <span class="text-rose-500">*</span></label>
                                        <input type="text" name="guest_name" value="{{ old('guest_name') }}" class="w-full p-2.5 border border-slate-200 rounded-xl text-xs text-slate-800 focus:ring-1 focus:ring-emerald-500 outline-none bg-white" placeholder="Nama lengkap Anda..." required>
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Email Aktif <span class="text-rose-500">*</span></label>
                                        <input type="email" name="guest_email" value="{{ old('guest_email') }}" class="w-full p-2.5 border border-slate-200 rounded-xl text-xs text-slate-800 focus:ring-1 focus:ring-emerald-500 outline-none bg-white" placeholder="alamat@email.com" required>
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">No. WhatsApp {{ $isRedeemOpen ? '(Opsional - untuk kirim piagam)' : '*' }}</label>
                                        <input type="tel" name="guest_phone" value="{{ old('guest_phone') }}" class="w-full p-2.5 border border-slate-200 rounded-xl text-xs text-slate-800 focus:ring-1 focus:ring-emerald-500 outline-none bg-white" placeholder="Cth: 08123456789" {{ $isRedeemOpen ? '' : 'required' }}>
                                    </div>
                                </div>
                            @endauth
                        @endif

                        @if($isRedeemOpen && $redeemMode === 'either')
                            <div class="grid grid-cols-2 gap-2 p-1 bg-slate-100 rounded-xl">
                                <button type="button" id="tab-btn-token" onclick="switchRedeemTab('token')" class="py-2 px-3 rounded-lg text-[11px] font-bold transition cursor-pointer bg-white text-emerald-700 shadow-xs">
                                    Pakai Token
                                </button>
                                <button type="button" id="tab-btn-survey" onclick="switchRedeemTab('survey')" class="py-2 px-3 rounded-lg text-[11px] font-bold transition cursor-pointer text-slate-500 hover:text-slate-700">
                                    Isi Survey Kepuasan
                                </button>
                            </div>
                        @endif

                        <!-- SECTION TOKEN -->
                        @if($isRedeemOpen && in_array($redeemMode, ['token', 'both', 'either'], true))
                            <div id="section-token" class="p-3.5 bg-emerald-50/70 border border-emerald-200 rounded-2xl space-y-2">
                                <label class="block text-[10px] font-black uppercase text-emerald-800 tracking-wider">
                                    Kode Token Redeem Sertifikat <span class="text-rose-500">*</span>
                                </label>
                                <input type="text" name="redeem_token" id="redeem_token_input" value="{{ old('redeem_token') }}" placeholder="Cth: CERT-XXXXX" class="w-full p-3 border border-emerald-200 rounded-xl text-xs font-mono font-black uppercase bg-white focus:ring-1 focus:ring-emerald-500 outline-none" {{ in_array($redeemMode, ['token', 'both', 'either'], true) ? 'required' : '' }}>
                                <p class="text-[10px] text-slate-500">Masukkan kode token yang dibagikan panitia setelah acara selesai.</p>
                            </div>
                        @endif

                        <!-- SECTION ANGKET / SURVEY KEPUASAN -->
                        @if(!$isRedeemOpen || in_array($redeemMode, ['survey', 'both', 'either'], true))
                            <div id="section-survey" class="{{ ($isRedeemOpen && $redeemMode === 'either') ? 'hidden' : '' }} pt-2 border-t border-slate-100 space-y-3">
                                <span class="block text-[10px] font-black uppercase text-slate-500 tracking-wider">
                                    {{ $isRedeemOpen ? 'Angket / Survey Kepuasan Kegiatan' : 'Kuesioner Evaluasi & Absensi' }}
                                </span>

                                @if(count($schema) > 0)
                                    @foreach($schema as $idx => $field)
                                        @php
                                            $fieldName = 'field_' . $idx;
                                            $isRequired = !empty($field['required']);
                                        @endphp
                                        <div>
                                            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">
                                                {{ $field['name'] }} @if($isRequired)<span class="text-rose-500">*</span>@endif
                                            </label>

                                            @if(($field['type'] ?? 'text') === 'file')
                                                <input type="file" name="{{ $fieldName }}" data-survey-required="{{ $isRequired ? '1' : '0' }}" class="survey-input w-full p-2 border border-slate-200 rounded-xl text-xs bg-white text-slate-500" @if($isRequired && !($isRedeemOpen && $redeemMode === 'either')) required @endif>
                                            @elseif(($field['type'] ?? 'text') === 'textarea')
                                                <textarea name="{{ $fieldName }}" rows="3" data-survey-required="{{ $isRequired ? '1' : '0' }}" class="survey-input w-full p-2.5 border border-slate-200 rounded-xl text-xs text-slate-800 focus:ring-1 focus:ring-emerald-500 outline-none" placeholder="Tuliskan jawaban Anda..." @if($isRequired && !($isRedeemOpen && $redeemMode === 'either')) required @endif>{{ old($fieldName) }}</textarea>
                                            @elseif(($field['type'] ?? 'text') === 'select')
                                                <select name="{{ $fieldName }}" data-survey-required="{{ $isRequired ? '1' : '0' }}" class="survey-input w-full p-2.5 border border-slate-200 rounded-xl text-xs text-slate-800 bg-white focus:ring-1 focus:ring-emerald-500 outline-none" @if($isRequired && !($isRedeemOpen && $redeemMode === 'either')) required @endif>
                                                    <option value="">-- Pilih Jawaban --</option>
                                                    @foreach(($field['options'] ?? []) as $opt)
                                                        <option value="{{ $opt }}" {{ old($fieldName) == $opt ? 'selected' : '' }}>{{ $opt }}</option>
                                                    @endforeach
                                                </select>
                                            @elseif(($field['type'] ?? 'text') === 'number')
                                                <input type="number" name="{{ $fieldName }}" value="{{ old($fieldName) }}" data-survey-required="{{ $isRequired ? '1' : '0' }}" class="survey-input w-full p-2.5 border border-slate-200 rounded-xl text-xs text-slate-800 focus:ring-1 focus:ring-emerald-500 outline-none" placeholder="Masukkan angka..." @if($isRequired && !($isRedeemOpen && $redeemMode === 'either')) required @endif>
                                            @else
                                                <input type="text" name="{{ $fieldName }}" value="{{ old($fieldName) }}" data-survey-required="{{ $isRequired ? '1' : '0' }}" class="survey-input w-full p-2.5 border border-slate-200 rounded-xl text-xs text-slate-800 focus:ring-1 focus:ring-emerald-500 outline-none" placeholder="Jawaban Anda..." @if($isRequired && !($isRedeemOpen && $redeemMode === 'either')) required @endif>
                                            @endif
                                        </div>
                                    @endforeach
                                @elseif($isRedeemOpen)
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Tingkat Kepuasan Kegiatan (1 - 5) <span class="text-rose-500">*</span></label>
                                        <select name="survey_rating" data-survey-required="1" class="survey-input w-full p-2.5 border border-slate-200 rounded-xl text-xs text-slate-800 bg-white focus:ring-1 focus:ring-emerald-500 outline-none" {{ $redeemMode !== 'either' ? 'required' : '' }}>
                                            <option value="">-- Pilih Penilaian --</option>
                                            <option value="5" {{ old('survey_rating') == '5' ? 'selected' : '' }}>5 - Sangat Memuaskan</option>
                                            <option value="4" {{ old('survey_rating') == '4' ? 'selected' : '' }}>4 - Memuaskan</option>
                                            <option value="3" {{ old('survey_rating') == '3' ? 'selected' : '' }}>3 - Cukup</option>
                                            <option value="2" {{ old('survey_rating') == '2' ? 'selected' : '' }}>2 - Kurang</option>
                                            <option value="1" {{ old('survey_rating') == '1' ? 'selected' : '' }}>1 - Sangat Kurang</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Kesan, Masukan &amp; Saran <span class="text-rose-500">*</span></label>
                                        <textarea name="survey_feedback" rows="3" data-survey-required="1" class="survey-input w-full p-2.5 border border-slate-200 rounded-xl text-xs text-slate-800 focus:ring-1 focus:ring-emerald-500 outline-none" placeholder="Tuliskan kesan dan masukan Anda..." {{ $redeemMode !== 'either' ? 'required' : '' }}>{{ old('survey_feedback') }}</textarea>
                                    </div>
                                @endif
                            </div>
                        @endif

                        <button type="submit" class="w-full py-3 bg-gradient-to-r from-emerald-600 to-green-700 hover:from-emerald-700 text-white rounded-xl font-bold uppercase text-[10px] tracking-wider text-center transition shadow-md shadow-emerald-100 cursor-pointer">
                            {{ $isRedeemOpen ? 'Redeem & Terbitkan Sertifikat' : 'Kirim Absen & Evaluasi' }}
                        </button>
                    </form>
                </div>

                <!-- STEP 3: CLAIM CERTIFICATE / SUCCESS COMPLETED -->
                <div id="step-completed" class="space-y-4 {{ session('claimed') ? '' : 'hidden' }}">
                    <div class="text-center space-y-2">
                        <div class="w-12 h-12 mx-auto rounded-2xl bg-emerald-50 border border-emerald-200 flex items-center justify-center text-emerald-600">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.438 60.438 0 00-.491 6.347A48.627 48.627 0 0112 20.904a48.627 48.627 0 018.232-4.41 60.46 60.46 0 00-.491-6.347m-15.482 0a50.57 50.57 0 00-2.658-.813A59.905 59.905 0 0112 3.493a59.902 59.902 0 0110.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.697 50.697 0 0112 13.489a50.702 50.702 0 017.74-3.342" />
                            </svg>
                        </div>
                        <h3 class="text-base font-extrabold text-slate-800">{{ $isRedeemOpen ? 'Sertifikat Berhasil Diredeem!' : 'Absensi Terkonfirmasi!' }}</h3>
                        <p class="text-xs text-slate-500 leading-relaxed font-medium">Terima kasih atas partisipasi dan evaluasi Anda dalam kegiatan ini.</p>
                    </div>

                    @if(session('certificate_token'))
                        <a href="{{ route('public.events.certificate', session('certificate_token')) }}" class="block w-full py-3 bg-gradient-to-r from-emerald-600 to-green-700 hover:from-emerald-700 text-white rounded-xl font-bold uppercase text-[10px] tracking-wider text-center transition shadow-md cursor-pointer">
                            Buka &amp; Unduh Piagam Sertifikat
                        </a>
                    @endif

                    <a id="dynamic-cert-link" href="#" class="hidden w-full py-3 bg-gradient-to-r from-emerald-600 to-green-700 hover:from-emerald-700 text-white rounded-xl font-bold uppercase text-[10px] tracking-wider text-center transition shadow-md cursor-pointer">
                        Buka &amp; Unduh Piagam Sertifikat
                    </a>

                    @if($event->certificate_template_path)
                        <button type="button" onclick="downloadCertificate()" class="block w-full py-3 bg-gradient-to-r from-amber-600 to-yellow-600 hover:from-amber-700 text-white rounded-xl font-bold uppercase text-[10px] tracking-wider text-center transition shadow-md cursor-pointer">
                            Download Sertifikat PNG
                        </button>
                        <canvas id="certificateCanvas" style="display: none;"></canvas>
                    @endif

                    @if($event->certificate_link)
                        <a href="{{ $event->certificate_link }}" target="_blank" class="block w-full py-3 bg-slate-800 hover:bg-black text-white rounded-xl font-bold uppercase text-[10px] tracking-wider text-center transition shadow-md cursor-pointer">
                            Buka Tautan Piagam Eksternal
                        </a>
                    @endif

                    <a href="/" class="block w-full py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl font-bold uppercase text-[10px] tracking-wider text-center transition">
                        Kembali ke Beranda
                    </a>
                </div>
            @endif

        </div>

    </div>

    <div class="text-center text-[10px] text-slate-500 pt-8">
        &copy; 2026 Institut Hijau Indonesia. All Rights Reserved.
    </div>

    <script>
        let attendeeName = "";
        const isRedeemOpen = @json($isRedeemOpen);

        function switchRedeemTab(choice) {
            const tokenSection = document.getElementById('section-token');
            const surveySection = document.getElementById('section-survey');
            const tokenBtn = document.getElementById('tab-btn-token');
            const surveyBtn = document.getElementById('tab-btn-survey');
            const choiceInput = document.getElementById('redeem_choice_input');
            const tokenInput = document.getElementById('redeem_token_input');

            if (choiceInput) choiceInput.value = choice;

            if (choice === 'token') {
                if (tokenSection) tokenSection.classList.remove('hidden');
                if (surveySection) surveySection.classList.add('hidden');
                if (tokenInput) tokenInput.setAttribute('required', 'required');
                document.querySelectorAll('.survey-input').forEach(el => el.removeAttribute('required'));

                if (tokenBtn) tokenBtn.className = 'py-2 px-3 rounded-lg text-[11px] font-bold transition cursor-pointer bg-white text-emerald-700 shadow-xs';
                if (surveyBtn) surveyBtn.className = 'py-2 px-3 rounded-lg text-[11px] font-bold transition cursor-pointer text-slate-500 hover:text-slate-700';
            } else {
                if (tokenSection) tokenSection.classList.add('hidden');
                if (surveySection) surveySection.classList.remove('hidden');
                if (tokenInput) tokenInput.removeAttribute('required');
                document.querySelectorAll('.survey-input').forEach(el => {
                    if (el.dataset.surveyRequired === '1') el.setAttribute('required', 'required');
                });

                if (surveyBtn) surveyBtn.className = 'py-2 px-3 rounded-lg text-[11px] font-bold transition cursor-pointer bg-white text-emerald-700 shadow-xs';
                if (tokenBtn) tokenBtn.className = 'py-2 px-3 rounded-lg text-[11px] font-bold transition cursor-pointer text-slate-500 hover:text-slate-700';
            }
        }

        function verifyTicket() {
            const ticket = document.getElementById('verify_ticket_input').value.trim();
            if (!ticket) {
                alert('Silakan masukkan nomor tiket.');
                return;
            }

            fetch("{{ route('public.events.attendance.verify', $event->id) }}", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": "{{ csrf_token() }}"
                },
                body: JSON.stringify({ ticket_number: ticket })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    attendeeName = data.name;
                    localStorage.setItem('cached_attendee_name', data.name);

                    const alreadyDone = isRedeemOpen ? data.certificate_redeemed : data.already_attended;
                    if (alreadyDone) {
                        document.getElementById('step-verification').classList.add('hidden');
                        document.getElementById('step-completed').classList.remove('hidden');
                        if (data.certificate_token) {
                            const dynLink = document.getElementById('dynamic-cert-link');
                            if (dynLink) {
                                dynLink.href = "{{ url('/events/certificate') }}/" + encodeURIComponent(data.certificate_token);
                                dynLink.classList.remove('hidden');
                                dynLink.classList.add('block');
                            }
                        }
                    } else {
                        document.getElementById('step-verification').classList.add('hidden');
                        document.getElementById('form_ticket_number').value = data.ticket_number;
                        document.getElementById('form_attendee_name').innerText = data.name;
                        document.getElementById('form_attendee_email').innerText = data.email;
                        document.getElementById('step-form').classList.remove('hidden');
                    }
                } else {
                    alert(data.message);
                }
            })
            .catch(() => {
                alert('Gagal menghubungkan ke server.');
            });
        }

        function downloadCertificate() {
            const name = attendeeName || localStorage.getItem('cached_attendee_name') || "Peserta Event";
            const canvas = document.getElementById('certificateCanvas');
            const ctx = canvas.getContext('2d');

            const img = new Image();
            img.crossOrigin = "anonymous";
            img.src = "{{ $event->certificate_template_path ? asset('storage/' . $event->certificate_template_path) : '' }}";

            img.onload = function() {
                canvas.width = img.width;
                canvas.height = img.height;
                ctx.drawImage(img, 0, 0);
                ctx.font = "bold " + Math.round(img.width * 0.04) + "px 'Plus Jakarta Sans', sans-serif";
                ctx.fillStyle = "#111827";
                ctx.textAlign = "center";
                ctx.fillText(name, img.width / 2, img.height * 0.52);

                const link = document.createElement('a');
                link.download = 'Sertifikat_Kehadiran_' + name.replace(/\s+/g, '_') + '.png';
                link.href = canvas.toDataURL('image/png');
                link.click();
            };
        }
    </script>

</body>
</html>
