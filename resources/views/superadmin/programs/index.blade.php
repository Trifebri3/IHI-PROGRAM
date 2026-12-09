@extends('superadmin.layouts.app')

@section('content')
<div class="max-w-7xl mx-auto p-6">
    <!-- HEADER UTAMA -->
    <div class="flex flex-col sm:flex-row justify-between sm:items-center gap-4 mb-8">
        <div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Manajemen Master Program</h1>
            <p class="text-sm text-slate-500 mt-0.5">Kelola konfigurasi data master program, delegasi admin pelaksana, dan visual aset.</p>
        </div>
        <button onclick="toggleModal('modal-create')" class="bg-emerald-600 hover:bg-emerald-700 text-white px-5 py-2.5 rounded-xl font-bold text-xs uppercase tracking-wider shadow-lg shadow-emerald-200/50 transition-all self-start sm:self-center">
            + Program Baru
        </button>
    </div>

    <!-- NOTIFIKASI SUKSES -->
    @if(session('success'))
        <div class="mb-6 p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl text-xs font-semibold shadow-3xs">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="mb-6 p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl text-xs font-semibold shadow-3xs">
            <ul class="list-disc list-inside space-y-1">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- TABEL DATA MASTER -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-3xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-slate-50/70 text-slate-500 text-[10px] uppercase font-black tracking-widest border-b border-slate-100">
                    <tr>
                        <th class="p-4 w-20 text-center">Visual</th>
                        <th class="p-4">Program</th>
                        <th class="p-4">Admin Pelaksana (PJ)</th>
                        <th class="p-4 w-28 text-center">Status</th>
                        <th class="p-4 w-28 text-center">Pin Beranda</th>
                        <th class="p-4 w-32 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700 text-xs">
                    @forelse($programs as $program)
                    <tr class="hover:bg-slate-50/50 transition-colors">
                        <td class="p-4 text-center">
                            @if($program->logo_path)
                                <img src="{{ asset('storage/'.$program->logo_path) }}" class="w-9 h-9 rounded-xl object-cover border border-slate-200 mx-auto shadow-3xs">
                            @else
                                <div class="w-9 h-9 rounded-xl bg-slate-100 border border-slate-200 text-[10px] font-black text-slate-400 flex items-center justify-center mx-auto">N/A</div>
                            @endif
                        </td>
                        <td class="p-4 font-bold text-slate-800 text-sm">
                            <div class="flex items-center gap-2.5">
                                <span class="w-3.5 h-3.5 rounded-full shrink-0 border border-white shadow-xs ring-1 ring-slate-200"
                                      style="background-color: {{ $program->resolved_theme_color }};"
                                      title="Tone Warna: {{ $program->resolved_theme_color }}"></span>
                                <span>{{ $program->name }}</span>
                            </div>
                        </td>
                        <td class="p-4 text-slate-500 font-medium">
                            @if($program->managers->isNotEmpty())
                                <div class="flex flex-wrap gap-1">
                                    @foreach($program->managers as $m)
                                        <span class="bg-slate-100 text-slate-700 px-2 py-0.5 rounded-md text-[11px]">{{ $m->name }}</span>
                                    @endforeach
                                </div>
                            @else
                                <span class="text-slate-400 italic text-[11px]">Belum ditugaskan</span>
                            @endif
                        </td>
                        <td class="p-4 text-center">
                            <span class="inline-block px-2.5 py-0.5 rounded-md text-[10px] font-extrabold uppercase tracking-wide {{ $program->status == 'published' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200/50' : 'bg-slate-100 text-slate-600' }}">
                                {{ $program->status }}
                            </span>
                        </td>
                        <td class="p-4 text-center">
                            <form action="{{ route('superadmin.programs.pin', $program->id) }}" method="POST">
                                @csrf
                                <button type="submit" class="px-2.5 py-1 rounded-xl text-[9px] font-extrabold transition-all border {{ $program->is_pinned ? 'bg-amber-100 text-amber-700 border-amber-200' : 'bg-slate-50 text-slate-450 border-slate-200 hover:bg-slate-100 hover:text-slate-700' }}">
                                    {{ $program->is_pinned ? ' PINNED' : ' PIN' }}
                                </button>
                            </form>
                        </td>
                        <td class="p-4">
                            <div class="flex items-center justify-center gap-3">
                                <button onclick="editProgram({{ json_encode($program) }})" class="text-emerald-600 hover:text-emerald-800 font-extrabold tracking-wider uppercase text-[10px]">Edit</button>
                                <span class="text-slate-200">|</span>
                                <form action="{{ route('superadmin.programs.destroy', $program->id) }}" method="POST" class="inline">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-rose-600 hover:text-rose-800 font-extrabold tracking-wider uppercase text-[10px]" onclick="return confirm('Apakah Anda yakin ingin menghapus master data program ini?')">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="p-8 text-center text-slate-400 italic bg-slate-50/30">Belum ada data master program yang dibuat.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ==================== MODAL: TAMBAH PROGRAM ==================== -->
<div id="modal-create" class="fixed inset-0 bg-slate-950/40 hidden items-center justify-center z-50 backdrop-blur-xs p-4 animate-fade-in">
    <div class="bg-white w-full max-w-2xl p-6 sm:p-8 rounded-3xl max-h-[90vh] overflow-y-auto shadow-2xl transition-all border border-slate-100">
        <div class="flex justify-between items-center border-b border-slate-100 pb-4 mb-6">
            <h2 class="text-lg font-black text-slate-800 tracking-tight">Tambah Master Program Baru</h2>
            <button onclick="toggleModal('modal-create')" class="text-slate-400 hover:text-slate-600 font-bold text-xs uppercase tracking-wider outline-none">Tutup</button>
        </div>

        <form action="{{ route('superadmin.programs.store') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold uppercase text-slate-500 tracking-wide">Nama Program</label>
                    <input type="text" name="name" class="w-full p-3 border border-slate-200 rounded-xl text-xs bg-slate-50/50 focus:bg-white focus:ring-1 focus:ring-emerald-500 focus:border-emerald-500 transition-all outline-none" placeholder="Contoh: Magang Bakti Pelaksana" required>
                </div>
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold uppercase text-slate-500 tracking-wide">Admin Pelaksana (PJ)</label>
                    <select name="selected_admin_id" class="w-full p-3 border border-slate-200 rounded-xl text-xs bg-slate-50/50 focus:bg-white focus:ring-1 focus:ring-emerald-500 focus:border-emerald-500 transition-all outline-none" required>
                        <option value="">-- Pilih Penanggung Jawab --</option>
                        @foreach($adminPrograms as $admin)
                            <option value="{{ $admin->id }}">{{ $admin->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="space-y-1.5">
                <label class="block text-xs font-bold uppercase text-slate-500 tracking-wide">Deskripsi Lengkap</label>
                <textarea name="description" rows="4" class="w-full p-3 border border-slate-200 rounded-xl text-xs bg-slate-50/50 focus:bg-white focus:ring-1 focus:ring-emerald-500 focus:border-emerald-500 transition-all outline-none resize-none" placeholder="Jelaskan detail cakupan ruang lingkup program kerja..."></textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold uppercase text-slate-500 tracking-wide">Kuota Peserta</label>
                    <input type="number" name="quota" class="w-full p-3 border border-slate-200 rounded-xl text-xs bg-slate-50/50 focus:bg-white focus:ring-1 focus:ring-emerald-500 focus:border-emerald-500 transition-all outline-none" placeholder="50" required>
                </div>
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold uppercase text-slate-500 tracking-wide">Tanggal Mulai</label>
                    <input type="date" name="start_date" class="w-full p-3 border border-slate-200 rounded-xl text-xs bg-slate-50/50 focus:bg-white focus:ring-1 focus:ring-emerald-500 focus:border-emerald-500 transition-all outline-none" required>
                </div>
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold uppercase text-slate-500 tracking-wide">Tanggal Selesai</label>
                    <input type="date" name="end_date" class="w-full p-3 border border-slate-200 rounded-xl text-xs bg-slate-50/50 focus:bg-white focus:ring-1 focus:ring-emerald-500 focus:border-emerald-500 transition-all outline-none" required>
                </div>
            </div>

            <div class="space-y-2 pt-1">
                <label class="block text-xs font-bold uppercase text-slate-500 tracking-wide">Tone Warna Program (Portal &amp; E-Learning)</label>
                <div class="p-3.5 rounded-2xl bg-slate-50/70 border border-slate-200/80 space-y-3">
                    <div class="flex flex-wrap items-center gap-2">
                        @foreach(\App\Support\ProgramTheme::PRESETS as $preset)
                            <button type="button"
                                    onclick="setProgramThemeColor('edit', '{{ $preset['hex'] }}')"
                                    title="{{ $preset['name'] }}"
                                    class="w-7 h-7 rounded-full border-2 border-white shadow-xs ring-1 ring-slate-200 hover:scale-110 transition-transform cursor-pointer"
                                    style="background-color: {{ $preset['hex'] }};"></button>
                        @endforeach
                    </div>
                    <div class="flex flex-wrap items-center gap-3">
                        <input type="color" id="edit_theme_color_picker" value="#059669"
                               oninput="setProgramThemeColor('edit', this.value)"
                               class="w-11 h-9 rounded-lg border border-slate-200 bg-white cursor-pointer p-0.5">
                        <input type="text" name="theme_color" id="edit_theme_color" value="#059669" pattern="^#[0-9A-Fa-f]{6}$"
                               oninput="if(/^#[0-9A-Fa-f]{6}$/.test(this.value)) setProgramThemeColor('edit', this.value)"
                               class="w-28 px-3 py-2 border border-slate-200 rounded-xl text-xs font-mono font-bold uppercase bg-white focus:ring-1 focus:ring-emerald-500 outline-none">
                        <span id="edit_theme_preview" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-[11px] font-bold text-white shadow-xs" style="background-color: #059669;">
                            Pratinjau Tone Program
                        </span>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold uppercase text-slate-500 tracking-wide">Icon / Logo Berkas</label>
                    <input type="file" name="logo" class="w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-[11px] file:font-bold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 transition-all cursor-pointer">
                    <p class="text-[9px] text-slate-400 mt-1 flex items-center gap-1 bg-slate-50 p-2 rounded-lg border border-slate-100/50">
                        <svg class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span><strong>Panduan Logo:</strong> Rasio 1:1 persegi (contoh: <strong>200 x 200 piksel</strong>). JPEG/PNG maks 1MB.</span>
                    </p>
                </div>
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold uppercase text-slate-500 tracking-wide">Banner Halaman</label>
                    <input type="file" name="banner" class="w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-[11px] file:font-bold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 transition-all cursor-pointer">
                    <p class="text-[9px] text-slate-400 mt-1 flex items-center gap-1 bg-slate-50 p-2 rounded-lg border border-slate-100/50">
                        <svg class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span><strong>Panduan Banner:</strong> Rasio lebar 3:1 (contoh: <strong>1200 x 400 piksel</strong>). JPEG/PNG maks 3MB.</span>
                    </p>
                </div>
            </div>

            <div class="space-y-2 pt-1">
                <label class="block text-xs font-bold uppercase text-slate-500 tracking-wide">Tone Warna Program (Portal &amp; E-Learning)</label>
                <div class="p-3.5 rounded-2xl bg-slate-50/70 border border-slate-200/80 space-y-3">
                    <div class="flex flex-wrap items-center gap-2">
                        @foreach(\App\Support\ProgramTheme::PRESETS as $preset)
                            <button type="button"
                                    onclick="setProgramThemeColor('create', '{{ $preset['hex'] }}')"
                                    title="{{ $preset['name'] }}"
                                    class="w-7 h-7 rounded-full border-2 border-white shadow-xs ring-1 ring-slate-200 hover:scale-110 transition-transform cursor-pointer"
                                    style="background-color: {{ $preset['hex'] }};"></button>
                        @endforeach
                    </div>
                    <div class="flex flex-wrap items-center gap-3">
                        <input type="color" id="create_theme_color_picker" value="#059669"
                               oninput="setProgramThemeColor('create', this.value)"
                               class="w-11 h-9 rounded-lg border border-slate-200 bg-white cursor-pointer p-0.5">
                        <input type="text" name="theme_color" id="create_theme_color" value="#059669" pattern="^#[0-9A-Fa-f]{6}$"
                               oninput="if(/^#[0-9A-Fa-f]{6}$/.test(this.value)) setProgramThemeColor('create', this.value)"
                               class="w-28 px-3 py-2 border border-slate-200 rounded-xl text-xs font-mono font-bold uppercase bg-white focus:ring-1 focus:ring-emerald-500 outline-none">
                        <span id="create_theme_preview" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-[11px] font-bold text-white shadow-xs" style="background-color: #059669;">
                            Pratinjau Tone Program
                        </span>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold uppercase text-slate-500 tracking-wide">Status Awal Publikasi</label>
                    <select name="status" class="w-full p-3 border border-slate-200 rounded-xl text-xs bg-slate-50/50 focus:bg-white focus:ring-1 focus:ring-emerald-500 focus:border-emerald-500 transition-all outline-none">
                        <option value="draft">Draft (Sembunyikan dari Publik)</option>
                        <option value="published">Published (Tampilkan di Katalog Pemohon)</option>
                    </select>
                </div>
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold uppercase text-slate-500 tracking-wide">Pin Ke Beranda Utama</label>
                    <select name="is_pinned" class="w-full p-3 border border-slate-200 rounded-xl text-xs bg-slate-50/50 focus:bg-white focus:ring-1 focus:ring-emerald-500 focus:border-emerald-500 transition-all outline-none">
                        <option value="0">Tidak (Sembunyikan dari Sorotan Utama)</option>
                        <option value="1">Ya (Pin sebagai Sorotan Utama Beranda)</option>
                    </select>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100">
                <button type="submit" class="w-full py-3.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold uppercase tracking-wider text-xs transition-colors shadow-sm shadow-emerald-200">
                    Simpan & Terbitkan Program
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ==================== MODAL: EDIT PROGRAM ==================== -->
<div id="modal-edit" class="fixed inset-0 bg-slate-950/40 hidden items-center justify-center z-50 backdrop-blur-xs p-4 animate-fade-in">
    <div class="bg-white w-full max-w-2xl p-6 sm:p-8 rounded-3xl max-h-[90vh] overflow-y-auto shadow-2xl transition-all border border-slate-100">
        <div class="flex justify-between items-center border-b border-slate-100 pb-4 mb-6">
            <h2 class="text-lg font-black text-slate-800 tracking-tight">Perbarui Master Data Program</h2>
            <button onclick="toggleModal('modal-edit')" class="text-slate-400 hover:text-slate-600 font-bold text-xs uppercase tracking-wider outline-none">Tutup</button>
        </div>

        <form id="editForm" method="POST" enctype="multipart/form-data" class="space-y-5">
            @csrf @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold uppercase text-slate-500 tracking-wide">Nama Program</label>
                    <input type="text" name="name" id="edit_name" class="w-full p-3 border border-slate-200 rounded-xl text-xs bg-slate-50/50 focus:bg-white focus:ring-1 focus:ring-emerald-500 focus:border-emerald-500 transition-all outline-none" required>
                </div>
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold uppercase text-slate-500 tracking-wide">Admin Pelaksana (PJ)</label>
                    <select name="selected_admin_id" id="edit_admin" class="w-full p-3 border border-slate-200 rounded-xl text-xs bg-slate-50/50 focus:bg-white focus:ring-1 focus:ring-emerald-500 focus:border-emerald-500 transition-all outline-none" required>
                        @foreach($adminPrograms as $admin)
                            <option value="{{ $admin->id }}">{{ $admin->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="space-y-1.5">
                <label class="block text-xs font-bold uppercase text-slate-500 tracking-wide">Deskripsi Program</label>
                <textarea name="description" id="edit_description" rows="4" class="w-full p-3 border border-slate-200 rounded-xl text-xs bg-slate-50/50 focus:bg-white focus:ring-1 focus:ring-emerald-500 focus:border-emerald-500 transition-all outline-none resize-none"></textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold uppercase text-slate-500 tracking-wide">Kuota Instansi</label>
                    <input type="number" name="quota" id="edit_quota" class="w-full p-3 border border-slate-200 rounded-xl text-xs bg-slate-50/50 focus:bg-white focus:ring-1 focus:ring-emerald-500 focus:border-emerald-500 transition-all outline-none">
                </div>
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold uppercase text-slate-500 tracking-wide">Tanggal Mulai</label>
                    <input type="date" name="start_date" id="edit_start_date" class="w-full p-3 border border-slate-200 rounded-xl text-xs bg-slate-50/50 focus:bg-white focus:ring-1 focus:ring-emerald-500 focus:border-emerald-500 transition-all outline-none">
                </div>
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold uppercase text-slate-500 tracking-wide">Tanggal Selesai</label>
                    <input type="date" name="end_date" id="edit_end_date" class="w-full p-3 border border-slate-200 rounded-xl text-xs bg-slate-50/50 focus:bg-white focus:ring-1 focus:ring-emerald-500 focus:border-emerald-500 transition-all outline-none">
                </div>
            </div>

            <div class="space-y-2 pt-1">
                <label class="block text-xs font-bold uppercase text-slate-500 tracking-wide">Tone Warna Program (Portal &amp; E-Learning)</label>
                <div class="p-3.5 rounded-2xl bg-slate-50/70 border border-slate-200/80 space-y-3">
                    <div class="flex flex-wrap items-center gap-2">
                        @foreach(\App\Support\ProgramTheme::PRESETS as $preset)
                            <button type="button"
                                    onclick="setProgramThemeColor('create', '{{ $preset['hex'] }}')"
                                    title="{{ $preset['name'] }}"
                                    class="w-7 h-7 rounded-full border-2 border-white shadow-xs ring-1 ring-slate-200 hover:scale-110 transition-transform cursor-pointer"
                                    style="background-color: {{ $preset['hex'] }};"></button>
                        @endforeach
                    </div>
                    <div class="flex flex-wrap items-center gap-3">
                        <input type="color" id="create_theme_color_picker" value="#059669"
                               oninput="setProgramThemeColor('create', this.value)"
                               class="w-11 h-9 rounded-lg border border-slate-200 bg-white cursor-pointer p-0.5">
                        <input type="text" name="theme_color" id="create_theme_color" value="#059669" pattern="^#[0-9A-Fa-f]{6}$"
                               oninput="if(/^#[0-9A-Fa-f]{6}$/.test(this.value)) setProgramThemeColor('create', this.value)"
                               class="w-28 px-3 py-2 border border-slate-200 rounded-xl text-xs font-mono font-bold uppercase bg-white focus:ring-1 focus:ring-emerald-500 outline-none">
                        <span id="create_theme_preview" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-[11px] font-bold text-white shadow-xs" style="background-color: #059669;">
                            Pratinjau Tone Program
                        </span>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold uppercase text-slate-500 tracking-wide">Status Sinkronisasi</label>
                    <select name="status" id="edit_status" class="w-full p-3 border border-slate-200 rounded-xl text-xs bg-slate-50/50 focus:bg-white focus:ring-1 focus:ring-emerald-500 focus:border-emerald-500 transition-all outline-none">
                        <option value="draft">Draft</option>
                        <option value="published">Published</option>
                    </select>
                </div>
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold uppercase text-slate-500 tracking-wide">Pin Ke Beranda Utama</label>
                    <select name="is_pinned" id="edit_is_pinned" class="w-full p-3 border border-slate-200 rounded-xl text-xs bg-slate-50/50 focus:bg-white focus:ring-1 focus:ring-emerald-500 focus:border-emerald-500 transition-all outline-none">
                        <option value="0">Tidak</option>
                        <option value="1">Ya</option>
                    </select>
                </div>
            </div>

            <div class="space-y-2 pt-1">
                <label class="block text-xs font-bold uppercase text-slate-500 tracking-wide">Tone Warna Program (Portal &amp; E-Learning)</label>
                <div class="p-3.5 rounded-2xl bg-slate-50/70 border border-slate-200/80 space-y-3">
                    <div class="flex flex-wrap items-center gap-2">
                        @foreach(\App\Support\ProgramTheme::PRESETS as $preset)
                            <button type="button"
                                    onclick="setProgramThemeColor('edit', '{{ $preset['hex'] }}')"
                                    title="{{ $preset['name'] }}"
                                    class="w-7 h-7 rounded-full border-2 border-white shadow-xs ring-1 ring-slate-200 hover:scale-110 transition-transform cursor-pointer"
                                    style="background-color: {{ $preset['hex'] }};"></button>
                        @endforeach
                    </div>
                    <div class="flex flex-wrap items-center gap-3">
                        <input type="color" id="edit_theme_color_picker" value="#059669"
                               oninput="setProgramThemeColor('edit', this.value)"
                               class="w-11 h-9 rounded-lg border border-slate-200 bg-white cursor-pointer p-0.5">
                        <input type="text" name="theme_color" id="edit_theme_color" value="#059669" pattern="^#[0-9A-Fa-f]{6}$"
                               oninput="if(/^#[0-9A-Fa-f]{6}$/.test(this.value)) setProgramThemeColor('edit', this.value)"
                               class="w-28 px-3 py-2 border border-slate-200 rounded-xl text-xs font-mono font-bold uppercase bg-white focus:ring-1 focus:ring-emerald-500 outline-none">
                        <span id="edit_theme_preview" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-[11px] font-bold text-white shadow-xs" style="background-color: #059669;">
                            Pratinjau Tone Program
                        </span>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold uppercase text-slate-500 tracking-wide">Perbarui Icon / Logo (Opsional)</label>
                    <input type="file" name="logo" class="w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-[11px] file:font-bold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 transition-all cursor-pointer">
                    <p class="text-[9px] text-slate-400 mt-1 flex items-center gap-1 bg-slate-50 p-2 rounded-lg border border-slate-100/50">
                        <svg class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span><strong>Panduan Logo:</strong> Rasio 1:1 persegi (contoh: <strong>200 x 200 piksel</strong>). JPEG/PNG maks 1MB.</span>
                    </p>
                </div>
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold uppercase text-slate-500 tracking-wide">Perbarui Banner Halaman (Opsional)</label>
                    <input type="file" name="banner" class="w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-[11px] file:font-bold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 transition-all cursor-pointer">
                    <p class="text-[9px] text-slate-400 mt-1 flex items-center gap-1 bg-slate-50 p-2 rounded-lg border border-slate-100/50">
                        <svg class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span><strong>Panduan Banner:</strong> Rasio lebar 3:1 (contoh: <strong>1200 x 400 piksel</strong>). JPEG/PNG maks 3MB.</span>
                    </p>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100">
                <button type="submit" class="w-full py-3.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold uppercase tracking-wider text-xs transition-colors shadow-sm shadow-emerald-200">
                    Simpan Perubahan Data
                </button>
            </div>
        </form>
    </div>
</div>

<!-- JAVASCRIPT LOGIC CONTROLLER -->
<script>
    function toggleModal(id) {
        const targetModal = document.getElementById(id);
        if (targetModal) {
            targetModal.classList.toggle('hidden');
            targetModal.classList.toggle('flex');
        }
    }

    function setProgramThemeColor(prefix, hex) {
        const clean = (/^#[0-9A-Fa-f]{6}$/.test(hex || '')) ? hex.toLowerCase() : '#059669';
        const picker = document.getElementById(prefix + '_theme_color_picker');
        const input = document.getElementById(prefix + '_theme_color');
        const preview = document.getElementById(prefix + '_theme_preview');
        if (picker) picker.value = clean;
        if (input) input.value = clean;
        if (preview) preview.style.backgroundColor = clean;
    }

    function editProgram(p) {
        document.getElementById('editForm').action = '/superadmin/programs/' + p.id;
        document.getElementById('edit_name').value = p.name || '';
        document.getElementById('edit_quota').value = p.quota || 0;
        document.getElementById('edit_description').value = p.description || '';
        document.getElementById('edit_status').value = p.status || 'draft';
        document.getElementById('edit_is_pinned').value = p.is_pinned ? '1' : '0';
        setProgramThemeColor('edit', p.theme_color || '#059669');

        // Format tanggal standar database Y-m-d ke input form HTML
        if(p.start_date) {
            document.getElementById('edit_start_date').value = p.start_date.split('T')[0];
        }
        if(p.end_date) {
            document.getElementById('edit_end_date').value = p.end_date.split('T')[0];
        }

        // Mapping relasi ID admin pelaksana
        if (p.managers && p.managers.length > 0) {
            document.getElementById('edit_admin').value = p.managers[0].id;
        } else {
            document.getElementById('edit_admin').value = '';
        }

        toggleModal('modal-edit');
    }
</script>
@endsection
