# Arsitektur Sistem — JDIH Kabupaten Banjarnegara

Dokumen ini menjelaskan arsitektur makro, aliran data, dan interaksi antarkomponen pada sistem JDIH Kabupaten Banjarnegara.

```mermaid
graph TD
    Client[Publik / Browser] -->|HTTPS / Port 443| Cloudflare[Cloudflare CDN & SSL]
    Cloudflare -->|SSL Passthrough + CF-Connecting-IP| Nginx[Nginx Reverse Proxy & Hardening]
    
    subgraph "Web Server Layer"
        Nginx -->|Dotfile Filter 404| SecurityGate[Security Gate: Blokir .env & dotfiles]
        Nginx -->|Port 8080 FastCGI| PHP[PHP-FPM 8.2+]
    end

    subgraph "Application Core (Laravel 12)"
        PHP --> Inertia[Inertia.js Middleware & React 18 SPA]
        PHP --> Filament[Filament v3/v5 Admin Panel]
        PHP --> AppService[AppServiceProvider: Audit Trail & Real IP Resolver]
        PHP --> AuthSecurity[Login Page: Inline SVG CAPTCHA & Tiered Rate Limiter]
        PHP --> AiController[AiAssistantController: Sanitizer & Router]
    end

    subgraph "AI & Legal Knowledge Engine"
        AiController -->|Primary Tier: Multi-Key Pool| GeminiService[Google Gemini API: gemini-2.5-flash]
        AiController -->|Offline Fallback Tier: 100% In-Process| OfflineRAG[Native PHP OfflineLegalRagService]
        AiController -->|Local Subprocess Helper: python/python3| PythonRAG[rag_search.py script]
    end

    subgraph "Data & Storage Layer"
        AppService --> MySQL[(MySQL 8 / MariaDB: jdihdb1)]
        Filament --> MySQL
        Filament --> Storage[storage/app/public -> public/storage]
        OfflineRAG --> MySQL
    end
```

## 1. Lapisan Presentasi (Presentation Layer)
- **Frontend Publik Desktop**: React 18 dibungkus oleh Inertia.js untuk pengalaman Single Page Application (SPA) yang dinamis tanpa perlu membangun REST API terpisah untuk setiap view.
- **Frontend Mobile & PWA (`/mobile/*`)**: 
  - **Sticky Bottom Navigation (5 Tabs)**: `Home`, `Peraturan` (trigger Action Sheet), `Cari` (elevated teal button), `Berita`, dan `Menu` (trigger Action Sheet).
  - **Action Sheet Drawers (`framer-motion`)**:
    - *Drawer Peraturan*: Akses cepat ke Perda, Perbup, SK Bupati, Produk Hukum Desa (OpenSID), Putusan, dan Monografi Hukum.
    - *Drawer Menu*: Akses ke Statistik Dokumen (`/mobile/statistik`), Konsultasi & Aspirasi (`/mobile#aspirasi`), Modal Survei Kepuasan (IKM), Profil JDIH, Portal Nasional JDIHN, dan Linktree.
  - **8-Sektor Selang-Seling Beranda (`Mobile/Home.tsx`)**: Menghilangkan visual monoton dengan ritme palet dinamis: Sektor 1 Hero Navy/Teal, Sektor 2 Soft Canvas Kategori, Sektor 3 Mint Infografis, Sektor 4 Pure White Produk Hukum, Sektor 5 Midnight Slate Statistik, Sektor 6 Slate Warta JDIH, Sektor 7 Cyan Video Edukasi, dan Sektor 8 Tautan Lembaga.
  - **Halaman Khusus Mobile Terintegrasi**:
    - `Mobile/ProdukHukumDesa.tsx`: Antarmuka mobile integrasi 63 OpenSID dengan filter kecamatan, desa, kategori, pencarian, dan tombol aksi terpadu *"Lihat / Unduh"*.
    - `Mobile/InfoJdih.tsx`: Pusat profil lembaga mobile dengan accordion expandable interaktif (Visi Misi, Dasar Hukum, Tupoksi, SOP).
    - `Mobile/Statistik.tsx`: Visualisasi tren data dan volume dokumen regulasi via Recharts (kontainer `h-[340px]`, offset `bottom: 65px`, toggle filter Top 8/Semua, `minPointSize=4`), card status keberlakuan PUU (`Berlaku`, `Tidak Berlaku`, `Dicabut`), serta card statistik pengunjung.
    - `Statistik.tsx` (Desktop): Visualisasi komprehensif produk hukum, card status keberlakuan PUU (`Berlaku`, `Tidak Berlaku`, `Dicabut` tertaut ke filter `/katalog?status=...`), ditambah card metrik pengunjung portal (Hari Ini, Bulan Ini, Total Kunjungan, Dokumen Dibaca, dan Live Online status).
  - **Progressive Web App (PWA)**: Dilengkapi Service Worker (`public/sw.js`) dan manifest standalone (`public/manifest.json`).
- **Styling**: Tailwind CSS dengan variasi tema modern sivik Teal `#0d9488`, typography Figtree, dan responsivitas laptop (1366×768 / scaling 125%) hingga ponsel (Android 3M: 360px, 393px, 412px).
- **Admin Panel**: Filament v3 yang terintegrasi secara modular dengan Form Builder, Table Builder, Notification, dan Actions.
- **Aset Frontend**: Terkompilasi mandiri via Vite (`public/build`) di lingkungan pengembang lokal sehingga server produksi dapat beroperasi tanpa Node.js.

## 2. Lapisan Logika & Bisnis (Business Logic Layer)
- **Framework**: Laravel 12 (`v12.72.0`) + Filament (`v5.11.2`) + Livewire (`v4.4.8`) dengan struktur MVC yang bersih.
- **Admin Authentication & Tiered Rate Limiter (`app/Filament/Pages/Auth/Login.php`)**:
  - *Inline SVG CAPTCHA*: Tantangan matematika acak bergaya tema JDIH Teal (`#0d9488`) untuk memblokir bot DOM scraping dan serangan otomatis, dilengkapi tombol refresh instan.
  - *Tiered Rate Limiter (Bertahap)*:
    - **Tahap 1 (Akun/Email)**: Maksimal 5x gagal per 60 detik per email. Jika satu staf admin salah password, admin lain di jaringan LAN kantor Pemda yang sama tidak ikut terkunci.
    - **Tahap 2 (IP Bersama)**: Maksimal 25x gagal per 60 detik per IP publik untuk menangkal brute-force masif atau *credential stuffing*.
  - *Crypto Verification*: Validasi jawaban menggunakan `hash_equals` dan anti-replay cache guard (`used_captcha`).
- **Dynamic HTTPS & CSP Security Gate**:
  - `AppServiceProvider.php` secara dinamis memaksakan HTTPS pada host produksi publik, dan mengecualikan `localhost`, `127.0.0.1`, dan `*.test` agar dev server lokal bebas dari error handshake SSL (`ERR_CONNECTION_CLOSED`).
  - `SecurityHeaders.php` mengimplementasikan CSP dinamis: mengizinkan script dan WebSocket HMR dari Vite dev server (`http://127.0.0.1:5173`) pada lingkungan pengembang lokal, sementara pada environment produksi tetap menerapkan CSP ketat (strict CSP) dan HSTS enforcement.
- **Real IP Support & Proxy Resolution**:
  - Mengaktifkan `$middleware->trustProxies(at: '*')` di `bootstrap/app.php`.
  - Fungsi `AppServiceProvider::getClientIp()` memprioritaskan `CF-Connecting-IP` (Cloudflare CDN/Tunnel), `X-Real-IP`, dan `X-Forwarded-For` dengan filter sanitasi `FILTER_VALIDATE_IP`.
- **Traffic Analytics & Visitor Tracker (`RecordVisitor.php`)**: Middleware pencatatan trafik non-blocking ke tabel `visitors` yang merekam IP asli dan tanggal kunjungan harian dengan throttling cache 60 detik per IP, tracking live online user (sliding window 5 menit), serta agregasi pembacaan dokumen.
- **Audit Logging Terstruktur (`LogsActivity.php` & `ActivityLog.php`)**:
  - Event-driven listener `Login`, `Logout`, dan `Failed` di `AppServiceProvider`.
  - Pemisahan pelabelan: Kunjungan baca/unduh publik otomatis dilabeli `Pengunjung (Tamu)` dengan rincian metrik (`view_count: A → B`), sementara perubahan administratif dicatat lengkap dengan akun admin penanggung jawab (`user_name`, `user_email`, dan diff atribut). Kolom sensitif (`password`, `remember_token`) mutlak diabaikan dari pencatatan log, dan `model_label` otomatis dibatasi maksimal 248 karakter (`Str::limit(..., 245, '...')`) untuk mencegah overflow `VARCHAR(255)` pada judul regulasi panjang.
- **Sistem Putusan Pengadilan Permenkumham 8/2019 (`LegalDecision.php`, `LegalDecisionForm.php`, `DetailPutusan.tsx`)**:
  - Menyimpan dan menyajikan 14 metadata standar Putusan (*Tipe Dokumen, Judul, T.E.U, Nomor, Jenis Peradilan, Singkatan Jenis Peradilan, Tempat Peradilan, Tanggal Dibacakan, Sumber, Subjek, Status Putusan, Bahasa, Bidang Hukum, Lokasi*) dalam format daftar baris terstruktur *Label : Nilai* di `/putusan/{id}`, terintegrasi dengan form kurasi Filament dan ikut dipublikasikan ke feed JDIHN `/integrasi/` dengan offset `idData` (`900000 + id`).
- **Sistem Komentar Katalog & Moderasi Terpadu (`CommentController.php` & `CommentResource.php`)**:
  - *Data Model & Kolom*: Tabel `comments` menyimpan relasi `legal_document_id`, `name`, `email`, `phone`, `comment`, dan `is_approved`.
  - *Proteksi Privasi PII*: Kolom kontak (`email` dan `phone`) dilindungi oleh `$hidden = ['email', 'phone']` pada model `Comment` dan query rute publik secara eksplisit hanya memproyeksikan data non-sensitif agar tidak terekspos ke inspeksi DOM/API.
  - *Validasi Tipe Karakter*: Kolom nama diwajibkan hanya huruf/tanda baca nama (`regex:/^[\pL\s\.\'\,\-]+$/u`), dan kolom nomor telepon/WhatsApp diwajibkan hanya angka digit murni (`regex:/^[0-9]+$/`).
  - *Anti-Exploit & Anti-Spam*: Sanitasi input berlapis via `strip_tags()` dan filter null-byte, perangkap honeypot tersembunyi (`b_hp_field`), route rate limiting `throttle:5,1`, serta anti-duplicate guard (jendela 5 menit).
  - *Moderasi Penuh*: Default status `is_approved = false` dikunci mutlak di backend. Seluruh tanggapan publik wajib disetujui admin di panel Filament sebelum ditampilkan pada katalog dokumen.
- **Feed Integrasi Pull-Based JDIHN Nasional (`JdihIntegrasiController.php` & `JdihSyncResource.php`)**:
  - Menyediakan endpoint publik resmi `GET /integrasi/` (serta alias `/integrasi` dan `/main/integrasi/`) berstandar JSON ILDIS/BPHN untuk konsol sinkronisasi `connect.jdihn.go.id` dan JDIH Provinsi Jawa Tengah (`throttle:60,1`, header CORS `*`).
  - Dilengkapi cache versi 10 menit dengan invalidasi otomatis via `LegalDocument::booted()` & `Category::booted()` serta fallback tanggal `YYYY-MM-DD` agar validasi skema JDIHN tetap lolos meski tanggal penetapan/pengundangan di DB bernilai `null`.
  - Setiap permintaan `GET` penarikan feed dicatat otomatis ke `jdih_sync_logs` (`sync_type: integrasi`, `direction: inbound`, deduplikasi per klien/IP) untuk dipantau di `/admin/jdih-sync` (lengkap dengan filter sumber, infolist detail, auto-poll 30s, serta aksi cepat cek feed & `connect.jdihn.go.id`).
  - Rute integrasi dikecualikan dari `RecordVisitor` agar polling sinkronisasi tidak mengotori statistik pengunjung portal.
- **RAG & AI Assistant**: Layanan asisten hukum multi-tier terintegrasi pada antarmuka Desktop (modal popup) dan Mobile (bottom-sheet drawer 85vh):
  1. *Primary*: Google Gemini API dengan rotasi multi-key pool (`GEMINI_API_KEYS`) dan fallback pool model.
  2. *Secondary / Offline*: `OfflineLegalRagService` 100% Native PHP in-process via Eloquent & text matching (bebas dari subprocess Python atau kegagalan koneksi luar).
  3. *Error Masking Sanitizer*: Menjamin pesan kegagalan CLI/server internal tidak bocor ke antarmuka publik.

## 3. Lapisan Database & Storage (Data Layer)
- **Database Engine**: MySQL 8 / MariaDB dengan engine InnoDB penuh dan collation `utf8mb4_unicode_ci`.
- **Media & PDF Storage**: Menggunakan disk `public` di bawah `storage/app/public/` yang terhubung via symlink ke `public/storage`.
- **Resilient File Accessor**: Model `LegalDocument` menghasilkan path relatif `/storage/...` ter-encode per segmen (`rawurlencode`), mencegah ketergantungan pada hostname absolut dan menjamin preview PDF render sempurna di dev server maupun domain produksi. Tag viewer membungkus `<iframe>` di dalam `<object>` untuk kompatibilitas peramban maksimal.

## 4. Lapisan Integrasi Desa & Inter-Server (OpenSID Integration Layer)
- **Inter-Server Loopback Resolution (`/etc/hosts`)**: Memetakan domain desa lokal (`*.desa.id`) langsung ke IP publik server Nargaroth `103.255.133.227`. Memungkinkan komunikasi loopback in-process berkecepatan tinggi, bebas pemblokiran Cloudflare Bot Fight Mode / Under Attack Mode, dan tetap lolos verifikasi SSRF (`isPrivateOrInternalIp`).
- **Global Nginx FastCGI Rewrite (`/etc/nginx/global_settings`)**: Rewrite otomatis rute `/internal_api/(.*)` ke `/index.php/internal_api/$1` yang diwarisi oleh seluruh 98 vhost OpenSID di Nargaroth.
- **SSRF & Privacy Gateway (`ProdukHukumDesaController`)**: Reverse-proxy aman dengan rate limit 30 req/min, validasi whitelist domain database `villages`, blokir IP privat/internal, penyaringan dokumen bertipe SK Kades untuk proteksi privasi, dan pengurutan prioritas Perkades/Perdes.
- **Automated OS Maintenance (`/etc/cron.daily/cleanup-opensid-sessions`)**: Skrip pemeliharaan berkala harian yang membersihkan file sesi kadaluarsa (`ci_session*`) di folder private PHP-FPM, mencegah kepenuhan Inode `tmpfs /tmp` (1M+ limit).
