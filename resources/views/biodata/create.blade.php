@extends('pesertabiasa.layouts.app')

@section('content')
<div class="max-w-4xl mx-auto my-6">
    @if(session('success'))
        <div class="mb-6 p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl text-xs font-semibold shadow-3xs animate-fade-in">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div id="biodata-error-summary" class="mb-6 p-4 bg-rose-50 border-2 border-rose-300 text-rose-900 rounded-2xl text-xs shadow-sm">
            <div class="font-extrabold uppercase tracking-wide mb-1.5 flex items-center gap-1.5 text-rose-800">
                <span>&#9888;&#65039;</span>
                <span>Data Belum Tersimpan — Periksa Kolom Berikut:</span>
            </div>
            <ul class="list-disc list-inside space-y-1 font-semibold">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="bg-white rounded-3xl border border-slate-100 p-6 sm:p-8 shadow-3xs">
        <div class="border-b border-slate-100 pb-5 mb-6">
            <span class="text-[10px] font-mono font-black text-emerald-700 bg-emerald-50 px-2.5 py-1 rounded-md uppercase tracking-wider">Formulir Wajib Awal Registrasi</span>
            <h2 class="text-xl font-black text-slate-800 tracking-tight mt-2.5">Lengkapi Biodata Anda</h2>
            <p class="text-xs text-slate-500 mt-1 leading-relaxed">Kolom bertanda <span class="text-rose-600 font-bold">* (Wajib)</span> harus diisi agar Anda dapat mendaftar program. Untuk unggahan foto/dokumen, gunakan format <strong>JPG, PNG, atau PDF</strong> dengan ukuran maksimal <strong>2 MB</strong>.</p>
        </div>

        <form id="biodata-form" action="{{ route('biodata.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6" novalidate>
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-5">
                @foreach($fields as $field)
                    @php
                        $hasExisting = !empty($existingValues[$field->id]);
                        $isReq = $field->is_required && !$hasExisting;
                        $hasErr = $errors->has('biodata.' . $field->id);
                    @endphp
                    <div class="space-y-1.5 p-3.5 rounded-2xl border {{ $hasErr ? 'border-rose-400 bg-rose-50/40' : 'border-slate-100 bg-slate-50/20' }}" data-biodata-field data-required="{{ $isReq ? '1' : '0' }}" data-label="{{ $field->name }}">
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wide flex items-center justify-between gap-2">
                            <span>
                                {{ $field->name }}
                                @if($field->is_required)
                                    <span class="text-rose-500 ml-0.5" title="Wajib diisi">*</span>
                                @endif
                            </span>
                            @if($field->is_required)
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full {{ $hasExisting ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-50 text-rose-700' }}">
                                    {{ $hasExisting ? 'Sudah Terisi ✓' : 'Wajib' }}
                                </span>
                            @endif
                        </label>

                        @if($field->type === 'select')
                            <select name="biodata[{{ $field->id }}]"
                                    class="w-full p-3 border {{ $hasErr ? 'border-rose-400 bg-white' : 'border-slate-200 bg-white' }} rounded-xl text-xs focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-all outline-none"
                                    {{ $isReq ? 'required' : '' }}>
                                <option value="">-- Pilih Sesuai Opsi --</option>

                                @php
                                    $computedOptions = is_array($field->options) ? $field->options : explode(',', (string) $field->options);
                                @endphp

                                @foreach($computedOptions as $opt)
                                    @php $trimmedOpt = trim($opt); @endphp
                                    <option value="{{ $trimmedOpt }}" {{ old('biodata.'.$field->id, $existingValues[$field->id] ?? '') == $trimmedOpt ? 'selected' : '' }}>
                                        {{ $trimmedOpt }}
                                    </option>
                                @endforeach
                            </select>

                        @elseif($field->type === 'file')
                            <div class="relative group border {{ $hasErr ? 'border-rose-400 bg-white' : 'border-slate-200 bg-white' }} rounded-xl p-3 transition hover:border-emerald-400">
                                <input type="file" name="biodata[{{ $field->id }}]"
                                       accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf"
                                       onchange="previewBiodataFile(this, 'bio-preview-{{ $field->id }}', 'bio-err-{{ $field->id }}')"
                                       class="w-full text-xs text-slate-500 file:mr-4 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-[11px] file:font-bold file:bg-slate-950 file:text-white hover:file:bg-black transition-all cursor-pointer"
                                       {{ $isReq ? 'required' : '' }}>
                                <p class="text-[11px] text-slate-500 mt-1.5">Format: <strong>JPG, PNG, atau PDF</strong> &bull; Maksimal <strong>2 MB</strong>.</p>
                                <div id="bio-preview-{{ $field->id }}" class="hidden mt-2"></div>
                                <p id="bio-err-{{ $field->id }}" class="hidden text-[11px] font-bold text-rose-600 mt-1"></p>

                                @if($hasExisting)
                                    <div class="mt-2.5 flex items-center gap-1.5 text-[11px] font-semibold text-emerald-700 bg-emerald-50/60 border border-emerald-100 rounded-lg p-2">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                        <div class="flex items-center gap-1">
                                            <span>Berkas sudah tersimpan.</span>
                                            <a href="{{ asset('storage/' . $existingValues[$field->id]) }}" target="_blank" class="underline hover:text-emerald-900 font-bold">Lihat &rarr;</a>
                                        </div>
                                    </div>
                                @endif
                            </div>

                        @else
                            <input type="{{ $field->type }}"
                                   name="biodata[{{ $field->id }}]"
                                   value="{{ old('biodata.'.$field->id, $existingValues[$field->id] ?? '') }}"
                                   class="w-full p-3 border {{ $hasErr ? 'border-rose-400 bg-white' : 'border-slate-200 bg-white' }} rounded-xl text-xs focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-all outline-none {{ $field->type === 'date' ? 'font-mono' : '' }}"
                                   placeholder="Masukkan {{ strtolower($field->name) }}..."
                                   {{ $isReq ? 'required' : '' }}>
                        @endif

                        <p class="biodata-client-error hidden text-[11px] font-bold text-rose-600 mt-1"></p>
                        @error('biodata.'.$field->id)
                            <span class="text-[11px] font-bold text-rose-600 block mt-1">&#9888; {{ $message }}</span>
                        @enderror
                    </div>
                @endforeach
            </div>

            <div class="pt-5 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <p class="text-[11px] text-slate-500">Pastikan seluruh kolom bertanda <span class="text-rose-600 font-bold">*</span> sudah terisi sebelum menekan Simpan.</p>
                <button type="submit" id="biodata-submit-btn" class="px-6 py-3 bg-emerald-700 hover:bg-emerald-800 text-white font-extrabold rounded-xl shadow-sm text-xs uppercase tracking-wider transition-colors">
                    Simpan Perubahan Biodata
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function previewBiodataFile(input, previewId, errId) {
    const prev = document.getElementById(previewId);
    const err = document.getElementById(errId);
    if (prev) { prev.innerHTML = ''; prev.classList.add('hidden'); }
    if (err) { err.textContent = ''; err.classList.add('hidden'); }

    const file = input.files && input.files[0];
    if (!file) return;

    // Auto-kompres foto ringan di browser jika > 900 KB agar super cepat di HP
    if (file.type.startsWith('image/') && file.size > 900 * 1024 && typeof DataTransfer !== 'undefined') {
        const reader = new FileReader();
        reader.onload = ev => {
            const img = new Image();
            img.onload = () => {
                const maxDim = 1400;
                let w = img.width, h = img.height;
                if (w > maxDim || h > maxDim) {
                    const ratio = Math.min(maxDim / w, maxDim / h);
                    w = Math.round(w * ratio);
                    h = Math.round(h * ratio);
                }
                const canvas = document.createElement('canvas');
                canvas.width = w; canvas.height = h;
                canvas.getContext('2d').drawImage(img, 0, 0, w, h);
                canvas.toBlob(blob => {
                    if (blob && blob.size <= 2 * 1024 * 1024) {
                        const dt = new DataTransfer();
                        dt.items.add(new File([blob], file.name.replace(/\.[^.]+$/, '.jpg'), { type: 'image/jpeg' }));
                        input.files = dt.files;
                        if (prev) {
                            prev.innerHTML = '<img src="' + canvas.toDataURL('image/jpeg', 0.82) + '" class="h-24 rounded-xl border border-emerald-300 object-cover shadow-xs" alt="Preview"><span class="block text-[10px] text-emerald-700 font-semibold mt-1">✓ Foto otomatis diringankan (' + Math.round(blob.size / 1024) + ' KB)</span>';
                            prev.classList.remove('hidden');
                        }
                    }
                }, 'image/jpeg', 0.82);
            };
            img.src = ev.target.result;
        };
        reader.readAsDataURL(file);
        return;
    }

    if (file.size > 2 * 1024 * 1024) {
        if (err) {
            err.textContent = '⚠ Ukuran file ' + (file.size / 1024 / 1024).toFixed(2) + ' MB melebihi batas 2 MB. Pilih file lebih kecil.';
            err.classList.remove('hidden');
        }
        input.value = '';
        return;
    }

    if (file.type.startsWith('image/') && prev) {
        const reader = new FileReader();
        reader.onload = e => {
            prev.innerHTML = '<img src="' + e.target.result + '" class="h-24 rounded-xl border border-emerald-300 object-cover shadow-xs" alt="Preview">';
            prev.classList.remove('hidden');
        };
        reader.readAsDataURL(file);
    } else if (prev) {
        prev.innerHTML = '<span class="text-[11px] font-bold text-emerald-700">✓ File dipilih: ' + file.name + '</span>';
        prev.classList.remove('hidden');
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const summary = document.getElementById('biodata-error-summary');
    if (summary) summary.scrollIntoView({ behavior: 'smooth', block: 'center' });

    const form = document.getElementById('biodata-form');
    if (!form) return;

    // Silent Auto-Draft ringan untuk Biodata (hanya isi kolom yang masih kosong)
    const BIO_DRAFT_KEY = 'ihi_biodata_draft_{{ auth()->id() }}';
    let bioTimer = null;
    try {
        const saved = JSON.parse(localStorage.getItem(BIO_DRAFT_KEY) || '{}');
        form.querySelectorAll('input:not([type="file"]):not([name="_token"]), select, textarea').forEach(el => {
            if (!el.value && saved[el.name]) el.value = saved[el.name];
        });
    } catch (e) {}

    const saveBioDraft = () => {
        try {
            const payload = {};
            form.querySelectorAll('input:not([type="file"]):not([name="_token"]), select, textarea').forEach(el => {
                if (el.value) payload[el.name] = el.value;
            });
            localStorage.setItem(BIO_DRAFT_KEY, JSON.stringify(payload));
        } catch (e) {}
    };
    form.addEventListener('input', () => { clearTimeout(bioTimer); bioTimer = setTimeout(saveBioDraft, 350); });
    form.addEventListener('change', () => { clearTimeout(bioTimer); bioTimer = setTimeout(saveBioDraft, 200); });
    form.addEventListener('submit', (e) => {
        let firstInvalid = null;
        form.querySelectorAll('[data-biodata-field]').forEach(card => {
            const isReq = card.dataset.required === '1';
            const input = card.querySelector('input, select, textarea');
            const errEl = card.querySelector('.biodata-client-error');
            if (!input || !errEl) return;

            const empty = input.type === 'file' ? (!input.files || input.files.length === 0) : !String(input.value || '').trim();
            if (isReq && empty) {
                errEl.textContent = '⚠ Kolom "' + card.dataset.label + '" wajib diisi.';
                errEl.classList.remove('hidden');
                card.classList.add('border-rose-400', 'bg-rose-50/40');
                if (!firstInvalid) firstInvalid = card;
            } else {
                errEl.classList.add('hidden');
                card.classList.remove('border-rose-400', 'bg-rose-50/40');
            }
        });

        if (firstInvalid) {
            e.preventDefault();
            firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }
        const btn = document.getElementById('biodata-submit-btn');
        if (btn) {
            btn.disabled = true;
            btn.textContent = 'Menyimpan Biodata...';
            btn.classList.add('opacity-75');
        }
    });
});
</script>
@endsection
