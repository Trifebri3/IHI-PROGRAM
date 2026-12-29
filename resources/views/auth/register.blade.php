{{-- resources/views/auth/register.blade.php --}}
<x-guest-layout>
    <style>
        /* CSS MANDIRI TERISOLASI UNTUK FORM MAHAL - RESPONSIF */
        .input-group {
            margin-bottom: 1.5rem;
            position: relative;
        }

        .form-label {
            display: block;
            font-size: 0.85rem;
            font-weight: 600;
            color: #374151;
            margin-bottom: 0.5rem;
            margin-left: 0.25rem;
            transition: color 0.3s ease;
        }

        .input-field {
            width: 100%;
            padding: 0.85rem 1.1rem;
            background: #fdfdfd;
            border: 1.5px solid #e5e7eb;
            border-radius: 1rem;
            font-size: 0.95rem;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            color: #1f2937;
        }

        .input-field:focus {
            outline: none;
            background: #ffffff;
            border-color: #22c55e;
            box-shadow: 0 0 0 4px rgba(34, 197, 94, 0.08);
            transform: translateY(-1px);
        }

        textarea.input-field {
            resize: vertical;
            min-height: 80px;
        }

        .phone-group {
            display: flex;
            gap: 0.75rem;
            flex-wrap: wrap;
        }

        .phone-group select {
            width: auto;
            min-width: 100px;
            flex-shrink: 0;
        }

        .phone-group .input-field {
            flex: 1;
            min-width: 150px;
        }

        .btn-green {
            width: 100%;
            padding: 1rem;
            background: #16a34a;
            color: white;
            border: none;
            border-radius: 1.1rem;
            font-weight: 700;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.4s ease;
            box-shadow: 0 10px 20px -5px rgba(22, 163, 74, 0.3);
            position: relative;
            overflow: hidden;
        }

        .btn-green:hover {
            background: #15803d;
            transform: translateY(-2px);
            box-shadow: 0 15px 25px -5px rgba(22, 163, 74, 0.4);
        }

        .btn-green:active {
            transform: translateY(0);
        }

        /* Loading state pada tombol */
        .btn-green.loading {
            opacity: 0.8;
            cursor: not-allowed;
            transform: none;
            pointer-events: none;
        }

        .btn-green.loading .btn-text {
            opacity: 0.7;
        }

        .btn-green.loading::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 1.2rem;
            height: 1.2rem;
            margin-left: -0.6rem;
            margin-top: -0.6rem;
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-top-color: white;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        .link-green {
            color: #16a34a;
            text-decoration: none;
            transition: all 0.3s;
        }

        .link-green:hover {
            color: #15803d;
            text-decoration: underline;
        }

        .checkbox-custom {
            width: 1.2rem;
            height: 1.2rem;
            border-radius: 0.4rem;
            border: 2px solid #e5e7eb;
            accent-color: #16a34a;
            flex-shrink: 0;
        }

        .info-badge {
            margin-top: 2.5rem;
            padding: 1.25rem;
            background: #f0fdf4;
            border-left: 4px solid #22c55e;
            border-radius: 1rem;
            color: #166534;
            font-size: 0.85rem;
        }

        .photo-upload-zone {
            border: 2px dashed #cbd5e1;
            border-radius: 1rem;
            padding: 1.25rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            background: #fafafa;
            display: block;
            width: 100%;
        }

        .photo-upload-zone:hover {
            border-color: #22c55e;
            background: #f0fdf4;
        }

        .photo-preview {
            margin-top: 1rem;
            text-align: center;
            display: none;
        }

        .photo-preview img {
            max-width: 100px;
            max-height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #22c55e;
            padding: 3px;
        }

        .file-name {
            font-size: 0.75rem;
            color: #6b7280;
            margin-top: 0.5rem;
            display: block;
            word-break: break-all;
        }

        /* Grid responsif */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
        }

        /* LOADING OVERLAY - ANIMASI FULLSCREEN */
        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.6);
            backdrop-filter: blur(8px);
            z-index: 9999;
            display: flex;
            align-items: center;
            justify-content: center;
            visibility: hidden;
            opacity: 0;
            transition: visibility 0.3s, opacity 0.3s;
        }

        .loading-overlay.active {
            visibility: visible;
            opacity: 1;
        }

        .loading-card {
            background: white;
            border-radius: 2rem;
            padding: 2rem 2.5rem;
            text-align: center;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            animation: fadeInScale 0.3s ease-out;
            max-width: 90%;
            width: 320px;
        }

        @keyframes fadeInScale {
            from {
                opacity: 0;
                transform: scale(0.9);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        /* Spinner animasi */
        .spinner-circle {
            width: 60px;
            height: 60px;
            margin: 0 auto 1.5rem;
            position: relative;
        }

        .spinner-circle .circle {
            width: 100%;
            height: 100%;
            border: 4px solid #e5e7eb;
            border-top-color: #16a34a;
            border-right-color: #22c55e;
            border-radius: 50%;
            animation: spinCircle 0.8s linear infinite;
        }

        @keyframes spinCircle {
            to { transform: rotate(360deg); }
        }

        /* Pulsa animasi */
        .pulse-text {
            animation: pulse 1.5s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 0.6; }
            50% { opacity: 1; }
        }

        /* Progress bar animasi */
        .progress-steps {
            display: flex;
            justify-content: center;
            gap: 0.5rem;
            margin-top: 1.5rem;
        }

        .progress-dot {
            width: 8px;
            height: 8px;
            background: #d1d5db;
            border-radius: 50%;
            animation: dotPulse 1.4s ease-in-out infinite;
        }

        .progress-dot:nth-child(1) { animation-delay: 0s; }
        .progress-dot:nth-child(2) { animation-delay: 0.2s; }
        .progress-dot:nth-child(3) { animation-delay: 0.4s; }
        .progress-dot:nth-child(4) { animation-delay: 0.6s; }
        .progress-dot:nth-child(5) { animation-delay: 0.8s; }

        @keyframes dotPulse {
            0%, 100% {
                background: #d1d5db;
                transform: scale(1);
            }
            50% {
                background: #16a34a;
                transform: scale(1.2);
            }
        }

        /* Responsive breakpoints */
        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
                gap: 0;
            }

            .phone-group {
                flex-direction: column;
            }

            .phone-group select {
                width: 100%;
            }

            .input-field {
                padding: 0.75rem 1rem;
                font-size: 0.9rem;
            }

            .btn-green {
                padding: 0.85rem;
                font-size: 0.95rem;
            }

            .info-badge {
                padding: 1rem;
                font-size: 0.8rem;
            }

            .loading-card {
                padding: 1.5rem;
                width: 280px;
            }
        }

        @media (max-width: 480px) {
            .input-group {
                margin-bottom: 1rem;
            }

            .form-label {
                font-size: 0.8rem;
            }

            .photo-upload-zone {
                padding: 0.9rem;
            }
        }

        /* Toast notification */
        .toast-error {
            position: fixed;
            bottom: 2rem;
            left: 50%;
            transform: translateX(-50%);
            background: #ef4444;
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 3rem;
            font-size: 0.85rem;
            font-weight: 500;
            z-index: 10000;
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
            animation: slideUp 0.3s ease-out;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateX(-50%) translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateX(-50%) translateY(0);
            }
        }
    </style>

    <div class="mb-6 text-center">
        <h2 class="text-2xl font-bold text-gray-900">Registrasi Akun IHI</h2>
        <p class="text-gray-500 text-sm mt-1">Bergabunglah dengan ekosistem pendidikan hijau kami</p>
    </div>

    @if (session('error'))
        <div class="mb-5 text-sm font-medium text-red-700 bg-red-50 p-3.5 rounded-xl border-l-4 border-red-500">
            {{ session('error') }}
        </div>
    @endif

    @if ($errors->any())
        <div id="registerErrorSummary" class="mb-5 p-4 rounded-2xl bg-red-50 border-2 border-red-300 text-red-900 text-xs shadow-sm">
            <div class="font-extrabold text-red-800 mb-1.5 flex items-center gap-1.5">
                <span>&#9888;&#65039;</span>
                <span>Pendaftaran Belum Berhasil — Periksa Kolom Berikut:</span>
            </div>
            <ul class="list-disc list-inside space-y-1 font-medium">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="mb-6">
        <a href="{{ route('auth.google') }}"
           class="flex w-full items-center justify-center gap-3 rounded-2xl border border-gray-200 bg-white p-3.5 font-semibold text-gray-700 shadow-sm hover:border-green-300 hover:bg-green-50/40 hover:text-gray-900 transition-all duration-200">
            <svg class="w-5 h-5" viewBox="0 0 24 24" aria-hidden="true">
                <path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.2-2.27H12v4.3h6.44a5.51 5.51 0 0 1-2.39 3.61v3h3.87c2.26-2.08 3.57-5.15 3.57-8.64z"/>
                <path fill="#34A853" d="M12 24c3.24 0 5.95-1.07 7.93-2.91l-3.87-3c-1.07.72-2.45 1.15-4.06 1.15-3.12 0-5.77-2.11-6.72-4.95H1.29v3.1A12 12 0 0 0 12 24z"/>
                <path fill="#FBBC05" d="M5.28 14.29A7.2 7.2 0 0 1 4.9 12c0-.79.14-1.56.38-2.29V6.61H1.29A12 12 0 0 0 0 12c0 1.94.46 3.77 1.29 5.39l3.99-3.1z"/>
                <path fill="#EA4335" d="M12 4.76c1.76 0 3.34.61 4.58 1.8l3.44-3.44C17.95 1.19 15.24 0 12 0A12 12 0 0 0 1.29 6.61l3.99 3.1C6.23 6.87 8.88 4.76 12 4.76z"/>
            </svg>
            <span>Daftar Cepat dengan Google</span>
        </a>
        <div class="relative mt-6">
            <div class="absolute inset-0 flex items-center"><div class="w-full border-t border-gray-200"></div></div>
            <div class="relative flex justify-center text-xs"><span class="bg-white px-4 text-gray-400">Atau daftar dengan formulir email</span></div>
        </div>
    </div>

    <form method="POST" action="{{ route('register') }}" id="registerForm" enctype="multipart/form-data">
        @csrf

        <input type="hidden" name="continue" value="{{ request('continue') }}">

        <div class="form-grid">
            <div class="input-group">
                <label class="form-label" for="name">Nama Lengkap</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" required
                       class="input-field" placeholder="Contoh: Budi Santoso">
                @error('name') <div class="text-red-600 text-xs mt-1">{{ $message }}</div> @enderror
            </div>

            <div class="input-group">
                <label class="form-label" for="username">Username</label>
                <input id="username" type="text" name="username" value="{{ old('username') }}" required
                       class="input-field" placeholder="budisnt_99">
                @error('username') <div class="text-red-600 text-xs mt-1">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="input-group">
            <label class="form-label" for="email">Alamat Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required
                   class="input-field" placeholder="budi@email.com">
            @error('email') <div class="text-red-600 text-xs mt-1">{{ $message }}</div> @enderror
        </div>

        <div class="input-group">
            <label class="form-label" for="phone_number">Nomor Telepon</label>
            <div class="phone-group">
                <select name="country_code" class="input-field" style="width: auto; min-width: 100px;">
                    <option value="+62">+62 (Indonesia)</option>
                    <option value="+60">+60 (Malaysia)</option>
                    <option value="+65">+65 (Singapura)</option>
                    <option value="+61">+61 (Australia)</option>
                    <option value="+1">+1 (Amerika Serikat)</option>
                </select>
                <input id="phone_number" type="tel" name="phone_number" value="{{ old('phone_number') }}" required
                       class="input-field" placeholder="812 3456 7890">
            </div>
            @error('phone_number') <div class="text-red-600 text-xs mt-1">{{ $message }}</div> @enderror
        </div>



        <div class="form-grid">
            <div class="input-group">
                <label class="form-label" for="password">Kata Sandi <span class="text-red-500">*</span></label>
                <input id="password" type="password" name="password" required minlength="8"
                       class="input-field @error('password') border-red-500 bg-red-50/30 @enderror" placeholder="Minimal 8 karakter">
                <div id="password-hint" class="text-[11px] text-gray-500 mt-1">Minimal 8 karakter (kombinasi huruf &amp; angka disarankan).</div>
                @error('password') <div class="text-red-600 text-xs mt-1 font-semibold">&#9888; {{ $message }}</div> @enderror
            </div>

            <div class="input-group">
                <label class="form-label" for="password_confirmation">Konfirmasi Kata Sandi <span class="text-red-500">*</span></label>
                <input id="password_confirmation" type="password" name="password_confirmation" required minlength="8"
                       class="input-field" placeholder="Ketik ulang kata sandi">
                <div id="password-match-hint" class="text-[11px] text-gray-500 mt-1">Harus sama persis dengan kata sandi di samping.</div>
            </div>
        </div>

        <div class="input-group mb-6">
            <label class="flex items-start gap-3 cursor-pointer">
                <input type="checkbox" name="terms" id="terms" value="1" required class="checkbox-custom mt-1">
                <span class="text-xs text-gray-600 leading-relaxed">
                    Saya menyetujui <a href="{{ route('syarat-ketentuan') }}" class="link-green font-bold" target="_blank">Syarat & Ketentuan</a> serta
                    <a href="{{ route('kebijakan-privasi') }}" class="link-green font-bold" target="_blank">Kebijakan Privasi</a>.
                    Data yang saya berikan akan dienkripsi secara aman.
                </span>
            </label>
            @error('terms') <div class="text-red-600 text-xs mt-1">{{ $message }}</div> @enderror
        </div>

        <button type="submit" class="btn-green" id="submitBtn">
            <span class="btn-text">Daftar Akun IHI</span>
        </button>

        <div class="text-center mt-8 pt-6 border-t border-gray-100 text-sm text-gray-600">
            Sudah punya akun?
            <a href="{{ route('login', ['continue' => request('continue')]) }}" class="link-green font-bold">Masuk di sini</a>
        </div>
    </form>

    <div class="info-badge">
        <div class="font-bold mb-1 text-green-800">Keamanan Data Terjamin</div>
        <div class="leading-relaxed">
            Seluruh data sensitif Anda (Nomor Telepon & Alamat) akan dienkripsi secara otomatis menggunakan standar industri sebelum disimpan di database kami.
        </div>
    </div>

    <!-- LOADING OVERLAY ANIMATION -->
    <div id="loadingOverlay" class="loading-overlay">
        <div class="loading-card">
            <div class="spinner-circle">
                <div class="circle"></div>
            </div>
            <h3 class="text-lg font-bold text-gray-800 mb-2">Memproses Pendaftaran</h3>
            <p id="loadingMessage" class="text-sm text-gray-500">Mengamankan data Anda...</p>
            <div class="progress-steps">
                <div class="progress-dot"></div>
                <div class="progress-dot"></div>
                <div class="progress-dot"></div>
                <div class="progress-dot"></div>
                <div class="progress-dot"></div>
            </div>
            <p class="text-xs text-gray-400 mt-4 pulse-text">Mohon tunggu, jangan tutup halaman ini</p>
        </div>
    </div>

    <script>
        (function() {


            // ========== FORM VALIDASI DAN LOADING ANIMATION ==========
            const form = document.getElementById('registerForm');
            const submitBtn = document.getElementById('submitBtn');
            const loadingOverlay = document.getElementById('loadingOverlay');
            const loadingMessage = document.getElementById('loadingMessage');

            // Pesan loading berganti-ganti untuk animasi teks
            const loadingMessages = [
                'Mengamankan data Anda...',
                'Memverifikasi informasi...',
                'Menyiapkan akun Anda...',
                'Hampir selesai...'
            ];
            let messageIndex = 0;

            let isSubmitted = false;

            if (form) {
                form.addEventListener('submit', function(e) {
                    if (isSubmitted) {
                        e.preventDefault();
                        return false;
                    }

                    const password = document.getElementById('password');
                    const passwordConfirm = document.getElementById('password_confirmation');
                    const terms = document.getElementById('terms');

                    // Validasi password match
                    if (password.value !== passwordConfirm.value) {
                        e.preventDefault();
                        showToast('Konfirmasi kata sandi tidak cocok!');
                        passwordConfirm.focus();
                        return;
                    }

                    // Validasi panjang password minimal 8 karakter (sesuai Rules\Password::defaults)
                    if (password.value.length < 8) {
                        e.preventDefault();
                        showToast('Kata sandi minimal 8 karakter!');
                        password.focus();
                        return;
                    }

                    // Validasi terms & conditions
                    if (!terms.checked) {
                        e.preventDefault();
                        showToast('Anda harus menyetujui Syarat & Ketentuan dan Kebijakan Privasi.');
                        terms.focus();
                        return;
                    }

                    isSubmitted = true;

                    // TAMPILKAN LOADING OVERLAY DENGAN ANIMASI
                    loadingOverlay.classList.add('active');
                    submitBtn.classList.add('loading');
                    setTimeout(() => {
                        submitBtn.disabled = true;
                    }, 50);

                    // Animasi teks loading berganti setiap 1.5 detik
                    const messageInterval = setInterval(() => {
                        messageIndex = (messageIndex + 1) % loadingMessages.length;
                        if (loadingMessage) {
                            loadingMessage.style.opacity = '0';
                            setTimeout(() => {
                                loadingMessage.textContent = loadingMessages[messageIndex];
                                loadingMessage.style.opacity = '1';
                            }, 150);
                        }
                    }, 1500);

                    // Simpan interval untuk dibersihkan jika diperlukan
                    window.loadingMessageInterval = messageInterval;

                    // Submit tetap berjalan (tidak preventDefault lagi)
                    return true;
                });
            }

            // Fungsi toast notifikasi
            function showToast(message) {
                const existingToast = document.querySelector('.toast-error');
                if (existingToast) existingToast.remove();

                const toast = document.createElement('div');
                toast.className = 'toast-error';
                toast.textContent = message;
                document.body.appendChild(toast);

                setTimeout(() => {
                    toast.style.opacity = '0';
                    setTimeout(() => toast.remove(), 300);
                }, 3000);
            }

            // --- Silent Auto-Draft (tanpa password) & Real-Time Password Hint ---
            const REG_DRAFT_KEY = 'ihi_reg_draft_v1';
            const draftFieldIds = ['name', 'username', 'email', 'phone_number'];
            let regTimer = null;

            function saveRegDraft() {
                try {
                    const data = {};
                    draftFieldIds.forEach(id => {
                        const el = document.getElementById(id);
                        if (el && el.value) data[id] = el.value;
                    });
                    const cc = form?.querySelector('select[name="country_code"]');
                    if (cc) data.country_code = cc.value;
                    localStorage.setItem(REG_DRAFT_KEY, JSON.stringify(data));
                } catch (e) {}
            }

            (function restoreRegDraft() {
                try {
                    const raw = localStorage.getItem(REG_DRAFT_KEY);
                    if (!raw) return;
                    const data = JSON.parse(raw);
                    draftFieldIds.forEach(id => {
                        const el = document.getElementById(id);
                        if (el && !el.value && data[id]) el.value = data[id];
                    });
                    const cc = form?.querySelector('select[name="country_code"]');
                    if (cc && data.country_code) cc.value = data.country_code;
                } catch (e) {}
            })();

            if (form) {
                form.addEventListener('input', () => {
                    clearTimeout(regTimer);
                    regTimer = setTimeout(saveRegDraft, 350);
                });
                const pwEl = document.getElementById('password');
                const pwcEl = document.getElementById('password_confirmation');
                const pwHint = document.getElementById('password-hint');
                const pwcHint = document.getElementById('password-match-hint');
                const syncPwHints = () => {
                    if (pwEl && pwHint) {
                        const ok = pwEl.value.length >= 8;
                        pwHint.textContent = pwEl.value.length === 0 ? 'Minimal 8 karakter (kombinasi huruf & angka disarankan).' : (ok ? '✓ Panjang kata sandi memenuhi syarat' : '⚠ Kurang ' + (8 - pwEl.value.length) + ' karakter lagi (minimal 8)');
                        pwHint.className = 'text-[11px] mt-1 ' + (pwEl.value.length === 0 ? 'text-gray-500' : (ok ? 'text-green-700 font-semibold' : 'text-amber-700 font-semibold'));
                    }
                    if (pwEl && pwcEl && pwcHint) {
                        if (!pwcEl.value) {
                            pwcHint.textContent = 'Harus sama persis dengan kata sandi di samping.';
                            pwcHint.className = 'text-[11px] mt-1 text-gray-500';
                        } else if (pwEl.value === pwcEl.value) {
                            pwcHint.textContent = '✓ Kata sandi cocok';
                            pwcHint.className = 'text-[11px] mt-1 text-green-700 font-semibold';
                        } else {
                            pwcHint.textContent = '✕ Konfirmasi kata sandi belum cocok';
                            pwcHint.className = 'text-[11px] mt-1 text-red-600 font-semibold';
                        }
                    }
                };
                pwEl?.addEventListener('input', syncPwHints);
                pwcEl?.addEventListener('input', syncPwHints);
            }

            // Hapus loading overlay jika ada error dari server (setelah halaman selesai load)
            // Ini akan tetap aktif sampai halaman redirect, tidak masalah.
        })();
    </script>
</x-guest-layout>
