@php
    $flashNotifications = [];

    if (session('success')) {
        $flashNotifications[] = [
            'type' => 'success',
            'title' => 'Berhasil!',
            'message' => (string) session('success'),
        ];
    }

    if (session('status') && session('status') !== session('success')) {
        $flashNotifications[] = [
            'type' => 'success',
            'title' => 'Status Diperbarui',
            'message' => (string) session('status'),
        ];
    }

    if (session('error') || session('danger')) {
        $flashNotifications[] = [
            'type' => 'error',
            'title' => 'Gagal Diproses',
            'message' => (string) (session('error') ?? session('danger')),
        ];
    }

    if (session('warning')) {
        $flashNotifications[] = [
            'type' => 'warning',
            'title' => 'Perhatian',
            'message' => (string) session('warning'),
        ];
    }

    if (session('info')) {
        $flashNotifications[] = [
            'type' => 'info',
            'title' => 'Informasi',
            'message' => (string) session('info'),
        ];
    }

    if (isset($errors) && $errors->any()) {
        $errMessages = $errors->all();
        $preview = implode(' • ', array_slice($errMessages, 0, 3));
        if (count($errMessages) > 3) {
            $preview .= ' (+' . (count($errMessages) - 3) . ' lainnya)';
        }
        $flashNotifications[] = [
            'type' => 'error',
            'title' => 'Gagal Menyimpan / Mengisi Form',
            'message' => $preview,
            'duration' => 7500,
        ];
    }
@endphp

<style>
@keyframes ihiToastIn {
    0% {
        opacity: 0;
        transform: translate3d(24px, -8px, 0) scale(0.94);
    }
    70% {
        opacity: 1;
        transform: translate3d(-4px, 0, 0) scale(1.015);
    }
    100% {
        opacity: 1;
        transform: translate3d(0, 0, 0) scale(1);
    }
}

@keyframes ihiToastShake {
    0%, 100% { transform: translateX(0); }
    18% { transform: translateX(-6px); }
    36% { transform: translateX(6px); }
    54% { transform: translateX(-4px); }
    72% { transform: translateX(4px); }
    90% { transform: translateX(-2px); }
}

@keyframes ihiToastOut {
    0% {
        opacity: 1;
        transform: translate3d(0, 0, 0) scale(1);
    }
    100% {
        opacity: 0;
        transform: translate3d(28px, -6px, 0) scale(0.95);
    }
}

@keyframes ihiIconPop {
    0% { transform: scale(0.6) rotate(-8deg); opacity: 0; }
    65% { transform: scale(1.12) rotate(3deg); opacity: 1; }
    100% { transform: scale(1) rotate(0deg); opacity: 1; }
}

@keyframes ihiToastProgress {
    from { transform: scaleX(1); }
    to { transform: scaleX(0); }
}

.ihi-toast-stack {
    position: fixed;
    top: 1rem;
    right: 1rem;
    z-index: 99999;
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
    width: min(24rem, calc(100vw - 2rem));
    pointer-events: none;
}

.ihi-toast-card {
    pointer-events: auto;
    position: relative;
    overflow: hidden;
    border-radius: 1rem;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    box-shadow: 0 18px 40px -12px rgba(15, 23, 42, 0.22);
    padding: 0.875rem 1rem;
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
    animation: ihiToastIn 0.42s cubic-bezier(0.22, 1.28, 0.36, 1) both;
}

.ihi-toast-card.is-error {
    border-color: #fecdd3;
    background: linear-gradient(135deg, #ffffff 0%, #fff1f2 100%);
    animation: ihiToastIn 0.4s cubic-bezier(0.22, 1.28, 0.36, 1) both, ihiToastShake 0.45s ease-in-out 0.32s 1;
}

.ihi-toast-card.is-success {
    border-color: #a7f3d0;
    background: linear-gradient(135deg, #ffffff 0%, #ecfdf5 100%);
}

.ihi-toast-card.is-warning {
    border-color: #fde68a;
    background: linear-gradient(135deg, #ffffff 0%, #fffbeb 100%);
}

.ihi-toast-card.is-info {
    border-color: #bae6fd;
    background: linear-gradient(135deg, #ffffff 0%, #f0f9ff 100%);
}

.ihi-toast-card.is-leaving {
    animation: ihiToastOut 0.28s ease-in forwards;
}

.ihi-toast-icon-wrap {
    width: 2.75rem;
    height: 2.75rem;
    border-radius: 0.75rem;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(255, 255, 255, 0.9);
    border: 1px solid rgba(148, 163, 184, 0.2);
    padding: 0.25rem;
    animation: ihiIconPop 0.45s cubic-bezier(0.22, 1.28, 0.36, 1) 0.08s both;
}

.ihi-toast-progress {
    position: absolute;
    left: 0;
    right: 0;
    bottom: 0;
    height: 3px;
    transform-origin: left center;
    animation: ihiToastProgress var(--ihi-duration, 5500ms) linear forwards;
}

.ihi-toast-card:hover .ihi-toast-progress {
    animation-play-state: paused;
}

.ihi-toast-card.is-success .ihi-toast-progress { background: #10b981; }
.ihi-toast-card.is-error .ihi-toast-progress { background: #e11d48; }
.ihi-toast-card.is-warning .ihi-toast-progress { background: #f59e0b; }
.ihi-toast-card.is-info .ihi-toast-progress { background: #0ea5e9; }

@keyframes ihiIconFloat {
    0%, 100% { transform: translateY(0px) rotate(0deg); }
    50% { transform: translateY(-5px) rotate(1.5deg); }
}

@keyframes ihiIconWiggle {
    0% { transform: scale(1) rotate(0deg); }
    25% { transform: scale(1.16) rotate(-7deg); }
    55% { transform: scale(1.12) rotate(6deg); }
    80% { transform: scale(1.05) rotate(-3deg); }
    100% { transform: scale(1) rotate(0deg); }
}

.ihi-icon-interactive {
    cursor: pointer;
    animation: ihiIconFloat 4.2s ease-in-out infinite;
    transition: transform 0.28s cubic-bezier(0.34, 1.56, 0.64, 1), filter 0.28s ease;
    will-change: transform;
}

.ihi-icon-interactive:hover {
    animation-play-state: paused;
    transform: scale(1.12) rotate(-4deg) translateY(-2px);
    filter: drop-shadow(0 8px 14px rgba(15, 23, 42, 0.14));
}

.ihi-icon-interactive:active {
    transform: scale(0.92);
}

.ihi-icon-interactive.is-wiggling {
    animation: ihiIconWiggle 0.55s cubic-bezier(0.34, 1.56, 0.64, 1) 1 !important;
}
</style>

<div id="ihi-toast-stack" class="ihi-toast-stack" aria-live="polite" aria-atomic="true"></div>

<script>
(function () {
    if (window.__ihiNotifyMounted) return;
    window.__ihiNotifyMounted = true;

    const ICONS = {
        success: @json(asset('images/icons/success.webp')),
        error: @json(asset('images/icons/error.webp')),
        warning: @json(asset('images/icons/announcement.webp')),
        info: @json(asset('images/icons/announcement.webp')),
    };

    const TITLES = {
        success: 'Berhasil!',
        error: 'Gagal Diproses',
        warning: 'Perhatian',
        info: 'Informasi',
    };

    const TITLE_COLORS = {
        success: '#065f46',
        error: '#9f1239',
        warning: '#92400e',
        info: '#075985',
    };

    function getStack() {
        return document.getElementById('ihi-toast-stack');
    }

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = String(str ?? '');
        return div.innerHTML;
    }

    function dismissToast(el) {
        if (!el || el.dataset.leaving === '1') return;
        el.dataset.leaving = '1';
        el.classList.add('is-leaving');
        setTimeout(function () {
            if (el.parentNode) el.parentNode.removeChild(el);
        }, 280);
    }

    function notify(options) {
        const stack = getStack();
        if (!stack) return;

        const opts = typeof options === 'string' ? { message: options } : (options || {});
        const type = ['success', 'error', 'warning', 'info'].includes(opts.type) ? opts.type : 'info';
        const title = opts.title || TITLES[type];
        const message = opts.message || '';
        const duration = typeof opts.duration === 'number' ? opts.duration : (type === 'error' ? 7000 : 5200);

        if (!message) return;

        // Batasi maksimal 4 toast aktif agar layar tetap rapi
        while (stack.children.length >= 4) {
            dismissToast(stack.firstElementChild);
        }

        const card = document.createElement('div');
        card.className = 'ihi-toast-card is-' + type;
        card.setAttribute('role', type === 'error' ? 'alert' : 'status');
        card.style.setProperty('--ihi-duration', duration + 'ms');

        card.innerHTML =
            '<div class="ihi-toast-icon-wrap">' +
                '<img src="' + ICONS[type] + '" alt="' + escapeHtml(title) + '" width="36" height="36" decoding="async" style="width:100%;height:100%;object-fit:contain;">' +
            '</div>' +
            '<div style="flex:1;min-width:0;">' +
                '<div style="font-size:0.8125rem;font-weight:800;line-height:1.25;color:' + TITLE_COLORS[type] + ';">' + escapeHtml(title) + '</div>' +
                '<div style="font-size:0.75rem;line-height:1.45;color:#475569;margin-top:0.2rem;word-break:break-word;">' + escapeHtml(message) + '</div>' +
            '</div>' +
            '<button type="button" aria-label="Tutup notifikasi" style="flex-shrink:0;background:transparent;border:none;color:#94a3b8;cursor:pointer;padding:0.15rem;line-height:1;font-size:1rem;font-weight:700;">&times;</button>' +
            '<div class="ihi-toast-progress"></div>';

        const closeBtn = card.querySelector('button');
        closeBtn.addEventListener('click', function () {
            dismissToast(card);
        });

        let timer = setTimeout(function () {
            dismissToast(card);
        }, duration);

        card.addEventListener('mouseenter', function () {
            clearTimeout(timer);
        });

        card.addEventListener('mouseleave', function () {
            timer = setTimeout(function () {
                dismissToast(card);
            }, 2200);
        });

        stack.appendChild(card);
        return card;
    }

    window.ihiNotify = notify;
    window.notifySuccess = function (message, title) {
        return notify({ type: 'success', title: title || 'Berhasil!', message: message });
    };
    window.notifyError = function (message, title) {
        return notify({ type: 'error', title: title || 'Gagal Diproses', message: message });
    };

    // Validasi ukuran & format file otomatis saat pengguna memilih file upload
    document.addEventListener('change', function (e) {
        const input = e.target;
        if (!input || input.tagName !== 'INPUT' || input.type !== 'file' || !input.files || !input.files.length) {
            return;
        }

        const file = input.files[0];
        const maxMbAttr = parseFloat(input.getAttribute('data-max-mb') || '10');
        const maxBytes = (isNaN(maxMbAttr) ? 10 : maxMbAttr) * 1024 * 1024;

        if (file.size > maxBytes) {
            const actualMb = (file.size / (1024 * 1024)).toFixed(2);
            input.value = '';
            notify({
                type: 'error',
                title: 'Gagal Memilih File Upload',
                message: 'Ukuran berkas "' + file.name + '" (' + actualMb + ' MB) melebihi batas maksimal ' + maxMbAttr + ' MB.',
                duration: 7500,
            });
            return;
        }

        const accept = (input.getAttribute('accept') || '').trim();
        if (accept) {
            const allowedTokens = accept.split(',').map(function (t) { return t.trim().toLowerCase(); }).filter(Boolean);
            const fileName = (file.name || '').toLowerCase();
            const fileType = (file.type || '').toLowerCase();

            const matchesAccept = allowedTokens.some(function (token) {
                if (token.startsWith('.')) return fileName.endsWith(token);
                if (token.endsWith('/*')) return fileType.startsWith(token.slice(0, -1));
                return fileType === token;
            });

            if (allowedTokens.length > 0 && !matchesAccept) {
                input.value = '';
                notify({
                    type: 'error',
                    title: 'Format File Tidak Didukung',
                    message: 'Berkas "' + file.name + '" tidak sesuai format yang diizinkan (' + accept + ').',
                    duration: 7500,
                });
            }
        }
    }, true);

    // Peringatan otomatis bila form gagal validasi HTML5 saat disubmit
    let lastInvalidNoticeAt = 0;
    document.addEventListener('invalid', function (e) {
        const now = Date.now();
        if (now - lastInvalidNoticeAt < 1800) return;
        lastInvalidNoticeAt = now;

        const field = e.target;
        const label = field && (field.getAttribute('data-label') || field.getAttribute('placeholder') || field.getAttribute('name')) || 'kolom wajib';
        notify({
            type: 'warning',
            title: 'Form Belum Lengkap / Valid',
            message: 'Mohon periksa kembali isian "' + label + '" sebelum mengirim atau menyimpan form.',
            duration: 5500,
        });
    }, true);

    // Notifikasi status koneksi internet saat upload / mengisi form
    window.addEventListener('offline', function () {
        notify({
            type: 'error',
            title: 'Koneksi Internet Terputus',
            message: 'Pengiriman form dan upload file tidak dapat dilanjutkan sampai koneksi kembali pulih.',
            duration: 8000,
        });
    });

    window.addEventListener('online', function () {
        notify({
            type: 'success',
            title: 'Koneksi Kembali Terhubung',
            message: 'Jaringan internet telah pulih. Anda dapat melanjutkan pengiriman form.',
            duration: 4500,
        });
    });

    const initialNotifications = @json($flashNotifications);
    if (Array.isArray(initialNotifications) && initialNotifications.length > 0) {
        const mountInitial = function () {
            initialNotifications.forEach(function (item, idx) {
                setTimeout(function () {
                    notify(item);
                }, idx * 140);
            });
        };

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', mountInitial);
        } else {
            mountInitial();
        }
    }

    document.addEventListener('click', function (e) {
        const icon = e.target && e.target.closest ? e.target.closest('.ihi-icon-interactive') : null;
        if (!icon) return;
        icon.classList.remove('is-wiggling');
        void icon.offsetWidth;
        icon.classList.add('is-wiggling');
        setTimeout(function () {
            icon.classList.remove('is-wiggling');
        }, 560);
    });
})();
</script>
