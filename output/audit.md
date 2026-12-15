# Laporan Audit Kesesuaian Proyek Revio vs Dokumen Spesifikasi

**Tanggal Audit:** 15 Desember 2026  
**Target Proyek:** Aplikasi Web Marketplace Code Review Asinkron (Revio)  
**Dokumen Acuan:** `Functional Requirement.txt`, `Use Case Description.txt`, `Sequence.txt`, `State Machine.txt`, `Class.txt`, `Deployment.txt`, `Component.txt`, `Business Process Model and Notation.txt`

---

## 1. Ringkasan Eksekutif

Proyek **Revio** (HTML5, CSS3, ES Modules JavaScript + Firebase Authentication, Cloud Firestore, Firebase Storage) telah diuji dan dibandingkan secara komprehensif dengan seluruh dokumen spesifikasi teknis dan diagram UML.

Secara umum, **sebagian besar fitur utama (FR-01 hingga FR-15)** telah diimplementasikan dengan baik. Namun, ditemukan beberapa **inkonsistensi teknis krusial**, pelanggaran Aturan Bisnis (*Business Rules*), ketidaksesuaian nama koleksi Firestore, serta tidak digunakannya transaksi atomik (*ACID*) pada alur kerja utama UI.

Daftar temuan dikelompokkan menjadi dua kategori:
1. **Fitur & Flow yang Sudah Sesuai (Compliant)**
2. **Ketidaksesuaian & Defisit Fitur (Non-Compliant)** yang dipilah menjadi **🔴 Krusial (Wajib Diperbaiki)** dan **🟡 Minor / Dokumentasi**.

---

## 2. Fitur & Flow yang Sudah Sesuai (Compliant)

| Kode FR | Nama Fitur / Flow | Status | Catatan Kesesuaian |
|---|---|---|---|
| **FR-01 / UC-01 / UC-12** | Mengunggah Proyek & Kunci Escrow | ✅ Sesuai | Judul, deskripsi, kategori, dan nominal bounty divalidasi. Tautan repositori & sandbox disimpan terisolasi di `project_secrets`. Dana bounty dipotong dari saldo Developer dan berstatus `Open` & `Locked`. |
| **FR-02 / UC-02 / UC-13** | Showcase & Filter Proyek | ✅ Sesuai | Proyek `Open` & `Locked` tampil di showcase. Filter keahlian berfungsi. Proyek Visibilitas Premium diurutkan paling atas (BR-11). |
| **FR-03 / UC-03** | Mengklaim Review Proyek | ✅ Sesuai | Expert dapat mengajukan klaim ulasan beserta pitch note. Mengizinkan banyak klaim pada 1 proyek (BR-06) dan mencegah klaim ganda dari Expert yang sama. |
| **FR-04 / UC-04** | Menyetujui Expert | ✅ Sesuai | Developer memilih 1 Expert -> klaim terpilih `Approved`, klaim lain otomatis `Rejected` (BR-07, SM-03). Proyek berpindah ke `In Review` dan memberikan akses `project_secrets` ke Expert terpilih. Notifikasi dikirimkan. |
| **FR-05 / UC-05** | Mengirim Hasil Review | ✅ Sesuai | Expert dapat menyimpan draf (`Draft`) atau mengirim final (`Submitted`). Menyimpan anotasi baris kode, komentar arsitektur, identifikasi bug, dan saran perbaikan. Status proyek berubah menjadi `Pending Validation`. |
| **FR-06 / FR-07 / UC-06 / UC-14** | Validasi Review & Potongan Komisi 2,5% | ✅ Sesuai | Validasi Developer memotong komisi platform 2,5% (FR-07, BR-04) dan mencairkan 97,5% dana bersih ke Expert, memperbarui reputasi (+10), mengubah status proyek menjadi `Completed` & bounty `Released`. |
| **FR-08 / UC-08** | Visibilitas Premium | ✅ Sesuai | Developer dapat membeli paket boost 7/14/30 hari. Menyetel `premium_expiry`, menampilkan badge prioritas, dan mengurutkan teratas di showcase. |
| **FR-09 / UC-09** | Akses Portofolio Talenta (Company) | ✅ Sesuai | Langganan 30 hari Perusahaan memverifikasi masa aktif via `firestore.rules` & UI gate sebelum membuka kontak privat & CV PDF Expert terverifikasi. Perusahaan dapat mengirim tawaran rekrutmen. |
| **FR-10 / UC-10** | Registrasi Akun | ✅ Sesuai | Mendukung peran Developer, Expert (dengan skill), dan Perusahaan. Email unik, enkripsi/hash via Firebase Auth, status awal `Active`. |
| **FR-11 / UC-11** | Melakukan Login | ✅ Sesuai | Login email & password. Memblokir akun `Inactive` ("Akun dinonaktifkan") dan `Deleted`. Pengarahan otomatis sesuai peran. |
| **FR-13** | Pembayaran & Log Transaksi | ✅ Sesuai | Mencatat seluruh jenis transaksi (Top-Up, Premium, Langganan, Escrow, Pencairan, Refund). |
| **FR-14 / UC-16** | Pengawasan Escrow & Mediasi Sengketa Admin | ✅ Sesuai | Dashboard Admin memantau escrow log & transaksi. Resolusi sengketa mendukung pilihan `Release` (cair ke Expert + komisi 2,5%) dan `Refund` (100% kembali ke saldo Developer per BR-05). |
| **FR-15 / UC-17** | Manajemen Pengguna Admin | ✅ Sesuai | Admin dapat mencari pengguna, menyaring peran & status, serta mengubah status akun (`Active`, `Inactive`, `Deleted`) sesuai SM-06. Mencegah modifikasi akun Admin utama. |

---

## 3. Ketidaksesuaian & Defisit Fitur (Non-Compliant)

### 🔴 TEMUAN KRUSIAL (Wajib Diperbaiki)

1. **Penambahan Reputasi Expert Saat Admin Memutuskan Sengketa "Release" (Pelanggaran BR-09 & SM-02)**
   - **Deskripsi Masalah:** Berdasarkan **BR-09** ("Skor reputasi Expert hanya akan bertambah setelah Developer memvalidasi review...") dan **SM-02 (Transisi 7)**, reputasi Expert *tidak boleh diperbarui* apabila pencairan bounty dilakukan melalui resolusi sengketa oleh Admin (karena Developer tidak melakukan validasi).
   - **Kondisi Kode Saat Ini:** Pada `js/services.js` (`adminResolveDispute`) dan `workspace-admin.html` (`resolveForExpertBtn`), penambahan skor reputasi (`reputation_score + 10`) tetap dieksekusi saat Admin memilih `Release`.
   - **Dampak:** Melanggar Business Rules BR-09 dan State Machine SM-02.
   - **Rekomendasi Perbaikan:** Hapus pembaruan `reputation_score` pada fungsi resolusi sengketa Admin.

2. **Mismatch Nama Koleksi Firestore: `claims` vs `review_claims` (Kerentanan Aturan Keamanan & Inkonsistensi Data)**
   - **Deskripsi Masalah:** Dokumen `Class.txt`, `firestore.rules`, dan `services.js` menetapkan nama koleksi Firestore adalah `review_claims`. Namun script pada `workspace-developer.html` dan `workspace-expert.html` melakukan pembacaan dan penulisan ke nama koleksi `claims`.
   - **Dampak:** `firestore.rules` terkonfigurasi memproteksi `review_claims`. Operasi pada `claims` menyebabkan inkonsistensi data dengan `services.js` dan berpotensi gagal atau tidak terproteksi dengan benar.
   - **Rekomendasi Perbaikan:** Ubah seluruh penggunaan nama koleksi pada HTML workspace script dari `claims` menjadi `review_claims`.

3. **Bypass Service Layer (`services.js`) & Pengabaian Transaksi Atomik (Pelanggaran ACID & Deployment.txt)**
   - **Deskripsi Masalah:** Dokumen `Deployment.txt` dan `Component.txt` mewajibkan penggunaan transaksi atomik (ACID) pada penguncian escrow, top-up saldo, validasi review, dan resolusi sengketa untuk mencegah data finansial inkonsisten jika koneksi terputus.
   - **Kondisi Kode Saat Ini:** HTML workspace scripts (`workspace-developer.html`, `workspace-expert.html`, `workspace-admin.html`) melakukan eksekusi `updateDoc` / `addDoc` manual secara langsung tanpa memanggil fungsi terpusat dari `js/services.js` (`lockBountyAndCreateProject`, `topUpBalance`, `approveClaim`, `validateReview`, `adminResolveDispute`).
   - **Dampak:** Risiko hilangnya konsistensi data finansial jika terjadi *network failure* di tengah langkah operasi (misal: proyek berstatus Completed namun saldo Expert belum bertambah).
   - **Rekomendasi Perbaikan:** Refactor event handler pada HTML workspace agar konsisten menggunakan fungsi dari `js/services.js` yang memanfaatkan Firestore `runTransaction`.

4. **Inkonsistensi Status Proyek Saat Sengketa Diputuskan "Refund"**
   - **Deskripsi Masalah:** Dokumen **SM-01 (Transisi 10)**, **SM-02 (Transisi 8)**, dan **Sequence UC-16** menetapkan bahwa saat keputusan sengketa adalah Refund, `bounty_status` menjadi `Refunded` dan `project_status` menjadi `Refunded`.
   - **Kondisi Kode Saat Ini:** Pada `workspace-admin.html` set `project_status: "Cancelled"`, sedangkan pada `services.js` set `project_status: "Completed"`. Terjadi bentrokan antar-file dan dengan dokumen spesifikasi.
   - **Rekomendasi Perbaikan:** Disamakan menjadi `project_status: "Refunded"` dan `bounty_status: "Refunded"`.

5. **Ketidakadaan Fitur Pengajuan Sengketa dari Sisi Expert (UC-16 / BR-17)**
   - **Deskripsi Masalah:** Berdasarkan **BR-17** dan **UC-16**, perselisihan dapat terjadi dari pihak Developer maupun Expert. Antarmuka Developer sudah memiliki tombol sengketa, namun pada `workspace-expert.html` belum ada tombol/fitur bagi Expert untuk menginisiasi pengajuan sengketa ke Admin saat terjadi penundaan/penolakan validasi dari Developer.
   - **Dampak:** Flow sengketa dari sisi Expert tidak dapat dijalankan dari antarmuka pengguna.
   - **Rekomendasi Perbaikan:** Tambahkan tombol "Ajukan Sengketa ke Admin" di `workspace-expert.html` pada proyek aktif yang sedang diaudit.

---

### 🟡 TEMUAN MINOR / DOKUMENTASI (Temuan D-01 s.d D-19)

- **D-01 s.d D-19 (Catatan UML & Pemetaan Traceability):** Terdapat beberapa catatan penyesuaian teoritis pada dokumen `State Machine.txt` (seperti pemetaan FR-13 pada tabel use case, penambahan daftar enum status di Class Diagram, dll) yang bersifat dokumentatif dan tidak mengganggu fungsi utama aplikasi jika perbaikan krusial di atas telah diterapkan.

---

## 4. Kesimpulan & Langkah Selanjutnya

Aplikasi **Revio** sudah sangat mendekati 100% kesesuaian dengan dokumen spesifikasi. Dengan memfokuskan perbaikan pada **5 Isu Krusial** di atas, proyek akan sejalan penuh (*fully aligned*) dengan seluruh *Business Rules*, *Use Cases*, *Sequence Diagrams*, dan *State Machines* yang ada di dalam dokumen acuan.
