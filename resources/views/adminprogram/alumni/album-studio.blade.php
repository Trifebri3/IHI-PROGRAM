@extends('adminprogram.layouts.app')

@section('title', 'Studio Layout Album Alumni')

@section('content')
@php
    $cfg = array_merge(\App\Models\AlumniAlbumTemplate::defaultLayoutConfig(), $activeTemplate->layout_config ?? []);
    $sampleAlumni = $alumniList->take(6)->map(function ($item) {
        return [
            'name' => $item->user?->name ?? 'Nama Alumni',
            'nia' => $item->user?->alumniProfile?->alumni_number ?? 'ALM202600001',
            'program' => ($item->alumniProgram?->name ?? 'Program IHI') . ' (' . ($item->alumniProgram?->year ?? date('Y')) . ')',
            'predikat' => $item->extra_info['predikat'] ?? 'Lulus Terbaik',
            'bio' => \Illuminate\Support\Str::limit($item->user?->alumniProfile?->bio ?? 'Aktif berkontribusi dalam ekosistem hijau Institut Hijau Indonesia.', 90),
            'photo' => $item->user?->profile_photo_url ?? asset('images/icons/welcome.webp'),
        ];
    })->values();
@endphp

<div class="space-y-6">
    <!-- Top Header -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <span class="text-[10px] font-black uppercase tracking-widest text-indigo-700 bg-indigo-50 border border-indigo-200 px-2.5 py-1 rounded-full">
                Album Design Studio
            </span>
            <h1 class="text-2xl font-black text-slate-900 mt-1.5">Cetak &amp; Atur Layout Album Alumni</h1>
            <p class="text-xs text-slate-500">Atur warna, jumlah kolom, gaya kartu, serta urutan elemen secara visual sebelum mencetak Album Alumni (PDF).</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('adminprogram.alumni.index') }}" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold">
                &larr; Kembali ke Manajemen Alumni
            </a>
            <a id="btn-print-album" href="{{ route('adminprogram.alumni.album_print', ['template_id' => $activeTemplate->id, 'program_id' => request('program_id')]) }}" target="_blank" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black uppercase tracking-wider shadow-sm">
                Cetak / Simpan PDF Album &rarr;
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
        <!-- PANEL KIRI: KONTROL DESIGN ALA CANVA -->
        <div class="xl:col-span-4 bg-white p-5 rounded-3xl border border-slate-200/80 shadow-sm space-y-5">
            <!-- Pilih Template / Filter Program -->
            <form method="GET" action="{{ route('adminprogram.alumni.album_studio') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-3 pb-4 border-b border-slate-100">
                <div>
                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Template Tersimpan</label>
                    <select name="template_id" onchange="this.form.submit()" class="w-full p-2 border border-slate-200 rounded-xl text-xs font-bold">
                        @foreach($templates as $tpl)
                            <option value="{{ $tpl->id }}" @selected($tpl->id === $activeTemplate->id)>{{ $tpl->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Filter Program Cetak</label>
                    <select name="program_id" onchange="this.form.submit()" class="w-full p-2 border border-slate-200 rounded-xl text-xs font-semibold">
                        <option value="">Semua Program</option>
                        @foreach($programs as $p)
                            <option value="{{ $p->id }}" @selected((string) request('program_id') === (string) $p->id)>{{ $p->name }} ({{ $p->year }})</option>
                        @endforeach
                    </select>
                </div>
            </form>

            <form id="album-template-form" action="{{ route('adminprogram.alumni.album_templates.save') }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="template_id" id="tpl-id-input" value="{{ $activeTemplate->id }}">
                <input type="hidden" name="layout_config" id="layout-config-input">

                <div>
                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Nama Template</label>
                    <input type="text" name="name" value="{{ $activeTemplate->name }}" class="w-full p-2.5 border border-slate-200 rounded-xl text-xs font-bold" required>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Ukuran Kertas</label>
                        <select name="paper_size" id="ctrl-paper-size" onchange="renderAlbumPreview()" class="w-full p-2.5 border border-slate-200 rounded-xl text-xs font-semibold">
                            <option value="a4_portrait" @selected($activeTemplate->paper_size === 'a4_portrait')>A4 Portrait</option>
                            <option value="a4_landscape" @selected($activeTemplate->paper_size === 'a4_landscape')>A4 Landscape</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Kolom per Baris</label>
                        <select name="columns" id="ctrl-columns" onchange="renderAlbumPreview()" class="w-full p-2.5 border border-slate-200 rounded-xl text-xs font-semibold">
                            <option value="1" @selected($activeTemplate->columns == 1)>1 Kolom (Profil Besar)</option>
                            <option value="2" @selected($activeTemplate->columns == 2)>2 Kolom</option>
                            <option value="3" @selected($activeTemplate->columns == 3)>3 Kolom (Katalog Padat)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Baris per Halaman</label>
                        <input type="number" name="rows_per_page" id="ctrl-rows" min="1" max="6" value="{{ $activeTemplate->rows_per_page }}" oninput="renderAlbumPreview()" class="w-full p-2.5 border border-slate-200 rounded-xl text-xs font-bold">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Gaya Kartu</label>
                        <select id="ctrl-card-style" onchange="renderAlbumPreview()" class="w-full p-2.5 border border-slate-200 rounded-xl text-xs font-semibold">
                            <option value="modern" @selected(($cfg['card_style'] ?? 'modern') === 'modern')>Modern Card</option>
                            <option value="classic" @selected(($cfg['card_style'] ?? '') === 'classic')>Klasik Berbingkai</option>
                            <option value="minimal" @selected(($cfg['card_style'] ?? '') === 'minimal')>Minimalis Bersih</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Warna Latar Halaman</label>
                        <input type="color" name="bg_color" id="ctrl-bg-color" value="{{ $activeTemplate->bg_color }}" oninput="renderAlbumPreview()" class="w-full h-9 rounded-xl border border-slate-200 cursor-pointer p-0.5">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Warna Tema / Aksen</label>
                        <input type="color" name="accent_color" id="ctrl-accent-color" value="{{ $activeTemplate->accent_color }}" oninput="renderAlbumPreview()" class="w-full h-9 rounded-xl border border-slate-200 cursor-pointer p-0.5">
                    </div>
                </div>

                <div class="space-y-2">
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Judul Header Album</label>
                        <input type="text" name="header_title" id="ctrl-header-title" value="{{ $activeTemplate->header_title }}" oninput="renderAlbumPreview()" class="w-full p-2.5 border border-slate-200 rounded-xl text-xs font-bold">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Subjudul / Keterangan Angkatan</label>
                        <input type="text" name="header_subtitle" id="ctrl-header-subtitle" value="{{ $activeTemplate->header_subtitle }}" oninput="renderAlbumPreview()" class="w-full p-2.5 border border-slate-200 rounded-xl text-xs">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Bentuk Foto</label>
                        <select id="ctrl-photo-shape" onchange="renderAlbumPreview()" class="w-full p-2 border border-slate-200 rounded-xl text-xs font-semibold">
                            <option value="circle" @selected(($cfg['photo_shape'] ?? '') === 'circle')>Bulat</option>
                            <option value="rounded" @selected(($cfg['photo_shape'] ?? 'rounded') === 'rounded')>Kotak Rounded</option>
                            <option value="square" @selected(($cfg['photo_shape'] ?? '') === 'square')>Kotak Tegas</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Sudut Kartu (<span id="radius-val">{{ $cfg['card_radius'] ?? 20 }}</span>px)</label>
                        <input type="range" id="ctrl-radius" min="0" max="32" value="{{ $cfg['card_radius'] ?? 20 }}" oninput="document.getElementById('radius-val').textContent=this.value; renderAlbumPreview()" class="w-full accent-emerald-600 mt-2">
                    </div>
                </div>

                <!-- Susunan Elemen Ala Canva -->
                <div class="p-3.5 bg-slate-50 rounded-2xl border border-slate-200/80 space-y-2.5">
                    <span class="block text-[10px] font-black uppercase tracking-wider text-slate-600">Susun &amp; Tampilkan Elemen Kartu</span>
                    <div id="element-order-list" class="space-y-1.5 text-xs"></div>
                </div>

                <div class="flex gap-2 pt-2">
                    <button type="submit" class="flex-1 py-3 bg-slate-900 hover:bg-black text-white text-xs font-black uppercase tracking-wider rounded-xl cursor-pointer">
                        Simpan Template Layout
                    </button>
                </div>
            </form>
        </div>

        <!-- PANEL KANAN: LIVE CANVAS PREVIEW ALA CANVA -->
        <div class="xl:col-span-8 bg-slate-200/70 p-4 sm:p-8 rounded-3xl border border-slate-300/70 flex flex-col items-center space-y-3 overflow-x-auto">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Pratinjau Kanvas Cetak Langsung ({{ count($alumniList) }} Alumni Siap Cetak)</div>
            <div id="album-canvas-preview" class="w-full max-w-[780px] rounded-2xl shadow-xl border border-slate-300 p-6 sm:p-8 transition-all duration-200 space-y-6"></div>
        </div>
    </div>
</div>

<script>
    const SAMPLE_ALUMNI = @json($sampleAlumni);
    const INITIAL_CFG = @json($cfg);

    const ELEMENT_LABELS = {
        photo: 'Foto Profil',
        name: 'Nama Lengkap',
        nia: 'Nomor Induk Alumni (NIA)',
        program: 'Program & Tahun',
        predikat: 'Predikat Kelulusan',
        bio: 'Bio / Kutipan Singkat',
    };

    let albumState = {
        card_style: INITIAL_CFG.card_style || 'modern',
        card_radius: parseInt(INITIAL_CFG.card_radius || 20, 10),
        photo_shape: INITIAL_CFG.photo_shape || 'rounded',
        show_photo: INITIAL_CFG.show_photo !== false,
        show_nia: INITIAL_CFG.show_nia !== false,
        show_program: INITIAL_CFG.show_program !== false,
        show_predikat: INITIAL_CFG.show_predikat !== false,
        show_bio: INITIAL_CFG.show_bio !== false,
        element_order: Array.isArray(INITIAL_CFG.element_order) ? INITIAL_CFG.element_order : ['photo', 'name', 'nia', 'program', 'predikat', 'bio'],
    };

    function renderElementControls() {
        const list = document.getElementById('element-order-list');
        if (!list) return;
        list.innerHTML = '';

        albumState.element_order.forEach(function (key, idx) {
            const visibleKey = 'show_' + key;
            const isChecked = key === 'name' ? true : (albumState[visibleKey] !== false);

            const row = document.createElement('div');
            row.className = 'flex items-center justify-between gap-2 bg-white px-3 py-2 rounded-xl border border-slate-200';
            row.innerHTML =
                '<label class="flex items-center gap-2 font-bold text-slate-700 cursor-pointer">' +
                    '<input type="checkbox" ' + (isChecked ? 'checked' : '') + (key === 'name' ? ' disabled' : '') + ' onchange="toggleAlbumElement(\'' + key + '\', this.checked)" class="rounded text-emerald-600">' +
                    '<span>' + (ELEMENT_LABELS[key] || key) + '</span>' +
                '</label>' +
                '<div class="flex items-center gap-1">' +
                    '<button type="button" onclick="moveAlbumElement(' + idx + ', -1)" class="px-2 py-0.5 rounded bg-slate-100 hover:bg-slate-200 text-[10px] font-black cursor-pointer">&uarr;</button>' +
                    '<button type="button" onclick="moveAlbumElement(' + idx + ', 1)" class="px-2 py-0.5 rounded bg-slate-100 hover:bg-slate-200 text-[10px] font-black cursor-pointer">&darr;</button>' +
                '</div>';
            list.appendChild(row);
        });
    }

    function toggleAlbumElement(key, checked) {
        albumState['show_' + key] = checked;
        renderAlbumPreview();
    }

    function moveAlbumElement(idx, dir) {
        const target = idx + dir;
        if (target < 0 || target >= albumState.element_order.length) return;
        const arr = albumState.element_order;
        const tmp = arr[idx];
        arr[idx] = arr[target];
        arr[target] = tmp;
        renderElementControls();
        renderAlbumPreview();
    }

    function syncConfigInput() {
        albumState.card_style = document.getElementById('ctrl-card-style').value;
        albumState.card_radius = parseInt(document.getElementById('ctrl-radius').value || '20', 10);
        albumState.photo_shape = document.getElementById('ctrl-photo-shape').value;
        document.getElementById('layout-config-input').value = JSON.stringify(albumState);
    }

    function renderAlbumPreview() {
        syncConfigInput();
        const canvas = document.getElementById('album-canvas-preview');
        if (!canvas) return;

        const paper = document.getElementById('ctrl-paper-size').value;
        const cols = parseInt(document.getElementById('ctrl-columns').value || '2', 10);
        const bg = document.getElementById('ctrl-bg-color').value;
        const accent = document.getElementById('ctrl-accent-color').value;
        const title = document.getElementById('ctrl-header-title').value;
        const subtitle = document.getElementById('ctrl-header-subtitle').value;

        canvas.style.backgroundColor = bg;
        canvas.style.maxWidth = paper === 'a4_landscape' ? '980px' : '760px';

        const cardsData = SAMPLE_ALUMNI.length > 0 ? SAMPLE_ALUMNI : [{
            name: 'Contoh Nama Alumni',
            nia: 'ALM202600001',
            program: 'Green Leadership Indonesia (2026)',
            predikat: 'Sangat Baik',
            bio: 'Kontributor aktif program lingkungan berkelanjutan.',
            photo: @json(asset('images/icons/welcome.webp')),
        }];

        let photoRadius = '14px';
        if (albumState.photo_shape === 'circle') photoRadius = '9999px';
        if (albumState.photo_shape === 'square') photoRadius = '4px';

        let cardsHtml = '';
        cardsData.slice(0, cols * 2).forEach(function (al) {
            let borderCss = 'border: 1px solid #e2e8f0; background: #ffffff;';
            if (albumState.card_style === 'classic') {
                borderCss = 'border: 2px solid ' + accent + '; background: #ffffff;';
            } else if (albumState.card_style === 'minimal') {
                borderCss = 'border: 1px dashed #cbd5e1; background: rgba(248,250,252,0.7);';
            }

            let innerHtml = '';
            albumState.element_order.forEach(function (key) {
                if (key !== 'name' && albumState['show_' + key] === false) return;
                if (key === 'photo') {
                    innerHtml += '<img src="' + al.photo + '" style="width:68px;height:68px;object-fit:cover;border-radius:' + photoRadius + ';border:2px solid ' + accent + ';margin:0 auto 8px;display:block;">';
                } else if (key === 'name') {
                    innerHtml += '<div style="font-weight:800;font-size:14px;color:#0f172a;">' + al.name + '</div>';
                } else if (key === 'nia') {
                    innerHtml += '<div style="font-family:monospace;font-size:11px;font-weight:700;color:' + accent + ';margin-top:2px;">' + al.nia + '</div>';
                } else if (key === 'program') {
                    innerHtml += '<div style="font-size:11px;font-weight:600;color:#475569;margin-top:4px;">' + al.program + '</div>';
                } else if (key === 'predikat') {
                    innerHtml += '<div style="display:inline-block;margin-top:6px;padding:2px 8px;border-radius:9999px;font-size:10px;font-weight:800;background:' + accent + '18;color:' + accent + ';">' + al.predikat + '</div>';
                } else if (key === 'bio') {
                    innerHtml += '<p style="font-size:11px;color:#64748b;margin-top:8px;line-height:1.45;">' + al.bio + '</p>';
                }
            });

            cardsHtml += '<div style="' + borderCss + 'border-radius:' + albumState.card_radius + 'px;padding:16px;text-align:center;">' + innerHtml + '</div>';
        });

        canvas.innerHTML =
            '<div style="border-bottom:3px solid ' + accent + ';padding-bottom:12px;margin-bottom:18px;display:flex;justify-content:space-between;align-items:center;">' +
                '<div>' +
                    '<div style="font-size:18px;font-weight:900;color:#0f172a;">' + title + '</div>' +
                    '<div style="font-size:11px;color:#64748b;margin-top:2px;">' + (subtitle || '') + '</div>' +
                '</div>' +
                '<div style="width:12px;height:36px;border-radius:6px;background:' + accent + ';"></div>' +
            '</div>' +
            '<div style="display:grid;grid-template-columns:repeat(' + cols + ', minmax(0, 1fr));gap:14px;">' +
                cardsHtml +
            '</div>';
    }

    document.addEventListener('DOMContentLoaded', function () {
        renderElementControls();
        renderAlbumPreview();

        const form = document.getElementById('album-template-form');
        if (form) {
            form.addEventListener('submit', function () {
                syncConfigInput();
            });
        }
    });
</script>
@endsection
