# Laporan Audit: Component Diagram & Service Interface

**Dokumen Acuan:** `doc/Component.txt`  
**File Kode Terkait:** `js/services.js`, `js/domain.js`, `js/ui.js`, `workspace-developer.html`, `workspace-expert.html`, `workspace-company.html`, `workspace-admin.html`

---

## 1. Pemetaan Komponen & Interface vs Fungsi Kode

| Komponen | Responsibilitas Utama | Interface / Fungsi Terkait (`services.js`) | Implementasi Kode | Status |
|---|---|---|---|---|
| **Web Application** | Antarmuka pengguna (boundary). | HTML Pages & `js/ui.js` | `workspace-developer.html`, `workspace-expert.html`, `workspace-company.html`, `workspace-admin.html`, `index.html`, `browse.html`, dll. | ✅ Sesuai |
| **Authentication & User Management** | Registrasi, login, manajemen akun, saldo & portofolio. | `IRegistration`, `IAuthentication`, `IUserManagement`, `IUserBalance` (`registerUser`, `loginUser`, `topUpBalance`, `adminUpdateUserStatus`) | `registerUser`, `loginUser`, `topUpBalance`, `adminUpdateUserStatus` di `services.js`. | ✅ Sesuai |
| **Project Management** | Pengelolaan proyek, status, & isolasi kredensial. | `IProjectUpload`, `IProject` (`lockBountyAndCreateProject`, `fetchDeveloperWorkspace`, `project_secrets`) | Dokumen `projects` & `project_secrets` di Firestore, dikelola via `services.js`. | ✅ Sesuai |
| **Review Claim & Approval** | Pengajuan klaim & persetujuan Expert oleh Developer. | `IReviewClaim` (`submitClaim`, `cancelClaim`, `approveClaim`) | `submitClaim`, `cancelClaim`, `approveClaim` di `services.js`.<br>⚠️ *Discrepancy:* Script HTML bertransaksi ke koleksi `claims` alih-alih `review_claims`. | ⚠️ Issue Koleksi |
| **Review Management & Validation** | Penulisan, draf, validasi, dan revisi hasil ulasan. | `IReviewManagement` (`saveOrSubmitReview`, `validateReview`, `requestRevision`) | `saveOrSubmitReview`, `validateReview`, `requestRevision` di `services.js`. | ✅ Sesuai |
| **Escrow & Bounty Management** | Penguncian, pemotongan komisi 2,5%, pencairan, & sengketa. | `IEscrow`, `IEscrowAdmin` (`lockBountyAndCreateProject`, `validateReview`, `adminResolveDispute`) | `calculateCommission`, `netBountyAmount` di `domain.js`, `adminResolveDispute` di `services.js`. | ✅ Sesuai |
| **Payment & Transaction Management** | Catatan pembayaran & transaksi. | `IPayment` (`recordTransaction`, `purchasePremium`, `subscribeCompany`) | `recordTransaction` mencatat log ke koleksi `transactions`. | ✅ Sesuai |
| **Premium Visibility Management** | Pengelolaan paket visibilitas premium. | `IPremiumVisibility` (`purchasePremium`, `isPremiumActive`) | `PREMIUM_PACKAGES` di `domain.js`, `purchasePremium` di `services.js`. | ✅ Sesuai |
| **Talent Portfolio & Subscription** | Langganan Perusahaan & direktori talenta. | `ITalentPortfolio`, `ISubscription` (`subscribeCompany`, `fetchCompanyTalents`) | `subscribeCompany`, `fetchCompanyTalents`, `recruitment_offers` di `services.js` & `workspace-company.html`. | ✅ Sesuai |
| **Reputation Management** | Pembaruan skor reputasi Expert. | `IReputation` (pembaruan reputasi di `validateReview`) | Increment +10 pada `reputation_score` saat `validateReview`. | ✅ Sesuai |
| **Notification Service** | Pengiriman pemberitahuan antar pengguna. | `INotification` (`createNotification`, `fetchUserNotifications`, `markAllNotificationsRead`) | Helper notifikasi terintegrasi penuh di `services.js` & `ui.js`. | ✅ Sesuai |

---

## 2. Temuan Discrepancy Komponen

1. **Bypass Component Interface oleh UI HTML**:
   - `workspace-developer.html`, `workspace-expert.html`, dan `workspace-admin.html` tidak memanggil fungsi interface pada komponen `js/services.js` (seperti `approveClaim`, `validateReview`, `lockBountyAndCreateProject`), melainkan melakukan kueri Firestore tingkat rendah langsung pada script HTML.
   - **Rekomendasi:** Hubungkan event handler di HTML untuk memanggil fungsi dari `js/services.js`.

2. **Inkonsistensi Nama Koleksi `claims` vs `review_claims`**:
   - Komponen `Review Claim & Approval` dan `firestore.rules` bekerja pada koleksi `review_claims`.
   - Script UI HTML bekerja pada nama koleksi `claims`.
   - **Rekomendasi:** Samakan nama koleksi ke `review_claims`.
