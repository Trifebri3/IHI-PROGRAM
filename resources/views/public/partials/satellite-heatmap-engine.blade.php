<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://cdn.jsdelivr.net/npm/leaflet.heat@0.2.0/dist/leaflet-heat.js"></script>

<style>
    .leaflet-popup-content-wrapper {
        border-radius: 12px !important;
        box-shadow: 0 10px 25px rgba(15, 23, 42, 0.25) !important;
        border: 1px solid rgba(226, 232, 240, 0.9);
        padding: 2px;
    }
    .leaflet-popup-tip {
        background: #ffffff;
        box-shadow: none !important;
    }
    .leaflet-heatmap-layer {
        pointer-events: none !important;
    }
    .ihi-kab-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 24px;
        height: 24px;
        padding: 0 6px;
        border-radius: 9999px;
        color: #ffffff;
        font-family: ui-sans-serif, system-ui, -apple-system, sans-serif;
        font-size: 11px;
        font-weight: 800;
        border: 2px solid rgba(255, 255, 255, 0.95);
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.45);
        cursor: pointer;
        transition: transform 0.15s ease, box-shadow 0.15s ease;
        white-space: nowrap;
    }
    .ihi-kab-badge:hover {
        transform: scale(1.15);
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.6);
    }
    .ihi-panel-scroll::-webkit-scrollbar {
        width: 4px;
    }
    .ihi-panel-scroll::-webkit-scrollbar-track {
        background: rgba(255, 255, 255, 0.08);
        border-radius: 9999px;
    }
    .ihi-panel-scroll::-webkit-scrollbar-thumb {
        background: rgba(255, 255, 255, 0.35);
        border-radius: 9999px;
    }
</style>

<script>
(function () {
    if (window.initIhiSatelliteMap) return;

    const PROVINCES_GEOJSON_URL = 'https://cdn.jsdelivr.net/gh/denyherianto/indonesia-geojson-topojson-maps-with-38-provinces@main/GeoJSON/indonesia-38-provinces.geojson';
    const REGENCIES_GEOJSON_URL = 'https://cdn.jsdelivr.net/gh/dmxsan/indonesia-admin-boundaries@main/processed-data/simplified/03-districts/indonesia_districts.geojson';

    let provinceGeoJsonCache = null;
    let provinceGeoJsonPromise = null;
    let regencyGeoJsonCache = null;
    let regencyGeoJsonPromise = null;

    const THEME_PALETTES = {
        emerald: {
            swatches: ['#a7f3d0', '#34d399', '#059669', '#047857'],
            textClass: 'text-emerald-600',
            ctaClass: 'text-emerald-700',
            accentHex: '#6ee7b7',
        },
        sky: {
            swatches: ['#bae6fd', '#38bdf8', '#0284c7', '#0369a1'],
            textClass: 'text-sky-600',
            ctaClass: 'text-sky-700',
            accentHex: '#7dd3fc',
        },
        amber: {
            swatches: ['#fde68a', '#fbbf24', '#d97706', '#b45309'],
            textClass: 'text-amber-600',
            ctaClass: 'text-amber-700',
            accentHex: '#fcd34d',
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

    function cleanProvinceName(name) {
        if (!name) return '';
        let cleaned = String(name)
            .toUpperCase()
            .replace(/\s+/g, ' ')
            .trim()
            .replace(/^PROVINSI\s+/g, '')
            .replace(/^PROV\.\s*/g, '')
            .replace(/\bKEP\.\s*/g, 'KEPULAUAN ')
            .replace(/\bDI\.\s*/g, 'DI ')
            .replace(/PROBANTEN/g, 'BANTEN')
            .replace(/IRIAN\s+JAYA\s+BARAT/g, 'PAPUA BARAT')
            .replace(/IRIAN\s+JAYA(\s+(TIMUR|TENGAH))?/g, 'PAPUA')
            .replace(/\s+/g, ' ')
            .trim();

        const mappings = {
            'BANGKA BELITUNG': 'KEPULAUAN BANGKA BELITUNG',
            'KEPULAUAN BANGKA BELITUNG': 'KEPULAUAN BANGKA BELITUNG',
            'KEPULAUAN RIAU': 'KEPULAUAN RIAU',
            'RIAU': 'RIAU',
            'YOGYAKARTA': 'DI YOGYAKARTA',
            'DI YOGYAKARTA': 'DI YOGYAKARTA',
            'DAERAH ISTIMEWA YOGYAKARTA': 'DI YOGYAKARTA',
            'JAKARTA': 'DKI JAKARTA',
            'DKI JAKARTA': 'DKI JAKARTA',
            'DAERAH KHUSUS IBUKOTA JAKARTA': 'DKI JAKARTA',
            'ACEH': 'ACEH',
            'DI ACEH': 'ACEH',
            'NANGGROE ACEH DARUSSALAM': 'ACEH',
            'NAD': 'ACEH',
        };

        return mappings[cleaned] || cleaned;
    }

    function normalizeKabupaten(name) {
        if (!name) return { key: '', base: '', isKota: false };
        let s = String(name).toUpperCase().replace(/\s+/g, ' ').trim();
        const isKota = /^KOTA(\s|$)/.test(s);
        s = s
            .replace(/^(KABUPATEN|KAB\.|KOTA)\s+/g, '')
            .replace(/\bKEP\.\s*/g, 'KEPULAUAN ')
            .replace(/\b(ADMINISTRASI|ADM\.)\s*/g, '')
            .replace(/[^A-Z0-9]/g, '');

        return {
            key: (isKota ? 'KOTA:' : 'KAB:') + s,
            base: s,
            isKota: isKota,
        };
    }

    function formatRegencyDisplayName(rawName) {
        if (!rawName) return 'Wilayah';
        const trimmed = String(rawName).trim();
        if (/^(KOTA|KABUPATEN|KAB\.)\s/i.test(trimmed)) {
            return trimmed;
        }
        return 'Kab. ' + trimmed;
    }

    function getProvinceColor(count, maxCount, themeKey, customSwatches) {
        if (!count || count <= 0) return '#f8fafc';
        const palette = (customSwatches && customSwatches.length >= 4)
            ? customSwatches
            : (THEME_PALETTES[themeKey] || THEME_PALETTES.emerald).swatches;
        const ratio = count / Math.max(1, maxCount);
        if (ratio > 0.75) return palette[3];
        if (ratio > 0.45) return palette[2];
        if (ratio > 0.18) return palette[1];
        return palette[0];
    }

    function getHeatColor(count, maxCount) {
        if (!count || count <= 0) return '#0f172a';
        const ratio = count / Math.max(1, maxCount);
        if (ratio > 0.75) return '#ef4444'; // Merah (Padat)
        if (ratio > 0.50) return '#f97316'; // Oranye (Tinggi)
        if (ratio > 0.25) return '#eab308'; // Kuning (Sedang)
        return '#22c55e';                   // Hijau terang (Rendah)
    }

    function getHeatOpacity(count, maxCount) {
        if (!count || count <= 0) return 0.12;
        const ratio = count / Math.max(1, maxCount);
        if (ratio > 0.75) return 0.72;
        if (ratio > 0.50) return 0.64;
        if (ratio > 0.25) return 0.56;
        return 0.46;
    }

    function computeFeatureAnchor(feature, fallbackBounds) {
        try {
            const geom = feature.geometry;
            if (!geom) return fallbackBounds.getCenter();

            let bestRing = null;
            let bestArea = -1;

            const ringArea = function (ring) {
                let area = 0;
                for (let i = 0, j = ring.length - 1; i < ring.length; j = i++) {
                    area += (ring[j][0] + ring[i][0]) * (ring[j][1] - ring[i][1]);
                }
                return Math.abs(area / 2);
            };

            if (geom.type === 'Polygon' && geom.coordinates.length > 0) {
                bestRing = geom.coordinates[0];
            } else if (geom.type === 'MultiPolygon') {
                for (let p = 0; p < geom.coordinates.length; p++) {
                    const ring = geom.coordinates[p][0];
                    if (!ring || ring.length < 3) continue;
                    const area = ringArea(ring);
                    if (area > bestArea) {
                        bestArea = area;
                        bestRing = ring;
                    }
                }
            }

            if (bestRing && bestRing.length > 0) {
                let minLat = Infinity, maxLat = -Infinity, minLng = Infinity, maxLng = -Infinity;
                let sumLat = 0, sumLng = 0;
                for (let i = 0; i < bestRing.length; i++) {
                    const lng = bestRing[i][0];
                    const lat = bestRing[i][1];
                    if (lat < minLat) minLat = lat;
                    if (lat > maxLat) maxLat = lat;
                    if (lng < minLng) minLng = lng;
                    if (lng > maxLng) maxLng = lng;
                    sumLat += lat;
                    sumLng += lng;
                }
                const avgLat = sumLat / bestRing.length;
                const avgLng = sumLng / bestRing.length;
                const boxLat = (minLat + maxLat) / 2;
                const boxLng = (minLng + maxLng) / 2;
                return L.latLng((avgLat + boxLat) / 2, (avgLng + boxLng) / 2);
            }
        } catch (e) {
            // Fallback ke center layer bounds
        }
        return fallbackBounds.getCenter();
    }

    function fetchProvinceGeoJson() {
        if (provinceGeoJsonCache) return Promise.resolve(provinceGeoJsonCache);
        if (!provinceGeoJsonPromise) {
            provinceGeoJsonPromise = fetch(PROVINCES_GEOJSON_URL)
                .then(function (res) {
                    if (!res.ok) throw new Error('HTTP ' + res.status);
                    return res.json();
                })
                .then(function (data) {
                    provinceGeoJsonCache = data;
                    return data;
                })
                .catch(function (err) {
                    provinceGeoJsonPromise = null;
                    throw err;
                });
        }
        return provinceGeoJsonPromise;
    }

    function fetchRegencyGeoJson() {
        if (regencyGeoJsonCache) return Promise.resolve(regencyGeoJsonCache);
        if (!regencyGeoJsonPromise) {
            regencyGeoJsonPromise = fetch(REGENCIES_GEOJSON_URL)
                .then(function (res) {
                    if (!res.ok) throw new Error('HTTP ' + res.status);
                    return res.json();
                })
                .then(function (data) {
                    regencyGeoJsonCache = data;
                    return data;
                })
                .catch(function (err) {
                    regencyGeoJsonPromise = null;
                    throw err;
                });
        }
        return regencyGeoJsonPromise;
    }

    window.initIhiSatelliteMap = function (config) {
        const mapId = config.mapId || 'map';
        const legendEl = config.legendContainerId ? document.getElementById(config.legendContainerId) : null;

        let currentParticipantLabel = config.participantLabel || 'Peserta';
        let currentTheme = config.theme || 'emerald';
        let currentSwatches = config.customSwatches || null;

        const INDONESIA_BOUNDS = [[-11.2, 94.8], [6.2, 141.2]];

        const map = L.map(mapId, {
            scrollWheelZoom: false,
            minZoom: 4,
        });
        map.fitBounds(INDONESIA_BOUNDS, { padding: [14, 14] });

        // Tombol Layar Penuh agar pengguna bisa melihat peta satelit ukuran maksimal
        const FullscreenControl = L.Control.extend({
            options: { position: 'topleft' },
            onAdd: function () {
                const container = L.DomUtil.create('div', 'leaflet-bar leaflet-control');
                const btn = L.DomUtil.create('a', '', container);
                btn.href = '#';
                btn.title = 'Layar Penuh';
                btn.innerHTML = '&#x26F6;';
                btn.style.fontSize = '15px';
                btn.style.fontWeight = '700';
                btn.style.color = '#0f172a';
                btn.style.backgroundColor = '#ffffff';
                btn.style.display = 'flex';
                btn.style.alignItems = 'center';
                btn.style.justifyContent = 'center';

                L.DomEvent.disableClickPropagation(container);
                L.DomEvent.on(btn, 'click', function (e) {
                    L.DomEvent.stopPropagation(e);
                    L.DomEvent.preventDefault(e);
                    const mapEl = document.getElementById(mapId);
                    if (!mapEl) return;
                    if (!document.fullscreenElement) {
                        if (mapEl.requestFullscreen) mapEl.requestFullscreen();
                    } else if (document.exitFullscreen) {
                        document.exitFullscreen();
                    }
                });

                document.addEventListener('fullscreenchange', function () {
                    const isFull = document.fullscreenElement && document.fullscreenElement.id === mapId;
                    btn.innerHTML = isFull ? '&#x2715;' : '&#x26F6;';
                    btn.title = isFull ? 'Keluar Layar Penuh' : 'Layar Penuh';
                    setTimeout(function () {
                        map.invalidateSize();
                        if (!isDrilledDown) {
                            map.fitBounds(INDONESIA_BOUNDS, { padding: [14, 14] });
                        }
                    }, 180);
                });

                return container;
            },
        });
        map.addControl(new FullscreenControl());

        // Peta Satelit Real (Esri World Imagery) + Label Wilayah & Batas Transparan
        L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
            maxZoom: 18,
            attribution: 'Tiles &copy; Esri &mdash; Source: Esri, Maxar, Earthstar Geographics',
        }).addTo(map);

        L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}', {
            maxZoom: 18,
            opacity: 0.85,
        }).addTo(map);

        let dataProvinsi = {};
        let dataKabupaten = {};
        let maxProvinceCount = 1;
        let provinceLayerIndex = {};

        let geojsonLayer = null;
        let regencyLayer = null;
        let heatLayer = null;
        let badgeLayer = null;
        let isDrilledDown = false;
        let activeDrillToken = 0;
        let currentDrilledRawName = null;
        let currentDrilledCleanName = null;
        let backButtonInstance = null;
        let infoPanelInstance = null;

        function ingestParticipants(list) {
            dataProvinsi = {};
            dataKabupaten = {};
            maxProvinceCount = 1;

            (list || []).forEach(function (p) {
                if (!p || !p.provinsi) return;
                const provClean = cleanProvinceName(p.provinsi);
                if (!provClean || provClean === '-' || provClean === 'N/A') return;

                dataProvinsi[provClean] = (dataProvinsi[provClean] || 0) + 1;
                if (dataProvinsi[provClean] > maxProvinceCount) {
                    maxProvinceCount = dataProvinsi[provClean];
                }

                if (p.kabupaten) {
                    const kabNorm = normalizeKabupaten(p.kabupaten);
                    if (kabNorm.base) {
                        if (!dataKabupaten[provClean]) {
                            dataKabupaten[provClean] = {};
                        }
                        dataKabupaten[provClean][kabNorm.key] = (dataKabupaten[provClean][kabNorm.key] || 0) + 1;
                    }
                }
            });
        }

        function resolveRegencyCounts(cleanedProvName, features) {
            const provBucket = dataKabupaten[cleanedProvName] || {};
            const dbKeys = Object.keys(provBucket);
            const countsByFeatureIndex = new Array(features.length).fill(0);
            const matchedDbKeys = {};

            const featureNorms = features.map(function (f) {
                const rawKab = f.properties.WADMKK || f.properties.regency_na || f.properties.NAME_2 || '';
                return normalizeKabupaten(rawKab);
            });

            const existingKeysSet = {};
            featureNorms.forEach(function (n) {
                existingKeysSet[n.key] = true;
            });

            featureNorms.forEach(function (fNorm, idx) {
                if (!fNorm.base) return;
                let total = 0;

                if (provBucket[fNorm.key]) {
                    total += provBucket[fNorm.key];
                    matchedDbKeys[fNorm.key] = true;
                }

                const prefixType = fNorm.isKota ? 'KOTA:' : 'KAB:';
                dbKeys.forEach(function (dbKey) {
                    if (matchedDbKeys[dbKey]) return;
                    if (!dbKey.startsWith(prefixType)) return;
                    const dbBase = dbKey.slice(prefixType.length);
                    if (dbBase.length >= 6 && (fNorm.base.startsWith(dbBase) || dbBase.startsWith(fNorm.base))) {
                        total += provBucket[dbKey];
                        matchedDbKeys[dbKey] = true;
                    }
                });

                const altKey = (fNorm.isKota ? 'KAB:' : 'KOTA:') + fNorm.base;
                if (!existingKeysSet[altKey] && provBucket[altKey] && !matchedDbKeys[altKey]) {
                    total += provBucket[altKey];
                    matchedDbKeys[altKey] = true;
                }

                countsByFeatureIndex[idx] = total;
            });

            return countsByFeatureIndex;
        }

        function updateLegend(heatmapMode) {
            if (!legendEl) return;
            if (heatmapMode) {
                legendEl.innerHTML = `
                    <span class="font-sans font-bold text-slate-400">Heatmap Kab/Kota:</span>
                    <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 bg-slate-800/40 border border-slate-300 inline-block rounded-xs"></span><span class="font-sans text-slate-500">0</span></span>
                    <span class="w-3 h-3 bg-[#22c55e] inline-block rounded-xs" title="Rendah"></span>
                    <span class="w-3 h-3 bg-[#eab308] inline-block rounded-xs" title="Sedang"></span>
                    <span class="w-3 h-3 bg-[#f97316] inline-block rounded-xs" title="Tinggi"></span>
                    <span class="w-3 h-3 bg-[#ef4444] inline-block rounded-xs" title="Padat"></span>
                    <span class="font-sans font-bold text-rose-600">Padat</span>
                `;
                return;
            }
            const sw = (currentSwatches && currentSwatches.length >= 4)
                ? currentSwatches
                : (THEME_PALETTES[currentTheme] || THEME_PALETTES.emerald).swatches;
            legendEl.innerHTML = `
                <span class="font-sans font-bold text-slate-400">Sedikit</span>
                <span class="w-3 h-3 inline-block rounded-xs" style="background:${sw[0]};"></span>
                <span class="w-3 h-3 inline-block rounded-xs" style="background:${sw[1]};"></span>
                <span class="w-3 h-3 inline-block rounded-xs" style="background:${sw[2]};"></span>
                <span class="w-3 h-3 inline-block rounded-xs" style="background:${sw[3]};"></span>
                <span class="font-sans font-bold text-slate-500">Banyak</span>
            `;
        }

        const BackButtonControl = L.Control.extend({
            options: { position: 'topright' },
            onAdd: function () {
                const container = L.DomUtil.create('div', 'leaflet-bar leaflet-control');
                container.style.border = 'none';
                container.style.boxShadow = '0 4px 14px rgba(15, 23, 42, 0.35)';
                container.style.borderRadius = '10px';
                container.style.overflow = 'hidden';

                const button = L.DomUtil.create('a', '', container);
                button.href = '#';
                button.innerHTML = '⬅ Peta Nasional';
                button.style.backgroundColor = '#ffffff';
                button.style.padding = '7px 12px';
                button.style.width = 'auto';
                button.style.height = 'auto';
                button.style.fontSize = '12px';
                button.style.fontWeight = '800';
                button.style.color = '#047857';
                button.style.textDecoration = 'none';
                button.style.display = 'inline-flex';
                button.style.alignItems = 'center';
                button.style.gap = '6px';
                button.style.lineHeight = '1.2';

                L.DomEvent.disableClickPropagation(container);
                L.DomEvent.on(button, 'click', function (e) {
                    L.DomEvent.stopPropagation(e);
                    L.DomEvent.preventDefault(e);
                    resetToNationalMap();
                });

                return container;
            },
        });

        function clearDrillDownLayers() {
            if (regencyLayer) {
                map.removeLayer(regencyLayer);
                regencyLayer = null;
            }
            if (heatLayer) {
                map.removeLayer(heatLayer);
                heatLayer = null;
            }
            if (badgeLayer) {
                map.removeLayer(badgeLayer);
                badgeLayer = null;
            }
            if (infoPanelInstance) {
                map.removeControl(infoPanelInstance);
                infoPanelInstance = null;
            }
        }

        function createProvinceSummaryControl(displayProvinceName, totalProvinceCount, items, maxCount) {
            const activeCount = items.filter(function (i) { return i.count > 0; }).length;
            const palette = THEME_PALETTES[currentTheme] || THEME_PALETTES.emerald;

            const PanelControl = L.Control.extend({
                options: { position: 'bottomleft' },
                onAdd: function () {
                    const container = L.DomUtil.create('div', 'leaflet-control');
                    container.style.background = 'rgba(15, 23, 42, 0.88)';
                    container.style.backdropFilter = 'blur(8px)';
                    container.style.webkitBackdropFilter = 'blur(8px)';
                    container.style.color = '#f8fafc';
                    container.style.borderRadius = '14px';
                    container.style.border = '1px solid rgba(255, 255, 255, 0.16)';
                    container.style.boxShadow = '0 10px 28px rgba(0, 0, 0, 0.45)';
                    container.style.width = '252px';
                    container.style.maxWidth = 'calc(100vw - 64px)';
                    container.style.overflow = 'hidden';
                    container.style.fontFamily = 'ui-sans-serif, system-ui, -apple-system, sans-serif';

                    const header = document.createElement('div');
                    header.style.padding = '10px 12px';
                    header.style.borderBottom = '1px solid rgba(255, 255, 255, 0.12)';
                    header.style.display = 'flex';
                    header.style.alignItems = 'center';
                    header.style.justifyContent = 'space-between';
                    header.style.gap = '8px';
                    header.style.cursor = 'pointer';

                    header.innerHTML = `
                        <div style="min-width:0;">
                            <div style="font-size:10px; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:${palette.accentHex};">Heatmap &bull; ${escapeHtml(currentParticipantLabel)}</div>
                            <div style="font-size:12px; font-weight:800; color:#ffffff; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">${escapeHtml(displayProvinceName)}</div>
                            <div style="font-size:10px; color:#cbd5e1; margin-top:2px;">
                                <strong style="color:#ffffff;">${totalProvinceCount}</strong> ${escapeHtml(currentParticipantLabel)} &bull; ${activeCount}/${items.length} wilayah aktif
                            </div>
                        </div>
                        <button type="button" data-toggle-panel style="background:rgba(255,255,255,0.12); color:#e2e8f0; border:none; border-radius:6px; width:24px; height:24px; font-size:11px; font-weight:700; cursor:pointer; flex-shrink:0;">&#9662;</button>
                    `;

                    const listWrap = document.createElement('div');
                    listWrap.className = 'ihi-panel-scroll';
                    listWrap.style.maxHeight = '165px';
                    listWrap.style.overflowY = 'auto';
                    listWrap.style.padding = '6px';

                    items.forEach(function (item) {
                        const row = document.createElement('button');
                        row.type = 'button';
                        row.style.width = '100%';
                        row.style.display = 'flex';
                        row.style.alignItems = 'center';
                        row.style.justifyContent = 'space-between';
                        row.style.gap = '8px';
                        row.style.padding = '5px 8px';
                        row.style.borderRadius = '8px';
                        row.style.border = 'none';
                        row.style.background = 'transparent';
                        row.style.color = item.count > 0 ? '#f8fafc' : '#94a3b8';
                        row.style.fontSize = '11px';
                        row.style.textAlign = 'left';
                        row.style.cursor = 'pointer';

                        const dotColor = item.count > 0 ? getHeatColor(item.count, maxCount) : '#475569';
                        row.innerHTML = `
                            <span style="display:inline-flex; align-items:center; gap:6px; min-width:0;">
                                <span style="width:8px; height:8px; border-radius:9999px; background:${dotColor}; flex-shrink:0; box-shadow:${item.count > 0 ? '0 0 6px ' + dotColor : 'none'};"></span>
                                <span style="white-space:nowrap; overflow:hidden; text-overflow:ellipsis; font-weight:${item.count > 0 ? '700' : '500'};">${escapeHtml(item.displayName)}</span>
                            </span>
                            <span style="font-family:ui-monospace, monospace; font-weight:800; color:${item.count > 0 ? '#fde047' : '#64748b'}; flex-shrink:0;">${item.count}</span>
                        `;

                        row.addEventListener('mouseenter', function () {
                            row.style.background = 'rgba(255, 255, 255, 0.1)';
                        });
                        row.addEventListener('mouseleave', function () {
                            row.style.background = 'transparent';
                        });
                        row.addEventListener('click', function () {
                            map.fitBounds(item.layer.getBounds(), { padding: [36, 36], maxZoom: 11 });
                            item.layer.openPopup(item.anchor);
                        });

                        listWrap.appendChild(row);
                    });

                    let collapsed = false;
                    header.addEventListener('click', function () {
                        collapsed = !collapsed;
                        listWrap.style.display = collapsed ? 'none' : 'block';
                        const btn = header.querySelector('[data-toggle-panel]');
                        if (btn) btn.innerHTML = collapsed ? '&#9656;' : '&#9662;';
                    });

                    container.appendChild(header);
                    container.appendChild(listWrap);

                    L.DomEvent.disableClickPropagation(container);
                    L.DomEvent.disableScrollPropagation(container);
                    return container;
                },
            });

            return new PanelControl();
        }

        function drillDownToProvince(rawProvinceName, bounds, skipZoom) {
            const cleanedProvName = cleanProvinceName(rawProvinceName);
            const currentToken = ++activeDrillToken;
            isDrilledDown = true;
            currentDrilledRawName = rawProvinceName;
            currentDrilledCleanName = cleanedProvName;

            if (!skipZoom && bounds && bounds.isValid()) {
                map.fitBounds(bounds, { padding: [24, 24], maxZoom: 10 });
            }

            if (!backButtonInstance) {
                backButtonInstance = new BackButtonControl();
                map.addControl(backButtonInstance);
            }

            updateLegend(true);

            const loadingPopup = regencyGeoJsonCache
                ? null
                : L.popup({ closeButton: false, autoClose: false })
                    .setLatLng(bounds && bounds.isValid() ? bounds.getCenter() : map.getCenter())
                    .setContent('<div class="text-xs text-slate-700 font-bold px-2 py-1 flex items-center gap-2"><span class="animate-spin inline-block">⏳</span> Memuat heatmap kabupaten/kota...</div>')
                    .openOn(map);

            fetchRegencyGeoJson()
                .then(function (regencyGeoJson) {
                    if (loadingPopup) map.closePopup(loadingPopup);
                    if (!isDrilledDown || currentToken !== activeDrillToken) {
                        return;
                    }
                    renderRegenciesOfProvince(rawProvinceName, cleanedProvName, regencyGeoJson, skipZoom);
                })
                .catch(function (err) {
                    console.error('Gagal memuat peta kabupaten:', err);
                    if (loadingPopup) map.closePopup(loadingPopup);
                    if (isDrilledDown && currentToken === activeDrillToken) {
                        L.popup()
                            .setLatLng(map.getCenter())
                            .setContent('<div class="text-xs text-rose-600 font-bold p-1">Gagal memuat batas kabupaten/kota. Periksa koneksi internet lalu coba klik provinsi lagi.</div>')
                            .openOn(map);
                    }
                });
        }

        function renderRegenciesOfProvince(rawProvinceName, cleanedProvName, regencyGeoJson, preserveView) {
            clearDrillDownLayers();
            if (geojsonLayer) {
                map.removeLayer(geojsonLayer);
            }

            const filteredFeatures = (regencyGeoJson.features || []).filter(function (f) {
                const fProv = cleanProvinceName(
                    f.properties.WADMPR || f.properties.PROVINSI || f.properties.state_name || f.properties.NAME_1 || ''
                );
                return fProv === cleanedProvName;
            });

            if (filteredFeatures.length === 0) {
                L.popup()
                    .setLatLng(map.getCenter())
                    .setContent('<div class="text-xs text-slate-600 font-semibold p-1">Data batas kabupaten/kota untuk provinsi ini belum tersedia.</div>')
                    .openOn(map);
                return;
            }

            const counts = resolveRegencyCounts(cleanedProvName, filteredFeatures);
            const maxCount = Math.max(1, counts.reduce(function (m, c) { return c > m ? c : m; }, 0));
            const totalProvinceCount = dataProvinsi[cleanedProvName] || counts.reduce(function (a, b) { return a + b; }, 0);

            const heatPoints = [];
            const summaryItems = [];
            badgeLayer = L.layerGroup();

            const enrichedFeatures = filteredFeatures.map(function (f, idx) {
                return {
                    type: f.type,
                    geometry: f.geometry,
                    properties: Object.assign({}, f.properties, { __ihiCount: counts[idx] }),
                };
            });

            regencyLayer = L.geoJson(
                { type: 'FeatureCollection', features: enrichedFeatures },
                {
                    style: function (feature) {
                        const count = feature.properties.__ihiCount || 0;
                        return {
                            fillColor: getHeatColor(count, maxCount),
                            weight: count > 0 ? 1.8 : 1.1,
                            opacity: count > 0 ? 0.95 : 0.7,
                            color: count > 0 ? '#ffffff' : 'rgba(255, 255, 255, 0.55)',
                            fillOpacity: getHeatOpacity(count, maxCount),
                        };
                    },
                    onEachFeature: function (feature, layer) {
                        const kabRaw = feature.properties.WADMKK || feature.properties.regency_na || feature.properties.NAME_2 || 'Kabupaten/Kota';
                        const displayName = formatRegencyDisplayName(kabRaw);
                        const count = feature.properties.__ihiCount || 0;
                        const pct = totalProvinceCount > 0 ? Math.round((count / totalProvinceCount) * 100) : 0;
                        const heatColor = count > 0 ? getHeatColor(count, maxCount) : '#64748b';
                        const anchor = computeFeatureAnchor(feature, layer.getBounds());

                        const popupHtml = `
                            <div class="font-sans p-1.5 text-center min-w-[155px]">
                                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-0.5">${escapeHtml(rawProvinceName)}</div>
                                <b class="text-xs text-slate-900 block border-b border-slate-100 pb-1 mb-1.5 uppercase tracking-wide">${escapeHtml(displayName)}</b>
                                <div class="flex items-center justify-center gap-1.5">
                                    <span style="width:9px; height:9px; border-radius:9999px; background:${heatColor}; display:inline-block;"></span>
                                    <span class="text-xs font-extrabold text-slate-900">${count} ${escapeHtml(currentParticipantLabel)}</span>
                                </div>
                                ${count > 0 ? `<div class="text-[10px] text-slate-500 mt-0.5">${pct}% dari total provinsi</div>` : '<div class="text-[10px] text-slate-400 mt-0.5">Belum ada data</div>'}
                            </div>
                        `;

                        layer.bindPopup(popupHtml, { closeButton: false });

                        layer.on({
                            mouseover: function (e) {
                                e.target.setStyle({
                                    weight: 2.8,
                                    color: '#fef08a',
                                    fillOpacity: Math.min(0.88, getHeatOpacity(count, maxCount) + 0.16),
                                });
                                if (e.target.bringToFront) e.target.bringToFront();
                                e.target.openPopup(anchor);
                            },
                            mouseout: function (e) {
                                regencyLayer.resetStyle(e.target);
                                e.target.closePopup();
                            },
                            click: function (e) {
                                e.target.openPopup(anchor);
                            },
                        });

                        summaryItems.push({
                            displayName: displayName,
                            count: count,
                            layer: layer,
                            anchor: anchor,
                        });

                        if (count > 0) {
                            const intensity = Math.max(0.32, count / maxCount);
                            heatPoints.push([anchor.lat, anchor.lng, intensity]);

                            const badgeIcon = L.divIcon({
                                className: '',
                                html: `<div class="ihi-kab-badge" style="background:${heatColor};" title="${escapeHtml(displayName)}: ${count} ${escapeHtml(currentParticipantLabel)}">${count}</div>`,
                                iconSize: [28, 24],
                                iconAnchor: [14, 12],
                            });

                            const marker = L.marker(anchor, { icon: badgeIcon, zIndexOffset: 500 });
                            marker.on('click', function () {
                                layer.openPopup(anchor);
                            });
                            marker.on('mouseover', function () {
                                layer.openPopup(anchor);
                            });
                            badgeLayer.addLayer(marker);
                        }
                    },
                }
            ).addTo(map);

            if (!preserveView && regencyLayer.getBounds().isValid()) {
                map.fitBounds(regencyLayer.getBounds(), { padding: [26, 26], maxZoom: 10 });
            }

            if (typeof L.heatLayer === 'function' && heatPoints.length > 0) {
                heatLayer = L.heatLayer(heatPoints, {
                    radius: 36,
                    blur: 24,
                    maxZoom: 10,
                    max: 1.0,
                    minOpacity: 0.35,
                    gradient: {
                        0.15: '#22c55e',
                        0.45: '#facc15',
                        0.72: '#f97316',
                        1.0: '#ef4444',
                    },
                }).addTo(map);
            }

            badgeLayer.addTo(map);

            summaryItems.sort(function (a, b) {
                if (b.count !== a.count) return b.count - a.count;
                return a.displayName.localeCompare(b.displayName);
            });

            infoPanelInstance = createProvinceSummaryControl(rawProvinceName, totalProvinceCount, summaryItems, maxCount);
            map.addControl(infoPanelInstance);
        }

        function resetToNationalMap() {
            activeDrillToken++;
            isDrilledDown = false;
            currentDrilledRawName = null;
            currentDrilledCleanName = null;
            clearDrillDownLayers();
            updateLegend(false);

            if (geojsonLayer) {
                geojsonLayer.addTo(map);
            }
            map.fitBounds(INDONESIA_BOUNDS, { padding: [14, 14] });

            if (backButtonInstance) {
                map.removeControl(backButtonInstance);
                backButtonInstance = null;
            }
        }

        function styleProvinceFeature(feature) {
            const rawName =
                feature.properties.PROVINSI ||
                feature.properties.Provinsi ||
                feature.properties.provinsi ||
                feature.properties.Propinsi ||
                feature.properties.propinsi ||
                feature.properties.NAME_1 ||
                feature.properties.PROP_NAME ||
                '';
            const cleanedName = cleanProvinceName(rawName);
            const count = dataProvinsi[cleanedName] || 0;

            return {
                fillColor: getProvinceColor(count, maxProvinceCount, currentTheme, currentSwatches),
                weight: 1.5,
                opacity: 0.9,
                color: '#ffffff',
                fillOpacity: count > 0 ? 0.62 : 0.08,
            };
        }

        function onEachProvinceFeature(feature, layer) {
            const rawName =
                feature.properties.PROVINSI ||
                feature.properties.Provinsi ||
                feature.properties.provinsi ||
                feature.properties.Propinsi ||
                feature.properties.propinsi ||
                feature.properties.NAME_1 ||
                'Tidak Diketahui';
            const cleanedName = cleanProvinceName(rawName);
            const count = dataProvinsi[cleanedName] || 0;
            const palette = THEME_PALETTES[currentTheme] || THEME_PALETTES.emerald;

            provinceLayerIndex[cleanedName] = { rawName: rawName, layer: layer };

            layer.bindPopup(`
                <div class="font-sans p-1 text-center">
                    <b class="text-xs text-slate-900 block border-b border-slate-100 pb-1 mb-1 uppercase tracking-wide">${escapeHtml(rawName)}</b>
                    <span class="text-[11px] text-slate-600 block">Total: <strong class="${palette.textClass}">${count} ${escapeHtml(currentParticipantLabel)}</strong></span>
                    <span class="text-[10px] ${palette.ctaClass} font-semibold block mt-1">Klik untuk heatmap kab/kota &rarr;</span>
                </div>
            `, { closeButton: false });

            layer.on({
                mouseover: function (e) {
                    e.target.setStyle({ weight: 2.2, color: '#fef08a', fillOpacity: 0.84 });
                    e.target.openPopup();
                },
                mouseout: function (e) {
                    if (geojsonLayer) geojsonLayer.resetStyle(e.target);
                    e.target.closePopup();
                },
                click: function (e) {
                    if (!isDrilledDown) {
                        drillDownToProvince(rawName, e.target.getBounds(), false);
                    }
                },
            });
        }

        function rebuildProvinceLayer() {
            if (!provinceGeoJsonCache) return;
            if (geojsonLayer && map.hasLayer(geojsonLayer)) {
                map.removeLayer(geojsonLayer);
            }
            provinceLayerIndex = {};
            geojsonLayer = L.geoJson(provinceGeoJsonCache, {
                style: styleProvinceFeature,
                onEachFeature: onEachProvinceFeature,
            });
            if (!isDrilledDown) {
                geojsonLayer.addTo(map);
                updateLegend(false);
            }
        }

        const dataPromise = config.inlineData !== undefined
            ? Promise.resolve(config.inlineData)
            : fetch(config.dataUrl).then(function (r) { return r.json(); });

        Promise.all([dataPromise, fetchProvinceGeoJson()])
            .then(function (results) {
                ingestParticipants(results[0]);
                rebuildProvinceLayer();
            })
            .catch(function (err) {
                console.error('Gagal memproses visualisasi peta:', err);
                const el = document.getElementById(mapId);
                if (el) {
                    el.innerHTML = `
                        <div class="flex items-center justify-center h-full text-xs text-slate-400 font-semibold p-4">
                            Gagal memuat visualisasi peta persebaran. Silakan muat ulang halaman.
                        </div>`;
                }
            });

        return {
            map: map,
            resetToNationalMap: resetToNationalMap,
            setData: function (newParticipants, options) {
                options = options || {};
                if (options.participantLabel) currentParticipantLabel = options.participantLabel;
                if (options.theme) currentTheme = options.theme;
                currentSwatches = options.customSwatches || null;

                ingestParticipants(newParticipants);
                rebuildProvinceLayer();

                if (isDrilledDown && currentDrilledRawName && currentDrilledCleanName) {
                    updateLegend(true);
                    if (regencyGeoJsonCache) {
                        renderRegenciesOfProvince(currentDrilledRawName, currentDrilledCleanName, regencyGeoJsonCache, true);
                    } else {
                        drillDownToProvince(currentDrilledRawName, null, true);
                    }
                }
            },
            drillDownByName: function (provinceName) {
                const cleaned = cleanProvinceName(provinceName);
                const entry = provinceLayerIndex[cleaned];
                if (entry) {
                    drillDownToProvince(entry.rawName, entry.layer.getBounds(), false);
                } else {
                    drillDownToProvince(provinceName, null, false);
                }
            },
        };
    };
})();
</script>
