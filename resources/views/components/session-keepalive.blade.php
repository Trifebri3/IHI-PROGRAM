@props([
    'protected' => false,
    'intervalMs' => 600000, // 10 menit
])

<script>
(function () {
    if (window.__ihiKeepAliveMounted) return;
    window.__ihiKeepAliveMounted = true;

    const KEEP_ALIVE_URL = @json(url('/session/keep-alive'));
    const LOGIN_URL = @json(route('login'));
    const IS_PROTECTED = @json((bool) $protected);
    const INTERVAL_MS = {{ (int) $intervalMs }};
    const REDIRECT_GUARD_KEY = 'ihi_session_redirect_at';

    let lastPingAt = Date.now();
    let consecutiveErrors = 0;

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

    function redirectToLoginOnce() {
        const lastRedirect = parseInt(sessionStorage.getItem(REDIRECT_GUARD_KEY) || '0', 10);
        if (Date.now() - lastRedirect < 15000) {
            return; // Cegah infinite redirect loop
        }
        sessionStorage.setItem(REDIRECT_GUARD_KEY, String(Date.now()));
        window.location.href = LOGIN_URL;
    }

    function pingSession() {
        if (consecutiveErrors >= 2) return;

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
                redirectToLoginOnce();
            }
        })
        .catch(function () {
            consecutiveErrors++;
        });
    }

    setInterval(function () {
        if (document.visibilityState === 'visible') {
            pingSession();
        }
    }, INTERVAL_MS);

    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'visible' && (Date.now() - lastPingAt) > 300000) {
            pingSession();
        }
    });
})();
</script>
