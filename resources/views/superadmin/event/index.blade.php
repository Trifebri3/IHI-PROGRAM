@extends('superadmin.layouts.app')
@section('title', 'Manajemen Event & Seminar')
@section('content')
<div class="py-6 max-w-7xl mx-auto space-y-6 px-4 sm:px-6 lg:px-8">

    <!-- Header Ramah Pengguna -->
    <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <span class="inline-block text-[10px] font-black text-emerald-700 bg-emerald-50 border border-emerald-200 px-3 py-1 rounded-full uppercase tracking-wider">
                Pusat Acara, Seminar &amp; Tiket
            </span>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight mt-2">Kelola Event, Seminar &amp; Sosialisasi</h1>
            <p class="text-xs text-slate-500 mt-1 max-w-2xl leading-relaxed">
                Buat acara baru dengan langkah mudah. Tiket elektronik (E-Tiket) dan piagam dapat terkirim otomatis ke Email &amp; WhatsApp peserta.
            </p>
        </div>
        <div class="flex flex-wrap gap-2 shrink-0">
            <button type="button" onclick="showEventsView('list')" id="btn-view-list" class="px-4 py-2.5 rounded-xl text-xs font-extrabold transition cursor-pointer bg-slate-900 text-white">
                Daftar Acara ({{ count($events) }})
            </button>
            <button type="button" onclick="showEventsView('create')" id="btn-view-create" class="px-5 py-2.5 rounded-xl text-xs font-extrabold transition cursor-pointer bg-emerald-600 hover:bg-emerald-700 text-white shadow-sm">
                + Buat Acara Baru
            </button>
        </div>
    </div>

    <!-- BAGIAN 1: DAFTAR ACARA -->
    <div id="panel-events-list" class="bg-white p-6 sm:p-8 rounded-3xl shadow-sm border border-slate-200/80 space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-100 pb-4">
            <div>
                <h2 class="text-base font-black text-slate-900">Daftar Acara yang Sudah Dibuat</h2>
                <p class="text-xs text-slate-400">Klik <strong>Kelola Acara</strong> untuk melihat pendaftar, menyetujui (ACC) bukti transfer, membuka absensi, atau mengatur piagam.</p>
            </div>
        </div>

        <div class="overflow-x-auto rounded-2xl border border-slate-100">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 text-slate-600 font-bold uppercase border-b border-slate-100">
                        <th class="p-3.5">Nama &amp; Jenis Acara</th>
                        <th class="p-3.5">Jadwal &amp; Tempat</th>
                        <th class="p-3.5 text-center">Harga &amp; Cara Daftar</th>
                        <th class="p-3.5 text-center">Kuota Peserta</th>
                        <th class="p-3.5 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                    @forelse($events as $ev)
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="p-3.5 space-y-1.5">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="px-2 py-0.5 rounded-md text-[9px] font-black uppercase bg-slate-100 text-slate-700">{{ strtoupper($ev->event_category ?? 'EVENT') }}</span>
                                    <span class="px-2 py-0.5 rounded-md text-[9px] font-black uppercase {{ ($ev->event_mode ?? 'offline') === 'online' ? 'bg-sky-50 text-sky-700 border border-sky-200' : 'bg-slate-50 text-slate-600 border border-slate-200' }}">{{ strtoupper($ev->event_mode ?? 'OFFLINE') }}</span>
                                    <span class="px-2 py-0.5 rounded-md text-[9px] font-black uppercase {{ ($ev->status ?? 'published') === 'published' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">{{ ($ev->status ?? 'published') === 'published' ? 'Tayang' : ucfirst($ev->status) }}</span>
                                </div>
                                <div class="font-extrabold text-slate-900 text-sm">{{ $ev->title }}</div>
                                @if($ev->banner_path)
                                    <a href="{{ asset('storage/'.$ev->banner_path) }}" target="_blank" class="inline-block text-[10px] font-bold text-emerald-700 hover:underline">Lihat Gambar Brosur ↗</a>
                                @endif
                            </td>

                            <td class="p-3.5 space-y-1">
                                <div class="font-bold text-slate-800">{{ date('d M Y', strtotime($ev->event_date)) }}</div>
                                <div class="text-[11px] text-slate-500">{{ $ev->event_time }} WIB</div>
                                <div class="text-[11px] text-emerald-700 font-bold max-w-[200px] truncate">{{ $ev->location }}</div>
                            </td>

                            <td class="p-3.5 text-center space-y-1.5">
                                <div>
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black {{ ($ev->ticket_price ?? 0) > 0 ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' }}">
                                        {{ ($ev->ticket_price ?? 0) > 0 ? 'Rp ' . number_format($ev->ticket_price, 0, ',', '.') : 'Gratis' }}
                                    </span>
                                </div>
                                <div class="text-[10px] font-bold text-slate-500">
                                    @if($ev->registration_type === 'form_ihi')
                                        Form IHI
                                    @elseif($ev->registration_type === 'identity_required')
                                        Wajib Identitas
                                    @elseif($ev->registration_type === 'logged_in')
                                        Wajib Akun
                                    @elseif($ev->registration_type === 'external')
                                        Link Luar
                                    @else
                                        Bebas Daftar
                                    @endif
                                </div>
                            </td>

                            <td class="p-3.5 text-center">
                                <div class="font-black text-slate-900 text-sm">{{ $ev->registrations_count }} / {{ $ev->quota }}</div>
                                <span class="text-[10px] text-slate-400">Terdaftar</span>
                            </td>

                            <td class="p-3.5">
                                <div class="flex flex-wrap items-center justify-center gap-2">
                                    <a href="{{ route('superadmin.events.dashboard', $ev->id) }}" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-[10px] uppercase tracking-wide rounded-lg transition">
                                        Kelola Acara
                                    </a>
                                    <a href="{{ route('public.events.show', $ev->slug ?: $ev->id) }}" target="_blank" class="px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[10px] rounded-lg transition">
                                        Lihat ↗
                                    </a>
                                    <form action="{{ route('superadmin.events.delete', $ev->id) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus acara ini?')" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 rounded-lg text-[10px] font-bold transition cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="p-12 text-center space-y-3">
                                <img src="{{ asset('images/icons/empty-material.webp') }}" alt="Belum Ada Acara" width="72" height="72" decoding="async" class="w-16 h-16 mx-auto object-contain ihi-icon-interactive">
                                <div class="text-sm font-bold text-slate-700">Belum Ada Acara atau Seminar</div>
                                <p class="text-xs text-slate-400">Klik tombol <strong>+ Buat Acara Baru</strong> di kanan atas untuk memulai.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- BAGIAN 2: FORM BUAT ACARA BARU (PANDUAN 4 LANGKAH MUDAH) -->
    <div id="panel-events-create" class="hidden">
        <form id="event-form" action="{{ route('superadmin.events.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf

            <!-- Langkah 1: Info Dasar -->
            <div class="bg-white p-6 sm:p-8 rounded-3xl border border-slate-200/80 shadow-sm space-y-5">
                <div class="flex items-start gap-3 border-b border-slate-100 pb-4">
                    <span class="w-8 h-8 rounded-xl bg-emerald-600 text-white font-black text-sm flex items-center justify-center shrink-0">1</span>
                    <div>
                        <h2 class="text-base font-black text-slate-900">Informasi Dasar Acara</h2>
                        <p class="text-xs text-slate-500">Isi nama acara, jenis kegiatan, kapan waktunya, dan di mana tempatnya.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Nama / Judul Acara <span class="text-rose-500">*</span></label>
                        <input type="text" name="title" placeholder="Contoh: Seminar Nasional Lingkungan Hidup 2026" class="w-full p-3 border border-slate-200 rounded-xl text-xs focus:ring-1 focus:ring-emerald-500 outline-none" required>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Jenis Kegiatan</label>
                        <select name="event_category" class="w-full p-3 border border-slate-200 rounded-xl text-xs bg-white font-semibold">
                            <option value="event">Event Umum</option>
                            <option value="seminar">Seminar</option>
                            <option value="sosialisasi">Sosialisasi</option>
                            <option value="workshop">Workshop / Pelatihan</option>
                            <option value="webinar">Webinar</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Cara Pelaksanaan</label>
                        <select name="event_mode" id="event_mode_select" onchange="toggleOnlineFields(this.value)" class="w-full p-3 border border-slate-200 rounded-xl text-xs bg-white font-semibold">
                            <option value="offline">Datang Langsung (Offline)</option>
                            <option value="online">Online lewat Zoom / Google Meet (Auto Kirim Undangan Email)</option>
                            <option value="hybrid">Gabungan (Online &amp; Offline / Hybrid)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Tanggal Acara <span class="text-rose-500">*</span></label>
                        <input type="date" name="event_date" class="w-full p-3 border border-slate-200 rounded-xl text-xs" required>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Jam Mulai <span class="text-rose-500">*</span></label>
                        <input type="time" name="event_time" class="w-full p-3 border border-slate-200 rounded-xl text-xs" required>
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Tempat / Lokasi Acara <span class="text-rose-500">*</span></label>
                        <input type="text" name="location" placeholder="Contoh: Aula Gedung IHI Jakarta atau Zoom Meeting" class="w-full p-3 border border-slate-200 rounded-xl text-xs" required>
                    </div>

                    <div id="online_meeting_wrap" class="md:col-span-2 hidden p-4 bg-sky-50/70 rounded-2xl border border-sky-200 space-y-3">
                        <div>
                            <label class="block text-xs font-bold text-sky-900 mb-1">Link Ruang Meeting Online (Zoom / Google Meet)</label>
                            <input type="url" name="online_meeting_link" placeholder="https://zoom.us/j/... atau https://meet.google.com/..." class="w-full p-3 border border-sky-200 rounded-xl text-xs bg-white">
                            <p class="text-[11px] text-sky-700 mt-1">Link ini otomatis dikirim ke email peserta sebagai undangan resmi setelah mereka mendaftar.</p>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-sky-900 mb-1">Judul Email Undangan (Opsional)</label>
                            <input type="text" name="invitation_subject" placeholder="Contoh: Undangan Resmi Mengikuti {judul_event}" class="w-full p-2.5 border border-sky-200 rounded-xl text-xs bg-white">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-sky-900 mb-1">Kata-Kata Isi Undangan Email (Opsional)</label>
                            <textarea name="invitation_body" rows="3" placeholder="Contoh: Halo {nama}, terima kasih sudah mendaftar. Silakan klik link berikut pada {tanggal} jam {waktu} WIB: {link_meeting}" class="w-full p-2.5 border border-sky-200 rounded-xl text-xs bg-white"></textarea>
                            <p class="text-[10px] text-sky-700 mt-1">Kata otomatis yang bisa dipakai: <code>{nama}</code>, <code>{judul_event}</code>, <code>{tanggal}</code>, <code>{waktu}</code>, <code>{link_meeting}</code>, <code>{nomor_tiket}</code>.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Langkah 2: Kuota, Harga & Rekening -->
            <div class="bg-white p-6 sm:p-8 rounded-3xl border border-slate-200/80 shadow-sm space-y-5">
                <div class="flex items-start gap-3 border-b border-slate-100 pb-4">
                    <span class="w-8 h-8 rounded-xl bg-emerald-600 text-white font-black text-sm flex items-center justify-center shrink-0">2</span>
                    <div>
                        <h2 class="text-base font-black text-slate-900">Kuota Peserta &amp; Harga Tiket</h2>
                        <p class="text-xs text-slate-500">Tentukan maksimal jumlah peserta. Jika gratis cukup isi angka 0 pada harga tiket.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Maksimal Peserta (Kuota) <span class="text-rose-500">*</span></label>
                        <input type="number" name="quota" value="100" min="1" class="w-full p-3 border border-slate-200 rounded-xl text-xs font-bold" required>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Harga Tiket (Rp)</label>
                        <input type="number" name="ticket_price" id="ticket_price_input" value="0" min="0" oninput="toggleBankAccountFields(this.value)" class="w-full p-3 border border-slate-200 rounded-xl text-xs font-bold">
                        <p class="text-[10px] text-slate-400 mt-1">Isi <strong>0</strong> jika acara ini Gratis.</p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Status Publikasi</label>
                        <select name="status" class="w-full p-3 border border-slate-200 rounded-xl text-xs bg-white font-bold">
                            <option value="published">Langsung Tayang (Buka Umum)</option>
                            <option value="draft">Simpan Konsep Dulu (Draft)</option>
                            <option value="closed">Tutup Pendaftaran</option>
                        </select>
                    </div>
                </div>

                <div id="bank_account_wrap" class="hidden p-4 bg-amber-50/60 rounded-2xl border border-amber-200 space-y-3">
                    <div>
                        <span class="block text-xs font-black text-amber-900">Info Rekening Tujuan Pembayaran</span>
                        <p class="text-[11px] text-amber-800/80">Karena tiket berbayar, peserta wajib transfer ke rekening ini, mengunggah bukti bayar, lalu menunggu ACC dari Anda.</p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <input type="text" name="bank_name" placeholder="Nama Bank (Cth: BSI / BCA / Mandiri)" class="w-full p-2.5 border border-amber-200 rounded-xl text-xs bg-white">
                        <input type="text" name="bank_account_number" placeholder="Nomor Rekening" class="w-full p-2.5 border border-amber-200 rounded-xl text-xs bg-white font-mono">
                        <input type="text" name="bank_account_name" placeholder="Atas Nama Rekening" class="w-full p-2.5 border border-amber-200 rounded-xl text-xs bg-white">
                    </div>
                </div>
            </div>

            <!-- Langkah 3: Cara Peserta Mendaftar & Form IHI -->
            <div class="bg-white p-6 sm:p-8 rounded-3xl border border-slate-200/80 shadow-sm space-y-5">
                <div class="flex items-start gap-3 border-b border-slate-100 pb-4">
                    <span class="w-8 h-8 rounded-xl bg-emerald-600 text-white font-black text-sm flex items-center justify-center shrink-0">3</span>
                    <div>
                        <h2 class="text-base font-black text-slate-900">Cara Peserta Mendaftar</h2>
                        <p class="text-xs text-slate-500">Pilih apakah peserta bebas daftar, mengisi Form IHI buatan Anda, wajib mengisi identitas, atau wajib login.</p>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Tipe Registrasi Peserta</label>
                    <select name="registration_type" id="registration_type" onchange="toggleRegistrationModeFields(this.value)" class="w-full p-3 border border-slate-200 rounded-xl text-xs bg-white font-bold">
                        <option value="public">Terbuka Umum (Peserta cukup isi Nama, Email, No. WA)</option>
                        <option value="form_ihi">Form IHI (Buat Pertanyaan Formulir Sendiri Langsung di Sini)</option>
                        <option value="identity_required">Wajib Masukkan Identitas Lengkap (No. KTP/NIK &amp; Asal Instansi)</option>
                        <option value="logged_in">Wajib Daftar / Masuk Akun Portal IHI Terlebih Dahulu</option>
                        <option value="external">Arahkan ke Link Pendaftaran Luar (Google Form / Link Mitra)</option>
                    </select>
                </div>

                <div id="external_link_container" class="hidden">
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Alamat Link Pendaftaran Luar</label>
                    <input type="url" name="external_link" id="external_link" placeholder="https://forms.gle/... atau https://wa.me/..." class="w-full p-3 border border-slate-200 rounded-xl text-xs">
                </div>

                <div id="form_ihi_builder_container" class="hidden p-5 bg-emerald-50/70 rounded-2xl border border-emerald-200 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="block text-xs font-black text-emerald-900">Susun Pertanyaan Form IHI</span>
                            <span class="text-[11px] text-emerald-700">Tambahkan pertanyaan yang perlu dijawab peserta saat mendaftar.</span>
                        </div>
                        <button type="button" onclick="addIhiFormFieldRow()" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold cursor-pointer">
                            + Tambah Pertanyaan
                        </button>
                    </div>
                    <div id="form_ihi_fields_list" class="space-y-2.5"></div>
                </div>
            </div>

            <!-- Langkah 4: Brosur, Penjelasan & Otomatisasi -->
            <div class="bg-white p-6 sm:p-8 rounded-3xl border border-slate-200/80 shadow-sm space-y-5">
                <div class="flex items-start gap-3 border-b border-slate-100 pb-4">
                    <span class="w-8 h-8 rounded-xl bg-emerald-600 text-white font-black text-sm flex items-center justify-center shrink-0">4</span>
                    <div>
                        <h2 class="text-base font-black text-slate-900">Brosur, Penjelasan Acara &amp; Pengiriman Otomatis</h2>
                        <p class="text-xs text-slate-500">Lengkapi brosur dan deskripsi agar peserta mendapat informasi yang jelas sebelum mendaftar.</p>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Gambar Brosur / Pamflet (Opsional)</label>
                    <input type="file" name="banner" accept="image/*" class="w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 cursor-pointer">
                    <link href="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.snow.css" rel="stylesheet" />
                    <script src="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.js"></script>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Penjelasan Lengkap Acara</label>
                    <div id="event-description-editor" class="h-36 bg-slate-50/50 rounded-xl text-xs"></div>
                    <input type="hidden" name="description" id="hidden-event-description">
                </div>

                <div class="p-4 bg-slate-50 rounded-2xl border border-slate-200 space-y-2 text-xs font-semibold text-slate-700">
                    <span class="block text-[11px] font-black uppercase text-slate-500 mb-1">Pengiriman Otomatis</span>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="whatsapp_notification_enabled" value="1" checked class="rounded text-emerald-600"> Kirim E-Tiket &amp; Piagam otomatis ke WhatsApp peserta
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="email_notification_enabled" value="1" checked class="rounded text-emerald-600"> Kirim E-Tiket &amp; Undangan otomatis ke Email peserta
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="auto_share_certificate" value="1" checked class="rounded text-emerald-600"> Otomatis bagikan link Piagam setelah peserta mengisi kehadiran
                    </label>
                </div>

                <div class="flex flex-wrap items-center justify-end gap-3 pt-2">
                    <button type="button" onclick="showEventsView('list')" class="px-5 py-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="px-7 py-3.5 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white font-black text-xs rounded-xl uppercase tracking-wider shadow-md cursor-pointer">
                        Simpan &amp; Terbitkan Acara &rarr;
                    </button>
                </div>
            </div>
        </form>
    </div>

</div>

<script>
    function showEventsView(mode) {
        const listPanel = document.getElementById('panel-events-list');
        const createPanel = document.getElementById('panel-events-create');
        const btnList = document.getElementById('btn-view-list');
        const btnCreate = document.getElementById('btn-view-create');

        if (mode === 'create') {
            listPanel.classList.add('hidden');
            createPanel.classList.remove('hidden');
            btnCreate.classList.add('ring-2', 'ring-emerald-300');
            btnList.classList.remove('bg-slate-900', 'text-white');
            btnList.classList.add('bg-slate-100', 'text-slate-700');
        } else {
            createPanel.classList.add('hidden');
            listPanel.classList.remove('hidden');
            btnCreate.classList.remove('ring-2', 'ring-emerald-300');
            btnList.classList.add('bg-slate-900', 'text-white');
            btnList.classList.remove('bg-slate-100', 'text-slate-700');
        }
    }

    function toggleOnlineFields(mode) {
        const wrap = document.getElementById('online_meeting_wrap');
        if (!wrap) return;
        if (mode === 'online' || mode === 'hybrid') {
            wrap.classList.remove('hidden');
        } else {
            wrap.classList.add('hidden');
        }
    }

    function toggleBankAccountFields(price) {
        const wrap = document.getElementById('bank_account_wrap');
        if (!wrap) return;
        if (parseInt(price || '0', 10) > 0) {
            wrap.classList.remove('hidden');
        } else {
            wrap.classList.add('hidden');
        }
    }

    let ihiFormFieldIdx = 0;

    function addIhiFormFieldRow() {
        const list = document.getElementById('form_ihi_fields_list');
        if (!list) return;
        const idx = ihiFormFieldIdx++;
        const row = document.createElement('div');
        row.className = 'p-3.5 bg-white rounded-xl border border-emerald-200 space-y-2 shadow-3xs';
        row.innerHTML =
            '<div class="grid grid-cols-1 sm:grid-cols-3 gap-2">' +
                '<input type="text" name="form_ihi_fields[' + idx + '][name]" placeholder="Contoh: Asal Sekolah / Pekerjaan" class="sm:col-span-2 p-2.5 border border-slate-200 rounded-lg text-xs" required>' +
                '<select name="form_ihi_fields[' + idx + '][type]" onchange="toggleIhiOptionsInput(this, ' + idx + ')" class="p-2.5 border border-slate-200 rounded-lg text-xs font-semibold bg-white">' +
                    '<option value="text">Jawaban Singkat</option>' +
                    '<option value="textarea">Jawaban Panjang (Paragraf)</option>' +
                    '<option value="number">Angka</option>' +
                    '<option value="select">Pilihan Dropdown</option>' +
                    '<option value="file">Upload Berkas</option>' +
                '</select>' +
            '</div>' +
            '<div id="ihi_options_wrap_' + idx + '" class="hidden">' +
                '<input type="text" name="form_ihi_fields[' + idx + '][options]" placeholder="Pilihan dipisah koma (Contoh: Pelajar, Mahasiswa, Umum)" class="w-full p-2.5 border border-slate-200 rounded-lg text-xs">' +
            '</div>' +
            '<div class="flex items-center justify-between pt-1">' +
                '<label class="flex items-center gap-1.5 text-xs font-bold text-slate-600 cursor-pointer">' +
                    '<input type="checkbox" name="form_ihi_fields[' + idx + '][required]" value="1" checked class="rounded text-emerald-600"> Wajib Diisi Peserta' +
                '</label>' +
                '<button type="button" onclick="this.closest(\'.p-3\\\\.5\').remove()" class="text-xs font-bold text-rose-600 hover:underline cursor-pointer">Hapus Pertanyaan</button>' +
            '</div>';
        list.appendChild(row);
    }

    function toggleIhiOptionsInput(selectEl, idx) {
        const wrap = document.getElementById('ihi_options_wrap_' + idx);
        if (!wrap) return;
        if (selectEl.value === 'select') {
            wrap.classList.remove('hidden');
        } else {
            wrap.classList.add('hidden');
        }
    }

    function toggleRegistrationModeFields(value) {
        const extContainer = document.getElementById('external_link_container');
        const extInput = document.getElementById('external_link');
        const formIhiContainer = document.getElementById('form_ihi_builder_container');

        if (value === 'external') {
            extContainer.classList.remove('hidden');
            extInput.setAttribute('required', 'required');
        } else {
            extContainer.classList.add('hidden');
            extInput.removeAttribute('required');
            extInput.value = '';
        }

        if (value === 'form_ihi') {
            formIhiContainer.classList.remove('hidden');
            const list = document.getElementById('form_ihi_fields_list');
            if (list && list.children.length === 0) {
                addIhiFormFieldRow();
            }
        } else {
            formIhiContainer.classList.add('hidden');
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        const quill = new Quill('#event-description-editor', {
            theme: 'snow',
            placeholder: 'Ceritakan tentang acara ini, siapa pembicaranya, dan manfaat bagi peserta...'
        });

        const form = document.getElementById('event-form');
        if (form) {
            form.addEventListener('submit', function() {
                document.getElementById('hidden-event-description').value = quill.root.innerHTML;
            });
        }
    });
</script>
@endsection
