# Revio — Hybrid IT Portfolio Showcase, Asynchronous Code Review & Escrow Bounty Platform (Laravel Blade)

Implementasi full-stack berbasis **Laravel Blade** yang disusun berdasarkan seluruh spesifikasi artefak perancangan perangkat lunak **Revio** (`Revio_Kelompok 2 (3).md`, UML Use Case, Activity Diagram, Class Diagram, Sequence Diagram, State Machine Diagram SM-01 s.d. SM-06, Component Diagram, Deployment Diagram, BPMN, serta prototipe antarmuka `Revio · Review Input Output`).

## Instalasi & Menjalankan Proyek

1. **Install dependensi Composer:**
   ```bash
   composer install
   cp .env.example .env
   php artisan key:generate
   ```
2. **Konfigurasi Database di `.env`** (`MySQL` atau `PostgreSQL` sesuai Deployment Diagram):
   ```env
   DB_CONNECTION=mysql
   DB_DATABASE=revio_db
   DB_USERNAME=root
   DB_PASSWORD=
   ```
3. **Migrasi Database, Seeding Akun Demo, & Storage Link:**
   ```bash
   php artisan migrate --seed
   php artisan storage:link
   php artisan serve
   ```
4. **Akun Demo (Password: `123456`):**
   - **Developer:** `dev@revio.id`
   - **Expert 1:** `expert@revio.id` (JavaScript, HTML/CSS)
   - **Expert 2:** `budi@revio.id` (Python, Algoritma)
   - **Perusahaan:** `company@revio.id`
   - **Admin:** `admin@revio.id`

## Pemetaan Artefak UML & BPMN ke Kode Laravel

- **Models (`app/Models/`)**: Merepresentasikan 9 Class Final pada Class Diagram (`User` sebagai superclass untuk `Developer`, `Expert`, `Perusahaan`, `Admin`, serta `Project`, `ReviewClaim`, `ReviewResult`, `Transaction`, dan `Notification`).
- **Component Services (`app/Services/`)**:
  - `EscrowService`: Mengimplementasikan komponen *Escrow & Bounty Management* (`lockBounty()`, `calculateCommission()` 2,5%, `releaseBounty()`, `markDisputed()`, `resolveDispute()`).
  - `ReviewService`: Mengimplementasikan *Review Claim & Approval* serta *Review Management & Validation* (`submitClaim()`, `approveClaim()` yang otomatis menolak klaim kompetitor sesuai SM-03, `saveOrSubmitReview()`, `validateReview()`, `requestRevision()`).
  - `PaymentService`: Mengimplementasikan *Payment & Transaction Management* (`processTransaction()`, `verifyTransaction()`, SM-05).
  - `ReputationService`: Mengimplementasikan *Reputation Management* (`updateReputation()` otomatis setelah validasi review, FR-12).
  - `NotificationService`: Mengimplementasikan *Notification Service* untuk notifikasi real-time dalam aplikasi.
- **State Machines (`SM-01` s.d. `SM-06`)**: Seluruh transisi status pada `Project.project_status`, `Project.bounty_status`, `ReviewClaim.claim_status`, `ReviewResult.review_status`, `Transaction.transaction_status`, dan `User.account_status` divalidasi secara ketat di layer Service & Middleware.
