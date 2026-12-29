<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Identitas | Gatekeeper</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 min-h-screen flex items-center justify-center p-4">

    <div class="max-w-4xl w-full bg-white rounded-3xl shadow-2xl shadow-slate-200 overflow-hidden flex flex-col md:flex-row border border-slate-100">

        <!-- SIDEBAR DEKORATIF -->
        <div class="bg-slate-900 p-8 text-white w-full md:w-1/3 flex flex-col justify-between">
            <div>
                <h1 class="text-2xl font-black tracking-tighter">GATEKEEPER</h1>
                <p class="text-[10px] text-slate-400 mt-2 uppercase tracking-widest font-bold">Verifikasi Identitas Resmi</p>
            </div>
            <div class="space-y-4 mt-8">
                <div class="text-[10px] text-slate-500 font-bold uppercase">Status Keamanan</div>
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 bg-emerald-500 rounded-full animate-pulse"></span>
                    <span class="text-xs font-bold text-emerald-400">DATA TERENKRIPSI</span>
                </div>
            </div>
        </div>

        <!-- FORM INPUT -->
        <div class="p-8 md:p-12 w-full md:w-2/3">
            <h2 class="text-xl font-black text-slate-900">Lengkapi Data Identitas</h2>
            <p class="text-xs text-slate-500 mt-1 mb-6">Cukup 2 langkah singkat: <strong>1) Unggah Foto Profil</strong> dan <strong>2) Pilih Alamat Domisili</strong>. Kolom bertanda <span class="text-rose-500 font-bold">*</span> wajib diisi.</p>

            @if ($errors->any())
                <div class="bg-rose-50 text-rose-800 p-4 rounded-xl text-xs font-bold mb-6 border-2 border-rose-300">
                    <div class="mb-1">&#9888;&#65039; Data Belum Tersimpan — Periksa Bagian Berikut:</div>
                    <ul class="list-disc pl-4 space-y-0.5 font-semibold">
                        @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
                    </ul>
                </div>
            @endif

            <form id="gatekeeper-form" action="{{ route('identity.store') }}" method="POST" enctype="multipart/form-data" class="space-y-5" novalidate>
                @csrf

                <!-- 1. UPLOAD FOTO -->
                <div id="photo-dropzone" class="border-2 border-dashed {{ $errors->has('photo') ? 'border-rose-400 bg-rose-50/40' : 'border-slate-200' }} rounded-2xl p-5 text-center hover:border-emerald-500 transition cursor-pointer flex flex-col items-center justify-center">
                    <input type="file" name="photo" id="photo" class="hidden" accept="image/png, image/jpeg, image/jpg" onchange="handleGatePhoto(this)" required>
                    <label for="photo" class="cursor-pointer flex flex-col items-center space-y-2.5 w-full">
                        <div id="photo-preview-container" class="hidden w-24 h-24 rounded-full border-2 border-emerald-400 overflow-hidden shadow-sm flex items-center justify-center bg-slate-50">
                            <img id="photo-preview-img" src="" class="w-full h-full object-cover" alt="Preview Foto Profil">
                        </div>
                        <span id="file-label" class="text-xs font-bold text-slate-700 block">1. Klik untuk unggah Foto Profil <span class="text-rose-500">*</span></span>
                        <span class="text-[11px] text-slate-400">Format: JPG atau PNG &bull; Maksimal 2 MB (otomatis dikompres dari HP)</span>
                    </label>
                    <p id="photo-client-err" class="hidden text-xs font-bold text-rose-600 mt-2"></p>
                </div>

                <!-- 2. GRID ALAMAT -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                    <div>
                        <label for="negara" class="block font-bold text-slate-700 mb-1">Negara <span class="text-rose-500">*</span></label>
                        <select name="negara" id="negara" class="w-full p-3 bg-slate-50 border border-slate-200 rounded-xl font-semibold focus:ring-2 focus:ring-emerald-500" required>
                            <option value="">Pilih Negara</option>
                            <option value="Indonesia" @selected(old('negara', 'Indonesia') === 'Indonesia')>Indonesia</option>
                            <option value="Malaysia" @selected(old('negara') === 'Malaysia')>Malaysia</option>
                            <option value="Singapura" @selected(old('negara') === 'Singapura')>Singapura</option>
                            <option value="Thailand" @selected(old('negara') === 'Thailand')>Thailand</option>
                        </select>
                    </div>
                    <div>
                        <label for="provinsi" class="block font-bold text-slate-700 mb-1">Provinsi <span class="text-rose-500">*</span></label>
                        <select name="provinsi" id="provinsi" class="w-full p-3 bg-slate-50 border border-slate-200 rounded-xl font-semibold focus:ring-2 focus:ring-emerald-500" required>
                            <option value="">Pilih Provinsi</option>
                        </select>
                    </div>
                    <div>
                        <label for="kabupaten" class="block font-bold text-slate-700 mb-1">Kabupaten / Kota <span class="text-rose-500">*</span></label>
                        <select name="kabupaten" id="kabupaten" class="w-full p-3 bg-slate-50 border border-slate-200 rounded-xl font-semibold focus:ring-2 focus:ring-emerald-500" required>
                            <option value="">Pilih Kabupaten/Kota</option>
                        </select>
                    </div>
                    <div>
                        <label for="kecamatan" class="block font-bold text-slate-700 mb-1">Kecamatan <span class="text-rose-500">*</span></label>
                        <select name="kecamatan" id="kecamatan" class="w-full p-3 bg-slate-50 border border-slate-200 rounded-xl font-semibold focus:ring-2 focus:ring-emerald-500" required>
                            <option value="">Pilih Kecamatan</option>
                        </select>
                    </div>
                    <div>
                        <label for="desa" class="block font-bold text-slate-700 mb-1">Desa / Kelurahan <span class="text-rose-500">*</span></label>
                        <select name="desa" id="desa" class="w-full p-3 bg-slate-50 border border-slate-200 rounded-xl font-semibold focus:ring-2 focus:ring-emerald-500" required>
                            <option value="">Pilih Desa/Kelurahan</option>
                        </select>
                    </div>
                    <div>
                        <label for="kampung" class="block font-bold text-slate-700 mb-1">Kampung / Dusun <span class="text-slate-400 font-normal">(Opsional)</span></label>
                        <input type="text" name="kampung" id="kampung" value="{{ old('kampung') }}" placeholder="Contoh: Dusun Sukamaju" class="w-full p-3 bg-slate-50 border border-slate-200 rounded-xl font-semibold focus:ring-2 focus:ring-emerald-500">
                    </div>
                </div>

                <!-- Detail Alamat -->
                <div class="text-xs">
                    <label for="detail_alamat" class="block font-bold text-slate-700 mb-1">Detail Alamat / Patokan Jalan <span class="text-slate-400 font-normal">(Opsional)</span></label>
                    <input type="text" name="detail_alamat" id="detail_alamat" value="{{ old('detail_alamat') }}" placeholder="Contoh: Jl. Melati No. 12, RT 02 / RW 05" class="w-full p-3 bg-slate-50 border border-slate-200 rounded-xl font-semibold focus:ring-2 focus:ring-emerald-500">
                </div>

                <p id="gate-client-summary" class="hidden p-3 rounded-xl bg-rose-50 border border-rose-300 text-rose-800 text-xs font-bold"></p>

                <button type="submit" id="gate-submit-btn" class="w-full py-4 bg-emerald-600 text-white font-black text-xs uppercase tracking-widest rounded-xl hover:bg-emerald-700 transition shadow-lg">
                    Verifikasi Data &amp; Buka Akses
                </button>
            </form>
        </div>
    </div>

    <script>
        // DATA WILAYAH (Perbaiki struktur: setiap negara memiliki array provinsi)
        const dataWilayah = {
            Indonesia: {
                provinsi: [] // Akan dimuat dinamis dari API wilayah
            },
            Malaysia: {
                provinsi: ["Selangor", "Kuala Lumpur", "Johor", "Penang", "Sabah", "Sarawak"]
            },
            Singapura: {
                provinsi: ["Central Region", "East Region", "North Region", "North-East Region", "West Region"]
            },
            Thailand: {
                provinsi: ["Bangkok", "Chiang Mai", "Phuket", "Pattaya", "Ayutthaya"]
            }
        };

        // DOM Elements
        const negaraSelect = document.getElementById('negara');
        
        function toTitleCase(str) {
            return str.toLowerCase().replace(/(^|\s|-)\S/g, function(L) {
                return L.toUpperCase();
            });
        }

        // Preview Foto Profil sebelum diunggah
        function previewPhoto(input) {
            const file = input.files[0];
            const previewContainer = document.getElementById('photo-preview-container');
            const previewImg = document.getElementById('photo-preview-img');
            const fileLabel = document.getElementById('file-label');

            if (file) {
                if (!file.type.startsWith('image/')) {
                    alert('Berkas harus berupa gambar (JPG/PNG)!');
                    input.value = '';
                    previewContainer.classList.add('hidden');
                    fileLabel.innerText = 'Klik untuk unggah Foto Profil (.jpg/.png)';
                    return;
                }

                const reader = new FileReader();
                reader.onload = function(e) {
                    previewImg.src = e.target.result;
                    previewContainer.classList.remove('hidden');
                    fileLabel.innerText = file.name;
                };
                reader.readAsDataURL(file);
            } else {
                previewContainer.classList.add('hidden');
                fileLabel.innerText = 'Klik untuk unggah Foto Profil (.jpg/.png)';
            }
        }

        function switchToSelect(id, placeholder, name) {
            const el = document.getElementById(id);
            if (el && el.tagName === 'SELECT') return el;
            
            const select = document.createElement('select');
            select.id = id;
            select.name = name;
            select.required = true;
            select.className = "p-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold focus:ring-2 focus:ring-emerald-500";
            select.innerHTML = `<option value="">Pilih ${placeholder}</option>`;
            
            if (el) el.parentNode.replaceChild(select, el);
            return select;
        }

        function switchToInput(id, placeholder, name, isRequired = true) {
            const el = document.getElementById(id);
            if (el && el.tagName === 'INPUT') return el;
            
            const input = document.createElement('input');
            input.type = 'text';
            input.id = id;
            input.name = name;
            input.placeholder = placeholder;
            if (isRequired) {
                input.required = true;
            }
            input.className = "p-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold focus:ring-2 focus:ring-emerald-500";
            
            if (el) el.parentNode.replaceChild(input, el);
            return input;
        }

        function updateRegions() {
            const selectedNegara = negaraSelect.value;
            const provinsiSelect = switchToSelect('provinsi', 'Provinsi', 'provinsi');
            
            if (selectedNegara === 'Indonesia') {
                // Switch Kabupaten, Kecamatan, Desa ke Select Dropdown untuk Indonesia
                const kabupatenSelect = switchToSelect('kabupaten', 'Kabupaten/Kota', 'kabupaten');
                const kecamatanSelect = switchToSelect('kecamatan', 'Kecamatan', 'kecamatan');
                const desaSelect = switchToSelect('desa', 'Desa/Kelurahan', 'desa');
                
                // Matikan dropdown dinamis sebelum data diisi
                kabupatenSelect.disabled = true;
                kecamatanSelect.disabled = true;
                desaSelect.disabled = true;

                // Ambil data Provinsi Indonesia dari API Wilayah via Local Proxy
                provinsiSelect.innerHTML = '<option value="">Memuat Provinsi...</option>';
                provinsiSelect.disabled = true;
                
                fetch('/api-wilayah/provinces')
                    .then(res => {
                        if (!res.ok) throw new Error('API Respon tidak OK');
                        return res.json();
                    })
                    .then(data => {
                        provinsiSelect.innerHTML = '<option value="">Pilih Provinsi</option>';
                        provinsiSelect.disabled = false;
                        data.forEach(prov => {
                            const opt = document.createElement('option');
                            const rawName = prov.nama || prov.name || '';
                            const formattedName = toTitleCase(rawName);
                            opt.value = formattedName;
                            opt.dataset.id = prov.id;
                            opt.textContent = formattedName;
                            provinsiSelect.appendChild(opt);
                        });
                    })
                    .catch(err => {
                        console.error('Gagal memuat provinsi:', err);
                        provinsiSelect.innerHTML = '<option value="">Gagal memuat data (silakan muat ulang halaman)</option>';
                    });

                // Handler ketika Provinsi terpilih berubah
                provinsiSelect.onchange = () => {
                    const selectedOpt = provinsiSelect.options[provinsiSelect.selectedIndex];
                    const provinceId = selectedOpt ? selectedOpt.dataset.id : null;
                    
                    kabupatenSelect.innerHTML = '<option value="">Pilih Kabupaten/Kota</option>';
                    kabupatenSelect.disabled = true;
                    kecamatanSelect.innerHTML = '<option value="">Pilih Kecamatan</option>';
                    kecamatanSelect.disabled = true;
                    desaSelect.innerHTML = '<option value="">Pilih Desa/Kelurahan</option>';
                    desaSelect.disabled = true;

                    if (!provinceId) return;

                    kabupatenSelect.innerHTML = '<option value="">Memuat Kabupaten/Kota...</option>';
                    fetch(`/api-wilayah/regencies/${provinceId}`)
                        .then(res => {
                            if (!res.ok) throw new Error('API Respon tidak OK');
                            return res.json();
                        })
                        .then(data => {
                            kabupatenSelect.innerHTML = '<option value="">Pilih Kabupaten/Kota</option>';
                            kabupatenSelect.disabled = false;
                            data.forEach(reg => {
                                const opt = document.createElement('option');
                                const rawName = reg.nama || reg.name || '';
                                const formattedName = toTitleCase(rawName);
                                opt.value = formattedName;
                                opt.dataset.id = reg.id;
                                opt.textContent = formattedName;
                                kabupatenSelect.appendChild(opt);
                            });
                        })
                        .catch(err => {
                            console.error('Gagal memuat kabupaten:', err);
                            kabupatenSelect.innerHTML = '<option value="">Gagal memuat data (silakan ganti provinsi untuk mengulang)</option>';
                        });
                };

                // Handler ketika Kabupaten terpilih berubah
                kabupatenSelect.onchange = () => {
                    const selectedOpt = kabupatenSelect.options[kabupatenSelect.selectedIndex];
                    const regencyId = selectedOpt ? selectedOpt.dataset.id : null;
                    
                    kecamatanSelect.innerHTML = '<option value="">Pilih Kecamatan</option>';
                    kecamatanSelect.disabled = true;
                    desaSelect.innerHTML = '<option value="">Pilih Desa/Kelurahan</option>';
                    desaSelect.disabled = true;

                    if (!regencyId) return;

                    kecamatanSelect.innerHTML = '<option value="">Memuat Kecamatan...</option>';
                    fetch(`/api-wilayah/districts/${regencyId}`)
                        .then(res => {
                            if (!res.ok) throw new Error('API Respon tidak OK');
                            return res.json();
                        })
                        .then(data => {
                            kecamatanSelect.innerHTML = '<option value="">Pilih Kecamatan</option>';
                            kecamatanSelect.disabled = false;
                            data.forEach(dist => {
                                const opt = document.createElement('option');
                                const rawName = dist.nama || dist.name || '';
                                const formattedName = toTitleCase(rawName);
                                opt.value = formattedName;
                                opt.dataset.id = dist.id;
                                opt.textContent = formattedName;
                                kecamatanSelect.appendChild(opt);
                            });
                        })
                        .catch(err => {
                            console.error('Gagal memuat kecamatan:', err);
                            kecamatanSelect.innerHTML = '<option value="">Gagal memuat data (silakan ganti kabupaten untuk mengulang)</option>';
                        });
                };

                // Handler ketika Kecamatan terpilih berubah
                kecamatanSelect.onchange = () => {
                    const selectedOpt = kecamatanSelect.options[kecamatanSelect.selectedIndex];
                    const districtId = selectedOpt ? selectedOpt.dataset.id : null;
                    
                    desaSelect.innerHTML = '<option value="">Pilih Desa/Kelurahan</option>';
                    desaSelect.disabled = true;

                    if (!districtId) return;

                    desaSelect.innerHTML = '<option value="">Memuat Desa/Kelurahan...</option>';
                    fetch(`/api-wilayah/villages/${districtId}`)
                        .then(res => {
                            if (!res.ok) throw new Error('API Respon tidak OK');
                            return res.json();
                        })
                        .then(data => {
                            desaSelect.innerHTML = '<option value="">Pilih Desa/Kelurahan</option>';
                            desaSelect.disabled = false;
                            data.forEach(vil => {
                                const opt = document.createElement('option');
                                const rawName = vil.nama || vil.name || '';
                                const formattedName = toTitleCase(rawName);
                                opt.value = formattedName;
                                opt.dataset.id = vil.id;
                                opt.textContent = formattedName;
                                desaSelect.appendChild(opt);
                            });
                        })
                        .catch(err => {
                            console.error('Gagal memuat desa:', err);
                            desaSelect.innerHTML = '<option value="">Gagal memuat data (silakan ganti kecamatan untuk mengulang)</option>';
                        });
                };

            } else {
                // Negara Selain Indonesia: Kembalikan Kabupaten, Kecamatan, Desa ke Input Teks Biasa
                switchToInput('kabupaten', 'Kabupaten/Kota', 'kabupaten');
                switchToInput('kecamatan', 'Kecamatan', 'kecamatan');
                switchToInput('desa', 'Desa/Kelurahan', 'desa');

                // Muat provinsi statis untuk negara tersebut
                provinsiSelect.innerHTML = '<option value="">Pilih Provinsi</option>';
                provinsiSelect.disabled = !selectedNegara;
                
                if (selectedNegara && dataWilayah[selectedNegara]) {
                    dataWilayah[selectedNegara].provinsi.forEach(prov => {
                        const opt = document.createElement('option');
                        opt.value = prov;
                        opt.textContent = prov;
                        provinsiSelect.appendChild(opt);
                    });
                }
            }
        }

        negaraSelect.addEventListener('change', updateRegions);
        document.addEventListener('DOMContentLoaded', () => {
            updateRegions();

            // Silent Auto-Draft untuk kampung & detail_alamat
            const GATE_DRAFT_KEY = 'ihi_gate_draft_{{ auth()->id() }}';
            const kampungEl = document.getElementById('kampung');
            const detailEl = document.getElementById('detail_alamat');
            try {
                const d = JSON.parse(localStorage.getItem(GATE_DRAFT_KEY) || '{}');
                if (kampungEl && !kampungEl.value && d.kampung) kampungEl.value = d.kampung;
                if (detailEl && !detailEl.value && d.detail_alamat) detailEl.value = d.detail_alamat;
            } catch (e) {}
            const saveGateDraft = () => {
                try {
                    localStorage.setItem(GATE_DRAFT_KEY, JSON.stringify({
                        kampung: kampungEl?.value || '',
                        detail_alamat: detailEl?.value || ''
                    }));
                } catch (e) {}
            };
            kampungEl?.addEventListener('input', saveGateDraft);
            detailEl?.addEventListener('input', saveGateDraft);

            // Friendly validation (mencegah hidden input photo gagal diam-diam)
            const gateForm = document.getElementById('gatekeeper-form');
            gateForm?.addEventListener('submit', (e) => {
                const missing = [];
                const photoEl = document.getElementById('photo');
                const dropzone = document.getElementById('photo-dropzone');
                const photoErr = document.getElementById('photo-client-err');
                if (!photoEl?.files || photoEl.files.length === 0) {
                    missing.push('Foto Profil');
                    dropzone?.classList.add('border-rose-400', 'bg-rose-50/40');
                    if (photoErr) {
                        photoErr.textContent = '⚠ Foto Profil wajib diunggah terlebih dahulu.';
                        photoErr.classList.remove('hidden');
                    }
                } else {
                    dropzone?.classList.remove('border-rose-400', 'bg-rose-50/40');
                    photoErr?.classList.add('hidden');
                }

                const reqMap = [
                    ['negara', 'Negara'],
                    ['provinsi', 'Provinsi'],
                    ['kabupaten', 'Kabupaten/Kota'],
                    ['kecamatan', 'Kecamatan'],
                    ['desa', 'Desa/Kelurahan']
                ];
                reqMap.forEach(([id, label]) => {
                    const el = document.getElementById(id);
                    if (el && !String(el.value || '').trim()) {
                        missing.push(label);
                        el.classList.add('border-rose-400', 'bg-rose-50/40');
                    } else if (el) {
                        el.classList.remove('border-rose-400', 'bg-rose-50/40');
                    }
                });

                const summary = document.getElementById('gate-client-summary');
                if (missing.length > 0) {
                    e.preventDefault();
                    if (summary) {
                        summary.textContent = '⚠ Mohon lengkapi terlebih dahulu: ' + missing.join(', ') + '.';
                        summary.classList.remove('hidden');
                        summary.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                    return;
                }

                summary?.classList.add('hidden');
                const btn = document.getElementById('gate-submit-btn');
                if (btn) {
                    btn.disabled = true;
                    btn.textContent = 'Menyimpan Identitas...';
                    btn.classList.add('opacity-75');
                }
            });
        });

        function handleGatePhoto(input) {
            const previewContainer = document.getElementById('photo-preview-container');
            const previewImg = document.getElementById('photo-preview-img');
            const fileLabel = document.getElementById('file-label');
            const photoErr = document.getElementById('photo-client-err');
            const dropzone = document.getElementById('photo-dropzone');
            photoErr?.classList.add('hidden');
            dropzone?.classList.remove('border-rose-400', 'bg-rose-50/40');

            const file = input.files && input.files[0];
            if (!file) return;

            if (file.type.startsWith('image/') && file.size > 900 * 1024 && typeof DataTransfer !== 'undefined') {
                const reader = new FileReader();
                reader.onload = ev => {
                    const img = new Image();
                    img.onload = () => {
                        const maxDim = 1200;
                        let w = img.width, h = img.height;
                        if (w > maxDim || h > maxDim) {
                            const ratio = Math.min(maxDim / w, maxDim / h);
                            w = Math.round(w * ratio); h = Math.round(h * ratio);
                        }
                        const canvas = document.createElement('canvas');
                        canvas.width = w; canvas.height = h;
                        canvas.getContext('2d').drawImage(img, 0, 0, w, h);
                        canvas.toBlob(blob => {
                            if (blob && blob.size <= 2 * 1024 * 1024) {
                                const dt = new DataTransfer();
                                dt.items.add(new File([blob], file.name.replace(/\.[^.]+$/, '.jpg'), { type: 'image/jpeg' }));
                                input.files = dt.files;
                                if (previewImg) previewImg.src = canvas.toDataURL('image/jpeg', 0.82);
                                previewContainer?.classList.remove('hidden');
                                if (fileLabel) fileLabel.textContent = '✓ Foto siap diunggah (' + Math.round(blob.size / 1024) + ' KB) — Klik untuk ganti';
                            }
                        }, 'image/jpeg', 0.82);
                    };
                    img.src = ev.target.result;
                };
                reader.readAsDataURL(file);
                return;
            }

            if (file.size > 2 * 1024 * 1024) {
                if (photoErr) {
                    photoErr.textContent = '⚠ Ukuran foto ' + (file.size / 1024 / 1024).toFixed(2) + ' MB melebihi batas 2 MB.';
                    photoErr.classList.remove('hidden');
                }
                input.value = '';
                return;
            }

            const reader = new FileReader();
            reader.onload = e => {
                if (previewImg) previewImg.src = e.target.result;
                previewContainer?.classList.remove('hidden');
                if (fileLabel) fileLabel.textContent = '✓ Foto dipilih (' + file.name + ') — Klik untuk ganti';
            };
            reader.readAsDataURL(file);
        }

    </script>
    <style>
        /* Tambahan styling agar placeholder lebih terbaca */
        input::placeholder {
            font-size: 11px;
            color: #94a3b8;
            font-weight: 500;
        }
        select option {
            font-size: 12px;
        }
        /* Styling untuk dropdown yang disabled */
        select:disabled {
            background-color: #f1f5f9;
            color: #94a3b8;
            cursor: not-allowed;
        }
    </style>

</body>
</html>