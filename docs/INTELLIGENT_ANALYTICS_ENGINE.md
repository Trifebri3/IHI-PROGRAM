# Engine Analisis & Pemrosesan Data Cerdas (AI/ML) Portal Institut Hijau Indonesia

## 1. Arsitektur Data Pipeline (ETL / ELT)

Engine ini menggabungkan data internal **Portal Program (`program.instituthijauindonesia.or.id`)** dan **Green Forum (`forum.instituthijauindonesia.or.id`)** ke dalam pipeline otomatis:

1. **Extract (`IntelligentAnalyticsService::extractAllSources`)**
   - **Portal DB**: `users`, `account_verifications`, `programs`, `registrations`, `events`, `event_registrations`, `user_alumni`, `audit_logs`.
   - **Green Forum**: Mengambil diskusi terbaru melalui Live REST API (`FORUM_URL/api/v1/forum/discussions`), dengan *automatic fallback* ke tabel lokal (`discussions`, `discussion_comments`, `discussion_reactions`) bila API tidak terjangkau.
   - **Korpus Teks NLP**: Menggabungkan judul/konten diskusi forum, komentar forum, dan esai motivasi pendaftar program.

2. **Transform (Modul AI/ML & NLP)**
   - **NLP Sentiment Analysis (`analyzeSentiment`)**: Analisis leksikon dwibahasa (Indonesia & Inggris) berbobot dengan pembalikan polaritas negasi (*negation handling* untuk kata seperti `tidak`, `bukan`, `belum`, `kurang`). Menghasilkan label (`positive`, `neutral`, `negative`), skor (`-1.0` s.d. `+1.0`), dan tingkat keyakinan (*confidence*).
   - **Klasifikasi Tren Lingkungan (`classifyTopic` & `computeTrendClassification`)**: Memetakan teks ke 8 taksonomi utama isu hijau (*Climate & Sustainability*, *Waste & Circular Economy*, *Environmental Technology*, *Renewable Energy*, *Agriculture & Food Security*, *Education & Youth Movement*, *Policy & Governance*, *Social & Community Action*), mengekstrak tagar trending, kata kunci dominan, serta deret waktu bulanan (6 bulan terakhir).
   - **Klasterisasi Partisipasi Publik (`computeUserClustering`)**: Menghitung *composite engagement score* per pengguna dari riwayat program, status diterima/alumni, kehadiran event, dan aktivitas forum, lalu mengelompokkan ke 4 klaster:
     - `eco_champion`: Engagement tinggi (`>= 55`) atau aktif di program sekaligus forum.
     - `active_learner`: Peserta diterima, alumni terverifikasi, atau peserta event.
     - `rising_contributor`: Pendaftar program atau kontributor baru di forum.
     - `passive_observer`: Akun terdaftar tanpa aktivitas program maupun forum (*at-risk*).
   - **Decision Support Insights (`generateDecisionInsights`)**: Menghasilkan rekomendasi strategis otomatis bagi Super Admin (keselarasan topik forum vs program, aktivasi pengguna pasif, pemantauan sentimen negatif, dan analisis kesenjangan provinsi).

3. **Load (Materialized Snapshots & Indexed User Metadata)**
   - Hasil agregasi disimpan di tabel `analytics_etl_snapshots`.
   - Profil metadata lengkap per pengguna di-upsert secara batch ke `user_analytics_profiles` (terindeks pada `cluster_label`, `engagement_score`, `primary_topic`, `province`) agar query dashboard dan RESTful API berjalan sangat cepat.

## 2. Endpoint RESTful API

Seluruh endpoint berada di bawah prefix `/api/v1/analytics` dengan middleware `auth:sanctum` dan otorisasi khusus **Super Admin**:

| Method | Endpoint | Deskripsi |
|---|---|---|
| `GET` | `/api/v1/analytics/overview` | Ringkasan KPI, sumber ETL, dan rekomendasi keputusan |
| `GET` | `/api/v1/analytics/sentiment` | Distribusi sentimen NLP per keseluruhan & per topik |
| `GET` | `/api/v1/analytics/trends` | Klasifikasi topik, tagar trending, kata kunci, dan tren bulanan |
| `GET` | `/api/v1/analytics/clusters` | Populasi klaster partisipasi & analisis konversi provinsi |
| `GET` | `/api/v1/analytics/users-metadata` | Paginasi metadata lengkap user (mendukung `?mask_pii=1`, `?cluster=`, `?province=`) |
| `POST` | `/api/v1/analytics/run-etl` | Memicu eksekusi pipeline ETL secara on-demand |

## 3. Keamanan & Privasi Data

- **Akses Terbatas**: Hanya akun dengan role `Super Admin` / `superadmin` atau email resmi `@instituthijauindonesia.or.id` yang dapat mengakses dashboard maupun RESTful API.
- **PII Masking**: Parameter `mask_pii=1` pada API `/users-metadata`, UI Explorer, dan Export CSV menyamarkan nama lengkap serta alamat email pengguna secara otomatis.

## 4. Pemeliharaan & Penjadwalan (Cron)

Jalankan perintah berikut secara manual atau jadwalkan via cron setiap jam/hari:

```bash
php artisan analytics:run-etl
```
