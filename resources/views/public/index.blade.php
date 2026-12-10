@extends('layouts.public')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
    
    <div class="max-w-3xl space-y-3 text-left mb-16">
        <div class="inline-block bg-emerald-50 text-emerald-700 text-xs font-bold px-3 py-1 rounded-md uppercase tracking-wider">
            Direktori Data Transparan
        </div>
        <h2 class="text-3xl sm:text-4xl font-black text-slate-900 tracking-tight">
            Pilih Program untuk <span class="text-emerald-600">Melihat Data</span>
        </h2>
        <p class="text-sm sm:text-base text-slate-500 leading-relaxed">
            Silakan pilih salah satu program aktif di bawah ini untuk meninjau persebaran demografi wilayah atau memeriksa daftar nama partisipan resmi.
        </p>
    </div>

    <!-- PETA PERSEBARAN TOTAL INTERAKTIF (3 LAYER) -->
    <div class="bg-white p-4 rounded-3xl border-2 border-slate-100 shadow-xs mb-12 space-y-4">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 bg-slate-50/50 p-4 rounded-2xl border border-slate-100">
            <div>
                <div class="inline-block bg-emerald-50 text-emerald-700 text-[10px] font-bold px-2.5 py-1 rounded-md uppercase tracking-widest mb-1.5">
                    Konsolidasi Geografis Nasional &bull; 3 Layer Data
                </div>
                <h3 class="text-xl font-black text-slate-950 tracking-tight">Peta Persebaran Kumulatif Seluruh Program</h3>
                <p class="text-xs text-slate-400 mt-0.5">Pilih layer <strong class="text-slate-600">Pendaftar</strong>, <strong class="text-emerald-700">Official Peserta</strong>, atau <strong class="text-amber-700">Alumni</strong>, lalu klik provinsi untuk heatmap per kabupaten/kota.</p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 self-start lg:self-center">
                <div class="inline-flex items-center bg-white p-1 rounded-xl border border-slate-200 shadow-2xs gap-1" id="allMapLayerTabs">
                    <button type="button" data-all-layer="pendaftar" class="px-3 py-1.5 rounded-lg text-[11px] font-bold transition-all cursor-pointer text-slate-600 hover:bg-slate-50">
                        Pendaftar <span data-all-count="pendaftar" class="ml-1 font-mono text-[10px] opacity-80">...</span>
                    </button>
                    <button type="button" data-all-layer="official" class="px-3 py-1.5 rounded-lg text-[11px] font-bold transition-all cursor-pointer bg-emerald-600 text-white shadow-xs">
                        Official Peserta <span data-all-count="official" class="ml-1 font-mono text-[10px] opacity-90">...</span>
                    </button>
                    <button type="button" data-all-layer="alumni" class="px-3 py-1.5 rounded-lg text-[11px] font-bold transition-all cursor-pointer text-slate-600 hover:bg-slate-50">
                        Alumni <span data-all-count="alumni" class="ml-1 font-mono text-[10px] opacity-80">...</span>
                    </button>
                </div>

                <div id="total-map-legend" class="flex items-center gap-1.5 bg-white p-2 rounded-xl text-[9px] font-mono text-slate-600 border border-slate-100">
                    <span class="font-sans font-bold text-slate-400">Sedikit</span>
                    <span class="w-3 h-3 bg-[#a7f3d0] inline-block rounded-xs"></span>
                    <span class="w-3 h-3 bg-[#34d399] inline-block rounded-xs"></span>
                    <span class="w-3 h-3 bg-[#059669] inline-block rounded-xs"></span>
                    <span class="w-3 h-3 bg-[#047857] inline-block rounded-xs"></span>
                    <span class="font-sans font-bold text-slate-500">Banyak</span>
                </div>
            </div>
        </div>

        <div class="relative">
            <div id="total-map" class="w-full h-[560px] lg:h-[640px] rounded-2xl z-0 bg-slate-900"></div>
        </div>
    </div>

    @include('public.partials.satellite-heatmap-engine')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const LAYER_META = {
                pendaftar: { label: 'Pendaftar', theme: 'sky', activeClass: 'bg-sky-600 text-white shadow-xs' },
                official:  { label: 'Official Peserta', theme: 'emerald', activeClass: 'bg-emerald-600 text-white shadow-xs' },
                alumni:    { label: 'Alumni', theme: 'amber', activeClass: 'bg-amber-600 text-white shadow-xs' }
            };

            let allLayerData = null;
            const totalMapController = window.initIhiSatelliteMap({
                mapId: 'total-map',
                inlineData: [],
                legendContainerId: 'total-map-legend',
                participantLabel: 'Official Peserta',
                theme: 'emerald'
            });

            function switchAllMapLayer(key) {
                const meta = LAYER_META[key] || LAYER_META.official;
                document.querySelectorAll('[data-all-layer]').forEach(function(btn) {
                    const k = btn.getAttribute('data-all-layer');
                    const active = k === key;
                    btn.className = 'px-3 py-1.5 rounded-lg text-[11px] font-bold transition-all cursor-pointer ' +
                        (active ? meta.activeClass : 'text-slate-600 hover:bg-slate-50');
                });
                if (allLayerData && totalMapController) {
                    totalMapController.setData(allLayerData[key] || [], {
                        participantLabel: meta.label,
                        theme: meta.theme
                    });
                }
            }

            fetch("{{ route('public.program.map.data.all', ['layers' => 1]) }}")
                .then(function(res) { return res.json(); })
                .then(function(payload) {
                    allLayerData = payload;
                    if (payload.counts) {
                        ['pendaftar', 'official', 'alumni'].forEach(function(k) {
                            const el = document.querySelector('[data-all-count="' + k + '"]');
                            if (el) el.textContent = Number(payload.counts[k] || 0).toLocaleString('id-ID');
                        });
                    }
                    switchAllMapLayer('official');
                })
                .catch(function(err) {
                    console.error('Gagal memuat data 3 layer peta kumulatif:', err);
                });

            document.querySelectorAll('[data-all-layer]').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    switchAllMapLayer(this.getAttribute('data-all-layer'));
                });
            });
        });
    </script>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
        @foreach($programs as $index => $prog)
            @php
                $progShades = $prog->theme_palette['shades'];
            @endphp
            <div class="bg-white rounded-2xl border-2 border-slate-100 shadow-xs hover:shadow-xl transition-all duration-300 flex flex-col justify-between group overflow-hidden relative"
                 style="--card-color: {{ $progShades['600'] }}; --card-dark: {{ $progShades['700'] }}; --card-soft: {{ $progShades['50'] }}; border-top: 4px solid {{ $progShades['600'] }};">
                
                <div class="relative w-full bg-slate-100 overflow-hidden shrink-0" style="aspect-ratio: 3 / 1;">
                    @if($prog->banner_path)
                        <x-responsive-banner
                            :path="$prog->banner_path"
                            :alt="'Banner ' . $prog->name"
                            :width="1200"
                            :height="400"
                            sizes="(max-width: 768px) 100vw, 420px"
                            imgClass="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" />
                    @else
                        <div class="w-full h-full flex items-center justify-center p-4"
                             style="background: linear-gradient(135deg, {{ $progShades['800'] }}, {{ $progShades['950'] }});">
                            <span class="text-white/15 font-black text-5xl tracking-widest select-none uppercase font-mono">
                                ACTIVE
                            </span>
                        </div>
                    @endif

                    <div class="absolute inset-0 bg-linear-to-t from-slate-950/30 via-transparent to-transparent"></div>

                    <div class="absolute top-4 left-4 w-14 h-14 rounded-xl bg-white/95 backdrop-blur-xs p-1.5 shadow-md border border-white/20 flex items-center justify-center overflow-hidden transition-transform group-hover:scale-105 duration-300">
                        @if($prog->logo_path)
                            <img src="{{ asset('storage/' . $prog->logo_path) }}" alt="Logo {{ $prog->name }}" class="w-full h-full object-contain rounded-lg">
                        @else
                            <div class="w-full h-full flex items-center justify-center font-black font-mono text-base rounded-lg uppercase"
                                 style="background-color: {{ $progShades['50'] }}; color: {{ $progShades['700'] }};">
                                {{ substr($prog->name, 0, 2) }}
                            </div>
                        @endif
                    </div>
                </div>

                <div class="p-6 flex-1 flex flex-col justify-between bg-white">
                    <div>
                        <h3 class="font-bold text-lg text-slate-900 transition-colors mb-2 leading-snug uppercase tracking-tight">
                            {{ $prog->name }}
                        </h3>
                        <p class="text-xs sm:text-sm text-slate-500 mb-6 leading-relaxed line-clamp-3">
                            {{ $prog->description }}
                        </p>
                    </div>

                    <div class="space-y-2.5 pt-4 border-t border-slate-100">
                        
                        <a href="{{ route('public.program.stats', $prog->public_slug) }}"
                           class="flex items-center justify-center gap-2 w-full text-center py-3 text-xs font-bold rounded-xl transition-all hover:opacity-90"
                           style="background-color: {{ $progShades['50'] }}; color: {{ $progShades['700'] }}; border: 1px solid {{ $progShades['200'] }};">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                            </svg>
                            <span>Statistik &amp; Persebaran</span>
                        </a>

                        <a href="{{ route('public.program.participants', $prog->public_slug) }}"
                           class="flex items-center justify-center gap-2 w-full text-center py-3 text-white text-xs font-bold rounded-xl transition-all hover:opacity-90 shadow-xs"
                           style="background-color: {{ $progShades['600'] }};">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                            </svg>
                            <span>Official Peserta</span>
                        </a>
                        
                    </div>
                </div>

            </div>
        @endforeach
    </div>
</div>
@endsection