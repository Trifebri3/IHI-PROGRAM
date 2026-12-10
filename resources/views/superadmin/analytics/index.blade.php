@extends('superadmin.layouts.app')

@section('title', 'Engine Analisis & Data Science (AI/ML)')

@section('content')
@php
    $overview = $snapshot->overview_metrics ?? [];
    $sentiment = $snapshot->sentiment_analysis ?? [];
    $trends = $snapshot->trend_classification ?? [];
    $clusters = $snapshot->participation_clusters ?? [];
    $telemetry = $snapshot->activity_telemetry ?? [];
    $insights = $snapshot->decision_insights ?? [];
    $sources = $snapshot->sources_summary ?? [];
@endphp

<div class="space-y-6" x-data="{ activeTab: 'overview', showApiDocs: false }">

    <!-- Header & ETL Pipeline Controls -->
    <div class="bg-white rounded-3xl border border-slate-200/80 p-6 shadow-xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div class="space-y-1">
            <div class="flex items-center gap-2.5">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-extrabold border border-emerald-200">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    ETL Pipeline {{ $snapshot->pipeline_version }}
                </span>
                <span class="text-xs text-slate-400 font-semibold">
                    Snapshot #{{ $snapshot->id }} &bull; {{ $snapshot->execution_time_ms }} ms &bull; Sumber Forum: {{ ($sources['forum_source'] ?? 'local_db') === 'forum_api' ? 'Green Forum Live API' : 'Database Portal' }}
                </span>
            </div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Engine Analisis &amp; Pemrosesan Data Cerdas</h1>
            <p class="text-sm text-slate-500">Data Science, NLP Sentimen Isu Hijau, Klasifikasi Tren, Klasterisasi Partisipasi Publik, dan Metadata Lengkap Pengguna.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <button type="button" @click="showApiDocs = !showApiDocs" class="px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 text-xs font-bold text-slate-700 transition cursor-pointer inline-flex items-center gap-2">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.25 6.75L22.5 12l-5.25 5.25m-10.5 0L1.5 12l5.25-5.25m7.5-3l-4.5 16.5"/></svg>
                RESTful API
            </button>

            <a href="{{ route('superadmin.analytics.export-metadata', ['mask_pii' => $maskPii ? 1 : 0]) }}" class="px-4 py-2.5 rounded-xl border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 text-xs font-bold text-emerald-800 transition inline-flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                Export CSV Metadata
            </a>

            <form action="{{ route('superadmin.analytics.run-etl') }}" method="POST">
                @csrf
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-sm transition cursor-pointer inline-flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99"/></svg>
                    Jalankan ETL &amp; Model ML
                </button>
            </form>
        </div>
    </div>

    <!-- RESTful API Contract Panel -->
    <div x-show="showApiDocs" style="display:none;" class="bg-slate-900 text-slate-100 rounded-3xl p-6 space-y-4 border border-slate-800">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-sm font-black text-emerald-400 uppercase tracking-wider">Endpoint RESTful API Engine Analitik (Sanctum Auth)</h2>
                <p class="text-xs text-slate-400 mt-0.5">Terproteksi autentikasi Bearer Sanctum khusus Super Admin dengan metrik latensi &amp; masking PII opsional.</p>
            </div>
            <button type="button" @click="showApiDocs = false" class="text-xs font-bold text-slate-400 hover:text-white cursor-pointer">Tutup</button>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3 text-xs font-mono">
            <div class="p-3 rounded-2xl bg-slate-800/80 border border-slate-700"><span class="text-emerald-400 font-bold">GET</span> /api/v1/analytics/overview</div>
            <div class="p-3 rounded-2xl bg-slate-800/80 border border-slate-700"><span class="text-emerald-400 font-bold">GET</span> /api/v1/analytics/sentiment</div>
            <div class="p-3 rounded-2xl bg-slate-800/80 border border-slate-700"><span class="text-emerald-400 font-bold">GET</span> /api/v1/analytics/trends</div>
            <div class="p-3 rounded-2xl bg-slate-800/80 border border-slate-700"><span class="text-emerald-400 font-bold">GET</span> /api/v1/analytics/clusters</div>
            <div class="p-3 rounded-2xl bg-slate-800/80 border border-slate-700"><span class="text-emerald-400 font-bold">GET</span> /api/v1/analytics/users-metadata?mask_pii=1</div>
            <div class="p-3 rounded-2xl bg-slate-800/80 border border-slate-700"><span class="text-amber-400 font-bold">POST</span> /api/v1/analytics/run-etl</div>
            <div class="p-3 rounded-2xl bg-slate-800/80 border border-slate-700"><span class="text-amber-400 font-bold">POST</span> /api/v1/analytics/ask</div>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <div class="flex flex-wrap gap-2 bg-white p-2 rounded-2xl border border-slate-200/80 w-fit">
        <button type="button" @click="activeTab = 'overview'" :class="activeTab === 'overview' ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-50'" class="px-4 py-2 rounded-xl text-xs font-extrabold transition cursor-pointer">Ringkasan &amp; Tren</button>
        <button type="button" @click="activeTab = 'activity'" :class="activeTab === 'activity' ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-50'" class="px-4 py-2 rounded-xl text-xs font-extrabold transition cursor-pointer">Program, Lokasi &amp; Trafik</button>
        <button type="button" @click="activeTab = 'assistant'" :class="activeTab === 'assistant' ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-50'" class="px-4 py-2 rounded-xl text-xs font-extrabold transition cursor-pointer">AI Executive Assistant</button>
        <button type="button" @click="activeTab = 'sentiment'" :class="activeTab === 'sentiment' ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-50'" class="px-4 py-2 rounded-xl text-xs font-extrabold transition cursor-pointer">NLP Sentimen &amp; Topik</button>
        <button type="button" @click="activeTab = 'clusters'" :class="activeTab === 'clusters' ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-50'" class="px-4 py-2 rounded-xl text-xs font-extrabold transition cursor-pointer">Klasterisasi &amp; Geografis</button>
        <button type="button" @click="activeTab = 'metadata'" :class="activeTab === 'metadata' ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-50'" class="px-4 py-2 rounded-xl text-xs font-extrabold transition cursor-pointer">Metadata Lengkap User</button>
    </div>

    <!-- KPI Grid -->
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200/80 p-4">
            <div class="text-[11px] font-bold text-slate-400 uppercase">Total Akun</div>
            <div class="text-2xl font-black text-slate-900 mt-1">{{ number_format($overview['total_users'] ?? 0) }}</div>
            <div class="text-[11px] text-emerald-700 font-semibold mt-1">Engagement avg: {{ $overview['avg_engagement_score'] ?? 0 }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 p-4">
            <div class="text-[11px] font-bold text-slate-400 uppercase">Pendaftar Program</div>
            <div class="text-2xl font-black text-slate-900 mt-1">{{ number_format($overview['total_registrations'] ?? 0) }}</div>
            <div class="text-[11px] text-slate-500 font-semibold mt-1">Diterima: {{ $overview['acceptance_rate_pct'] ?? 0 }}%</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 p-4">
            <div class="text-[11px] font-bold text-slate-400 uppercase">Alumni Terverifikasi</div>
            <div class="text-2xl font-black text-emerald-700 mt-1">{{ number_format($overview['total_alumni_verified'] ?? 0) }}</div>
            <div class="text-[11px] text-slate-500 font-semibold mt-1">{{ $overview['total_programs'] ?? 0 }} Master Program</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 p-4">
            <div class="text-[11px] font-bold text-slate-400 uppercase">Interaksi Forum</div>
            <div class="text-2xl font-black text-slate-900 mt-1">{{ number_format($overview['forum_interactions'] ?? 0) }}</div>
            <div class="text-[11px] text-slate-500 font-semibold mt-1">{{ $sources['nlp_corpus_size'] ?? 0 }} teks dianalisis NLP</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 p-4">
            <div class="text-[11px] font-bold text-slate-400 uppercase">Sentimen Positif</div>
            <div class="text-2xl font-black text-emerald-600 mt-1">{{ $sentiment['distribution']['positive_pct'] ?? 0 }}%</div>
            <div class="text-[11px] text-slate-500 font-semibold mt-1">Skor NLP: {{ $sentiment['average_score'] ?? 0 }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 p-4">
            <div class="text-[11px] font-bold text-slate-400 uppercase">Partisipasi Event</div>
            <div class="text-2xl font-black text-slate-900 mt-1">{{ number_format($overview['total_event_registrations'] ?? 0) }}</div>
            <div class="text-[11px] text-slate-500 font-semibold mt-1">{{ $overview['total_events'] ?? 0 }} Event aktif</div>
        </div>
    </div>

    <!-- TAB 1: OVERVIEW & TRENDS -->
    <div x-show="activeTab === 'overview'" class="space-y-6">
        <!-- Decision Support Insights -->
        <div class="bg-white rounded-3xl border border-slate-200/80 p-6 space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-base font-black text-slate-900">Rekomendasi Keputusan Berbasis AI &amp; Pola Data</h2>
                    <p class="text-xs text-slate-500">Sintesis otomatis dari tren Green Forum, konversi pendaftar program, sentimen, dan sebaran wilayah.</p>
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @forelse($insights as $insight)
                    @php
                        $badgeColor = match($insight['priority'] ?? 'info') {
                            'high' => 'bg-rose-50 text-rose-700 border-rose-200',
                            'medium' => 'bg-amber-50 text-amber-700 border-amber-200',
                            default => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                        };
                    @endphp
                    <div class="p-4 rounded-2xl border border-slate-200/80 bg-slate-50/50 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase border {{ $badgeColor }}">
                                {{ $insight['category'] ?? 'Insight' }}
                            </span>
                            <span class="text-[11px] font-bold text-slate-500">{{ $insight['metric'] ?? '' }}</span>
                        </div>
                        <h3 class="text-sm font-black text-slate-900">{{ $insight['title'] ?? '' }}</h3>
                        <p class="text-xs text-slate-600 leading-relaxed">{{ $insight['recommendation'] ?? '' }}</p>
                    </div>
                @empty
                    <div class="col-span-2 text-xs text-slate-400">Belum ada rekomendasi. Jalankan ETL untuk menghasilkan insight.</div>
                @endforelse
            </div>
        </div>

        <!-- Monthly Trend Chart & ETL History -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 bg-white rounded-3xl border border-slate-200/80 p-6">
                <h2 class="text-base font-black text-slate-900 mb-1">Tren Pertumbuhan Ekosistem (6 Bulan Terakhir)</h2>
                <p class="text-xs text-slate-500 mb-4">Perbandingan Pendaftar Program, Aktivitas Green Forum, dan Pendaftar Event.</p>
                <div class="h-72">
                    <canvas id="monthlyTrendChart"></canvas>
                </div>
            </div>

            <div class="bg-white rounded-3xl border border-slate-200/80 p-6 space-y-4">
                <h2 class="text-base font-black text-slate-900">Riwayat Eksekusi ETL</h2>
                <div class="space-y-2.5">
                    @foreach($recentSnapshots as $snap)
                        <div class="p-3 rounded-2xl border border-slate-100 bg-slate-50/60 flex items-center justify-between text-xs">
                            <div>
                                <div class="font-bold text-slate-800">Snapshot #{{ $snap->id }}</div>
                                <div class="text-[11px] text-slate-400">{{ optional($snap->created_at)->format('d M Y H:i') }}</div>
                            </div>
                            <div class="text-right">
                                <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 font-bold text-[10px]">{{ $snap->execution_time_ms }} ms</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <!-- TAB 2: SENTIMENT & TOPIC CLASSIFICATION -->
    <div x-show="activeTab === 'sentiment'" style="display:none;" class="space-y-6">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white rounded-3xl border border-slate-200/80 p-6">
                <h2 class="text-base font-black text-slate-900 mb-1">Distribusi Sentimen NLP Isu Hijau</h2>
                <p class="text-xs text-slate-500 mb-4">Analisis leksikon + negasi pada postingan forum, komentar, dan motivasi pendaftar.</p>
                <div class="h-64">
                    <canvas id="sentimentChart"></canvas>
                </div>
            </div>

            <div class="bg-white rounded-3xl border border-slate-200/80 p-6">
                <h2 class="text-base font-black text-slate-900 mb-1">Klasifikasi Tren Topik Lingkungan</h2>
                <p class="text-xs text-slate-500 mb-4">Pemetaan otomatis ke 8 taksonomi utama isu ekologi &amp; sosial.</p>
                <div class="h-64">
                    <canvas id="topicChart"></canvas>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="bg-white rounded-3xl border border-slate-200/80 p-6 space-y-4">
                <h2 class="text-base font-black text-slate-900">Tagar &amp; Kata Kunci Populer</h2>
                <div class="space-y-3">
                    <div>
                        <div class="text-[11px] font-bold text-slate-400 uppercase mb-2">Hashtag Trending</div>
                        <div class="flex flex-wrap gap-1.5">
                            @forelse($trends['trending_hashtags'] ?? [] as $ht)
                                <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-bold border border-emerald-200">{{ $ht['tag'] }} ({{ $ht['count'] }})</span>
                            @empty
                                <span class="text-xs text-slate-400">Belum ada hashtag terdeteksi.</span>
                            @endforelse
                        </div>
                    </div>
                    <div>
                        <div class="text-[11px] font-bold text-slate-400 uppercase mb-2">Kata Kunci Dominan</div>
                        <div class="flex flex-wrap gap-1.5">
                            @forelse($trends['top_keywords'] ?? [] as $kw)
                                <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 text-xs font-semibold">{{ $kw['keyword'] }} ({{ $kw['count'] }})</span>
                            @empty
                                <span class="text-xs text-slate-400">Belum ada kata kunci.</span>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-2 bg-white rounded-3xl border border-slate-200/80 p-6 space-y-4">
                <h2 class="text-base font-black text-slate-900">Sampel Hasil Klasifikasi &amp; Skor Sentimen NLP</h2>
                <div class="divide-y divide-slate-100">
                    @forelse($sentiment['samples'] ?? [] as $sample)
                        <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 text-[11px] font-bold text-slate-400">
                                    <span class="uppercase">{{ str_replace('_', ' ', $sample['source']) }}</span>
                                    <span>&bull;</span>
                                    <span class="text-slate-600">{{ $sample['author'] }}</span>
                                    <span>&bull;</span>
                                    <span class="text-emerald-700">{{ $sample['topic'] }}</span>
                                </div>
                                <p class="text-xs text-slate-700 mt-1">{{ $sample['excerpt'] }}</p>
                            </div>
                            <div class="shrink-0 flex items-center gap-2">
                                @php
                                    $sBadge = match($sample['sentiment']) {
                                        'positive' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                        'negative' => 'bg-rose-50 text-rose-700 border-rose-200',
                                        default => 'bg-slate-100 text-slate-600 border-slate-200',
                                    };
                                @endphp
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-extrabold border {{ $sBadge }}">
                                    {{ ucfirst($sample['sentiment']) }} ({{ $sample['score'] }})
                                </span>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400 py-4">Belum ada teks untuk dianalisis.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <!-- TAB 3: CLUSTERS & GEO -->
    <div x-show="activeTab === 'clusters'" style="display:none;" class="space-y-6">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white rounded-3xl border border-slate-200/80 p-6">
                <h2 class="text-base font-black text-slate-900 mb-1">Klasterisasi Partisipasi Publik</h2>
                <p class="text-xs text-slate-500 mb-4">Segmentasi pengguna berdasarkan skor engagement program, event, alumni, dan forum.</p>
                <div class="h-64">
                    <canvas id="clusterChart"></canvas>
                </div>
            </div>

            <div class="bg-white rounded-3xl border border-slate-200/80 p-6 space-y-3">
                <h2 class="text-base font-black text-slate-900">Definisi &amp; Populasi Klaster</h2>
                @foreach($clusters['clusters'] ?? [] as $cl)
                    <div class="p-3.5 rounded-2xl border border-slate-200/80 bg-slate-50/50 flex items-center justify-between gap-3">
                        <div>
                            <div class="text-sm font-black text-slate-900">{{ $cl['label'] }}</div>
                            <div class="text-xs text-slate-500">{{ $cl['description'] }}</div>
                        </div>
                        <div class="text-right shrink-0">
                            <div class="text-lg font-black text-emerald-700">{{ number_format($cl['count']) }}</div>
                            <div class="text-[11px] font-bold text-slate-400">{{ $cl['pct'] }}%</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="bg-white rounded-3xl border border-slate-200/80 p-6 space-y-4">
            <h2 class="text-base font-black text-slate-900">Analisis Sebaran Wilayah &amp; Konversi Provinsi</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 text-slate-400 uppercase text-[11px]">
                            <th class="py-2.5 pr-4">Provinsi</th>
                            <th class="py-2.5 px-4">Total Pengguna</th>
                            <th class="py-2.5 px-4">Diterima / Alumni</th>
                            <th class="py-2.5 px-4">Aktif Green Forum</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($clusters['top_provinces'] ?? [] as $prov)
                            <tr>
                                <td class="py-2.5 pr-4 font-bold text-slate-800">{{ $prov['province'] }}</td>
                                <td class="py-2.5 px-4 font-semibold text-slate-700">{{ $prov['users'] }}</td>
                                <td class="py-2.5 px-4 font-semibold text-emerald-700">{{ $prov['accepted'] }}</td>
                                <td class="py-2.5 px-4 font-semibold text-sky-700">{{ $prov['forum_active'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-4 text-center text-slate-400">Belum ada data provinsi terverifikasi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 1B: AI EXECUTIVE ASSISTANT (RAG + EVIDENCE-GROUNDED DECISION SUPPORT) -->
    <div x-show="activeTab === 'assistant'" style="display:none;" class="grid grid-cols-1 lg:grid-cols-3 gap-6"
         x-data="{
             question: '',
             loading: false,
             result: null,
             errorMsg: '',
             async ask(qText = null) {
                 const q = (qText || this.question || '').trim();
                 if (!q) return;
                 this.question = q;
                 this.loading = true;
                 this.errorMsg = '';
                 try {
                     const res = await fetch('{{ route('superadmin.analytics.ask') }}', {
                         method: 'POST',
                         headers: {
                             'Content-Type': 'application/json',
                             'Accept': 'application/json',
                             'X-CSRF-TOKEN': '{{ csrf_token() }}'
                         },
                         body: JSON.stringify({ question: q })
                     });
                     if (!res.ok) throw new Error('Gagal memproses pertanyaan');
                     this.result = await res.json();
                 } catch (e) {
                     this.errorMsg = e.message || 'Terjadi kesalahan saat menghubungi AI Assistant.';
                 } finally {
                     this.loading = false;
                 }
             }
         }">
        <div class="lg:col-span-2 bg-white rounded-3xl border border-slate-200/80 p-6 space-y-4">
            <div>
                <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-extrabold uppercase border border-emerald-200">Evidence-Grounded AI Assistant</span>
                <h2 class="text-base font-black text-slate-900 mt-2">Tanya AI Tentang Ekosistem Program &amp; Green Forum</h2>
                <p class="text-xs text-slate-500">Jawaban selalu mengacu pada data aktual Snapshot ETL &amp; model ML/NLP (tidak mengarang angka) serta tercatat di audit log.</p>
            </div>

            <div class="flex flex-wrap gap-2">
                <button type="button" @click="ask('Berikan evaluasi ekosistem program dan partisipasi saat ini')" class="px-3 py-1.5 rounded-full bg-slate-100 hover:bg-emerald-50 hover:text-emerald-800 text-[11px] font-bold text-slate-700 transition cursor-pointer">Evaluasi Ekosistem Saat Ini</button>
                <button type="button" @click="ask('Mengapa ada peserta yang berisiko pasif atau drop-off?')" class="px-3 py-1.5 rounded-full bg-slate-100 hover:bg-emerald-50 hover:text-emerald-800 text-[11px] font-bold text-slate-700 transition cursor-pointer">Analisis Risiko Drop-off / Pasif</button>
                <button type="button" @click="ask('Topik isu hijau apa yang paling diminati di forum dan bagaimana sentimennya?')" class="px-3 py-1.5 rounded-full bg-slate-100 hover:bg-emerald-50 hover:text-emerald-800 text-[11px] font-bold text-slate-700 transition cursor-pointer">Tren Topik &amp; Sentimen Forum</button>
                <button type="button" @click="ask('Bagaimana sebaran wilayah provinsi dan konversi pendaftar?')" class="px-3 py-1.5 rounded-full bg-slate-100 hover:bg-emerald-50 hover:text-emerald-800 text-[11px] font-bold text-slate-700 transition cursor-pointer">Sebaran Wilayah Provinsi</button>
            </div>

            <form @submit.prevent="ask()" class="flex gap-2">
                <input type="text" x-model="question" placeholder="Ketik pertanyaan untuk pimpinan/admin (misal: Apa yang perlu ditingkatkan bulan ini?)..." class="flex-1 px-4 py-2.5 rounded-xl border border-slate-200 text-xs focus:ring-emerald-500 focus:border-emerald-500" required>
                <button type="submit" :disabled="loading" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-xs cursor-pointer disabled:opacity-50">
                    <span x-show="!loading">Analisis</span>
                    <span x-show="loading" style="display:none;">Memproses...</span>
                </button>
            </form>

            <template x-if="errorMsg">
                <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs font-bold text-rose-700" x-text="errorMsg"></div>
            </template>

            <template x-if="result">
                <div class="p-5 rounded-2xl bg-slate-50 border border-emerald-200 space-y-4">
                    <div class="flex items-center justify-between text-[11px] text-slate-500 font-bold">
                        <span>Sumber: Snapshot #<span x-text="result.snapshot_id"></span> (<span x-text="result.engine_mode"></span>)</span>
                        <span x-text="result.latency_ms + ' ms'"></span>
                    </div>
                    <p class="text-sm text-slate-800 font-semibold leading-relaxed" x-text="result.answer"></p>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2 border-t border-slate-200/80">
                        <div>
                            <div class="text-[11px] font-extrabold uppercase text-emerald-800 mb-1.5">Rekomendasi Tindakan</div>
                            <ul class="list-disc pl-4 space-y-1 text-xs text-slate-600">
                                <template x-for="act in (result.evidence?.recommended_actions || [])" :key="act">
                                    <li x-text="act"></li>
                                </template>
                            </ul>
                        </div>
                        <div>
                            <div class="text-[11px] font-extrabold uppercase text-sky-800 mb-1.5">Indikator Evaluasi</div>
                            <ul class="list-disc pl-4 space-y-1 text-xs text-slate-600">
                                <template x-for="ind in (result.evidence?.evaluation_indicators || [])" :key="ind">
                                    <li x-text="ind"></li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </div>
            </template>
        </div>

        <div class="bg-white rounded-3xl border border-slate-200/80 p-6 space-y-3">
            <h3 class="text-sm font-black text-slate-900">Audit Log Keputusan AI</h3>
            <p class="text-[11px] text-slate-500">Riwayat pertanyaan &amp; sumber bukti analisis yang tercatat.</p>
            <div class="space-y-2.5">
                @forelse($assistantLogs ?? [] as $alog)
                    <div class="p-3 rounded-2xl border border-slate-100 bg-slate-50/70 space-y-1">
                        <div class="flex items-center justify-between text-[10px] font-bold text-slate-400">
                            <span>Snapshot #{{ $alog->snapshot_id }} &bull; {{ $alog->engine_mode }}</span>
                            <span>{{ optional($alog->created_at)->format('d M H:i') }}</span>
                        </div>
                        <div class="text-xs font-bold text-slate-800">{{ \Illuminate\Support\Str::limit($alog->question, 75) }}</div>
                        <div class="text-[11px] text-slate-500">{{ \Illuminate\Support\Str::limit($alog->answer, 110) }}</div>
                    </div>
                @empty
                    <p class="text-xs text-slate-400">Belum ada riwayat tanya-jawab AI.</p>
                @endforelse
            </div>
        </div>
    </div>

    <!-- TAB 4: USER METADATA EXPLORER -->
    <div x-show="activeTab === 'metadata' || {{ request()->hasAny(['q', 'cluster', 'province', 'page', 'mask_pii']) ? 'true' : 'false' }}" class="bg-white rounded-3xl border border-slate-200/80 p-6 space-y-4">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-black text-slate-900">Eksplorasi Metadata Lengkap Pengguna</h2>
                <p class="text-xs text-slate-500">Identifikasi profil partisipan, riwayat program, alumni, aktivitas Green Forum, dan skor ML.</p>
            </div>
            <form method="GET" action="{{ route('superadmin.analytics.index') }}" class="flex flex-wrap items-center gap-2">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama / email..." class="px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-emerald-500 focus:border-emerald-500">
                <select name="cluster" class="px-3 py-2 rounded-xl border border-slate-200 text-xs">
                    <option value="">Semua Klaster</option>
                    <option value="eco_champion" @selected(request('cluster') === 'eco_champion')>Eco-Champion</option>
                    <option value="active_learner" @selected(request('cluster') === 'active_learner')>Active Learner</option>
                    <option value="rising_contributor" @selected(request('cluster') === 'rising_contributor')>Rising Contributor</option>
                    <option value="passive_observer" @selected(request('cluster') === 'passive_observer')>Passive / At-Risk</option>
                </select>
                <select name="province" class="px-3 py-2 rounded-xl border border-slate-200 text-xs">
                    <option value="">Semua Provinsi</option>
                    @foreach($provinces as $prov)
                        <option value="{{ $prov }}" @selected(request('province') === $prov)>{{ $prov }}</option>
                    @endforeach
                </select>
                <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-600 px-2">
                    <input type="checkbox" name="mask_pii" value="1" @checked($maskPii) class="rounded text-emerald-600">
                    Samarkan PII
                </label>
                <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold cursor-pointer">Filter</button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-200 text-slate-400 uppercase text-[11px]">
                        <th class="py-3 pr-3">Pengguna</th>
                        <th class="py-3 px-3">Klaster &amp; Skor</th>
                        <th class="py-3 px-3">Topik &amp; Sentimen</th>
                        <th class="py-3 px-3">Program &amp; Alumni</th>
                        <th class="py-3 px-3">Green Forum</th>
                        <th class="py-3 pl-3">Wilayah &amp; Instansi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($profiles as $prof)
                        @php
                            $uName = $prof->user?->name ?? ('User #' . $prof->user_id);
                            $uEmail = $prof->user?->email ?? '';
                            if ($maskPii) {
                                $uName = \Illuminate\Support\Str::mask($uName, '*', 2, max(1, mb_strlen($uName) - 3));
                                $uEmail = $uEmail !== '' ? \Illuminate\Support\Str::mask($uEmail, '*', 2, max(1, strpos($uEmail, '@') ?: 4)) : '';
                            }
                            $meta = $prof->metadata_json ?? [];
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3 pr-3">
                                <div class="font-bold text-slate-900">{{ $uName }}</div>
                                <div class="text-[11px] text-slate-400">{{ $uEmail }}</div>
                                <div class="text-[10px] font-semibold text-slate-500 mt-0.5">Role: {{ $meta['account_status'] ?? 'Peserta' }}</div>
                            </td>
                            <td class="py-3 px-3">
                                <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-800 font-extrabold text-[10px] border border-emerald-200 uppercase">{{ str_replace('_', ' ', $prof->cluster_label) }}</span>
                                <div class="text-xs font-black text-slate-800 mt-1">Skor: {{ $prof->engagement_score }}</div>
                                @php $riskPct = round(($prof->dropout_risk_prob ?? 0) * 100); @endphp
                                <div class="text-[10px] font-bold mt-0.5 {{ $riskPct >= 65 ? 'text-rose-600' : 'text-slate-400' }}">Risiko Pasif: {{ $riskPct }}%</div>
                                @if(!empty($prof->explainable_factors))
                                    <div class="text-[10px] text-slate-400 mt-0.5 leading-tight">{{ implode(' • ', array_slice($prof->explainable_factors, 0, 2)) }}</div>
                                @endif
                            </td>
                            <td class="py-3 px-3">
                                <div class="font-semibold text-slate-700">{{ $prof->primary_topic ?? 'Belum terklasifikasi' }}</div>
                                <div class="text-[11px] text-slate-400">Sentimen: {{ $prof->sentiment_avg }}</div>
                            </td>
                            <td class="py-3 px-3">
                                <div class="font-semibold text-slate-800">{{ $prof->programs_count }} Daftar ({{ $prof->accepted_programs_count }} Diterima)</div>
                                <div class="text-[11px] text-emerald-700 font-semibold">Alumni: {{ $prof->alumni_count }} &bull; Event: {{ $prof->events_count }}</div>
                            </td>
                            <td class="py-3 px-3">
                                <div class="font-semibold text-slate-800">{{ $prof->forum_posts_count }} Post &bull; {{ $prof->forum_comments_count }} Komen</div>
                                <div class="text-[11px] text-slate-400">{{ $prof->forum_reactions_count }} Reaksi</div>
                            </td>
                            <td class="py-3 pl-3">
                                <div class="font-semibold text-slate-700">{{ $prof->province ?? '-' }}{{ $prof->city ? ', ' . $prof->city : '' }}</div>
                                <div class="text-[11px] text-slate-400">{{ $meta['institution'] ?? '-' }}</div>
                                <div class="text-[10px] font-semibold text-sky-700 mt-0.5">
                                    Klik/View: {{ $meta['page_views_count'] ?? 0 }}
                                    @if(!empty($meta['last_visited_page']))
                                        &bull; {{ \Illuminate\Support\Str::limit($meta['last_visited_page'], 24) }}
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-6 text-center text-slate-400">Tidak ada metadata pengguna yang cocok dengan filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pt-2">
            {{ $profiles->links() }}
        </div>
    </div>

    <!-- TAB: PURE PROGRAM, LOKASI PEMERATAAN, FORM PENDAFTARAN & TRAFIK -->
    <div x-show="activeTab === 'activity'" style="display:none;" class="space-y-6">
        @php
            $devs = $telemetry['device_breakdown'] ?? ['desktop' => 0, 'mobile' => 0, 'tablet' => 0];
            $totalDevs = max(1, ($devs['desktop'] ?? 0) + ($devs['mobile'] ?? 0) + ($devs['tablet'] ?? 0));
            $locEq = $telemetry['location_equity'] ?? [];
            $traf = $telemetry['traffic_patterns'] ?? [];
        @endphp

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200/80 p-4">
                <div class="text-[11px] font-bold text-slate-400 uppercase">Klik &amp; Kunjungan Portal</div>
                <div class="text-2xl font-black text-slate-900 mt-1">{{ number_format($telemetry['total_events'] ?? 0) }}</div>
                <div class="text-[11px] text-emerald-700 font-semibold mt-1">Buka Form Program: {{ number_format($telemetry['form_opens_total'] ?? 0) }}x</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/80 p-4">
                <div class="text-[11px] font-bold text-slate-400 uppercase">Pemerataan Wilayah</div>
                <div class="text-2xl font-black text-emerald-700 mt-1">{{ $locEq['total_provinces_reached'] ?? 0 }} Provinsi</div>
                <div class="text-[11px] text-slate-500 font-semibold mt-1">{{ $locEq['total_cities_reached'] ?? 0 }} Kota/Kabupaten terjangkau</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/80 p-4">
                <div class="text-[11px] font-bold text-slate-400 uppercase">Jam &amp; Hari Trafik Tertinggi</div>
                <div class="text-lg font-black text-slate-900 mt-1">{{ $traf['peak_hour'] ?? '00:00 - 01:00' }}</div>
                <div class="text-[11px] text-sky-700 font-semibold mt-1">Hari teramai: {{ $traf['peak_day'] ?? '-' }} ({{ $traf['peak_day_count'] ?? 0 }} akses)</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/80 p-4">
                <div class="text-[11px] font-bold text-slate-400 uppercase">Perangkat Peserta</div>
                <div class="text-2xl font-black text-sky-700 mt-1">{{ round((($devs['mobile'] ?? 0) / $totalDevs) * 100, 1) }}% Mobile</div>
                <div class="text-[11px] text-slate-500 font-semibold mt-1">{{ $devs['mobile'] ?? 0 }} mobile &bull; {{ $devs['desktop'] ?? 0 }} desktop</div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white rounded-3xl border border-slate-200/80 p-6">
                <h2 class="text-base font-black text-slate-900 mb-1">Peminatan Program: Klik vs Pendaftar</h2>
                <p class="text-xs text-slate-500 mb-4">Murni data Portal Program: perbandingan klik/view program dan realisasi pendaftaran.</p>
                <div class="h-64"><canvas id="programFunnelChart"></canvas></div>
            </div>
            <div class="bg-white rounded-3xl border border-slate-200/80 p-6">
                <h2 class="text-base font-black text-slate-900 mb-1">Jam Aktif Trafik Tertinggi (00:00 - 23:00)</h2>
                <p class="text-xs text-slate-500 mb-4">Acuan jam terbaik peserta mengakses portal, mengisi form pendaftaran, dan mengecek kelulusan.</p>
                <div class="h-64"><canvas id="hourlyHeatmapChart"></canvas></div>
            </div>
        </div>

        <!-- Analisis Lokasi & Pemerataan Peserta Program & Alumni -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 bg-white rounded-3xl border border-slate-200/80 p-6 space-y-4">
                <div>
                    <h2 class="text-base font-black text-slate-900">Analisis Lokasi Peserta &amp; Pemerataan Wilayah (Program &amp; Alumni)</h2>
                    <p class="text-xs text-slate-500">Pemetaan sebaran provinsi pendaftar program, peserta lolos, dan alumni terverifikasi sebagai acuan pemerataan rekrutmen.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 text-slate-400 uppercase text-[11px]">
                                <th class="py-2.5 pr-3">Provinsi</th>
                                <th class="py-2.5 px-3">Pendaftar</th>
                                <th class="py-2.5 px-3">Lolos</th>
                                <th class="py-2.5 px-3">Alumni</th>
                                <th class="py-2.5 px-3">Porsi (%)</th>
                                <th class="py-2.5 pl-3">Status Pemerataan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($locEq['provinces'] ?? [] as $pv)
                                @php
                                    $eqClass = match($pv['equity_status'] ?? '') {
                                        'Terkonsentrasi' => 'bg-amber-50 text-amber-800 border-amber-200',
                                        'Sedang' => 'bg-sky-50 text-sky-800 border-sky-200',
                                        default => 'bg-rose-50 text-rose-700 border-rose-200',
                                    };
                                @endphp
                                <tr>
                                    <td class="py-2.5 pr-3 font-bold text-slate-800">{{ $pv['province'] }}</td>
                                    <td class="py-2.5 px-3 font-black text-slate-900">{{ $pv['total_registrations'] }}</td>
                                    <td class="py-2.5 px-3 font-semibold text-emerald-700">{{ $pv['passed_count'] }}</td>
                                    <td class="py-2.5 px-3 font-semibold text-sky-700">{{ $pv['alumni_count'] }}</td>
                                    <td class="py-2.5 px-3 font-bold text-slate-600">{{ $pv['share_pct'] }}%</td>
                                    <td class="py-2.5 pl-3">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold border {{ $eqClass }}">{{ $pv['equity_status'] }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="py-4 text-center text-slate-400">Belum ada data lokasi provinsi pendaftar program.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="bg-white rounded-3xl border border-slate-200/80 p-6 space-y-3">
                <h2 class="text-base font-black text-slate-900">Top Kota / Kabupaten Pendaftar</h2>
                <p class="text-xs text-slate-500">Sebaran kota asal pendaftar program.</p>
                <div class="divide-y divide-slate-100 text-xs">
                    @forelse($locEq['top_cities'] ?? [] as $ct)
                        <div class="py-2.5 flex items-center justify-between gap-2">
                            <div>
                                <div class="font-bold text-slate-800">{{ $ct['city'] }}</div>
                                <div class="text-[11px] text-slate-400">{{ $ct['province'] }}</div>
                            </div>
                            <div class="text-right shrink-0">
                                <div class="font-black text-slate-900">{{ $ct['total_registrations'] }} daftar</div>
                                <div class="text-[10px] text-emerald-700 font-semibold">{{ $ct['passed_count'] }} lolos</div>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400 py-3">Belum ada data kota pendaftar.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="bg-white rounded-3xl border border-slate-200/80 p-6 space-y-4">
            <h2 class="text-base font-black text-slate-900">Analisis Pendaftaran, Form &amp; Konversi per Program</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 text-slate-400 uppercase text-[11px]">
                            <th class="py-2.5 pr-4">Nama Program</th>
                            <th class="py-2.5 px-3">Klik / View</th>
                            <th class="py-2.5 px-3">Buka Form</th>
                            <th class="py-2.5 px-3">Total Pendaftar</th>
                            <th class="py-2.5 px-3">Lolos</th>
                            <th class="py-2.5 px-3">Pending</th>
                            <th class="py-2.5 px-3">Gagal</th>
                            <th class="py-2.5 pl-3">Konversi Klik &rarr; Daftar</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($telemetry['program_performance'] ?? [] as $pp)
                            <tr>
                                <td class="py-2.5 pr-4 font-bold text-slate-800">{{ $pp['program_name'] }}</td>
                                <td class="py-2.5 px-3 font-semibold text-sky-700">{{ $pp['views_clicks'] }}</td>
                                <td class="py-2.5 px-3 font-semibold text-indigo-700">{{ $pp['form_opens'] ?? 0 }}</td>
                                <td class="py-2.5 px-3 font-black text-slate-900">{{ $pp['registrations_count'] }}</td>
                                <td class="py-2.5 px-3 font-semibold text-emerald-700">{{ $pp['passed_count'] }}</td>
                                <td class="py-2.5 px-3 font-semibold text-amber-700">{{ $pp['pending_count'] }}</td>
                                <td class="py-2.5 px-3 font-semibold text-rose-600">{{ $pp['failed_count'] }}</td>
                                <td class="py-2.5 pl-3 font-bold text-slate-700">{{ $pp['click_to_reg_rate_pct'] }}%</td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="py-4 text-center text-slate-400">Belum ada data program.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white rounded-3xl border border-slate-200/80 p-6 space-y-3">
                <h2 class="text-base font-black text-slate-900">Halaman Paling Banyak Dikunjungi</h2>
                <div class="divide-y divide-slate-100 text-xs">
                    @forelse($telemetry['top_pages'] ?? [] as $pg)
                        <div class="py-2.5 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <div class="font-bold text-slate-800 truncate">{{ $pg['path'] }}</div>
                                <div class="text-[11px] text-slate-400">{{ $pg['feature_key'] }}</div>
                            </div>
                            <div class="text-right shrink-0">
                                <span class="font-black text-slate-900">{{ $pg['views'] }}</span>
                                <span class="text-[11px] text-slate-400">views ({{ $pg['unique_users'] }} user)</span>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400 py-3">Belum ada log kunjungan halaman.</p>
                    @endforelse
                </div>
            </div>

            <div class="bg-white rounded-3xl border border-slate-200/80 p-6 space-y-3">
                <h2 class="text-base font-black text-slate-900">Fitur Paling Banyak Digunakan</h2>
                <div class="divide-y divide-slate-100 text-xs">
                    @forelse($telemetry['top_features'] ?? [] as $ft)
                        <div class="py-2.5 flex items-center justify-between gap-2">
                            <div class="font-bold text-slate-800">{{ $ft['feature_key'] }}</div>
                            <div class="text-right shrink-0">
                                <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-extrabold text-[11px]">{{ $ft['clicks'] }} klik</span>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400 py-3">Belum ada log penggunaan fitur.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const monthly = @json($trends['monthly_series'] ?? []);
    const sentimentDist = @json($sentiment['distribution'] ?? []);
    const topics = @json($trends['topics'] ?? []);
    const clusters = @json($clusters['clusters'] ?? []);
    const progPerf = @json(array_slice($telemetry['program_performance'] ?? [], 0, 8));
    const hourly = @json($telemetry['hourly_heatmap'] ?? []);

    if (document.getElementById('monthlyTrendChart')) {
        new Chart(document.getElementById('monthlyTrendChart'), {
            type: 'line',
            data: {
                labels: monthly.map(m => m.month),
                datasets: [
                    { label: 'Pendaftar Program', data: monthly.map(m => m.registrations), borderColor: '#059669', backgroundColor: 'rgba(5,150,105,0.12)', tension: 0.35, fill: true },
                    { label: 'Post Green Forum', data: monthly.map(m => m.forum_posts), borderColor: '#0284c7', backgroundColor: 'rgba(2,132,199,0.08)', tension: 0.35, fill: true },
                    { label: 'Pendaftar Event', data: monthly.map(m => m.event_registrations), borderColor: '#d97706', backgroundColor: 'rgba(217,119,6,0.08)', tension: 0.35, fill: false }
                ]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
        });
    }

    if (document.getElementById('sentimentChart')) {
        new Chart(document.getElementById('sentimentChart'), {
            type: 'doughnut',
            data: {
                labels: ['Positif', 'Netral', 'Negatif'],
                datasets: [{
                    data: [sentimentDist.positive || 0, sentimentDist.neutral || 0, sentimentDist.negative || 0],
                    backgroundColor: ['#10b981', '#94a3b8', '#f43f5e']
                }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
        });
    }

    if (document.getElementById('topicChart')) {
        new Chart(document.getElementById('topicChart'), {
            type: 'bar',
            data: {
                labels: topics.map(t => t.topic),
                datasets: [{ label: 'Jumlah Kontribusi', data: topics.map(t => t.count), backgroundColor: '#059669', borderRadius: 8 }]
            },
            options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
        });
    }

    if (document.getElementById('clusterChart')) {
        new Chart(document.getElementById('clusterChart'), {
            type: 'doughnut',
            data: {
                labels: clusters.map(c => c.label),
                datasets: [{
                    data: clusters.map(c => c.count),
                    backgroundColor: ['#059669', '#0284c7', '#f59e0b', '#cbd5e1']
                }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
        });
    }

    if (document.getElementById('programFunnelChart')) {
        new Chart(document.getElementById('programFunnelChart'), {
            type: 'bar',
            data: {
                labels: progPerf.map(p => p.program_name.length > 22 ? p.program_name.slice(0, 22) + '...' : p.program_name),
                datasets: [
                    { label: 'Klik / View', data: progPerf.map(p => p.views_clicks), backgroundColor: '#0284c7', borderRadius: 6 },
                    { label: 'Pendaftar', data: progPerf.map(p => p.registrations_count), backgroundColor: '#059669', borderRadius: 6 }
                ]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
        });
    }

    if (document.getElementById('hourlyHeatmapChart')) {
        new Chart(document.getElementById('hourlyHeatmapChart'), {
            type: 'bar',
            data: {
                labels: Array.from({ length: 24 }, (_, i) => String(i).padStart(2, '0') + ':00'),
                datasets: [{ label: 'Aktivitas User', data: hourly, backgroundColor: '#10b981', borderRadius: 4 }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
        });
    }
});
</script>
@endsection
