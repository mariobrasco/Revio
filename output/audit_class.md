# Laporan Audit: Class Diagram & Model Domain

**Dokumen Acuan:** `doc/Class.txt`  
**File Kode Terkait:** `js/services.js`, `js/domain.js`, `firestore.rules`

---

## 1. Evaluasi Class Final & Struktur Atribut

| No | Final Class | Tanggung Jawab & Operasi | Atribut pada Firestore Document | Status | Detail Temuan & Catatan Audit |
|---|---|---|---|---|---|
| 1 | **User** (Abstract) | Superclass akun (`register`, `checkEmailExists`, `login`). | Koleksi `users`: `name`, `email`, `role`, `account_status`, `created_at`. (Password di-hash oleh Firebase Auth). | ✅ Sesuai | Struktur data & autentikasi sepenuhnya sesuai dengan konsep superclass. |
| 2 | **Developer** | Subclass User (`topUpBalance`). Owners proyek & penerima review. | Atribut di `users`: `balance`. | ✅ Sesuai | Fungsi `topUpBalance()` di `services.js` menambah saldo & mencatat transaksi. |
| 3 | **Expert** | Subclass User (`updateReputation`, `withdrawBalance`, `getPortfolio`). | Atribut di `users`: `skills`, `reputation_score`, `balance`, `portfolio_file`, `portfolio_upload_date`. | ✅ Sesuai | Operasi penarikan saldo (`withdrawExpertBalance`) & kurasi portofolio terimplementasi. |
| 4 | **Company** | Subclass User (`checkSubscription`, `searchTalent`). | Atribut di `users`: `subscription_expiry`. | ✅ Sesuai | Pengecekan langganan 30 hari & pencarian talenta terimplementasi. |
| 5 | **Admin** | Subclass User (`changeAccountStatus`, `getUserList`, `searchUser`, `resolveDispute`). | Dikelola via `role == 'Admin'` di `users`. | ✅ Sesuai | Manajemen akun & mediasi sengketa escrow terimplementasi di `services.js`. |
| 6 | **Project** | Entitas proyek & escrow (`validateData`, `saveProject`, `getProjectList`, `checkProjectSource`, `changeProjectStatus`, `activatePremium`, `lockBounty`, `calculateCommission`, `releaseBounty`, `refundBounty`, `markDisputed`). | Koleksi `projects`: `title`, `skill_category`, `bounty_amount`, `project_status`, `bounty_status`, `developer_id`, `approved_expert_id`, `premium_expiry`, `commission_amount`, dll.<br>Koleksi `project_secrets`: `repository_link`, `sandbox_link`. | ✅ Sesuai | Pemisahan metadata publik (`projects`) dan data privat terisolasi (`project_secrets`) menjaga keamanan URL repositori. |
| 7 | **ReviewClaim** | Mencatat klaim Expert (`checkOtherExpertClaim`, `recordClaim`, `getClaimList`, `approveClaim`). | Koleksi `review_claims`: `project_id`, `expert_id`, `expert_name`, `pitch_note`, `claim_status`, `created_at`. | ⚠️ Discrepancy Koleksi | **Isu:** `services.js` dan `firestore.rules` memakai `review_claims`, namun script HTML memakai `claims`. |
| 8 | **ReviewResult** | Isi & status review (`validateCompleteness`, `saveReview`, `sendToDeveloper`, `markValid`, `requestRevision`). | Koleksi `review_results`: `project_id`, `developer_id`, `expert_id`, `annotation`, `comment`, `problem_identification`, `improvement_suggestion`, `review_status`, `revision_note`, `submit_date`, `validated_date`. | ✅ Sesuai | Seluruh 4 atribut isi review & siklus status (`Draft`, `Submitted`, `Needs Revision`, `Validated`) terimplementasi. |
| 9 | **Transaction** | Mencatat transaksi (`processTransaction`, `verifyTransaction`). | Koleksi `transactions`: `user_id`, `user_name`, `project_id`, `transaction_type`, `amount`, `payment_method`, `transaction_status`, `duration_days`, `created_at`. | ✅ Sesuai | Menyimpan log transaksi keuangan seluruh jenis pembayaran. |

---

## 2. Temuan Pemetaan Relasi & Multiplisitas

1. **Developer - Project (1 to 0..*)**: ✅ Sesuai. 1 Developer dapat mengunggah banyak proyek.
2. **Expert - ReviewClaim (1 to 0..*)**: ✅ Sesuai. 1 Expert dapat mengajukan banyak klaim.
3. **Project - ReviewClaim (1 to 0..*)**: ✅ Sesuai. 1 Proyek dapat menerima banyak klaim `Pending`, tetapi hanya 1 yang disetujui (`Approved`).
4. **ReviewClaim - ReviewResult (1 to 0..*)**: ✅ Sesuai. 1 Klaim yang disetujui menghasilkan 1 dokumen review yang bisa direvisi.
5. **Developer/Company - Transaction (1 to 0..*)**: ✅ Sesuai. Mencatat riwayat transaksi per pengguna.
