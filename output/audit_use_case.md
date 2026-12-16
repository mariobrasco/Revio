# Laporan Audit: Use Case Description (UC-01 s.d UC-17)

**Dokumen Acuan:** `doc/Use Case Description.txt`  
**File Kode Terkait:** `workspace-developer.html`, `workspace-expert.html`, `workspace-company.html`, `workspace-admin.html`, `login.html`, `register.html`, `browse.html`, `bounty.html`, `expert.html`, `project.html`, `js/services.js`

---

## 1. Tabel Evaluasi Kesesuaian Use Case

| UC ID | Nama Use Case | Primary Actor | Main Flow Status | Alt / Exception Flow Status | Catatan Audit Detail & Defisit |
|---|---|---|---|---|---|
| **UC-01** | Mengunggah Proyek | Developer | ✅ Sesuai | ✅ Sesuai | Formulir validasi data, penguncian bounty dari saldo, penyimpanan proyek `Open` & `Locked`, serta isolasi URL repo/sandbox di `project_secrets` berfungsi.<br>*Catatan:* Handled via inline script `workspace-developer.html` yang belum memakai `services.js` transaction. |
| **UC-02** | Melihat Showcase Proyek | Expert | ✅ Sesuai | ✅ Sesuai | Menampilkan proyek `Open` & `Locked` di showcase, mendukung sorting proyek Visibilitas Premium teratas. Menampilkan pesan jika proyek kosong. |
| **UC-03** | Mengklaim Review Proyek | Expert | ✅ Sesuai | ⚠️ Defisit Koleksi | Expert mengajukan klaim dengan pitch note. Mencegah klaim ganda per Expert.<br>*Defisit Krusial:* UI `workspace-expert.html` menulis ke koleksi Firestore `claims` alih-alih `review_claims`. |
| **UC-04** | Menyetujui Expert | Developer | ✅ Sesuai | ⚠️ Defisit Koleksi | Developer memilih 1 Expert -> klaim terpilih `Approved`, klaim lain `Rejected`. Proyek `In Review`, memberikan akses `project_secrets`.<br>*Defisit Krusial:* UI `workspace-developer.html` membaca/menulis ke `claims` alih-alih `review_claims`. |
| **UC-05** | Mengirim Hasil Review | Expert | ✅ Sesuai | ✅ Sesuai | Mengakses tautan repo/sandbox dari `project_secrets`, mengisi 4 bidang review, mendukung "Simpan Draf" (`Draft`) & "Kirim Review" (`Submitted`, proyek `Pending Validation`), notifikasi ke Developer. |
| **UC-06** | Memvalidasi Hasil Review | Developer | ✅ Sesuai | ⚠️ Rumus Reputasi | Developer memeriksa review, memvalidasi -> potong komisi 2,5%, cairkan 97,5% net ke Expert, status proyek `Completed` & bounty `Released`. Opsi "Minta Revisi" mengubah review `Needs Revision` & proyek `In Review`.<br>*Defisit:* Formula reputasi di `workspace-developer.html` memakai `depthScore` alih-alih +10 konstan. |
| **UC-08** | Menggunakan Visibilitas Premium | Developer | ✅ Sesuai | ✅ Sesuai | Memilih proyek, memilih paket (7/14/30 hari), memotong saldo, menyetel `premium_expiry`, dan mengurutkan proyek teratas di showcase. |
| **UC-09** | Mengakses Portofolio Talenta | Perusahaan | ✅ Sesuai | ✅ Sesuai | Memeriksa langganan bulanan 30 hari via `firestore.rules` & UI gate, menampilkan direktori Expert terverifikasi, studi kasus, CV PDF, dan fitur pengiriman penawaran rekrutmen (`recruitment_offers`). |
| **UC-10** | Registrasi Akun | All Roles | ✅ Sesuai | ✅ Sesuai | Registrasi Developer, Expert (dengan skill), dan Perusahaan. Email unik via Firebase Auth, password hash, status `Active`. |
| **UC-11** | Melakukan Login | All Roles | ✅ Sesuai | ✅ Sesuai | Verifikasi kredensial, memblokir akun `Inactive` ("Akun dinonaktifkan") & `Deleted`, redirect otomatis ke workspace sesuai peran. |
| **UC-12** | Mengunci Dana Bounty | Developer | ✅ Sesuai | ✅ Sesuai | Bagian dari alur unggah proyek (UC-01). Menahan dana bounty di escrow platform. Jika saldo kurang, mengarahkan ke modal Top-Up saldo. |
| **UC-13** | Menyaring Proyek | Expert | ✅ Sesuai | ✅ Sesuai | Expert dapat menyaring proyek di showcase berdasarkan kategori keahlian (HTML/CSS, JS, Python, Algoritma, dll). |
| **UC-14** | Mencairkan Dana Bounty | Developer | ✅ Sesuai | ✅ Sesuai | Terintegrasi dengan UC-06. Mengirimkan 97,5% net bounty ke saldo Expert setelah potongan komisi platform 2,5%. |
| **UC-16** | Mengelola Mekanisme Escrow | Admin | ⚠️ Defisit Putusan | ⚠️ Defisit Sengketa Expert | Dashboard Admin memantau escrow log & transaksi.<br>*Defisit Krusial:*<br>1. Putusan Release oleh Admin menambah reputasi Expert (melanggar BR-09).<br>2. Putusan Refund menyetel status `Cancelled`/`Completed` (seharusnya `Refunded`).<br>3. `workspace-expert.html` belum memiliki tombol pengajuan sengketa. |
| **UC-17** | Mengelola Data Pengguna | Admin | ✅ Sesuai | ✅ Sesuai | Admin dapat mencari pengguna, menyaring peran & status, serta mengubah status (`Active`, `Inactive`, `Deleted`). Memblokir modifikasi akun Admin utama. |

---

## 2. Temuan Lintas Flow & Interaksi

1. **Inkonsistensi Nama Koleksi Klaim**:
   - `UC-03` dan `UC-04` pada `workspace-developer.html` dan `workspace-expert.html` bertransaksi menggunakan nama koleksi Firestore `claims`.
   - Nama resmi pada dokumen dan `firestore.rules` adalah `review_claims`.

2. **Pengajuan Sengketa dari Pihak Expert (UC-16 / BR-17)**:
   - `workspace-developer.html` menyediakan tombol "Ajukan Sengketa ke Admin".
   - `workspace-expert.html` belum memiliki tombol serupa untuk menginisiasi sengketa ke Admin jika Developer menunda validasi.

3. **Inkonsistensi Status Proyek Saat Dispute Refund (UC-16)**:
   - `workspace-admin.html` set `project_status: "Cancelled"`.
   - `services.js` set `project_status: "Completed"`.
   - Spesifikasi `UC-16`, `SM-01`, dan `Sequence.txt` menentukan `project_status: "Refunded"`.
