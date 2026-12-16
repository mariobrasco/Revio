# Laporan Audit: State Machine Diagram (SM-01 s.d SM-06)

**Dokumen Acuan:** `doc/State Machine.txt`  
**File Kode Terkait:** `js/services.js`, `workspace-developer.html`, `workspace-expert.html`, `workspace-admin.html`, `login.html`

---

## 1. Evaluasi State Machine Per-Objek

### SM-01: Project (projectStatus)
- **State Didefinisikan:** `Open`, `In Review`, `Pending Validation`, `Disputed`, `Completed`, `Refunded`.
- **Transisi dalam Kode:**
  - `Initial -> Open`: `confirmBounty()` saat unggah proyek. (✅ Sesuai)
  - `Open -> In Review`: `approveExpert()` saat menyetujui Expert. (✅ Sesuai)
  - `In Review -> Pending Validation`: `submitReview()` saat mengirim hasil review. (✅ Sesuai)
  - `Pending Validation -> In Review`: `returnForRevision()` saat meminta revisi. (✅ Sesuai)
  - `Pending Validation -> Completed`: `validateReview()` saat divalidasi Developer. (✅ Sesuai)
  - `Pending Validation -> Disputed`: `raiseDispute()` saat sengketa diajukan. (✅ Sesuai)
  - `Disputed -> Completed`: `decideDispute()` keputusan Cairkan oleh Admin. (✅ Sesuai)
  - `Disputed -> Refunded`: `decideDispute()` keputusan Kembalikan oleh Admin. (🔴 **Discrepancy**)
    - *Temuan:* `workspace-admin.html` set `project_status: "Cancelled"`, `services.js` set `project_status: "Completed"`.
    - *Solusi:* Harus diubah menjadi `"Refunded"`.

---

### SM-02: Project (bountyStatus)
- **State Didefinisikan:** `Locked`, `Disputed`, `Released`, `Refunded`.
- **Transisi dalam Kode:**
  - `Initial -> Locked`: Penguncian bounty dari saldo Developer. (✅ Sesuai)
  - `Locked -> Released`: Pencairan 97,5% net ke Expert + pemotongan komisi 2,5% + penambahan reputasi +10 saat divalidasi Developer. (✅ Sesuai)
  - `Locked -> Disputed`: Pembekuan dana bounty saat sengketa diajukan. (✅ Sesuai)
  - `Disputed -> Released`: Decision Cairkan oleh Admin. (🔴 **Discrepancy**)
    - *Temuan:* Dokumen SM-02 C2 transisi 7 menegaskan bahwa pada keputusan Cairkan oleh Admin, `reputation_score` Expert **TIDAK diperbarui** (karena Developer tidak melakukan validasi). Namun `services.js` & `workspace-admin.html` saat ini menambahkan reputasi +10.
    - *Solusi:* Hapus penambahan reputasi pada resolusi sengketa Admin.
  - `Disputed -> Refunded`: Decision Kembalikan oleh Admin -> refund 100% ke Developer balance. (✅ Sesuai)

---

### SM-03: ReviewClaim (claimStatus)
- **State Didefinisikan:** `Pending`, `Approved`, `Rejected`.
- **Transisi dalam Kode:**
  - `Initial -> Pending`: `submitClaim()` oleh Expert. (✅ Sesuai)
  - `Pending -> Approved`: `approveClaim()` untuk Expert terpilih. (✅ Sesuai)
  - `Pending -> Rejected`: Otomatis untuk klaim Expert lain pada proyek yang sama. (✅ Sesuai)
- **Defisit Krusial:** UI HTML bertransaksi pada koleksi `claims` alih-alih `review_claims`.

---

### SM-04: ReviewResult (reviewStatus)
- **State Didefinisikan:** `Draft`, `Submitted`, `Needs Revision`, `Validated`, `Closed`.
- **Transisi dalam Kode:**
  - `Initial -> Draft` / `Draft -> Draft`: `saveDraft()`. (✅ Sesuai)
  - `Draft -> Submitted` / `Initial -> Submitted`: `submitReview()`. (✅ Sesuai)
  - `Submitted -> Needs Revision`: `requestRevision()`. (✅ Sesuai)
  - `Submitted / Needs Revision -> Validated`: `validateReview()`. (✅ Sesuai)
  - `Submitted -> Closed`: `decideDispute()` saat sengketa diputuskan. (✅ Sesuai)

---

### SM-05: Transaction (transactionStatus)
- **State Didefinisikan:** `Pending`, `Success`, `Failed`.
- **Transisi dalam Kode:**
  - Dipakai untuk Top-Up, Visibilitas Premium, dan Langganan Bulanan. (✅ Sesuai)

---

### SM-06: User (accountStatus)
- **State Didefinisikan:** `Active`, `Inactive`, `Deleted`.
- **Transisi dalam Kode:**
  - `Initial -> Active`: Registrasi pengguna baru. (✅ Sesuai)
  - `Active -> Inactive`: Admin menonaktifkan akun. (✅ Sesuai)
  - `Inactive -> Active`: Admin mengaktifkan kembali akun. (✅ Sesuai)
  - `Active / Inactive -> Deleted`: Admin menghapus akun. (✅ Sesuai)
  - Login akun `Inactive` diblokir dengan pesan "Akun dinonaktifkan". (✅ Sesuai)

---

## 2. Tabel Matriks Perbaikan State Machine

| Objek | Event | State Awal | State Akhir | Isu Kode Saat Ini | Tindakan Perbaikan |
|---|---|---|---|---|---|
| `Project (projectStatus)` | `decideDispute()` [Kembalikan] | `Disputed` | `Refunded` | Set `Cancelled` / `Completed` | Ubah menjadi `project_status: "Refunded"` |
| `Project (bountyStatus)` | `decideDispute()` [Cairkan] | `Disputed` | `Released` | Menambah `reputation_score` Expert +10 | Hapus increment reputasi pada sengketa Admin |
| `ReviewClaim (claimStatus)` | `submitClaim()` / `approveExpert()` | `Pending` | `Approved` / `Rejected` | Menulis ke nama koleksi `claims` | Ubah nama koleksi ke `review_claims` |
