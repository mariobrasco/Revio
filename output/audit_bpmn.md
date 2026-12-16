# Laporan Audit: Business Process Model and Notation (BPMN)

**Dokumen Acuan:** `doc/Business Process Model and Notation.txt`  
**File Kode Terkait:** `workspace-developer.html`, `workspace-expert.html`, `workspace-company.html`, `workspace-admin.html`, `login.html`, `register.html`, `browse.html`, `js/services.js`

---

## 1. Evaluasi Kesesuaian Alur Proses Bisnis BPMN

| Nama Alur BPMN | Deskripsi Alur & Aktivitas Utama | Status | Catatan Audit & Defisit |
|---|---|---|---|
| **BPMN 1: Pencarian Proyek & Persetujuan Expert** | Expert melihat showcase -> saring keahlian -> klaim review -> Developer lihat daftar klaim -> setujui 1 Expert -> sistem beri akses repo/sandbox (`project_secrets`), tolak klaim lain. | ⚠️ Sesuai Sebagian | **Sesuai:** Alur pencarian, filter, klaim, dan persetujuan berfungsi.<br>**Defisit Krusial:** Script UI pada `workspace-developer.html` dan `workspace-expert.html` bertransaksi pada koleksi `claims` alih-alih `review_claims`. |
| **BPMN 2: Review, Validasi, & Pencairan Bounty** | Expert tulis review (draf/final) -> `Pending Validation` -> Developer periksa -> jika belum sesuai, minta revisi -> jika sesuai, divalidasi -> sistem potong komisi 2,5%, cairkan 97,5% ke Expert, tambah reputasi +10, set status `Completed` & `Released`. | ✅ Sesuai | Alur lengkap penulisan review, revisi, validasi, pemotongan komisi 2,5%, pencairan 97,5% net ke Expert, dan pembaruan reputasi terimplementasi. |
| **BPMN 3: Pengelolaan Data Pengguna** | Admin buka manajemen pengguna -> cari/pilih pengguna -> ubah status (`Inactive`, `Active`, `Deleted`) -> sistem simpan & tampilkan notifikasi. | ✅ Sesuai | Terimplementasi penuh pada `workspace-admin.html` dan `adminUpdateUserStatus` di `services.js`. |
| **BPMN 4: Pengunggahan Proyek & Penguncian Bounty** | Developer isi data proyek & bounty -> validasi -> konfirmasi saldo internal -> kunci bounty (`lockBounty()`), simpan proyek (`saveProject()`), status `Open`. | ✅ Sesuai | Terimplementasi pada `workspace-developer.html` dan `lockBountyAndCreateProject` di `services.js`. |
| **BPMN 5: Registrasi & Login Pengguna** | Registrasi validasi data & keunikan email -> simpan akun (`Active`). Login verifikasi email & password -> jika `Inactive`, tolak login -> jika aktif, buat sesi & redirect sesuai peran. | ✅ Sesuai | Terimplementasi penuh pada `register.html`, `login.html`, `registerUser()`, dan `loginUser()`. |
| **BPMN 6: Pengelolaan Escrow & Penyelesaian Sengketa** | Admin buka log escrow -> pantaus arus transaksi -> jika ada sengketa, sistem tandai `Disputed` -> Admin investigasi & putuskan pencairan penuh (`Release`) atau pengembalian penuh (`Refund`). | ⚠️ Sesuai Sebagian | **Sesuai:** Dashboard memantau log escrow, sengketa ditandai `Disputed`, Admin memutuskan Release / Refund.<br>**Defisit Krusial:**<br>1. Decision Release oleh Admin menambah reputasi Expert +10 (melanggar BR-09).<br>2. Decision Refund menyetel status `Cancelled`/`Completed` (seharusnya `Refunded`).<br>3. `workspace-expert.html` belum menyediakan tombol pengajuan sengketa. |
| **BPMN 7: Pembelian Visibilitas Premium** | Developer pilih visibilitas premium -> pilih paket/durasi -> konfirmasi pembayaran -> sistem verifikasi & perbarui `premiumExpiry` -> proyek tersemat teratas di showcase. | ✅ Sesuai | Terimplementasi penuh pada `workspace-developer.html` dan `purchasePremium` di `services.js`. |
| **BPMN 8: Langganan & Akses Portofolio Talenta** | Perusahaan pilih menu Talenta -> sistem periksa `subscriptionExpiry` -> jika aktif, muat direktori -> jika tidak, proses langganan bulanan -> tampilkan daftar talenta, CV PDF & kirim penawaran kerja. | ✅ Sesuai | Terimplementasi penuh pada `workspace-company.html`, `services.js` (`subscribeCompany`, `fetchCompanyTalents`), dan `recruitment_offers`. |

---

## 2. Kesimpulan Evaluasi BPMN

Proses bisnis utama pada seluruh diagram BPMN telah berjalan selaras dengan antarmuka dan layanan Firestore. Tiga poin krusial yang memerlukan perbaikan langsung pada alur BPMN adalah:
1. Menghapus increment reputasi pada keputusan sengketa Admin (BPMN 6).
2. Menyeleraskan nama koleksi ke `review_claims` pada alur persetujuan klaim (BPMN 1).
3. Menyediakan tombol pengajuan sengketa di halaman Expert (BPMN 6).
