@props([
    'protected' => false,
    'intervalMs' => 180000, // 3 menit cek sesi & refresh CSRF saat aktif
    'idleTimeoutMs' => 1800000, // 30 menit auto-logout ketat bila tidak ada aktivitas
])

<script>
(function () {
    if (window.__ihiKeepAliveMounted) return;
    window.__ihiKeepAliveMounted = true;

    const KEEP_ALIVE_URL = @json(url('/session/keep-alive'));
    const LOGIN_URL = @json(route('login'));
    const IS_PROTECTED = @json((bool) $protected);
    const INTERVAL_MS = {{ (int) $intervalMs }};
    const IDLE_TIMEOUT_MS = {{ (int) $idleTimeoutMs }};
    const REDIRECT_GUARD_KEY = 'ihi_session_redirect_at';

    let lastPingAt = Date.now();
    let lastActivityAt = Date.now();
    let consecutiveErrors = 0;

    function markActivity() {
        lastActivityAt = Date.now();
    }

    ['mousemove', 'keydown', 'click', 'scroll', 'touchstart'].forEach(function (evt) {
        window.addEventListener(evt, markActivity, { passive: true });
    });

    function syncCsrfTokens(newToken) {
        if (!newToken) return;
        const meta = document.querySelector('meta[name="csrf-token"]');
        if (meta) {
            meta.setAttribute('content', newToken);
        }
        document.querySelectorAll('input[name="_token"]').forEach(function (input) {
            input.value = newToken;
        });
    }

    function redirectToLoginOnce(reasonMessage) {
        const lastRedirect = parseInt(sessionStorage.getItem(REDIRECT_GUARD_KEY) || '0', 10);
        if (Date.now() - lastRedirect < 15000) {
            return; // Cegah infinite redirect loop
        }
        sessionStorage.setItem(REDIRECT_GUARD_KEY, String(Date.now()));

        if (reasonMessage && window.ihiNotify) {
            window.ihiNotify({
                type: 'warning',
                title: 'Sesi Berakhir',
                message: reasonMessage,
                duration: 2500,
            });
            setTimeout(function () {
                window.location.href = LOGIN_URL;
            }, 900);
            return;
        }

        window.location.href = LOGIN_URL;
    }

    window.__ihiAutoLogoutRedirect = redirectToLoginOnce;

    // Interceptor global fetch pada halaman terproteksi: jika ada respons 401/419 atau redirect ke login, langsung arahkan ke halaman login
    if (IS_PROTECTED && typeof window.fetch === 'function' && !window.__ihiFetchWrapped) {
        window.__ihiFetchWrapped = true;
        const originalFetch = window.fetch.bind(window);
        window.fetch = function (input, init) {
            return originalFetch(input, init).then(function (res) {
                try {
                    const urlStr = typeof input === 'string' ? input : (input && input.url ? input.url : '');
                    const isSameOrigin = !urlStr || urlStr.startsWith('/') || urlStr.startsWith(window.location.origin);
                    if (isSameOrigin && (res.status === 401 || res.status === 419)) {
                        redirectToLoginOnce('Sesi Anda telah berakhir. Mengarahkan ke halaman login...');
                    }
                } catch (e) {}
                return res;
            });
        };
    }

    function pingSession() {
        // Jika di halaman login/terproteksi sudah idle terlalu lama -> auto logout & arahkan login ulang
        if (IS_PROTECTED && (Date.now() - lastActivityAt) >= IDLE_TIMEOUT_MS) {
            redirectToLoginOnce('Anda tidak aktif terlalu lama. Silakan login kembali demi keamanan akun.');
            return;
        }

        if (consecutiveErrors >= 5) {
            consecutiveErrors = 0; // Reset agar tetap bisa cek ulang
            return;
        }

        fetch(KEEP_ALIVE_URL, {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
            cache: 'no-store',
        })
        .then(function (res) {
            if (res.status === 401 || res.status === 419) {
                if (IS_PROTECTED) {
                    redirectToLoginOnce('Sesi Anda telah berakhir. Mengarahkan ke halaman login...');
                }
                throw new Error('HTTP ' + res.status);
            }
            if (!res.ok) throw new Error('HTTP ' + res.status);
            return res.json();
        })
        .then(function (data) {
            consecutiveErrors = 0;
            lastPingAt = Date.now();
            if (data && data.csrf_token) {
                syncCsrfTokens(data.csrf_token);
            }
            if (IS_PROTECTED && data && data.authenticated === false) {
                redirectToLoginOnce('Sesi login Anda telah berakhir. Silakan masuk kembali.');
            }
        })
        .catch(function () {
            consecutiveErrors++;
        });
    }

    setInterval(function () {
        if (IS_PROTECTED && (Date.now() - lastActivityAt) >= IDLE_TIMEOUT_MS) {
            redirectToLoginOnce('Sesi Anda berakhir karena lama tidak ada aktivitas. Silakan login ulang.');
            return;
        }
        if (document.visibilityState === 'visible' && (Date.now() - lastPingAt) >= INTERVAL_MS) {
            pingSession();
        }
    }, 60000);

    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'visible') {
            if (IS_PROTECTED && (Date.now() - lastActivityAt) >= IDLE_TIMEOUT_MS) {
                redirectToLoginOnce('Sesi Anda telah berakhir karena lama ditinggalkan. Silakan login ulang.');
                return;
            }
            if ((Date.now() - lastPingAt) > 60000) {
                pingSession();
            }
        }
    });
})();
</script>
