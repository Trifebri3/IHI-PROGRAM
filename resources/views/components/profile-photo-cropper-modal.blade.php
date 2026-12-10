@props([
    'previewImgId' => 'profile-photo-preview',
    'initialSpanId' => 'profile-photo-initial',
])

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.css" />
<script src="https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.js"></script>

<style>
    .cropper-view-box,
    .cropper-face {
        border-radius: 50%;
    }
    .cropper-view-box {
        outline: 2px solid #10b981;
        outline-color: rgba(16, 185, 129, 0.9);
    }
    #ihi-cropper-live-preview {
        overflow: hidden;
        border-radius: 9999px;
        width: 112px;
        height: 112px;
    }
</style>

{{-- Modal Kustomisasi Foto Profil (Upload, Crop, Rotate, Resize) --}}
<div id="ihi-profile-cropper-modal"
     class="fixed inset-0 z-[9999] hidden items-center justify-center p-3 sm:p-5 bg-slate-950/70 backdrop-blur-xs"
     role="dialog"
     aria-modal="true"
     aria-labelledby="cropper-modal-title">
    <div class="bg-white w-full max-w-2xl rounded-3xl shadow-2xl border border-slate-100 overflow-hidden max-h-[92vh] flex flex-col">

        {{-- Header --}}
        <div class="px-5 sm:px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-3 shrink-0">
            <div>
                <h3 id="cropper-modal-title" class="text-sm sm:text-base font-black text-slate-900 tracking-tight">
                    Sesuaikan Foto Profil
                </h3>
                <p class="text-[11px] text-slate-500 mt-0.5">
                    Potong (crop), putar, dan atur posisi foto. Otomatis dikompres ke format WebP.
                </p>
            </div>
            <button type="button"
                    onclick="closeProfileCropperModal()"
                    class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-500 hover:text-slate-800 font-bold text-lg flex items-center justify-center transition cursor-pointer"
                    aria-label="Tutup">&times;</button>
        </div>

        {{-- Body --}}
        <div class="p-4 sm:p-6 overflow-y-auto space-y-5 flex-1">

            {{-- Error Alert (Client / Server Validation) --}}
            <div id="ihi-cropper-error" class="hidden p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold"></div>

            <div class="grid grid-cols-1 md:grid-cols-12 gap-5 items-center">
                {{-- Area Cropping --}}
                <div class="md:col-span-8 bg-slate-900 rounded-2xl overflow-hidden flex items-center justify-center min-h-[240px] sm:min-h-[300px] max-h-[340px]">
                    <img id="ihi-cropper-source-img" src="" alt="Crop Preview" class="max-w-full block">
                </div>

                {{-- Area Pratinjau Lingkaran & Info --}}
                <div class="md:col-span-4 flex flex-col items-center justify-center gap-3 p-4 rounded-2xl bg-slate-50 border border-slate-100 text-center">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Pratinjau Avatar</span>
                    <div id="ihi-cropper-live-preview" class="border-4 border-white shadow-md bg-slate-200 mx-auto"></div>
                    <p class="text-[10px] text-slate-500 leading-relaxed">
                        Output otomatis <strong class="text-slate-700">512&times;512 px WebP</strong> super ringan.
                    </p>
                </div>
            </div>

            {{-- Kontrol Rotasi, Zoom, Reset --}}
            <div class="flex flex-wrap items-center justify-center gap-2 pt-1">
                <button type="button" onclick="ihiCropperRotate(-90)"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition cursor-pointer">
                    &#8634; Putar Kiri
                </button>
                <button type="button" onclick="ihiCropperRotate(90)"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition cursor-pointer">
                    &#8635; Putar Kanan
                </button>
                <button type="button" onclick="ihiCropperZoom(0.15)"
                        class="inline-flex items-center gap-1 px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition cursor-pointer">
                    &#43; Zoom
                </button>
                <button type="button" onclick="ihiCropperZoom(-0.15)"
                        class="inline-flex items-center gap-1 px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition cursor-pointer">
                    &#8722; Perkecil
                </button>
                <button type="button" onclick="ihiCropperReset()"
                        class="inline-flex items-center gap-1 px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-bold transition cursor-pointer">
                    Reset
                </button>
            </div>
        </div>

        {{-- Footer --}}
        <div class="px-5 sm:px-6 py-4 border-t border-slate-100 bg-slate-50/70 flex flex-col-reverse sm:flex-row sm:items-center justify-end gap-2.5 shrink-0">
            <button type="button"
                    onclick="closeProfileCropperModal()"
                    class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 text-xs font-bold transition cursor-pointer">
                Batal
            </button>
            <button type="button"
                    id="ihi-cropper-save-btn"
                    onclick="ihiCropperSave()"
                    class="w-full sm:w-auto px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold uppercase tracking-wider shadow-sm transition cursor-pointer disabled:opacity-60">
                Simpan Foto Profil
            </button>
        </div>

    </div>
</div>

<script>
(function () {
    const MAX_FILE_BYTES = 2 * 1024 * 1024; // 2 MB
    const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];
    const ALLOWED_MIMES = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
    const UPLOAD_ENDPOINT = @json(route('profile.picture.update'));

    let cropperInstance = null;
    let currentPreviewImgId = @json($previewImgId);
    let currentInitialSpanId = @json($initialSpanId);

    function showCropperError(msg) {
        const errBox = document.getElementById('ihi-cropper-error');
        if (!errBox) return;
        errBox.textContent = msg;
        errBox.classList.remove('hidden');
    }

    function hideCropperError() {
        const errBox = document.getElementById('ihi-cropper-error');
        if (!errBox) return;
        errBox.textContent = '';
        errBox.classList.add('hidden');
    }

    window.handleProfilePhotoSelect = function (event, previewImgId, initialSpanId) {
        const input = event.target;
        const file = input && input.files ? input.files[0] : null;
        if (!file) return;

        currentPreviewImgId = previewImgId || currentPreviewImgId;
        currentInitialSpanId = initialSpanId || currentInitialSpanId;

        // Validasi sisi klien: format & ukuran maks 2MB
        const fileName = (file.name || '').toLowerCase();
        const ext = fileName.includes('.') ? fileName.split('.').pop() : '';
        if (!ALLOWED_EXTENSIONS.includes(ext) || (file.type && !ALLOWED_MIMES.includes(file.type.toLowerCase()))) {
            alert('Format file tidak didukung. Gunakan gambar .jpg, .jpeg, .png, atau .webp.');
            input.value = '';
            return;
        }

        if (file.size > MAX_FILE_BYTES) {
            alert('Ukuran gambar maksimal 2 MB. File Anda berukuran ' + (file.size / (1024 * 1024)).toFixed(2) + ' MB.');
            input.value = '';
            return;
        }

        const reader = new FileReader();
        reader.onload = function (e) {
            openProfileCropperModal(e.target.result);
        };
        reader.readAsDataURL(file);
        input.value = '';
    };

    window.openProfileCropperModal = function (dataUrl) {
        const modal = document.getElementById('ihi-profile-cropper-modal');
        const img = document.getElementById('ihi-cropper-source-img');
        if (!modal || !img) return;

        hideCropperError();
        if (cropperInstance) {
            cropperInstance.destroy();
            cropperInstance = null;
        }

        img.src = dataUrl;
        modal.classList.remove('hidden');
        modal.classList.add('flex');

        img.onload = function () {
            if (typeof Cropper === 'undefined') {
                showCropperError('Library pemotong gambar gagal dimuat. Periksa koneksi internet Anda.');
                return;
            }
            cropperInstance = new Cropper(img, {
                aspectRatio: 1,
                viewMode: 1,
                dragMode: 'move',
                autoCropArea: 0.9,
                responsive: true,
                restore: false,
                guides: true,
                center: true,
                highlight: false,
                cropBoxMovable: true,
                cropBoxResizable: true,
                toggleDragModeOnDblclick: false,
                preview: '#ihi-cropper-live-preview',
            });
        };
    };

    window.closeProfileCropperModal = function () {
        const modal = document.getElementById('ihi-profile-cropper-modal');
        if (cropperInstance) {
            cropperInstance.destroy();
            cropperInstance = null;
        }
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    };

    window.ihiCropperRotate = function (deg) {
        if (cropperInstance) cropperInstance.rotate(deg);
    };

    window.ihiCropperZoom = function (ratio) {
        if (cropperInstance) cropperInstance.zoom(ratio);
    };

    window.ihiCropperReset = function () {
        if (cropperInstance) cropperInstance.reset();
    };

    window.ihiCropperSave = function () {
        if (!cropperInstance) return;

        const saveBtn = document.getElementById('ihi-cropper-save-btn');
        hideCropperError();

        const canvas = cropperInstance.getCroppedCanvas({
            width: 512,
            height: 512,
            imageSmoothingEnabled: true,
            imageSmoothingQuality: 'high',
        });

        if (!canvas) {
            showCropperError('Gagal memproses hasil pemotongan gambar.');
            return;
        }

        if (saveBtn) {
            saveBtn.disabled = true;
            saveBtn.textContent = 'Mengunggah...';
        }

        const uploadBlob = function (blob, filename) {
            const formData = new FormData();
            formData.append('profile_picture', blob, filename);

            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

            fetch(UPLOAD_ENDPOINT, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                credentials: 'same-origin',
                body: formData,
            })
            .then(async function (res) {
                const json = await res.json().catch(function () { return {}; });
                if (!res.ok || json.status !== 'success') {
                    throw new Error(json.message || 'Gagal mengunggah foto profil.');
                }
                return json;
            })
            .then(function (json) {
                const newUrl = (json.data && json.data.profile_picture_url) ? (json.data.profile_picture_url + '?t=' + Date.now()) : '';
                if (newUrl) {
                    const previewImg = document.getElementById(currentPreviewImgId);
                    const initialSpan = document.getElementById(currentInitialSpanId);
                    if (previewImg) {
                        previewImg.src = newUrl;
                        previewImg.classList.remove('hidden');
                    }
                    if (initialSpan) {
                        initialSpan.classList.add('hidden');
                    }
                }
                closeProfileCropperModal();
            })
            .catch(function (err) {
                showCropperError(err.message || 'Terjadi kesalahan saat mengunggah foto profil.');
            })
            .finally(function () {
                if (saveBtn) {
                    saveBtn.disabled = false;
                    saveBtn.textContent = 'Simpan Foto Profil';
                }
            });
        };

        canvas.toBlob(function (blob) {
            if (blob) {
                uploadBlob(blob, 'profile.webp');
            } else {
                canvas.toBlob(function (pngBlob) {
                    if (pngBlob) {
                        uploadBlob(pngBlob, 'profile.png');
                    } else {
                        showCropperError('Browser gagal mengonversi gambar.');
                        if (saveBtn) {
                            saveBtn.disabled = false;
                            saveBtn.textContent = 'Simpan Foto Profil';
                        }
                    }
                }, 'image/png');
            }
        }, 'image/webp', 0.85);
    };
})();
</script>
