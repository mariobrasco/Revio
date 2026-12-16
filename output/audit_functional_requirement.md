# Laporan Audit: Functional Requirement (FR-01 s.d FR-15 & Business Rules)

**Dokumen Acuan:** `doc/Functional Requirement.txt`  
**File Kode Terkait:** `js/services.js`, `js/domain.js`, `js/ui.js`, `firestore.rules`, `workspace-developer.html`, `workspace-expert.html`, `workspace-company.html`, `workspace-admin.html`, `index.html`, `browse.html`, `bounty.html`, `expert.html`, `project.html`, `register.html`, `login.html`

---

## 1. Analisis Kesesuaian Per-Requirement (FR-01 s.d FR-15)

| Kode FR | Spesifikasi Dokumen | Implemetasi Kode & Lokasi | Status | Detail Temuan & Catatan Audit |
|---|---|---|---|---|
| **FR-01** | Developer mengunggah proyek (judul, repo link, sandbox link) & menahan dana bounty pada escrow. | `services.js` (`lockBountyAndCreateProject`), `workspace-developer.html` (`publishProjectForm`), `firestore.rules` (`/project_secrets`) | ⚠️ Sesuai Sebagian | **Sesuai:** Judul, deskripsi, kategori, bounty, repo link, & sandbox link disimpan. Repo & sandbox diisolasi di `project_secrets`. Balance Developer dipotong.<br>**Defisit/Isu:** Handler `publishProjectForm` pada `workspace-developer.html` menggunakan `addDoc`/`setDoc` manual secara langsung (non-atomik) alih-alih memanggil `lockBountyAndCreateProject` dari `services.js`. |
| **FR-02** | Menampilkan daftar proyek yang diunggah Developer pada halaman showcase untuk Expert. | `services.js` (`fetchMarketplaceHome`, `fetchMarketplaceBrowse`, `fetchExpertShowcase`), `browse.html`, `workspace-expert.html` | ✅ Sesuai | Proyek berstatus `Open` & `Locked` ditampilkan di showcase. Proyek Visibilitas Premium diurutkan paling atas (BR-11). |
| **FR-03** | Expert menyaring dan memilih proyek di showcase sesuai keahlian, lalu mengajukan klaim ulasan. | `services.js` (`submitClaim`), `browse.html`, `workspace-expert.html` (`submitClaimForm`) | ⚠️ Sesuai Sebagian | **Sesuai:** Filter keahlian berfungsi, pitch note disimpan, klaim tercatat `Pending`, pencegahan klaim ganda per Expert.<br>**Defisit/Isu Krusial:** `workspace-expert.html` menulis ke koleksi Firestore `claims`, sedangkan `services.js` dan `firestore.rules` menggunakan nama `review_claims`. |
| **FR-04** | Developer menyetujui (approve) Expert yang mengajukan klaim untuk memberi akses proyek. | `services.js` (`approveClaim`), `workspace-developer.html` (`modalSelectClaim`), `firestore.rules` | ⚠️ Sesuai Sebagian | **Sesuai:** Developer memilih 1 Expert -> klaim terpilih `Approved`, klaim lain `Rejected` (BR-07, SM-03), status proyek `In Review`, hak baca `project_secrets` diberikan ke Expert terpilih, notifikasi dikirim.<br>**Defisit/Isu Krusial:** `workspace-developer.html` membaca/menulis ke koleksi `claims` (seharusnya `review_claims`) dan tidak menggunakan `approveClaim` dari `services.js`. |
| **FR-05** | Menerima, menyimpan, dan mengirim hasil ulasan asinkron (anotasi, komentar, bug ID, saran perbaikan). | `services.js` (`saveOrSubmitReview`), `workspace-expert.html` (`modalWriteReview`) | ⚠️ Sesuai Sebagian | **Sesuai:** Menerima draf/final, menyimpan 4 bidang review, mengubah status proyek menjadi `Pending Validation`, mengirim notifikasi.<br>**Defisit/Isu:** Script UI di `workspace-expert.html` tidak memanggil `saveOrSubmitReview` dari `services.js` melainkan melakukan write manual. |
| **FR-06** | Mencairkan dana bounty secara otomatis ke Expert setelah Developer memvalidasi review. | `services.js` (`validateReview`), `workspace-developer.html` (`btnApproveEscrow`) | ⚠️ Sesuai Sebagian | **Sesuai:** Memotong komisi 2,5%, mentransfer 97,5% net ke saldo Expert, mengubah status proyek ke `Completed` & `bounty_status` ke `Released`.<br>**Defisit/Isu Krusial:** UI `workspace-developer.html` menghitung penambahan reputasi dengan rumus `Math.max(15, Math.round(depthScore/4))` yang berbeda dengan `services.js` (+10 per SM-02) serta tidak memakai `runTransaction`. |
| **FR-07** | Memotong komisi platform sebesar 2,5% dari setiap pencairan bounty. | `domain.js` (`PLATFORM_COMMISSION_RATE = 0.025`, `platformFeeAmount`), `services.js` | ✅ Sesuai | Komisi 2,5% dihitung secara presisi pada setiap pencairan bounty (pencairan normal maupun sengketa Admin). |
| **FR-08** | Menyematkan proyek di posisi teratas beranda dengan fitur Visibilitas Premium berbayar. | `services.js` (`purchasePremium`), `domain.js` (`PREMIUM_PACKAGES`), `workspace-developer.html` | ✅ Sesuai | Paket 7/14/30 hari tersedia, memotong saldo/mencatat transaksi, menyetel `premium_expiry`, dan mengurutkan proyek teratas di showcase. |
| **FR-09** | Menyediakan akses perekrutan berlangganan bulanan bagi perusahaan untuk melihat portofolio talenta. | `services.js` (`subscribeCompany`), `firestore.rules`, `workspace-company.html` | ✅ Sesuai | Langganan 30 hari memverifikasi `subscription_expiry` via `firestore.rules` & UI gate, membuka kontak privat & CV PDF Expert, serta mendukung pengiriman penawaran rekrutmen. |
| **FR-10** | Registrasi akun bagi Developer, Expert, dan Perusahaan. | `services.js` (`registerUser`), `register.html` | ✅ Sesuai | Mendukung 3 peran, keunikan email via Firebase Auth, pembuatan profil di Firestore dengan status `Active`. |
| **FR-11** | Melakukan login dari Developer, Expert, Admin, dan Perusahaan. | `services.js` (`loginUser`), `login.html` | ✅ Sesuai | Verifikasi email & password, memblokir akun `Inactive` dan `Deleted`, redirect otomatis sesuai peran ke dashboard masing-masing. |
| **FR-12** | Memperbarui skor reputasi Expert seketika setelah Developer memvalidasi review & mencairkan dana. | `services.js` (`validateReview`), `workspace-developer.html` | ⚠️ Sesuai Sebagian | **Sesuai:** Reputasi bertambah saat Developer memvalidasi review.<br>**Defisit/Isu Krusial:** Pada resolusi sengketa oleh Admin (`adminResolveDispute` di `services.js` & `workspace-admin.html`), reputasi Expert *juga bertambah* +10 saat Admin memilih Release. Ini melanggar **BR-09** & **SM-02** (reputasi HANYA bertambah jika divalidasi Developer). |
| **FR-13** | Memproses transaksi pembayaran untuk Visibilitas Premium, Top-Up saldo, dan Langganan Bulanan. | `services.js` (`recordTransaction`), `workspace-developer.html`, `workspace-company.html` | ✅ Sesuai | Seluruh transaksi keuangan dicatat di koleksi `transactions` dengan `transaction_type` yang sesuai. |
| **FR-14** | Dashboard Admin untuk pengawasan escrow, pemantauan komisi, dan penyelesaian sengketa (Release/Refund). | `services.js` (`fetchAdminEscrowData`, `adminResolveDispute`), `workspace-admin.html` | ⚠️ Sesuai Sebagian | **Sesuai:** Dashboard memantau log escrow, komisi 2,5%, dan memfasilitasi keputusan Release / Refund.<br>**Defisit/Isu Krusial:** Decision Refund pada `workspace-admin.html` menyetel `project_status: "Cancelled"`, sedangkan `services.js` menyetel `"Completed"`. Harusnya disamakan menjadi `"Refunded"` (SM-01, SM-02). |
| **FR-15** | Manajemen data pengguna oleh Admin (pencarian, aktivasi, nonaktifkan, hapus akun). | `services.js` (`fetchAllUsers`, `adminUpdateUserStatus`), `workspace-admin.html` | ✅ Sesuai | Admin dapat mencari pengguna, menyaring peran & status, serta mengubah status (`Active`, `Inactive`, `Deleted`) sesuai SM-06. Mencegah modifikasi akun Admin utama. |

---

## 2. Audit Business Rules (BR-01 s.d BR-17)

1. **BR-01 (Model Pembayaran Saldo Internal)**: ✅ **Sesuai**. Developer wajib top-up saldo sebelum mengunci dana bounty.
2. **BR-02 (Ketentuan Bounty)**: ✅ **Sesuai**. Proyek `Open` hanya jika data lengkap, saldo cukup, & dana `Locked`.
3. **BR-03 (Pencairan Otomatis)**: ✅ **Sesuai**. Pencairan dilakukan saat validasi Developer atau putusan Admin.
4. **BR-04 (Potongan Platform 2,5%)**: ✅ **Sesuai**. Selalu dipotong 2,5% saat pencairan bounty.
5. **BR-05 (Kebijakan Refund 100%)**: ✅ **Sesuai**. Sengketa yang dimenangkan Developer mengembalikan 100% bounty ke saldo Developer.
6. **BR-06 (Multiplisitas Klaim)**: ✅ **Sesuai**. Banyak Expert dapat mengklaim, tetapi Developer hanya menyetujui 1 Expert.
7. **BR-07 (Status Klaim Rejected Otomatis)**: ✅ **Sesuai**. Klaim lain pada proyek yang sama otomatis menjadi `Rejected`.
8. **BR-08 (Validasi Hasil - Mencegah Pencairan Draf)**: ✅ **Sesuai**. Review harus berstatus `Submitted` agar dapat divalidasi.
9. **BR-09 (Mekanisme Reputasi)**: 🔴 **Melanggar Aturan**. Kode saat ini menambah reputasi Expert bahkan ketika pencairan dilakukan via resolusi sengketa Admin (`adminResolveDispute` di `services.js` & `workspace-admin.html`).
10. **BR-10 (Durasi Premium)**: ✅ **Sesuai**. Terikat pada `premium_expiry`.
11. **BR-11 (Prioritas Showcase)**: ✅ **Sesuai**. Proyek premium aktif diurutkan paling atas.
12. **BR-13 (Hak Akses Portofolio Company)**: ✅ **Sesuai**. Perusahaan wajib memiliki langganan aktif.
13. **BR-14 (Integritas Akun & Email Unik)**: ✅ **Sesuai**. Email unik via Firebase Auth.
14. **BR-15 (Penangguhan Akun Inactive)**: ✅ **Sesuai**. Akun `Inactive` diblokir dari login di `loginUser()`.
15. **BR-16 (Verifikasi Transaksi)**: ✅ **Sesuai**. Layanan hanya diaktifkan jika transaksi `Success`.
16. **BR-17 (Mekanisme Sengketa Admin)**: ⚠️ **Sesuai Sebagian**. Sengketa ditangani Admin, tetapi antarmuka `workspace-expert.html` belum menyediakan tombol pengajuan sengketa bagi Expert.

---

## 3. Rekomendasi Tindakan Perbaikan Krusial

1. **Perbaiki Penambahan Reputasi di Dispute Admin**: Hapus `reputation_score` increment pada `adminResolveDispute` (`services.js`) dan `resolveForExpertBtn` (`workspace-admin.html`).
2. **Seragamkan Nama Koleksi `review_claims`**: Ubah seluruh referensi koleksi `claims` di `workspace-developer.html` dan `workspace-expert.html` menjadi `review_claims`.
3. **Gunakan Service Layer & Firestore Transaction**: Refactor event handler HTML agar memanggil fungsi `services.js` yang memanfaatkan `runTransaction`.
4. **Seragamkan Status Project Dispute Refund**: Setel `project_status: "Refunded"` dan `bounty_status: "Refunded"`.
5. **Tambahkan Fitur Pengajuan Sengketa untuk Expert**: Sediakan tombol/modal sengketa di `workspace-expert.html`.
