# Routes Specification — JDIH Kabupaten Banjarnegara

Dokumen pemetaan seluruh rute aktif, controller, status autentikasi, dan rantai middleware di JDIH Banjarnegara.

## 1. Frontend Routes (Public Portal)

| Route Path | File / Handler | Page Title | Auth | Status |
|---|---|---|---|---|
| `/` | `Closure -> Inertia::render('Home')` | Beranda Portal JDIH | Public | Active |
| `/katalog` | `Closure -> Inertia::render('Hukum/Index')` | Katalog Produk Hukum | Public | Active |
| `/{category:slug}` | `Closure -> Inertia::render('Hukum/DaftarDokumen')` | Daftar Dokumen per Kategori (termasuk `/propemperbup`, `/propemperda`) | Public | Active |
| `/dokumen/{id}` | `Closure -> Inertia::render('Hukum/Detail')` | Detail & Metadata Peraturan | Public | Active |
| `/berita` | `Closure -> Inertia::render('Informasi/Berita')` | Berita & Artikel Hukum | Public | Active |
| `/berita/{slug}` | `Closure -> Inertia::render('Informasi/DetailBerita')` | Baca Berita | Public | Active |
| `/visi-misi` s/d `/sop` | `Closure -> Inertia::render('Profil/*')` | Profil & Kelembagaan JDIH | Public | Active |
| `/statistik` | `StatistikController@index` | Statistik & Grafik Produk Hukum, Status Keberlakuan PUU, Trafik Pengunjung | Public | Active |
| `/produk-hukum-desa` | `ProdukHukumDesaController@index` | Integrasi Produk Hukum Desa (OpenSID) | Public | Active |
| `/api/produk-hukum-desa` | `ProdukHukumDesaController@proxy` | Reverse-Proxy OpenSID API (`throttle:30,1`, SSRF Guard) | Public | Active |
| `/qrcode` | `Closure -> SVG Stream` | QR Code Generator Aman (SSRF Guard)| Public | Active |
| `/dokumen/{id}/unduh` | `Storage::disk('public')->download($path)` | Unduh Langsung PDF Dokumen / Abstrak | Public | Active |

## 2. Mobile & PWA Routes (`/mobile/*`)

| Route Path | File / Handler | Page Title | Auth | Status |
|---|---|---|---|---|
| `/mobile` | `Closure -> Inertia::render('Mobile/Home')` | Beranda Mobile JDIH (8-Sektor Selang-Seling) | Public | Active |
| `/mobile/pencarian` | `Closure -> Inertia::render('Mobile/Pencarian')` | Pencarian Dokumen & Filter Kategori | Public | Active |
| `/mobile/dokumen/{id}` | `Closure -> Inertia::render('Mobile/DetailDokumen')` | Detail Dokumen + Fitur Pintar AI | Public | Active |
| `/mobile/berita` | `Closure -> Inertia::render('Mobile/Berita')` | Warta Hukum Mobile | Public | Active |
| `/mobile/berita/{slug}` | `Closure -> Inertia::render('Mobile/DetailBerita')` | Baca Berita Mobile | Public | Active |
| `/mobile/produk-hukum-desa` | `ProdukHukumDesaController@index` -> `Mobile/ProdukHukumDesa` | Produk Hukum Desa OpenSID (Unified Action) | Public | Active |
| `/mobile/statistik` | `StatistikController@mobile` -> `Mobile/Statistik` | Visualisasi Data, Tren Regulasi, Status Keberlakuan PUU & Trafik Pengunjung | Public | Active |
| `/mobile/info` | `Closure -> Inertia::render('Mobile/InfoJdih')` | Informasi & Profil Interaktif (Accordion) | Public | Active |

## 3. Admin Backoffice Routes (Filament v5)

| Route Path | Handler | Auth Guard | Purpose |
|---|---|---|---|
| `/admin/login` | `App\Filament\Pages\Auth\Login` | Public (Web Guest) | Login Panel Admin (Inline SVG CAPTCHA & Tiered Rate Limiter: 5x/min email, 25x/min IP) |
| `/admin` | `Filament\Pages\Dashboard` | `auth:web` + `canAccessPanel` | Dashboard Utama Admin |
| `/admin/legal-documents` | `LegalDocumentResource` | `auth:web` | Manajemen Perda, Perbup, SK |
| `/admin/legal-decisions` | `LegalDecisionResource` | `auth:web` | Manajemen Putusan Pengadilan (14 Metadata Permenkumham 8/2019) |
| `/admin/categories` | `CategoryResource` | `auth:web` | Manajemen Kategori Hukum |
| `/admin/news` | `NewsResource` | `auth:web` | Manajemen Berita & Media |
| `/admin/banners` | `BannerResource` | `auth:web` | Manajemen Slider Hero Beranda |
| `/admin/surveys` | `SurveyResource` | `auth:web` | Rekap Survei IKM |
| `/admin/aspirations` | `AspirationResource` | `auth:web` | Manajemen Aspirasi Warga |
| `/admin/comments` | `CommentResource` | `auth:web` | Moderasi & Manajemen Komentar Katalog |
| `/admin/jdih-sync` | `JdihSyncResource` | `auth:web` | Riwayat Penarikan Pusat (`/integrasi/`) & Pengaturan Sinkronisasi JDIH |
| `/admin/activity-logs` | `ActivityLogResource` | `auth:web` | Pemantauan Audit Trail |

## 4. API & Async Routes

| Method | Route Path | Handler | Auth | Purpose |
|---|---|---|---|---|
| `POST` | `/comments` | `CommentController@store` | Public (throttle:5,1) | Submit Komentar / Tanggapan Katalog Dokumen (Anti-Bot & Anti-XSS) |
| `POST` | `/api/chat-ai` | `AiAssistantController@chat` | Public (Rate-limit) | Tanya Jawab AI Hukum |
| `POST` | `/public-consultation` | `Closure -> Store Consultation` | Public | Submit Formulir Aspirasi & Konsultasi |
| `POST` | `/api/ikm` | `Closure -> Store IKM` | Public | Submit Penilaian Survei IKM |
| `GET` | `/integrasi` (`/integrasi/`) | `JdihIntegrasiController@index` | Public (throttle:60,1) | Feed JSON Resmi Pull-Based untuk `connect.jdihn.go.id` & JDIH Jateng |
| `GET` | `/main/integrasi` (`/main/integrasi/`) | `JdihIntegrasiController@index` | Public (throttle:60,1) | Alias Feed JSON Integrasi JDIHN / SPLP Monitor |
| `GET` | `/api/jdihn/sync` | `Closure -> JDIHN Export` | API Key | Sinkronisasi JDIHN Nasional |

## 5. Middleware Chain

| Middleware | Applied To | Purpose |
|---|---|---|
| `TrustProxies (*)` | Global (Bootstrap) | Membaca header proxy (`CF-Connecting-IP`, `X-Real-IP`, `X-Forwarded-For`) agar `request()->ip()` mencerminkan IP asli |
| `App\Http\Middleware\SecurityHeaders` | Global (All Web Routes) | HSTS, X-Frame-Options, X-Content-Type-Options, Referrer-Policy, Dynamic CSP (Vite dev HMR vs Production Strict) |
| `App\Http\Middleware\RecordVisitor` | Global Web Routes | Pencatatan pengunjung harian & agregasi hits non-blocking dengan proteksi cache throttling |
| `Illuminate\Routing\Middleware\SubstituteBindings` | Global Web | Route model binding injection |
| `App\Http\Middleware\HandleInertiaRequests` | Web Public | Shared state Inertia (auth user, flash messages) |
| `Filament\Http\Middleware\Authenticate` | `/admin/*` | Verifikasi sesi Filament login & proteksi akses |
