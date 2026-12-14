# Revio — Conversation Handoff & Continuation Guide

Dokumen ini merangkum seluruh konteks, keputusan arsitektur, progres yang sudah selesai, serta langkah lanjutan agar Anda dapat **melanjutkan pengerjaan di akun lain** tanpa kehilangan konteks sedikit pun.

---

## 1. Ringkasan Proyek & Dua Fase Pekerjaan

Proyek **Revio** adalah marketplace *asynchronous code review*, *IT portfolio showcase*, dan *escrow bounty* untuk 4 aktor (`Developer`, `Expert`, `Perusahaan`, `Admin`) berdasarkan spesifikasi di:
- `d:\Download_D\folder revio untuk prompt\Revio_Kelompok 2 (3).md`
- `d:\Download_D\SKILL.md`

Ada 2 fase pekerjaan dalam room ini:
1. **Fase 1 — Redesign Frontend Laravel Blade (`c:\xampp\htdocs\revio-laravel-blade`)** -> **SELESAI & TERVERIFIKASI**
2. **Fase 2 — Rekonstruksi ke HTML/CSS/JS Vanilla + Firebase (`C:\Users\Lenovo\.gemini\antigravity\scratch\revio-firebase`)** -> **PONDASI SELESAI, TINGGAL HALAMAN `.html` & `README.md`**

---

## 2. Design System & Anti-AI Slop Rules (Wajib Dipertahankan)

### Typography (Google Fonts)
- **Heading (`--font-heading`):** `'Raleway', sans-serif` — H1–H3, judul section, judul kartu, nominal bounty & skor reputasi.
- **Body (`--font-sans`):** `'Open Sans', sans-serif` — deskripsi, search bar, metadata, badge, form, navigasi.
- **Monospace (`--font-mono`):** `'JetBrains Mono', monospace` — khusus snippet kode / anotasi audit, **jangan** dipakai untuk heading dekoratif.

### Color Palette
- **Canvas & Card:** `#FFFFFF`
- **Secondary Surfaces / Inputs:** `#F8FAFC` / `#F1F5F9`
- **Hairline Borders:** `#E2E8F0`
- **Primary Ink, Logo, Primary CTA, Footer:** `#0F172A`
- **Single Interactive Accent:** `#2563EB`
- **Semantic Status:**
  - Verified / Escrow Secured / Audit Passed: `#10B981` (bg `#ECFDF5`, text `#047857`)
  - Bounty / Premium / Reputation: `#F59E0B` (bg `#FFFBEB`, text `#B45309`)

### Anti-AI Slop Guardrails
- **DILARANG:** gradien generik, radial orb, glassmorphism, emoji dekoratif (`🚀`, `✅`, `🔥`, `✨`), eyebrow pill di atas H1, pulsing dot dekoratif, fake terminal window, garis aksen warna di sisi kiri kartu, tabel harga 3 kolom "Most Popular", dan data/testimoni palsu (`+12% this week`, `John Doe`).
- **Elevation:** Flat (`border: 1px solid #E2E8F0`, hover `border-color: #94A3B8`). Shadow hanya untuk modal, dropdown, dan drawer.
- **Radius:** `rounded-2xl` (hero), `rounded-xl` (marketplace cards), `rounded-lg` (buttons/inputs), `rounded-full` (avatar & status pill kecil saja).
- **Logo:** SVG monokrom `#0F172A` (`#FFFFFF` di background gelap) berupa siluet kepala+bahu di belakang laptop terbuka + wordmark lowercase `revio`.

---

## 3. Aturan Bisnis & Domain Revio (Wajib Preserved 100%)

1. **4 Aktor & Status Akun (SM-06):**
   - `Developer`, `Expert`, `Perusahaan`, `Admin`.
   - `account_status`: `Active`, `Inactive`, `Deleted`. User non-`Active` otomatis ditolak / auto-signout.
2. **Escrow & Komisi (2.5%):**
   - Saat `Developer` upload project + bounty, saldo didebit atomik dan transaksi `Kunci Bounty` dicatat.
   - Saat review divalidasi (`Validated`) atau dispute di-release ke Expert: `COMMISSION_RATE = 0.025` (2.5% komisi platform, 97.5% net ke `Expert`).
   - Jika `Disputed`, `Admin` bisa memilih `Release` (ke Expert) atau `Refund` (penuh ke Developer).
3. **Privasi Link Repository / Sandbox (UC-04):**
   - Di versi Firebase, `repository_link` dan `sandbox_link` dipisahkan ke koleksi `project_secrets/{projectId}` sehingga Firestore Rules hanya mengizinkan `developer_id`, `approved expert_id`, atau `Admin` untuk membacanya.
4. **Kurasi Portofolio Expert:**
   - `portfolio_public` (boolean), `hidden_review_ids` (array ID review yang disembunyikan dari publik), `portfolio_file` (PDF max 2 MB di Firebase Storage `portfolios/{userId}/...`).
5. **Gate Langganan Perusahaan (UC-09):**
   - `Perusahaan` wajib berlangganan aktif (`subscription_expiry > now`, paket Rp 150.000 / 30 hari) untuk melihat kontak lengkap & CV PDF talent.

---

## 4. Status Pekerjaan Yang Sudah Selesai

### A. `c:\xampp\htdocs\revio-laravel-blade` (Selesai 100%)
- Perbaikan syntax PHP 8.5 di `ShowcaseController.php`, `EscrowService.php`, `ReviewService.php`, serta parameterized `orderByRaw` di `ProjectController.php` & `ShowcaseController.php`.
- `DB::transaction` + `lockForUpdate()` di `EscrowService.php` & `ReviewController.php`.
- `MarketplaceController.php`, `Company/TalentController.php` filtering, dan route publik (`/`, `/browse`, `/marketplace`, `/bounties/{project}`, `/experts/{user}`, `/syarat-ketentuan`, `/kebijakan-privasi`).
- Redesign lengkap seluruh layout & Blade views (`layouts/marketplace.blade.php`, `layouts/app.blade.php`, `layouts/auth.blade.php`, `marketplace/*`, `auth/*`, `developer/*`, `expert/*`, `company/*`, `admin/*`).
- Terverifikasi: `npm run build` sukses, `php -l` seluruh file PHP lulus, `php artisan route:list` (46 routes) & `php artisan view:cache` sukses, dan smoke test SQLite `:memory:` (`ALL_SMOKE_TESTS_PASSED`).

### B. `C:\Users\Lenovo\.gemini\antigravity\scratch\revio-firebase` (Pondasi Selesai)
File yang **sudah dibuat dan siap dipakai**:
- `firebase.json` — Konfigurasi Hosting, Firestore rules/indexes, Storage rules.
- `firestore.rules` — Security rules lengkap per role, SM-06 status check, dan proteksi `project_secrets`.
- `firestore.indexes.json` — Composite index untuk `projects`, `review_claims`, `review_results`.
- `storage.rules` — Batas 2 MB image (`projects/{userId}/...`) & 2 MB PDF (`portfolios/{userId}/...`).
- `favicon.svg` — Logo monokrom `#0F172A`.
- `css/styles.css` — Design system CSS lengkap (Raleway/Open Sans/JetBrains Mono, header, category strip, hero, marketplace cards, PDP split layout, auth split layout, workspace shell, tables, modals, drawers, toasts, dan `.paper` CV print styles).
- `js/firebase-config.js` — Placeholder `firebaseConfig` + helper `isFirebaseConfigured()`.
- `js/domain.js` — Konstanta (`ROLES`, `SKILLS`, `COMMISSION_RATE`, `MONTHLY_SUBSCRIPTION_PRICE`, `PREMIUM_PACKAGES`) dan helper pure JS (`escapeHtml`, `formatRupiah`, `toDate`, `formatDate`, `timeAgo`, `isFutureTimestamp`, `isPremiumActive`, `checkSubscription`, `calculateCommission`, `netBountyAmount`, `pipelineStep`, `pipelineLabel`, `depthScore`, `depthLabel`, `problemCount`, `isValidHttpUrl`, `dashboardHrefForRole`).
- `js/firebase.js` — Import Firebase JS SDK `v11.1.0` via CDN + `watchAuthProfile`.
- `js/services.js` — Seluruh service layer Firestore/Auth/Storage (`DEMO_ACCOUNTS`, `demoLoginOrProvision`, `seedDemoProjectsIfEmpty`, `registerUser`, `loginUser`, `logoutUser`, `fetchMarketplaceHome`, `fetchMarketplaceBrowse`, `fetchBountyDetail`, `fetchExpertDetail`, `topUpBalance`, `lockBountyAndCreateProject`, `fetchDeveloperWorkspace`, `approveClaim`, `validateReview`, `requestRevision`, `raiseDispute`, `purchasePremium`, `fetchExpertShowcase`, `submitClaim`, `cancelClaim`, `fetchExpertClaimsAndReviews`, `saveOrSubmitReview`, `withdrawExpertBalance`, `fetchAllValidatedReviewsForExpert`, `updateExpertPortfolio`, `deleteExpertPdf`, `subscribeCompany`, `fetchCompanyTalents`, `fetchAdminEscrowData`, `adminResolveDispute`, `fetchAllUsers`, `adminUpdateUserStatus`, notifikasi & transaksi).
- `js/ui.js` — Renderer UI reusable (`showToast`, `consumeFlashToast`, `setFlashToast`, `openModal`, `closeModal`, `revioLogoHtml`, `statusChipHtml`, `pipelineHtml`, `projectThumbnailHtml`, `marketplaceCardHtml`, `renderMarketplaceChrome`, `renderWorkspaceChrome`).

---

## 5. Yang Belum Selesai (Next Steps)

Di folder `C:\Users\Lenovo\.gemini\antigravity\scratch\revio-firebase\`, tinggal membuat:
1. **12 halaman `.html`** (masing-masing load Google Fonts `Raleway`, `Open Sans`, `JetBrains Mono`, `css/styles.css`, dan `<script type="module">` yang mengimpor dari `./js/firebase.js`, `./js/services.js`, `./js/ui.js`, `./js/domain.js`):
   - `index.html` — Beranda marketplace (`fetchMarketplaceHome()`, hero banner + featured bounty, 4 skill category tiles, shelf Expert Terverifikasi, shelf Bounty Aktif, 4-column Trust & Escrow Guarantee strip, 3-row alternating editorial workflow split).
   - `browse.html` — Search & discovery (`fetchMarketplaceBrowse()`, filter sidebar + mobile drawer, active filter chips, sort dropdown, grid Expert & Bounty).
   - `bounty.html` — Detail Bounty PDP (`?id=...`, `fetchBountyDetail()`, 2-column split, `projectThumbnailHtml`, `pipelineHtml`, UC-04 gated `secrets.repository_link`/`sandbox_link`, sticky escrow breakdown & form klaim Expert / cancel / status).
   - `expert.html` — Detail Expert PDP (`?id=...`, `fetchExpertDetail()`, 2-column split, curated validated reviews tanpa `hidden_review_ids`, sticky reputation & UC-09 gated kontak/CV PDF).
   - `legal.html` — Syarat & Ketentuan + Kebijakan Privasi (`?page=terms|privacy`).
   - `login.html` — Split auth layout, form login (`loginUser`), serta 5 tombol demo quick-login (`demoLoginOrProvision(acc.key)`).
   - `register.html` — Split auth layout, pilihan role (`Developer`, `Expert`, `Perusahaan`), checkbox `skills[]` kondisional untuk `Expert`, `registerUser`.
   - `workspace-developer.html` — Role-guarded (`Developer`): tab/section `Proyek Saya` (4 stats, filter status, modal approve claim, modal validasi/revisi/dispute, modal top-up), `Unggah Proyek` (`lockBountyAndCreateProject` dengan kalkulator komisi 2.5%), `Jelajahi Proyek`, dan `Visibilitas Premium` (`purchasePremium` 7d/30d).
   - `workspace-expert.html` — Role-guarded (`Expert`): `Showcase Proyek` (filter `all`/`mine`/skill, sort, modal detail & klaim), `Klaim & Review` (4 stats, withdraw balance, modal editor review Draft/Submit/Needs Revision + Dispute), dan `Portofolio Saya` (headline/bio/links/skills/public toggle/checkbox visibility review/upload & hapus PDF + preview).
   - `workspace-company.html` — Role-guarded (`Perusahaan`): paywall langganan (`subscribeCompany` Rp 150.000/30 hari) dan direktori Talent terkurasi dengan filter skill & keyword menuju `expert.html` & `portfolio.html`.
   - `workspace-admin.html` — Role-guarded (`Admin`): `Mekanisme Escrow` (4 stats, filter status bounty, modal resolusi dispute Release/Refund, tabel 30 transaksi terakhir) dan `Pengelolaan Pengguna` (search, filter role, aksi SM-06 `Active`/`Inactive`/`Deleted`).
   - `portfolio.html` — Dokumen CV formal siap cetak (`?id=...`, layout `.paper`, `window.print()`, lampiran PDF, tombol kontak mailto untuk `Perusahaan`).
2. **`README.md`** di `C:\Users\Lenovo\.gemini\antigravity\scratch\revio-firebase\README.md` berisi panduan setup Firebase Console (Email/Password Auth, Firestore, Storage, mengisi `js/firebase-config.js`, deploy rules `firebase deploy`, dan menjalankan server lokal).
3. **Verifikasi akhir:**
   - Jalankan `node --check` pada seluruh file `.js` di `revio-firebase/js/`.
   - Pastikan seluruh link internal `.html` dan DOM ID yang direferensikan script konsisten dan valid.

---

## 6. Prompt Siap Pakai Untuk Akun Baru

Salin dan tempelkan prompt berikut di chat akun baru Anda:

```text
Lanjutkan rekonstruksi website Revio versi pure HTML, CSS, dan vanilla ES-module JavaScript + Firebase di folder:
C:\Users\Lenovo\.gemini\antigravity\scratch\revio-firebase

Baca terlebih dahulu file handoff berikut untuk konteks lengkap:
C:\Users\Lenovo\.gemini\antigravity\scratch\revio-firebase\REVIO_CONVERSATION_HANDOFF.md

Status saat ini:
Pondasi project sudah selesai dan sudah ada di folder tersebut:
- firebase.json, firestore.rules, firestore.indexes.json, storage.rules, favicon.svg
- css/styles.css
- js/firebase-config.js, js/domain.js, js/firebase.js, js/services.js, js/ui.js

Tugas kamu sekarang:
1. Periksa js/services.js, js/ui.js, js/domain.js, dan css/styles.css agar semua fungsi, class CSS, dan signature yang kamu pakai di HTML 100% cocok.
2. Buat seluruh 12 halaman HTML di C:\Users\Lenovo\.gemini\antigravity\scratch\revio-firebase\:
   - index.html
   - browse.html
   - bounty.html
   - expert.html
   - legal.html
   - login.html
   - register.html
   - workspace-developer.html
   - workspace-expert.html
   - workspace-company.html
   - workspace-admin.html
   - portfolio.html
3. Wajib patuhi seluruh aturan UI/UX (Raleway/Open Sans/JetBrains Mono, palet #FFFFFF/#F8FAFC/#E2E8F0/#0F172A/#2563EB/#10B981/#F59E0B, dan Anti-AI Slop Guardrails: tanpa gradien generik, tanpa glassmorphism, tanpa emoji dekoratif, tanpa data palsu).
4. Pastikan semua halaman tetap tampil rapi dan tidak crash meskipun js/firebase-config.js masih berisi placeholder (tampilkan banner setup dari renderMarketplaceChrome).
5. Buat README.md berisi langkah setup Firebase Console, firebase deploy, dan cara menjalankan secara lokal.
6. Lakukan verifikasi (node --check untuk semua file js/, cek semua link antar .html, dan cek konsistensi ID elemen DOM).
```
