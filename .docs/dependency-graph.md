# Dependency Graph — JDIH Kabupaten Banjarnegara

Dokumen analisis dependensi berkas penting pada codebase JDIH Kabupaten Banjarnegara.

## 🔴 Critical Files (Paling Banyak Di-import / Dampak Global — Hati-Hati Saat Modifikasi)

| File | Tipe | Alasan & Keterikatan |
|---|---|---|
| `app/Providers/AppServiceProvider.php` | Service Provider | Mendaftarkan Event Listener Login/Logout Audit Trail, Vite macro, HTTPS scheme force |
| `app/Models/User.php` | Model Auth | Mengimplementasikan `FilamentUser`, autentikasi sesi, relasi ke `activity_logs` |
| `app/Models/LegalDocument.php` | Core Model | Model produk hukum utama yang berelasi ke Category, Relations, Chunks RAG |
| `config/app.php` | Global Config | Mengatur Timezone (`Asia/Jakarta`), Locale, Providers, dan Encryption Key |
| `app/Http/Middleware/HandleInertiaRequests.php` | Inertia Middleware | Menyediakan data global props (auth user, logo, menu) ke seluruh halaman React |

## 🟡 High-Impact Files (Ubah = Efek Luas ke Modul Tertentu)

| File | Depends On | Used By | Impact Level |
|---|---|---|---|
| `app/Models/ActivityLog.php` | User Model, Request | AppServiceProvider, Filament Log View | Sedang-Tinggi |
| `app/Filament/Pages/Auth/Login.php` | RateLimiter, SVG Captcha, Str | Filament Login Gate | Tinggi (Security & Auth) |
| `app/Http/Middleware/SecurityHeaders.php` | Request, Response | Seluruh Rute Web (Global Middleware) | Tinggi (Security & Assets) |
| `app/Http/Middleware/RecordVisitor.php` | Visitor Model, Cache | Seluruh Rute Web Publik (Trafik Tracker) | Sedang-Tinggi |
| `app/Http/Controllers/Api/JdihIntegrasiController.php` | LegalDocument, LegalDecision, Category, Cache, Storage | `routes/web.php` (`/integrasi/`, `/main/integrasi/`), `LegalDocument`/`LegalDecision`/`Category` cache hooks | Sedang-Tinggi (Integrasi JDIHN) |
| `app/Models/LegalDecision.php` | Storage, LogsActivity, JdihIntegrasiController | `LegalDecisionResource`, `DetailPutusan.tsx`, `/integrasi/` | Sedang (Putusan) |
| `app/Filament/Resources/LegalDecisions/Schemas/LegalDecisionForm.php` | LegalDecision Model, Filament Schemas | `LegalDecisionResource` (`/admin/legal-decisions`) | Sedang (Admin Putusan) |
| `app/Http/Controllers/StatistikController.php` | Category, LegalDecision, LegalDocument, CommunitySatisfaction, Cache | `routes/web.php` (`/statistik`, `/mobile/statistik`) — aman `route:cache` | Sedang (Statistik) |
| `app/Filament/Resources/LegalDocuments/RelationManagers/RelatedDocumentsRelationManager.php` | LegalDocument (self-referencing pivot), Filament Select | `LegalDocumentResource` (`/admin/legal-documents`) | Sedang (Relasi Dokumen) |
| `app/Http/Controllers/CommentController.php` | Comment Model, LegalDocument | Routes Web, Frontend Form | Sedang (Komentar Katalog) |
| `app/Filament/Resources/LegalDocumentResource.php` | LegalDocument, Filament Form/Table | Panel Admin Kurasi | Tinggi |
| `resources/js/Layouts/AppLayout.jsx` | React, Inertia | Seluruh Halaman Public Frontend | Tinggi |
| `routes/web.php` | Semua Controller | Seluruh Permintaan HTTP Web | Sangat Tinggi |

## 🟢 Leaf Files (Aman Diubah — Minimal Side Effect ke File Lain)

| File | Purpose |
|---|---|
| `resources/js/Components/HeroSection.jsx` | Tampilan visual slider hero beranda |
| `resources/js/Components/Footer.jsx` | Tampilan footer dan informasi kontak |
| `database/seeders/DummyDataSeeder.php` | Data uji coba saat migrasi lokal |
| `app/Console/Commands/PolishJdihData.php` | Script one-shot perapian data lama |
