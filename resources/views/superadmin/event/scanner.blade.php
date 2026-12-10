@extends('superadmin.layouts.app')

@section('title', 'Event QR Scanner')

@section('content')
<div class="py-6 max-w-7xl mx-auto space-y-6 px-4 sm:px-6 lg:px-8">

    <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-sm flex flex-col sm:flex-row justify-between sm:items-center gap-4">
        <div>
            <span class="text-[10px] font-black text-emerald-700 bg-emerald-50 border border-emerald-200 px-3 py-1 rounded-full uppercase tracking-wider">Realtime Check-In Station</span>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight mt-2">Kamera Absensi &amp; Scan Tiket</h1>
            <p class="text-xs text-slate-500 mt-1">
                Arahkan QR Code E-Tiket peserta ke kamera, atau masukkan kode tiket secara manual bila kamera tidak tersedia.
            </p>
        </div>
        <div>
            <a href="{{ request()->routeIs('eventadmin.*') ? route('eventadmin.events.dashboard', $event->id) : route('superadmin.events.dashboard', $event->id) }}" class="inline-flex items-center px-4 py-2.5 bg-slate-900 text-white hover:bg-black text-xs font-bold rounded-xl transition shadow-sm">
                &larr; Kembali ke Dashboard Event
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Scanner Camera View -->
        <div class="lg:col-span-2 bg-white p-6 rounded-3xl border border-slate-200/80 shadow-sm space-y-4">
            <div class="flex flex-wrap justify-between items-center gap-2 pb-3 border-b border-slate-100">
                <h3 class="text-sm font-black text-slate-800 flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    Kamera Pemindai QR
                </h3>
                <span id="camera-status-badge" class="text-[10px] bg-slate-100 px-2.5 py-1 rounded-full text-slate-600 font-bold uppercase tracking-wider">Menyiapkan Kamera...</span>
            </div>

            <!-- HTML5 QR Reader Container (tanpa clipping aspect-square agar kontrol izin kamera & dropdown tampil utuh) -->
            <div class="rounded-2xl bg-slate-950 border border-slate-800 p-3 sm:p-4">
                <div id="interactive-reader" class="w-full max-w-lg mx-auto min-h-[300px] rounded-xl overflow-hidden bg-slate-900 text-white"></div>
            </div>

            <div class="flex flex-wrap gap-3 items-center justify-between text-xs pt-1">
                <div id="camera-select-wrap" class="hidden items-center gap-2">
                    <label for="camera-select" class="font-bold text-slate-600">Pilih Kamera:</label>
                    <select id="camera-select" onchange="switchCamera(this.value)" class="p-2 border border-slate-200 rounded-xl text-xs bg-white font-semibold"></select>
                </div>
                <button type="button" onclick="restartScanner()" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl transition border text-xs cursor-pointer">
                    Muat Ulang Kamera
                </button>
            </div>

            <!-- Input Manual Kode Tiket Cadangan -->
            <form onsubmit="submitManualTicket(event)" class="pt-4 border-t border-slate-100 flex flex-col sm:flex-row gap-2">
                <input type="text" id="manual-ticket-input" placeholder="Atau ketik Nomor Tiket manual (Cth: IHI-EVT-XXXXXXXX)" class="flex-1 p-3 border border-slate-200 rounded-xl text-xs font-mono uppercase font-bold focus:ring-1 focus:ring-emerald-500 outline-none">
                <button type="submit" class="px-5 py-3 bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs uppercase tracking-wider rounded-xl transition cursor-pointer">
                    Check-In Manual
                </button>
            </form>
        </div>

        <!-- Scanned Log & Feedback -->
        <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-sm space-y-5 flex flex-col justify-between">
            <div class="space-y-4">
                <div class="pb-3 border-b border-slate-100">
                    <h3 class="text-sm font-black text-slate-800">Hasil Pindaian Terakhir</h3>
                    <p class="text-xs text-slate-400 mt-0.5">Kehadiran &amp; auto-share piagam tercatat real-time.</p>
                </div>

                <!-- Dynamic Feedback Box -->
                <div id="scan-feedback" class="hidden p-4 rounded-2xl border flex flex-col items-center justify-center text-center space-y-2 transition-all duration-300">
                    <img id="feedback-icon-img" src="{{ asset('images/icons/success.webp') }}" alt="Status" width="48" height="48" class="w-12 h-12 object-contain">
                    <span id="feedback-status" class="text-xs font-black uppercase tracking-wider"></span>
                    <p id="feedback-message" class="text-xs font-semibold text-slate-700"></p>
                </div>

                <!-- Scanned List Log -->
                <div class="space-y-2 max-h-72 overflow-y-auto pr-1" id="scanned-logs">
                    <p class="text-xs text-slate-400 italic text-center py-8" id="log-empty-state">
                        Belum ada tiket yang dipindai pada sesi ini.
                    </p>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100">
                <div class="text-[10px] text-slate-400 font-semibold uppercase tracking-wider text-center">
                    Suara konfirmasi check-in aktif
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Load html5-qrcode Library -->
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
    let html5QrCode = null;
    let lastScannedCode = null;
    let scanTimeout = null;
    let activeCameraId = null;
    const inFlightTickets = new Set();
    const recordedTickets = new Set();

    const ICONS = {
        success: @json(asset('images/icons/success.webp')),
        warning: @json(asset('images/icons/announcement.webp')),
        error: @json(asset('images/icons/error.webp')),
    };

    @php
        $checkinTemplateUrl = request()->routeIs('eventadmin.*')
            ? route('eventadmin.events.scan-checkin', '__TICKET__')
            : route('superadmin.events.scan-checkin', '__TICKET__');
    @endphp
    const CHECKIN_TEMPLATE_URL = @json($checkinTemplateUrl);

    const AudioCtx = window.AudioContext || window.webkitAudioContext;
    let audioCtx = null;

    function playBeep(success) {
        try {
            if (!AudioCtx) return;
            if (!audioCtx) audioCtx = new AudioCtx();
            if (audioCtx.state === 'suspended') audioCtx.resume();

            const osc = audioCtx.createOscillator();
            const gain = audioCtx.createGain();
            osc.connect(gain);
            gain.connect(audioCtx.destination);

            if (success) {
                osc.frequency.value = 880;
                gain.gain.setValueAtTime(0.08, audioCtx.currentTime);
                osc.start();
                gain.gain.exponentialRampToValueAtTime(0.005, audioCtx.currentTime + 0.1);
                osc.stop(audioCtx.currentTime + 0.1);
            } else {
                osc.type = 'sawtooth';
                osc.frequency.value = 160;
                gain.gain.setValueAtTime(0.14, audioCtx.currentTime);
                osc.start();
                gain.gain.exponentialRampToValueAtTime(0.005, audioCtx.currentTime + 0.3);
                osc.stop(audioCtx.currentTime + 0.3);
            }
        } catch (e) {}
    }

    function processTicketCode(rawText) {
        let ticketNumber = String(rawText || '').trim();
        if (!ticketNumber) return;

        if (ticketNumber.includes('/scan-checkin/')) {
            const parts = ticketNumber.split('/scan-checkin/');
            ticketNumber = parts[parts.length - 1];
        }
        ticketNumber = ticketNumber.split('?')[0].split('#')[0].trim();

        if (inFlightTickets.has(ticketNumber)) return;
        if (recordedTickets.has(ticketNumber)) {
            showFeedback({
                success: true,
                already_attended: true,
                ticket: ticketNumber,
                skip_log: true,
                message: 'Tiket ' + ticketNumber + ' sudah tercatat hadir pada sesi ini (Scan QR hanya berlaku 1 kali).'
            });
            return;
        }

        inFlightTickets.add(ticketNumber);
        const verifyUrl = CHECKIN_TEMPLATE_URL.replace('__TICKET__', encodeURIComponent(ticketNumber));

        fetch(verifyUrl, {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            credentials: 'same-origin',
            cache: 'no-store'
        })
        .then(function (res) { return res.json(); })
        .then(function (data) {
            if (data && data.success && data.ticket) {
                recordedTickets.add(data.ticket);
            }
            showFeedback(data);
        })
        .catch(function () {
            showFeedback({
                success: false,
                message: 'Gagal menghubungi server atau kode tiket tidak ditemukan.'
            });
        })
        .finally(function () {
            inFlightTickets.delete(ticketNumber);
        });
    }

    function onScanSuccess(decodedText) {
        if (decodedText === lastScannedCode) return;
        lastScannedCode = decodedText;
        clearTimeout(scanTimeout);
        scanTimeout = setTimeout(function () {
            lastScannedCode = null;
        }, 3500);

        processTicketCode(decodedText);
    }

    function submitManualTicket(e) {
        e.preventDefault();
        const input = document.getElementById('manual-ticket-input');
        if (!input || !input.value.trim()) return;
        processTicketCode(input.value.trim());
        input.value = '';
    }

    function showFeedback(data) {
        const fbElement = document.getElementById('scan-feedback');
        const imgElement = document.getElementById('feedback-icon-img');
        const statusElement = document.getElementById('feedback-status');
        const msgElement = document.getElementById('feedback-message');
        const emptyElement = document.getElementById('log-empty-state');
        const logsContainer = document.getElementById('scanned-logs');

        fbElement.classList.remove('hidden');

        if (data && data.success) {
            if (data.already_attended) {
                playBeep(false);
                fbElement.className = 'p-4 rounded-2xl border bg-amber-50 border-amber-200 text-amber-800 flex flex-col items-center justify-center text-center space-y-2';
                imgElement.src = ICONS.warning;
                statusElement.textContent = 'Sudah Absen Sebelumnya';
            } else {
                playBeep(true);
                fbElement.className = 'p-4 rounded-2xl border bg-emerald-50 border-emerald-200 text-emerald-800 flex flex-col items-center justify-center text-center space-y-2';
                imgElement.src = ICONS.success;
                statusElement.textContent = 'Check-In Berhasil';
            }
            msgElement.textContent = data.message || 'Kehadiran tercatat.';

            if (emptyElement) emptyElement.remove();

            // Pastikan setiap tiket hanya tercatat 1 kali di daftar log pindaian
            const ticketKey = String(data.ticket || '');
            const alreadyInLog = ticketKey && logsContainer.querySelector('[data-ticket-log="' + CSS.escape(ticketKey) + '"]');
            if (data.skip_log || alreadyInLog) {
                return;
            }

            const timeString = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' }) + ' WIB';
            const logItem = document.createElement('div');
            if (ticketKey) logItem.setAttribute('data-ticket-log', ticketKey);
            logItem.className = 'p-3 rounded-xl border text-xs flex justify-between items-start ' +
                (data.already_attended ? 'bg-amber-50/50 border-amber-100' : 'bg-emerald-50/50 border-emerald-100');

            logItem.innerHTML =
                '<div>' +
                    '<div class="font-bold text-slate-800">' + (data.name || 'Peserta') + '</div>' +
                    '<div class="font-mono text-[10px] text-slate-400 mt-0.5">' + (data.ticket || '-') + '</div>' +
                '</div>' +
                '<div class="text-right">' +
                    '<span class="px-1.5 py-0.5 rounded font-black text-[8px] uppercase ' +
                        (data.already_attended ? 'bg-amber-100 text-amber-700' : 'bg-emerald-100 text-emerald-700') + '">' +
                        (data.already_attended ? 'SUDAH HADIR' : 'HADIR') +
                    '</span>' +
                    '<div class="text-[9px] text-slate-400 mt-1">' + timeString + '</div>' +
                '</div>';

            logsContainer.insertBefore(logItem, logsContainer.firstChild);
        } else {
            playBeep(false);
            fbElement.className = 'p-4 rounded-2xl border bg-rose-50 border-rose-200 text-rose-800 flex flex-col items-center justify-center text-center space-y-2';
            imgElement.src = ICONS.error;
            statusElement.textContent = 'Gagal Check-In';
            msgElement.textContent = (data && data.message) || 'Tiket tidak valid.';
        }
    }

    async function startCameraWithId(cameraIdOrConfig) {
        const badge = document.getElementById('camera-status-badge');
        try {
            if (html5QrCode && html5QrCode.isScanning) {
                await html5QrCode.stop();
            }
            if (!html5QrCode) {
                html5QrCode = new Html5Qrcode('interactive-reader');
            }
            await html5QrCode.start(
                cameraIdOrConfig,
                {
                    fps: 12,
                    qrbox: { width: 240, height: 240 },
                    aspectRatio: 1.333334,
                },
                onScanSuccess,
                function () {}
            );
            if (badge) {
                badge.className = 'text-[10px] bg-emerald-50 text-emerald-700 border border-emerald-200 px-2.5 py-1 rounded-full font-bold uppercase tracking-wider';
                badge.textContent = 'Kamera Aktif';
            }
        } catch (err) {
            if (badge) {
                badge.className = 'text-[10px] bg-rose-50 text-rose-700 border border-rose-200 px-2.5 py-1 rounded-full font-bold uppercase tracking-wider';
                badge.textContent = 'Kamera Tidak Tersedia / Izin Ditolak';
            }
        }
    }

    async function initScanner() {
        const badge = document.getElementById('camera-status-badge');
        if (typeof Html5Qrcode === 'undefined') {
            if (badge) badge.textContent = 'Gagal Memuat Library Kamera';
            return;
        }

        try {
            const devices = await Html5Qrcode.getCameras();
            if (devices && devices.length > 0) {
                const selectWrap = document.getElementById('camera-select-wrap');
                const selectEl = document.getElementById('camera-select');
                if (devices.length > 1 && selectWrap && selectEl) {
                    selectEl.innerHTML = '';
                    devices.forEach(function (cam, idx) {
                        const opt = document.createElement('option');
                        opt.value = cam.id;
                        opt.textContent = cam.label || ('Kamera ' + (idx + 1));
                        selectEl.appendChild(opt);
                    });
                    selectWrap.classList.remove('hidden');
                    selectWrap.classList.add('flex');
                }

                // Prioritaskan kamera belakang (back/environment) jika ada
                const backCam = devices.find(function (d) {
                    return /back|rear|environment/i.test(d.label || '');
                });
                activeCameraId = backCam ? backCam.id : devices[0].id;
                if (selectEl && selectEl.options.length > 0) {
                    selectEl.value = activeCameraId;
                }
                await startCameraWithId(activeCameraId);
            } else {
                await startCameraWithId({ facingMode: 'environment' });
            }
        } catch (e) {
            await startCameraWithId({ facingMode: 'environment' });
        }
    }

    function switchCamera(camId) {
        if (!camId) return;
        activeCameraId = camId;
        startCameraWithId(camId);
    }

    function restartScanner() {
        document.getElementById('scan-feedback').classList.add('hidden');
        lastScannedCode = null;
        initScanner();
    }

    window.addEventListener('DOMContentLoaded', function () {
        initScanner();
        document.body.addEventListener('click', function () {
            if (AudioCtx && !audioCtx) audioCtx = new AudioCtx();
            if (audioCtx && audioCtx.state === 'suspended') audioCtx.resume();
        }, { once: true });
    });
</script>
@endsection
