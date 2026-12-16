# Laporan Audit: Deployment Diagram & Risk Mitigation

**Dokumen Acuan:** `doc/Deployment.txt`  
**File Kode Terkait:** `js/services.js`, `js/firebase.js`, `firestore.rules`, `workspace-developer.html`, `workspace-expert.html`, `workspace-admin.html`

---

## 1. Pemetaan Arsitektur & Artefak Deployment

| Node / Environment | Artefak | Komponen Terkait | Implemetasi Proyek saat ini | Status |
|---|---|---|---|---|
| **Client Browser** (Desktop / Mobile) | `revio-web` | HTML, CSS, client-side JS (`ui.js`) | Halaman HTML5 & CSS modern responsif dengan komponen antarmuka terpusat. | ✅ Sesuai |
| **Application Server** | `revio-api.jar` / JS Services | Business logic (`services.js`, `domain.js`, `firebase.js`) | ES Modules JavaScript terpusat di `js/services.js` mengelola logika bisnis & integrasi Firebase. | ✅ Sesuai |
| **Database Server** | Firestore Database | Schema & Persistensi Data (`firestore.rules`) | Google Cloud Firestore dengan Aturan Keamanan (`firestore.rules`) terproteksi per dokumen/peran. | ✅ Sesuai |
| **Payment Gateway** | Internal Wallet + Payment Gateway Simulation | `recordTransaction`, `topUpBalance` | Menggunakan saldo internal Revio untuk escrow bounty & simulasi transaksi payment gateway. | ✅ Sesuai |
| **Notification Provider** | In-app Notification Service | `createNotification`, `fetchUserNotifications` | Koleksi `notifications` di Firestore mengirimkan notifikasi waktu nyata antar pengguna. | ✅ Sesuai |

---

## 2. Audit Mitigasi Risiko Transaksi & Transaksi Atomik (ACID)

| Skenario Risiko | Dampak / Kerentanan | Mitigasi Dokumen | Implementasi Kode (`services.js`) | Evaluasi pada Workspace Script HTML |
|---|---|---|---|---|
| **Koneksi terputus saat pengunggahan proyek (UC-01 / UC-12)** | Bounty terkunci tapi proyek belum tersimpan (data ganda). | Transaksi atomik: potong saldo & buat proyek dalam 1 transaksi; tombol submit disabled. | `lockBountyAndCreateProject` menggunakan `runTransaction(db, ...)` untuk potong balance & set `projects` + `project_secrets` secara atomik. | ⚠️ **Isu:** `workspace-developer.html` melakukan `addDoc`/`setDoc`/`updateDoc` manual terpisah (non-atomik) tanpa memanggil `lockBountyAndCreateProject`. |
| **Koneksi terputus saat pencairan bounty (UC-14)** | `bounty_status` Released tapi `project_status` masih Pending Validation. | ACID Transaction: validasi review, transfer 97,5% ke Expert, update reputasi, dan ubah status proyek dalam 1 transaksi. | `validateReview` menggunakan `runTransaction(db, ...)` untuk update `review_results`, `users` (balance & reputasi), dan `projects` (`Completed` & `Released`) secara atomik. | ⚠️ **Isu:** `workspace-developer.html` melakukan `updateDoc` manual terpisah (non-atomik) tanpa memanggil `validateReview`. |
| **Race condition saat persetujuan klaim (UC-04)** | Dua Expert disetujui bersamaan pada proyek yang sama. | Single winner transaction: set klaim terpilih `Approved`, klaim lain `Rejected`, proyek `In Review`. | `approveClaim` menggunakan `runTransaction(db, ...)` memeriksa `project_status == 'Open'`, mengesahkan 1 klaim dan menolak klaim lain. | ⚠️ **Isu:** `workspace-developer.html` melakukan update manual tanpa `runTransaction`. |
| **Concurrency pada penarikan saldo Expert** | Penarikan ganda (*double withdrawal*) jika tombol diklik berulang kali. | Lock balance & kurangi saldo dalam 1 transaksi. | `withdrawExpertBalance` menggunakan `runTransaction(db, ...)` memeriksa saldo > 0 dan mengosongkan saldo secara atomik. | ✅ **Sesuai:** `workspace-expert.html` memproses penarikan secara terkontrol. |

---

## 3. Rekomendasi Pemenuhan Arsitektur Deployment

Untuk memenuhi prinsip **ACID Transaction & Rollback** yang diwajibkan pada `Deployment.txt`:
1. Seluruh event handler pada UI HTML (`workspace-developer.html`, `workspace-expert.html`, `workspace-admin.html`) **WAJIB direfactor** untuk memanggil fungsi terpusat dari `js/services.js` yang memanfaatkan Firestore `runTransaction`.
2. Tombol submit pada seluruh modal transaksi (unggah proyek, validasi review, persetujuan klaim, top-up, penarikan saldo) harus di-disable selama proses berlangsung untuk mencegah *double submit*.
