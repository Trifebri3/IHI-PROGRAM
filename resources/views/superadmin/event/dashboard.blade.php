@extends('superadmin.layouts.app')

@section('title', 'Event Command Dashboard')

@section('content')
<div class="py-6 max-w-7xl mx-auto space-y-6 px-4 sm:px-6 lg:px-8">

    <div class="bg-white p-6 rounded-2xl border border-slate-100 shadow-sm flex flex-col sm:flex-row justify-between sm:items-center gap-4">
        <div>
            <span class="text-xs font-bold text-emerald-700 bg-emerald-50 px-2.5 py-1 rounded-md uppercase tracking-wide font-mono">Event Command Studio</span>
            <h1 class="text-2xl font-extrabold text-slate-800 tracking-tight mt-1.5">{{ $event->title }}</h1>
            <p class="text-xs text-slate-400 mt-1">
                ⏱️ Waktu: {{ date('d M Y', strtotime($event->event_date)) }} — Jam {{ $event->event_time }} |  Ruang: {{ $event->location }}
            </p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('superadmin.events.scanner', $event->id) }}" class="inline-flex items-center px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold rounded-xl transition border shadow-sm gap-1.5">
                 Buka Kamera Scanner
            </a>
            <a href="{{ route('superadmin.events.index') }}" class="inline-flex items-center px-4 py-2 bg-slate-100 text-slate-700 hover:bg-slate-200 text-xs font-bold rounded-xl transition border shadow-3xs">
                &larr; Kembali ke Daftar Event
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl text-sm font-semibold shadow-2xs flex items-center">
            <span> {{ session('success') }}</span>
        </div>
    @endif

    @if(isset($salesStats))
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-3xs">
                <span class="text-[10px] font-black uppercase text-slate-400">Total Tiket Aktif</span>
                <div class="text-xl font-black text-slate-900 mt-1">{{ $salesStats['total_registrations'] }} / {{ $event->quota }}</div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-3xs">
                <span class="text-[10px] font-black uppercase text-slate-400">Lunas / Gratis</span>
                <div class="text-xl font-black text-emerald-700 mt-1">{{ $salesStats['paid_count'] + $salesStats['free_count'] }}</div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-3xs">
                <span class="text-[10px] font-black uppercase text-slate-400">Pending Bayar</span>
                <div class="text-xl font-black text-amber-600 mt-1">{{ $salesStats['pending_count'] }}</div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-3xs">
                <span class="text-[10px] font-black uppercase text-slate-400">Total Pendapatan</span>
                <div class="text-lg font-black text-emerald-800 mt-1">Rp {{ number_format($salesStats['total_revenue'], 0, ',', '.') }}</div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-3xs">
                <span class="text-[10px] font-black uppercase text-slate-400">Peserta Hadir</span>
                <div class="text-xl font-black text-sky-700 mt-1">{{ $salesStats['attended_count'] }}</div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-3xs">
                <span class="text-[10px] font-black uppercase text-slate-400">Piagam Terkirim</span>
                <div class="text-xl font-black text-indigo-700 mt-1">{{ $salesStats['certificate_shared_count'] }}</div>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-sm space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3">
                <div>
                    <h3 class="text-sm font-black text-slate-800">Pengaturan Tiket, Status Draft/Publik &amp; Auto-Share</h3>
                    <p class="text-xs text-slate-400">Kelola harga tiket, batas kuota, status publikasi, serta otomatisasi Email/WhatsApp &amp; Piagam.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <form action="{{ route('superadmin.events.invitations.send', $event->id) }}" method="POST">
                        @csrf
                        <button type="submit" class="px-4 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-extrabold uppercase tracking-wider shadow-xs transition cursor-pointer">
                            ✉️ Kirim Undangan Email Online
                        </button>
                    </form>
                    <form action="{{ route('superadmin.events.certificate.bulk_share', $event->id) }}" method="POST">
                        @csrf
                        <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-extrabold uppercase tracking-wider shadow-xs transition cursor-pointer">
                            🚀 Auto-Share Piagam ke Semua Peserta Hadir
                        </button>
                    </form>
                </div>
            </div>

            <form action="{{ route('superadmin.events.pricing.update', $event->id) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
                @csrf
                <div>
                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Status Event</label>
                    <select name="status" class="w-full p-2.5 border border-slate-200 rounded-xl text-xs font-bold">
                        <option value="published" @selected(($event->status ?? 'published') === 'published')>Published</option>
                        <option value="draft" @selected(($event->status ?? '') === 'draft')>Draft</option>
                        <option value="closed" @selected(($event->status ?? '') === 'closed')>Closed</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Harga Tiket (Rp)</label>
                    <input type="number" name="ticket_price" min="0" value="{{ (int) ($event->ticket_price ?? 0) }}" class="w-full p-2.5 border border-slate-200 rounded-xl text-xs font-bold">
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Kuota Maksimal</label>
                    <input type="number" name="quota" min="1" value="{{ (int) $event->quota }}" class="w-full p-2.5 border border-slate-200 rounded-xl text-xs font-bold">
                </div>
                <div>
                    <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black uppercase tracking-wider transition cursor-pointer">
                        Simpan Pengaturan
                    </button>
                </div>
                <div class="sm:col-span-4 grid grid-cols-1 sm:grid-cols-4 gap-3 pt-2 border-t border-slate-100">
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Kategori</label>
                        <select name="event_category" class="w-full p-2.5 border border-slate-200 rounded-xl text-xs font-bold">
                            @foreach(['event' => 'Event', 'seminar' => 'Seminar', 'sosialisasi' => 'Sosialisasi', 'workshop' => 'Workshop', 'webinar' => 'Webinar'] as $catVal => $catLabel)
                                <option value="{{ $catVal }}" @selected(($event->event_category ?? 'event') === $catVal)>{{ $catLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Mode Acara</label>
                        <select name="event_mode" class="w-full p-2.5 border border-slate-200 rounded-xl text-xs font-bold">
                            <option value="offline" @selected(($event->event_mode ?? 'offline') === 'offline')>Offline</option>
                            <option value="online" @selected(($event->event_mode ?? '') === 'online')>Online (Kirim Undangan Email)</option>
                            <option value="hybrid" @selected(($event->event_mode ?? '') === 'hybrid')>Hybrid</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Tipe Pendaftaran</label>
                        <select name="registration_type" class="w-full p-2.5 border border-slate-200 rounded-xl text-xs font-bold">
                            <option value="public" @selected($event->registration_type === 'public')>Terbuka Umum</option>
                            <option value="form_ihi" @selected($event->registration_type === 'form_ihi')>Form IHI (Langsung Isi Form)</option>
                            <option value="identity_required" @selected($event->registration_type === 'identity_required')>Wajib Isi Identitas</option>
                            <option value="logged_in" @selected($event->registration_type === 'logged_in')>Wajib Daftar/Login Akun</option>
                            <option value="external" @selected($event->registration_type === 'external')>Link Eksternal</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Link Meeting Online</label>
                        <input type="url" name="online_meeting_link" value="{{ $event->online_meeting_link }}" placeholder="https://zoom.us/j/..." class="w-full p-2.5 border border-slate-200 rounded-xl text-xs font-semibold">
                    </div>
                </div>
                <div class="sm:col-span-4 grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2 border-t border-slate-100">
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Subjek Email Undangan Online</label>
                        <input type="text" name="invitation_subject" value="{{ $event->invitation_subject }}" placeholder="Undangan Resmi: {judul_event}" class="w-full p-2.5 border border-slate-200 rounded-xl text-xs font-semibold">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Kata-Kata Undangan Email (Placeholder: {nama}, {judul_event}, {tanggal}, {waktu}, {link_meeting}, {nomor_tiket})</label>
                        <textarea name="invitation_body" rows="2" placeholder="Halo {nama}, Anda diundang mengikuti {judul_event}..." class="w-full p-2.5 border border-slate-200 rounded-xl text-xs font-semibold">{{ $event->invitation_body }}</textarea>
                    </div>
                </div>
                <div class="sm:col-span-4 grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2 border-t border-slate-100">
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Bank / E-Wallet Tujuan</label>
                        <input type="text" name="bank_name" value="{{ $event->bank_name }}" placeholder="Cth: BSI / Bank Mandiri" class="w-full p-2.5 border border-slate-200 rounded-xl text-xs font-semibold">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Nomor Rekening</label>
                        <input type="text" name="bank_account_number" value="{{ $event->bank_account_number }}" placeholder="Cth: 7123456789" class="w-full p-2.5 border border-slate-200 rounded-xl text-xs font-mono font-bold">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Atas Nama Rekening</label>
                        <input type="text" name="bank_account_name" value="{{ $event->bank_account_name }}" placeholder="Cth: Yayasan Institut Hijau Indonesia" class="w-full p-2.5 border border-slate-200 rounded-xl text-xs font-semibold">
                    </div>
                </div>
                <div class="sm:col-span-4 flex flex-wrap gap-5 pt-1 text-xs font-semibold text-slate-600">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="auto_share_certificate" value="1" @checked($event->auto_share_certificate ?? true) class="rounded text-emerald-600"> Auto-Share Piagam saat Check-In
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="whatsapp_notification_enabled" value="1" @checked($event->whatsapp_notification_enabled ?? true) class="rounded text-emerald-600"> Auto-Kirim WhatsApp (Fonnte)
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="email_notification_enabled" value="1" @checked($event->email_notification_enabled ?? true) class="rounded text-emerald-600"> Auto-Kirim Email
                    </label>
                </div>
            </form>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 lg:col-span-2 space-y-5 h-fit">
            <div>
                <h3 class="text-sm font-bold text-slate-800 flex items-center">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 mr-2"></span>
                    Rakit Formulir Kustom Pendaftaran (Ala Google Form)
                </h3>
                <p class="text-xs text-slate-400 mt-0.5">Pasang kolom isian wajib suplemen tambahan yang wajib dijawab peserta saat mengklaim tiket masuk acara.</p>
            </div>

            <form action="{{ route('superadmin.events.form.store', $event->id) }}" method="POST" class="p-4 bg-slate-50 border border-slate-100 rounded-2xl grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                @csrf
                <div class="sm:col-span-2">
                    <label class="text-[11px] font-bold text-slate-500 uppercase block mb-1">Nama Atribut / Kolom Isian</label>
                    <input type="text" name="field_name" placeholder="Cth: NIK / ID Instagram / Alamat Instansi" class="w-full p-2 border border-slate-200 rounded-xl text-xs bg-white focus:ring-1 focus:ring-emerald-500" required>
                </div>
                <div>
                    <label class="text-[11px] font-bold text-slate-500 uppercase block mb-1">Tipe Tampilan</label>
                    <select name="field_type" class="w-full p-2 border border-slate-200 rounded-xl text-xs bg-white text-slate-700 font-medium">
                        <option value="text">Teks Singkat</option>
                        <option value="textarea">Paragraf / Teks Panjang</option>
                        <option value="number">Input Nilai Angka</option>
                        <option value="select">Pilihan Dropdown (Pisah Koma)</option>
                        <option value="file">Upload Berkas File (PDF/Image)</option>
                    </select>
                </div>
                <div class="sm:col-span-3">
                    <input type="text" name="field_options" placeholder="Khusus Pilihan Dropdown: isi opsi dipisah koma (Cth: Mahasiswa, Umum, Dosen)" class="w-full p-2 border border-slate-200 rounded-xl text-xs bg-white">
                </div>
                <div class="sm:col-span-3 flex justify-between items-center border-t pt-2 mt-1 border-slate-200/60">
                    <label class="flex items-center text-xs text-slate-500 font-bold cursor-pointer select-none">
                        <input type="checkbox" name="is_required" value="1" class="rounded text-emerald-600 focus:ring-emerald-500 mr-1.5 w-3.5 h-3.5 shadow-3xs" checked> Wajib Diisi Peserta
                    </label>
                    <button type="submit" class="bg-gradient-to-r from-emerald-600 to-green-700 text-white font-extrabold text-xs px-4 py-2 rounded-xl hover:from-emerald-700 shadow-sm transition-all uppercase tracking-wider">
                        + Pasang Bidang
                    </button>
                </div>
            </form>

            <div class="space-y-2">
                <span class="block text-xs font-bold uppercase tracking-wider text-slate-400">Atribut Formulir Kustom Aktif saat ini:</span>

                @forelse($event->form_schema ?? [] as $index => $sch)
                    <div class="p-3 bg-white rounded-xl border border-slate-100 flex justify-between items-center shadow-3xs hover:bg-slate-50/50 transition">
                        <div class="text-xs font-bold text-slate-700 flex items-center">
                            
                            <span>{{ $sch['name'] }}</span>
                            <span class="ml-2 text-[8px] font-black bg-slate-100 border px-1.5 py-0.5 rounded text-slate-400 uppercase tracking-wider">{{ $sch['type'] }}</span>
                            @if(isset($sch['required']) && $sch['required'])
                                <span class="text-[8px] font-bold text-rose-600 bg-rose-50 border border-rose-100 px-1.5 py-0.5 rounded ml-1">* Required</span>
                            @endif
                        </div>

                        <form action="{{ route('superadmin.events.form.delete', [$event->id, $index]) }}" method="POST">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-slate-300 hover:text-rose-600 font-bold text-xs p-1 transition-colors"></button>
                        </form>
                    </div>
                @empty
                    <p class="text-xs text-slate-400 italic text-center py-6 bg-slate-50 rounded-xl border border-dashed border-slate-200">
                        Formulir saat ini bersifat Instan Sekali Klik (Belum ada komponen kuesioner kustom).
                    </p>
                @endforelse
            </div>
        </div>

        <!-- Rakit Formulir Absensi & Evaluasi Kustom -->
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 lg:col-span-2 space-y-5 h-fit mt-6">
            <div>
                <h3 class="text-sm font-bold text-slate-800 flex items-center">
                    <span class="w-2.5 h-2.5 rounded-full bg-amber-500 mr-2"></span>
                    Rakit Formulir Absensi & Evaluasi Acara (Kustom)
                </h3>
                <p class="text-xs text-slate-400 mt-0.5">Pasang kolom isian kuesioner, evaluasi, atau feedback yang wajib dijawab peserta saat melakukan absensi seminar/event.</p>
            </div>

            <form action="{{ route('superadmin.events.attendance_form.store', $event->id) }}" method="POST" class="p-4 bg-slate-50 border border-slate-100 rounded-2xl grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                @csrf
                <div class="sm:col-span-2">
                    <label class="text-[11px] font-bold text-slate-500 uppercase block mb-1">Nama Atribut / Pertanyaan Evaluasi</label>
                    <input type="text" name="field_name" placeholder="Cth: Feedback Materi / Rating Pemateri / Kategori" class="w-full p-2 border border-slate-200 rounded-xl text-xs bg-white focus:ring-1 focus:ring-amber-500 outline-none" required>
                </div>
                <div>
                    <label class="text-[11px] font-bold text-slate-500 uppercase block mb-1">Tipe Tampilan</label>
                    <select name="field_type" class="w-full p-2 border border-slate-200 rounded-xl text-xs bg-white text-slate-700 font-medium outline-none">
                        <option value="text">Ketikkan Deskripsi Teks</option>
                        <option value="number">Input Nilai Angka / Skala</option>
                        <option value="file">Upload Berkas File (PDF/Image)</option>
                    </select>
                </div>
                <div class="sm:col-span-3 flex justify-between items-center border-t pt-2 mt-1 border-slate-200/60">
                    <label class="flex items-center text-xs text-slate-500 font-bold cursor-pointer select-none">
                        <input type="checkbox" name="is_required" value="1" class="rounded text-amber-600 focus:ring-amber-500 mr-1.5 w-3.5 h-3.5 shadow-3xs" checked> Wajib Diisi Peserta
                    </label>
                    <button type="submit" class="bg-gradient-to-r from-amber-600 to-amber-700 text-white font-extrabold text-xs px-4 py-2 rounded-xl hover:from-amber-750 shadow-sm transition-all uppercase tracking-wider">
                        + Pasang Bidang Absen
                    </button>
                </div>
            </form>

            <div class="space-y-2">
                <span class="block text-xs font-bold uppercase tracking-wider text-slate-400">Atribut Formulir Absensi Aktif saat ini:</span>

                @forelse($event->attendance_form_schema ?? [] as $index => $sch)
                    <div class="p-3 bg-white rounded-xl border border-slate-100 flex justify-between items-center shadow-3xs hover:bg-slate-50/50 transition">
                        <div class="text-xs font-bold text-slate-700 flex items-center">
                            
                            <span>{{ $sch['name'] }}</span>
                            <span class="ml-2 text-[8px] font-black bg-slate-100 border px-1.5 py-0.5 rounded text-slate-400 uppercase tracking-wider">{{ $sch['type'] }}</span>
                            @if(isset($sch['required']) && $sch['required'])
                                <span class="text-[8px] font-bold text-rose-600 bg-rose-50 border border-rose-100 px-1.5 py-0.5 rounded ml-1">* Required</span>
                            @endif
                        </div>

                        <form action="{{ route('superadmin.events.attendance_form.delete', [$event->id, $index]) }}" method="POST">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-slate-300 hover:text-rose-600 font-bold text-xs p-1 transition-colors"></button>
                        </form>
                    </div>
                @empty
                    <p class="text-xs text-slate-400 italic text-center py-6 bg-slate-50 rounded-xl border border-dashed border-slate-200">
                        Formulir absensi bersifat standar (Belum ada komponen kuesioner/evaluasi kustom).
                    </p>
                @endforelse
            </div>
        </div>

        <div class="space-y-6 flex flex-col justify-start">

            <!-- Metode & Kebijakan Absensi -->
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 space-y-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-800 border-b pb-2">️ Metode & Kebijakan Absensi</h3>
                    <p class="text-xs text-slate-400 mt-2 leading-relaxed">Tentukan bagaimana peserta dapat mencatatkan kehadiran mereka pada event ini.</p>
                </div>

                <form action="{{ route('superadmin.events.attendance.settings', $event->id) }}" method="POST" class="space-y-3">
                    @csrf
                    <div class="space-y-2">
                        <label class="flex items-start gap-2.5 p-2.5 rounded-xl border border-slate-100 hover:bg-slate-50 cursor-pointer transition">
                            <input type="radio" name="attendance_method" value="scan" class="text-emerald-600 focus:ring-emerald-500 mt-0.5" {{ $event->attendance_method === 'scan' ? 'checked' : '' }} onchange="toggleFormRequirement(this.value)">
                            <div>
                                <span class="text-xs font-bold text-slate-700 block"> Scan QR Tiket (Panitia)</span>
                                <span class="text-[10px] text-slate-400">Absensi dipindai oleh petugas panitia menggunakan kamera scanner.</span>
                            </div>
                        </label>

                        <label class="flex items-start gap-2.5 p-2.5 rounded-xl border border-slate-100 hover:bg-slate-50 cursor-pointer transition">
                            <input type="radio" name="attendance_method" value="token" class="text-emerald-600 focus:ring-emerald-500 mt-0.5" {{ $event->attendance_method === 'token' ? 'checked' : '' }} onchange="toggleFormRequirement(this.value)">
                            <div>
                                <span class="text-xs font-bold text-slate-700 block"> Token Mandiri (Peserta)</span>
                                <span class="text-[10px] text-slate-400">Peserta memasukkan kode token acak melalui halaman dashboard mereka.</span>
                            </div>
                        </label>

                        <label class="flex items-start gap-2.5 p-2.5 rounded-xl border border-slate-100 hover:bg-slate-50 cursor-pointer transition">
                            <input type="radio" name="attendance_method" value="form" class="text-emerald-600 focus:ring-emerald-500 mt-0.5" {{ $event->attendance_method === 'form' ? 'checked' : '' }} onchange="toggleFormRequirement(this.value)">
                            <div>
                                <span class="text-xs font-bold text-slate-700 block"> Formulir Mandiri (Google Form)</span>
                                <span class="text-[10px] text-slate-400">Peserta mengisi kehadiran + evaluasi secara mandiri lewat link publik.</span>
                            </div>
                        </label>
                    </div>

                    <div id="require-ticket-container" class="p-3 bg-slate-50 rounded-xl border border-slate-100 space-y-1.5 {{ $event->attendance_method === 'form' ? '' : 'hidden' }}">
                        <label class="flex items-center text-xs text-slate-650 font-bold cursor-pointer select-none">
                            <input type="checkbox" name="attendance_require_ticket" value="1" class="rounded text-emerald-600 focus:ring-emerald-500 mr-2 w-3.5 h-3.5" {{ $event->attendance_require_ticket ? 'checked' : '' }}> 
                            Wajib Tiket Terdaftar (Sinkron)
                        </label>
                        <p class="text-[9.5px] text-slate-400 pl-5 leading-normal">
                            Jika dinonaktifkan, siapa saja dapat mengisi absensi secara langsung (seperti Google Form biasa) tanpa perlu mendaftar tiket terlebih dahulu.
                        </p>
                    </div>

                    <button type="submit" class="w-full py-2 bg-slate-800 hover:bg-black text-white font-bold text-xs rounded-xl uppercase tracking-wider transition-colors shadow-sm">
                         Terapkan Kebijakan
                    </button>
                </form>

                @if($event->attendance_method === 'form')
                    <div class="pt-3 border-t border-slate-100 space-y-2">
                        <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block"> Link Absensi Mandiri:</label>
                        <div class="flex items-center gap-1.5">
                            <input type="text" readonly id="public-attendance-link" value="{{ route('public.events.attendance', $event->id) }}" class="flex-1 p-2 bg-slate-50 border border-slate-200 rounded-xl text-[10px] font-mono text-slate-600 select-all outline-none">
                            <button onclick="copyAttendanceLink()" class="px-2.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs border font-bold transition">
                                Salin
                            </button>
                        </div>
                    </div>
                @endif
            </div>

            <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 space-y-4 flex flex-col justify-between">
                <div>
                    <h3 class="text-sm font-bold text-slate-800 border-b pb-2"> Otentikasi Token Presensi Kehadiran</h3>
                    <p class="text-xs text-slate-400 mt-2 leading-relaxed">Nyalakan saklar kehadiran saat sesi seminar berlangsung. Sistem akan mengacak Token unik berkunci keamanan tinggi yang wajib dimasukkan peserta.</p>
                </div>

                <div class="p-4 rounded-xl border text-center space-y-2 {{ $event->is_attendance_open ? 'bg-emerald-50/50 border-emerald-200 ring-1 ring-emerald-300' : 'bg-slate-50 border-slate-200' }}">
                    <span class="text-[9px] font-bold uppercase tracking-widest block {{ $event->is_attendance_open ? 'text-emerald-800' : 'text-slate-400' }}">Gubernansi Ruang Absensi</span>

                    @if($event->is_attendance_open)
                        <span class="text-2xl font-mono font-black text-emerald-900 tracking-widest block select-all bg-white py-2 px-6 rounded-xl border border-emerald-300 w-fit mx-auto shadow-sm">
                            {{ $event->attendance_token }}
                        </span>
                        <span class="text-[10px] text-emerald-600 font-bold block mt-1 animate-pulse"> Tayangkan Token di atas di LCD Aula / Layar Zoom!</span>
                    @else
                        <span class="text-xl font-extrabold text-slate-400 block py-3 bg-white rounded-xl border border-dashed tracking-wide uppercase font-mono">Sesi Tertutup</span>
                    @endif
                </div>

                <form action="{{ route('superadmin.events.attendance.toggle', $event->id) }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full py-2.5 text-xs font-bold text-white rounded-xl uppercase tracking-wider shadow-md transition-all duration-200
                        {{ $event->is_attendance_open ? 'bg-gradient-to-r from-rose-600 to-rose-700 hover:from-rose-700 shadow-rose-50' : 'bg-gradient-to-r from-emerald-600 to-green-700 hover:from-emerald-700 shadow-emerald-50' }}">
                        {{ $event->is_attendance_open ? ' Tutup Gerbang Absen & Hancurkan Token' : ' Buka Gerbang Absen & Acak Token Baru' }}
                    </button>
                </form>
            </div>

            <div class="bg-white p-6 rounded-2xl border border-slate-100 space-y-4 shadow-sm">
                <div>
                    <h3 class="text-sm font-bold text-slate-800 border-b pb-2"> Template & Tautan Piagam Digital</h3>
                    <p class="text-xs text-slate-450 mt-2 leading-relaxed">Unggah draf base gambar piagam berformat **PNG Polos** untuk dinamis auto-generate, atau sematkan tautan sertifikat eksternal.</p>
                </div>

                <div class="p-3 rounded-xl border text-center bg-slate-50 border-slate-200">
                    @if($event->certificate_template_path)
                        <div class="flex items-center justify-center space-x-2 text-emerald-700 font-bold text-xs">
                            <span> TEMPLATE PIAGAM AKTIF</span>
                        </div>
                        <a href="{{ asset('storage/' . $event->certificate_template_path) }}" target="_blank" class="text-[10px] text-slate-400 underline block mt-1 hover:text-slate-600">Lihat Gambar Base Template</a>
                    @else
                        <span class="text-xs font-semibold text-rose-500 block py-1.5 uppercase font-mono bg-rose-50 rounded border border-rose-100">Belum Ada Template Gambar</span>
                    @endif

                    @if($event->certificate_link)
                        <div class="text-[10px] text-emerald-750 font-bold mt-2">
                             Tautan Aktif: <a href="{{ $event->certificate_link }}" target="_blank" class="underline text-emerald-600 hover:text-emerald-800">{{ Str::limit($event->certificate_link, 30) }}</a>
                        </div>
                    @endif
                </div>

                <form action="{{ route('superadmin.events.certificate.upload', $event->id) }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <div>
                        <label class="text-[10px] font-bold text-slate-500 uppercase block mb-1">Unggah Base PNG (Opsional)</label>
                        <input type="file" name="certificate_template" class="w-full p-1.5 border border-slate-200 rounded-xl text-xs bg-white cursor-pointer file:text-xs file:font-bold file:bg-slate-100 file:border-0 file:rounded-md file:px-2" accept=".png">
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-slate-500 uppercase block mb-1">Link Sertifikat Eksternal (Opsional)</label>
                        <input type="url" name="certificate_link" value="{{ $event->certificate_link }}" placeholder="https://drive.google.com/..." class="w-full p-2 border border-slate-200 rounded-xl text-xs bg-white text-slate-700 focus:ring-1 focus:ring-emerald-500 outline-none">
                    </div>
                    <button type="submit" class="w-full py-2 bg-slate-800 hover:bg-black text-white font-bold text-xs rounded-xl uppercase tracking-wider shadow-xs transition-colors">
                         Sinkronkan Gambar & Link Sertifikat
                    </button>
                </form>
            </div>

        </div>
    </div>

    <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 shadow-3xs">
        <div class="flex flex-col sm:flex-row justify-between sm:items-center mb-4 pb-3 border-b gap-2">
            <div>
                <h3 class="text-sm font-bold text-slate-800 flex items-center">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 mr-2"></span>
                    Live Rekapitulasi Dokumen & Manifes Kehadiran ({{ count($recapSubmissions) }} Peserta)
                </h3>
            </div>

            <a href="{{ route('superadmin.events.recap.print', $event->id) }}" target="_blank" class="px-3 py-1.5 bg-slate-800 hover:bg-black text-white font-bold rounded-lg text-xs transition shadow-3xs inline-flex items-center tracking-wide uppercase">
                ️ Cetak / Rekap PDF
            </a>
        </div>

        <div class="overflow-x-auto rounded-xl border border-slate-100">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 text-slate-600 font-bold uppercase border-b border-slate-100 tracking-wider">
                        <th class="p-3.5">Identitas Anggota / Email</th>
                        <th class="p-3.5">Waktu Klaim Tiket</th>
                        <th class="p-3.5">Pembayaran &amp; ACC</th>
                        <th class="p-3.5">Data Rekap Formulir Kustom</th>
                        <th class="p-3.5 text-center">Status Absensi Presensi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700 font-medium">
                    @forelse($recapSubmissions as $sub)
                        <tr class="hover:bg-slate-50/50 transition">
                            <td class="p-3.5">
                                @if($sub->user)
                                    <div class="font-bold text-slate-900 text-sm leading-tight">{{ $sub->user->name }}</div>
                                    <div class="text-[10px] text-slate-400 font-normal mt-0.5">{{ $sub->user->email }}</div>
                                    <span class="inline-block px-1.5 py-0.5 rounded text-[7px] font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-100 uppercase tracking-widest mt-1">Anggota</span>
                                @else
                                    <div class="font-bold text-slate-900 text-sm leading-tight">{{ $sub->guest_name }}</div>
                                    <div class="text-[10px] text-slate-400 font-normal mt-0.5">{{ $sub->guest_email }}</div>
                                    <div class="text-[9px] text-slate-400 font-normal"> {{ $sub->guest_phone }}</div>
                                    <span class="inline-block px-1.5 py-0.5 rounded text-[7px] font-extrabold bg-indigo-50 text-indigo-700 border border-indigo-100 uppercase tracking-widest mt-1">Umum / Tamu</span>
                                @endif
                            </td>
                            <td class="p-3.5 text-slate-500 font-mono text-[11px]">
                                {{ $sub->created_at->format('d M Y') }}
                                <div class="text-[10px] text-slate-400 font-normal mt-0.5">{{ $sub->created_at->format('H:i') }} WIB</div>
                            </td>
                            <td class="p-3.5 space-y-2">
                                <div>
                                    @if($sub->payment_status === 'paid')
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-50 text-emerald-700 border border-emerald-200">LUNAS (Rp {{ number_format($sub->total_amount, 0, ',', '.') }})</span>
                                    @elseif($sub->payment_status === 'free')
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-slate-100 text-slate-600">GRATIS</span>
                                    @elseif($sub->payment_status === 'waiting_approval')
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-indigo-50 text-indigo-700 border border-indigo-200">MENUNGGU ACC</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-amber-50 text-amber-700 border border-amber-200">BELUM BAYAR</span>
                                    @endif
                                </div>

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
                            <td class="p-3.5 space-y-1.5 max-w-xs">
                                @forelse($sub->form_values ?? [] as $val)
                                    <div class="p-2 bg-slate-50 rounded-xl border border-slate-100 text-[11px] leading-normal shadow-3xs">
                                        <span class="text-slate-400 font-extrabold block text-[8px] uppercase tracking-wide">{{ $val['label'] }}:</span>
                                        @if($val['type'] === 'file')
                                            @if(!empty($val['value']))
                                                <a href="{{ asset('storage/' . $val['value']) }}" target="_blank" class="text-emerald-700 font-bold underline hover:text-emerald-900 flex items-center mt-0.5">
                                                     Unduh Dokumen Lampiran
                                                </a>
                                            @else
                                                <span class="text-rose-500 italic font-bold">File Kosong</span>
                                            @endif
                                        @else
                                            <span class="text-slate-800 font-bold">{{ $val['value'] ?? '—' }}</span>
                                        @endif
                                    </div>
                                @empty
                                    <span class="text-slate-400 italic font-normal text-[11px]">Tidak memerlukan isian kolom tambahan.</span>
                                @endforelse
                            </td>
                            <td class="p-3.5 text-center">
                                @if($sub->attended_at)
                                    <span class="px-2.5 py-0.5 font-bold rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px]">
                                         HADIR ({{ date('H:i', strtotime($sub->attended_at)) }} WIB)
                                    </span>
                                @else
                                    <span class="px-2.5 py-0.5 font-bold rounded-full bg-slate-100 text-slate-400 border border-slate-200 text-[11px]">
                                         BELUM PRESENSI
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="p-8 text-center text-slate-400 italic font-normal">
                                Belum ada daftar peserta yang mengklaim tiket masuk untuk event ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>

<script>
    function toggleFormRequirement(method) {
        const container = document.getElementById('require-ticket-container');
        if (method === 'form') {
            container.classList.remove('hidden');
        } else {
            container.classList.add('hidden');
        }
    }

    function copyAttendanceLink() {
        const copyText = document.getElementById("public-attendance-link");
        if (copyText) {
            copyText.select();
            copyText.setSelectionRange(0, 99999);
            navigator.clipboard.writeText(copyText.value)
                .then(() => {
                    alert("Link absensi berhasil disalin!");
                })
                .catch(err => {
                    console.error("Gagal menyalin: ", err);
                });
        }
    }
</script>
@endsection
