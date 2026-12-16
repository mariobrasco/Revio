# Laporan Audit: Sequence Diagram (UC-01 s.d UC-17)

**Dokumen Acuan:** `doc/Sequence.txt`  
**File Kode Terkait:** `workspace-developer.html`, `workspace-expert.html`, `workspace-company.html`, `workspace-admin.html`, `login.html`, `register.html`, `browse.html`, `js/services.js`

---

## 1. Ringkasan Kesesuaian Interaksi Sequence Diagram vs Kode

| Sequence ID | Use Case & Alur Interaksi Utama | Status | Evaluasi Kesesuaian & Temuan Discrepancy |
|---|---|---|---|
| **Seq UC-01** | Mengunggah Proyek (`validateData` -> `lockBounty` -> `saveProject`) | ⚠️ Sesuai Sebagian | **Sesuai:** Alur validasi data, penguncian bounty, dan penyimpanan proyek.<br>**Discrepancy:** UI `workspace-developer.html` mengeksekusi `addDoc`/`setDoc` manual secara terpisah, tidak atomik via `lockBountyAndCreateProject`. |
| **Seq UC-02** | Melihat Showcase Proyek (`selectShowcaseMenu` -> `getSkills` -> `getProjectList`) | ✅ Sesuai | **Sesuai:** Pemuatan daftar proyek dari database, filter keahlian, dan penanganan kondisi kosong/error. |
| **Seq UC-03** | Mengklaim Review Proyek (`submitClaim` -> `checkOtherExpertClaim` -> `recordClaim`) | ⚠️ Sesuai Sebagian | **Sesuai:** Pengecekan klaim ganda, pencatatan klaim `Pending`.<br>**Discrepancy:** Script UI menulis ke koleksi `claims` alih-alih `review_claims`. |
| **Seq UC-04** | Menyetujui Expert (`getClaimList` -> `approveClaim` -> `sendApprovalNotification`) | ⚠️ Sesuai Sebagian | **Sesuai:** Pilihan kandidat, persetujuan klaim (`Approved`), penolakan otomaits klaim lain (`Rejected`), perubahan status proyek ke `In Review`, dan pengiriman notifikasi.<br>**Discrepancy:** Script UI mengakses koleksi `claims` alih-alih `review_claims`. |
| **Seq UC-05** | Mengirim Hasil Review (`checkProjectSource` -> `validateCompleteness` -> `saveReview` -> `changeProjectStatus("Pending Validation")`) | ✅ Sesuai | **Sesuai:** Pengecekan tautan di `project_secrets`, validasi kelengkapan form, penanganan draf (`Draft`) vs pengiriman final (`Submitted`), dan notifikasi ke Developer. |
| **Seq UC-06** | Memvalidasi Hasil Review (`getReviewDetails` -> `markValid` -> `calculateCommission` -> `releaseBounty` -> `updateReputation` -> `changeProjectStatus("Completed")`) | ⚠️ Sesuai Sebagian | **Sesuai:** Pengecekan detail review, dukungan revisi (`requestRevision`), pemotongan komisi 2,5%, pencairan 97,5% ke Expert, dan pembaruan status.<br>**Discrepancy:** Script UI menggunakan rumus `repGain` berbasis `depthScore` alih-alih +10 konstan. |
| **Seq UC-08** | Menggunakan Visibilitas Premium (`getProjectList` -> `processTransaction` -> `verifyTransaction` -> `activatePremium`) | ✅ Sesuai | **Sesuai:** Pemilihan paket, pencatatan transaksi, pembaruan `premium_expiry`, dan penyematan teratas. |
| **Seq UC-09** | Mengakses Portofolio Talenta (`checkSubscription` -> `processTransaction` -> `activateSubscription` -> `searchTalent` -> `getPortfolio`) | ✅ Sesuai | **Sesuai:** Verifikasi masa langganan 30 hari, pencatatan transaksi, akses direktori talenta, dan pengiriman penawaran rekrutmen. |
| **Seq UC-10** | Registrasi Akun (`validateInput` -> `checkEmailExists` -> `register` -> `redirectToLogin`) | ✅ Sesuai | **Sesuai:** Validasi input, pemeriksaan email unik, pembuatan akun Firebase Auth & Firestore, dan redirect ke login. |
| **Seq UC-11** | Melakukan Login (`validateInput` -> `requestLogin` -> `login` -> `redirectToDashboard`) | ✅ Sesuai | **Sesuai:** Verifikasi kredensial, memblokir akun `Inactive` & `Deleted`, dan redirect otomatis ke dashboard peran. |
| **Seq UC-12** | Mengunci Dana Bounty (`validateData` -> `requestTopUp` -> `topUpBalance` -> `lockBounty`) | ✅ Sesuai | **Sesuai:** Pengecekan saldo Developer, alur top-up saldo jika kurang, dan penguncian dana bounty di escrow. |
| **Seq UC-13** | Menyaring Proyek (`selectSkillFilter` -> `getProjectList(category)`) | ✅ Sesuai | **Sesuai:** Penyaringan proyek di showcase berdasarkan kategori keahlian. |
| **Seq UC-14** | Mencairkan Dana Bounty (`markValid` -> `calculateCommission` -> `releaseBounty` -> `updateReputation` -> `changeProjectStatus`) | ✅ Sesuai | **Sesuai:** Terintegrasi dengan Seq UC-06 untuk pencairan otomatis pasca-validasi. |
| **Seq UC-16** | Mengelola Escrow (`getProjectList` -> `markDisputed` -> `processIntervention` -> `refundBounty`/`releaseBounty` -> `changeProjectStatus`) | ⚠️ Sesuai Sebagian | **Sesuai:** Pemantauan log escrow, penanganan sengketa Admin (Release vs Refund).<br>**Discrepancy Krusial:**<br>1. Pada cabang Refund, Seq UC-16 memanggil `changeProjectStatus("Refunded")`, namun `workspace-admin.html` set `"Cancelled"` dan `services.js` set `"Completed"`.<br>2. Pada cabang Release, Seq UC-16 TIDAK memperbarui reputasi Expert, namun kode saat ini menambah `reputation_score` +10. |
| **Seq UC-17** | Mengelola Data Pengguna (`getUserList` -> `searchUser` -> `changeAccountStatus`) | ✅ Sesuai | **Sesuai:** Pengambilan daftar pengguna, pencarian kata kunci, dan pengubahan status akun (`Active`, `Inactive`, `Deleted`). |

---

## 2. Temuan Discrepancy Krusial pada Sequence Diagram

1. **Status Proyek `Refunded` pada Sengketa Admin (Seq UC-16)**:
   - Sequence Diagram UC-16 langkah 15 menegaskan pesan: `EscrowController -> Project: changeProjectStatus("Refunded")`.
   - Kode di `workspace-admin.html` menyetel `"Cancelled"`, dan di `services.js` menyetel `"Completed"`.
   - **Perbaikan:** Disamakan menjadi `"Refunded"`.

2. **Reputasi Expert pada Sengketa Admin Release (Seq UC-16)**:
   - Sequence Diagram UC-16 pada cabang `[Cairkan]` hanya memanggil `releaseBounty()` dan `resolveDispute()`, TANPA `updateReputation()`.
   - Kode saat ini menambah `reputation_score` (+10).
   - **Perbaikan:** Hapus pembaruan reputasi pada resolusi sengketa oleh Admin.

3. **Inkonsistensi Nama Koleksi `claims` vs `review_claims` (Seq UC-03 & UC-04)**:
   - Objek entitas pada Sequence Diagram adalah `ReviewClaim` (koleksi `review_claims`).
   - Kode script di `workspace-developer.html` dan `workspace-expert.html` mengakses `claims`.
   - **Perbaikan:** Ubah menjadi `review_claims`.
