@extends('layouts.public')

@section('content')
@include('components.program-theme-style', ['program' => $program])

<div class="program-theme-scope max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-8">

    {{-- Header Program & Aksi Cepat --}}
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
        <div class="max-w-3xl space-y-2">
            <div class="inline-block bg-emerald-50 text-emerald-700 text-xs font-bold px-3 py-1 rounded-md uppercase tracking-wider">
                Monitoring Geografis &amp; Statistik 3 Layer
            </div>
            <h1 class="text-3xl sm:text-4xl font-black text-slate-900 tracking-tight">{{ $program->name }}</h1>
            <p class="text-sm sm:text-base text-slate-500">
                Geser atau pilih layer data di bawah ini untuk membandingkan persebaran <strong class="text-slate-700">Pendaftar</strong>, <strong class="text-emerald-700">Official Peserta</strong>, dan <strong class="text-amber-700">Alumni</strong> bersertifikat di seluruh Indonesia.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <a href="{{ route('public.program.index') }}"
               class="inline-flex items-center gap-1.5 px-4 py-2.5 bg-white border border-slate-200 hover:border-slate-300 text-slate-600 text-xs font-bold rounded-xl transition-all">
                &larr; Daftar Program
            </a>
            <a href="{{ route('public.program.participants', $program->public_slug) }}"
               class="inline-flex items-center gap-1.5 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-xs transition-all">
                Lihat Official Peserta &rarr;
            </a>
        </div>
    </div>

    {{-- 3-LAYER DATA SLIDE SWITCHER --}}
    <div class="bg-white p-3 sm:p-4 rounded-2xl border-2 border-slate-100 shadow-xs space-y-3">
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400">Layer Data Statistik</span>
                <span id="layerSlideIndicator" class="text-[11px] font-mono font-bold px-2 py-0.5 rounded-full bg-slate-100 text-slate-600">1 / 3</span>
            </div>
            <div class="flex items-center gap-1.5">
                <button type="button" id="layerPrevBtn" aria-label="Layer sebelumnya"
                        class="w-8 h-8 inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 font-bold text-sm transition-colors cursor-pointer">
                    &lsaquo;
                </button>
                <button type="button" id="layerNextBtn" aria-label="Layer berikutnya"
                        class="w-8 h-8 inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 font-bold text-sm transition-colors cursor-pointer">
                    &rsaquo;
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5" id="layerTabGroup">
            {{-- Layer 1: Pendaftar --}}
            <button type="button" data-layer-tab="pendaftar"
                    class="layer-tab-btn group text-left p-3.5 rounded-xl border-2 transition-all duration-200 cursor-pointer">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[10px] font-extrabold uppercase tracking-widest opacity-75">Layer 1</span>
                    <span class="layer-count-pill text-xs font-mono font-black px-2.5 py-0.5 rounded-full">
                        {{ number_format($layers['pendaftar']['total']) }}
                    </span>
                </div>
                <div class="text-sm sm:text-base font-black tracking-tight mt-1">Pendaftar</div>
                <div class="text-[11px] opacity-75 mt-0.5 line-clamp-1">Seluruh calon peserta terdaftar</div>
            </button>

            {{-- Layer 2: Official Peserta --}}
            <button type="button" data-layer-tab="official"
                    class="layer-tab-btn group text-left p-3.5 rounded-xl border-2 transition-all duration-200 cursor-pointer">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[10px] font-extrabold uppercase tracking-widest opacity-75">Layer 2</span>
                    <span class="layer-count-pill text-xs font-mono font-black px-2.5 py-0.5 rounded-full">
                        {{ number_format($layers['official']['total']) }}
                    </span>
                </div>
                <div class="text-sm sm:text-base font-black tracking-tight mt-1">Official Peserta</div>
                <div class="text-[11px] opacity-75 mt-0.5 line-clamp-1">Peserta lolos &amp; diterima resmi</div>
            </button>

            {{-- Layer 3: Alumni --}}
            <button type="button" data-layer-tab="alumni"
                    class="layer-tab-btn group text-left p-3.5 rounded-xl border-2 transition-all duration-200 cursor-pointer">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[10px] font-extrabold uppercase tracking-widest opacity-75">Layer 3</span>
                    <span class="layer-count-pill text-xs font-mono font-black px-2.5 py-0.5 rounded-full">
                        {{ number_format($layers['alumni']['total']) }}
                    </span>
                </div>
                <div class="text-sm sm:text-base font-black tracking-tight mt-1">Alumni</div>
                <div class="text-[11px] opacity-75 mt-0.5 line-clamp-1">Sudah memiliki sertifikat program</div>
            </button>
        </div>
    </div>

    {{-- Baris KPI + Grafik Batang Horizontal --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">

        <div class="lg:col-span-3 bg-white p-6 rounded-2xl border-2 border-slate-100 flex flex-col justify-between min-h-[250px]">
            <div>
                <span id="kpiLabel" class="text-[11px] font-bold tracking-widest text-slate-400 uppercase block mb-1">
                    {{ $layers[$initialLayer]['title'] }}
                </span>
                <p id="kpiTotal" class="text-6xl font-black text-sky-600 tracking-tight">
                    {{ number_format($layers[$initialLayer]['total']) }}
                </p>
                <p id="kpiSubtext" class="text-xs font-semibold text-slate-500 mt-2">
                    {{ $layers[$initialLayer]['description'] }}
                </p>
            </div>
            <div class="text-xs text-slate-400 border-t border-slate-100 pt-4 mt-4 space-y-2">
                <div id="kpiProvinceSummary">
                    Mencakup akumulasi data dari <strong class="text-slate-700">{{ $layers[$initialLayer]['provinces'] }} Provinsi</strong> dengan domisili terdata.
                </div>
                <div id="kpiConversionBadge" class="hidden inline-block text-[11px] font-bold px-2.5 py-1 rounded-lg bg-slate-50 text-slate-600"></div>
            </div>
        </div>

        <div class="lg:col-span-9 bg-white p-6 rounded-2xl border-2 border-slate-100 flex flex-col justify-between min-h-[400px]">
            <div class="flex flex-wrap justify-between items-center gap-2 mb-4">
                <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider flex items-center gap-2">
                    <span id="chartAccentDot" class="w-2 h-2 rounded-full bg-sky-500"></span>
                    <span id="chartTitleText">Grafik Perbandingan Provinsi — {{ $layers[$initialLayer]['label'] }}</span>
                </h3>
                <span class="text-[11px] text-slate-400 italic">Scroll ke bawah pada grafik jika data memanjang</span>
            </div>
            <div id="chartScrollWrap" class="relative w-full overflow-y-auto pr-2" style="max-height: 380px;">
                <div id="chartInnerWrap" style="height: {{ max(count($layers[$initialLayer]['stats']) * 26, 350) }}px;">
                    <canvas id="participantChart"></canvas>
                </div>
                <div id="chartEmptyState" class="hidden h-[340px] flex flex-col items-center justify-center text-center text-slate-400 space-y-2">
                    <div class="text-sm font-bold text-slate-500">Belum ada data domisili pada layer ini</div>
                    <p class="text-xs max-w-sm">Data akan otomatis muncul ketika peserta pada layer ini tercatat di sistem.</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Peta Satelit FULL-WIDTH Besar (Sabang sampai Merauke) --}}
    <div class="bg-white p-5 sm:p-6 rounded-3xl border-2 border-slate-100 shadow-xs space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-3">
            <div>
                <h3 class="text-base font-black text-slate-900 uppercase tracking-wider flex items-center gap-2">
                    <span id="mapAccentDot" class="w-2.5 h-2.5 rounded-full bg-sky-500"></span>
                    <span id="mapTitleText">Kerapatan Geografis — {{ $layers[$initialLayer]['label'] }}</span>
                </h3>
                <p class="text-xs text-slate-400 mt-0.5">Klik provinsi pada peta atau tabel di bawah untuk masuk &amp; melihat heatmap per kabupaten/kota. Gunakan tombol &#x26F6; di kiri atas peta untuk layar penuh.</p>
            </div>
            <div id="stats-map-legend" class="flex items-center gap-1.5 bg-slate-50 p-2 rounded-xl text-[10px] font-mono text-slate-600 self-start sm:self-center border border-slate-100">
                <span>Sedikit</span>
                <span class="w-3 h-3 bg-[#bae6fd] inline-block rounded-sm"></span>
                <span class="w-3 h-3 bg-[#38bdf8] inline-block rounded-sm"></span>
                <span class="w-3 h-3 bg-[#0284c7] inline-block rounded-sm"></span>
                <span class="w-3 h-3 bg-[#0369a1] inline-block rounded-sm"></span>
                <span>Banyak</span>
            </div>
        </div>
        <div id="map" class="w-full h-[560px] lg:h-[640px] rounded-2xl z-0 bg-slate-900 border border-slate-100"></div>
    </div>

    {{-- Tabel Rekapitulasi Wilayah Full-Width --}}
    <div class="bg-white p-6 rounded-2xl border-2 border-slate-100 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center gap-2">
                    <span id="tableAccentDot" class="w-2 h-2 rounded-full bg-sky-500"></span>
                    <span id="tableTitleText">Rekapitulasi Wilayah — {{ $layers[$initialLayer]['label'] }}</span>
                </h3>
                <p class="text-xs text-slate-400 mt-0.5">Klik nama provinsi untuk langsung zoom masuk ke heatmap kabupaten/kota pada peta di atas.</p>
            </div>
            <input type="text" id="tableSearch" placeholder="Cari nama provinsi..." class="w-full sm:w-72 px-3.5 py-2 text-xs border border-slate-200 rounded-xl focus:outline-hidden focus:border-emerald-500 transition-colors">
        </div>

        <div class="overflow-y-auto pr-1 border border-slate-100 rounded-xl" style="max-height: 420px;">
            <table class="min-w-full divide-y divide-slate-100 text-xs text-left" id="provinsiTable">
                <thead class="bg-slate-50 sticky top-0 font-bold text-slate-700 uppercase tracking-wider">
                    <tr>
                        <th class="px-4 py-3">Nama Provinsi</th>
                        <th id="tableCountHeader" class="px-4 py-3 text-right">Total {{ $layers[$initialLayer]['label'] }}</th>
                    </tr>
                </thead>
                <tbody id="provinsiTableBody" class="divide-y divide-slate-100 text-slate-600">
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
@include('public.partials.satellite-heatmap-engine')

@php
    $programSwatches = [
        $program->theme_palette['shades']['200'],
        $program->theme_palette['shades']['400'],
        $program->theme_palette['shades']['600'],
        $program->theme_palette['shades']['800'],
    ];
@endphp
<script>
document.addEventListener('DOMContentLoaded', function () {
    const LAYERS = @json($layers);
    const PROGRAM_SWATCHES = @json($programSwatches);
    const LAYER_ORDER = ['pendaftar', 'official', 'alumni'];
    let activeLayerKey = @json($initialLayer);

    const THEME_STYLES = {
        pendaftar: {
            tabActive: 'bg-sky-600 border-sky-600 text-white shadow-md shadow-sky-600/20',
            tabIdle: 'bg-slate-50/70 border-slate-100 text-slate-700 hover:border-sky-300 hover:bg-sky-50/40',
            pillActive: 'bg-white/20 text-white',
            pillIdle: 'bg-sky-100 text-sky-700',
            kpiText: 'text-sky-600',
            dotBg: 'bg-sky-500',
            countText: 'text-sky-700',
            rowHover: 'hover:bg-sky-50/70',
        },
        official: {
            tabActive: 'bg-emerald-600 border-emerald-600 text-white shadow-md shadow-emerald-600/20',
            tabIdle: 'bg-slate-50/70 border-slate-100 text-slate-700 hover:border-emerald-300 hover:bg-emerald-50/40',
            pillActive: 'bg-white/20 text-white',
            pillIdle: 'bg-emerald-100 text-emerald-700',
            kpiText: 'text-emerald-600',
            dotBg: 'bg-emerald-500',
            countText: 'text-emerald-700',
            rowHover: 'hover:bg-emerald-50/70',
        },
        alumni: {
            tabActive: 'bg-amber-600 border-amber-600 text-white shadow-md shadow-amber-600/20',
            tabIdle: 'bg-slate-50/70 border-slate-100 text-slate-700 hover:border-amber-300 hover:bg-amber-50/40',
            pillActive: 'bg-white/20 text-white',
            pillIdle: 'bg-amber-100 text-amber-700',
            kpiText: 'text-amber-600',
            dotBg: 'bg-amber-500',
            countText: 'text-amber-700',
            rowHover: 'hover:bg-amber-50/70',
        },
    };

    function escapeHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    // 1. Inisialisasi Chart.js
    const chartCtx = document.getElementById('participantChart').getContext('2d');
    const participantChart = new Chart(chartCtx, {
        type: 'bar',
        data: {
            labels: [],
            datasets: [{
                label: 'Jumlah',
                data: [],
                backgroundColor: '#0284c7',
                hoverBackgroundColor: '#0369a1',
                borderRadius: 4,
                borderSkipped: false,
                barThickness: 14,
            }],
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
            },
            scales: {
                x: {
                    grid: { color: '#f1f5f9' },
                    ticks: { color: '#64748b', font: { size: 10, weight: '600' }, precision: 0 },
                },
                y: {
                    grid: { display: false },
                    ticks: { color: '#334155', font: { size: 10, weight: '700' } },
                },
            },
        },
    });

    // 2. Inisialisasi Peta Satelit + Heatmap Kabupaten
    const initialData = LAYERS[activeLayerKey] || LAYERS.pendaftar;
    const statsMapController = window.initIhiSatelliteMap({
        mapId: 'map',
        inlineData: initialData.participants,
        legendContainerId: 'stats-map-legend',
        participantLabel: initialData.participantLabel,
        theme: initialData.theme,
    });

    function filterTableRows() {
        const query = (document.getElementById('tableSearch').value || '').toUpperCase().trim();
        const rows = document.querySelectorAll('#provinsiTableBody tr[data-province-row]');
        rows.forEach(function (row) {
            const provinceName = (row.getAttribute('data-province-row') || '').toUpperCase();
            row.style.display = provinceName.includes(query) ? '' : 'none';
        });
    }

    document.getElementById('tableSearch').addEventListener('keyup', filterTableRows);

    // 3. Fungsi Switch Layer (Sinkron KPI + Chart + Map + Tabel)
    function applyLayer(layerKey, updateUrl) {
        const layer = LAYERS[layerKey];
        if (!layer) return;

        activeLayerKey = layerKey;
        const style = THEME_STYLES[layerKey] || THEME_STYLES.official;
        const layerIdx = LAYER_ORDER.indexOf(layerKey);

        // Update indikator slide (1/3, 2/3, 3/3)
        document.getElementById('layerSlideIndicator').textContent = (layerIdx + 1) + ' / ' + LAYER_ORDER.length;

        // Update tampilan tab switcher
        document.querySelectorAll('[data-layer-tab]').forEach(function (btn) {
            const key = btn.getAttribute('data-layer-tab');
            const btnStyle = THEME_STYLES[key] || THEME_STYLES.official;
            const isActive = key === layerKey;
            btn.className = 'layer-tab-btn group text-left p-3.5 rounded-xl border-2 transition-all duration-200 cursor-pointer ' + (isActive ? btnStyle.tabActive : btnStyle.tabIdle);

            const pill = btn.querySelector('.layer-count-pill');
            if (pill) {
                pill.className = 'layer-count-pill text-xs font-mono font-black px-2.5 py-0.5 rounded-full ' + (isActive ? btnStyle.pillActive : btnStyle.pillIdle);
            }
        });

        // Update KPI card
        document.getElementById('kpiLabel').textContent = layer.title;
        const kpiTotalEl = document.getElementById('kpiTotal');
        kpiTotalEl.textContent = Number(layer.total || 0).toLocaleString('id-ID');
        kpiTotalEl.className = 'text-6xl font-black tracking-tight ' + style.kpiText;
        document.getElementById('kpiSubtext').textContent = layer.description;
        document.getElementById('kpiProvinceSummary').innerHTML =
            'Mencakup akumulasi data dari <strong class="text-slate-700">' + layer.provinces + ' Provinsi</strong> dengan domisili terdata.';

        const convBadge = document.getElementById('kpiConversionBadge');
        const totalPendaftar = Number(LAYERS.pendaftar.total || 0);
        const totalOfficial = Number(LAYERS.official.total || 0);
        if (layerKey === 'official' && totalPendaftar > 0) {
            const pct = ((layer.total / totalPendaftar) * 100).toFixed(1);
            convBadge.textContent = pct + '% diterima dari total pendaftar';
            convBadge.classList.remove('hidden');
        } else if (layerKey === 'alumni' && totalOfficial > 0) {
            const pct = ((layer.total / totalOfficial) * 100).toFixed(1);
            convBadge.textContent = pct + '% lulus bersertifikat dari Official Peserta';
            convBadge.classList.remove('hidden');
        } else {
            convBadge.classList.add('hidden');
        }

        // Update titik aksen & judul section
        ['chartAccentDot', 'mapAccentDot', 'tableAccentDot'].forEach(function (id) {
            const el = document.getElementById(id);
            if (el) el.className = 'w-2 h-2 rounded-full ' + style.dotBg;
        });
        document.getElementById('chartTitleText').textContent = 'Grafik Perbandingan Provinsi — ' + layer.label;
        document.getElementById('mapTitleText').textContent = 'Kerapatan Geografis — ' + layer.label;
        document.getElementById('tableTitleText').textContent = 'Rekapitulasi Wilayah — ' + layer.label;
        document.getElementById('tableCountHeader').textContent = 'Total ' + layer.label;

        // Update Grafik Batang Horizontal
        const statsList = layer.stats || [];
        const chartInner = document.getElementById('chartInnerWrap');
        const chartEmpty = document.getElementById('chartEmptyState');

        if (statsList.length === 0) {
            chartInner.classList.add('hidden');
            chartEmpty.classList.remove('hidden');
        } else {
            chartEmpty.classList.add('hidden');
            chartInner.classList.remove('hidden');
            chartInner.style.height = Math.max(statsList.length * 26, 350) + 'px';

            participantChart.data.labels = statsList.map(function (item) { return (item.provinsi || '-').toUpperCase(); });
            participantChart.data.datasets[0].label = 'Jumlah ' + layer.label;
            participantChart.data.datasets[0].data = statsList.map(function (item) { return item.total; });
            participantChart.data.datasets[0].backgroundColor = layer.chartColor;
            participantChart.data.datasets[0].hoverBackgroundColor = layer.chartHoverColor;
            participantChart.resize();
            participantChart.update();
        }

        // Update Tabel Rekapitulasi Wilayah
        const tbody = document.getElementById('provinsiTableBody');
        if (statsList.length === 0) {
            tbody.innerHTML = '<tr><td colspan="2" class="px-4 py-8 text-center text-slate-400 italic">Belum ada data pada layer ' + escapeHtml(layer.label) + '.</td></tr>';
        } else {
            tbody.innerHTML = statsList.map(function (row) {
                return `
                    <tr class="${style.rowHover} transition-colors cursor-pointer" data-province-row="${escapeHtml(row.provinsi)}" title="Klik untuk melihat heatmap kabupaten/kota di ${escapeHtml(row.provinsi)}">
                        <td class="px-4 py-3 font-medium uppercase text-slate-800">${escapeHtml(row.provinsi)}</td>
                        <td class="px-4 py-3 text-right font-bold ${style.countText} font-mono">${Number(row.total).toLocaleString('id-ID')}</td>
                    </tr>
                `;
            }).join('');

            tbody.querySelectorAll('tr[data-province-row]').forEach(function (tr) {
                tr.addEventListener('click', function () {
                    const provName = this.getAttribute('data-province-row');
                    if (provName && statsMapController) {
                        statsMapController.drillDownByName(provName);
                        document.getElementById('map').scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                });
            });
            filterTableRows();
        }

        // Update Peta Satelit & Heatmap Kabupaten in-place
        if (statsMapController) {
            statsMapController.setData(layer.participants, {
                participantLabel: layer.participantLabel,
                theme: layer.theme,
                customSwatches: layerKey === 'official' ? PROGRAM_SWATCHES : null,
            });
        }

        // Sinkron query parameter URL tanpa reload halaman
        if (updateUrl && window.history && window.history.replaceState) {
            const url = new URL(window.location.href);
            url.searchParams.set('layer', layerKey);
            window.history.replaceState({}, '', url.toString());
        }
    }

    // Bind klik tab & tombol slide kiri/kanan
    document.querySelectorAll('[data-layer-tab]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            applyLayer(this.getAttribute('data-layer-tab'), true);
        });
    });

    document.getElementById('layerPrevBtn').addEventListener('click', function () {
        const idx = LAYER_ORDER.indexOf(activeLayerKey);
        const prevIdx = (idx - 1 + LAYER_ORDER.length) % LAYER_ORDER.length;
        applyLayer(LAYER_ORDER[prevIdx], true);
    });

    document.getElementById('layerNextBtn').addEventListener('click', function () {
        const idx = LAYER_ORDER.indexOf(activeLayerKey);
        const nextIdx = (idx + 1) % LAYER_ORDER.length;
        applyLayer(LAYER_ORDER[nextIdx], true);
    });

    // Render layer awal
    applyLayer(activeLayerKey, false);
});
</script>

<style>
    .overflow-y-auto::-webkit-scrollbar {
        width: 5px;
    }
    .overflow-y-auto::-webkit-scrollbar-track {
        background: #f1f5f9;
        border-radius: 10px;
    }
    .overflow-y-auto::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 10px;
    }
    .overflow-y-auto::-webkit-scrollbar-thumb:hover {
        background: #94a3b8;
    }
</style>
@endsection
