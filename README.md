# Revio — Marketplace Code Review Asinkron (HTML / CSS / JS + Firebase)

Rekonstruksi penuh aplikasi **Revio** menjadi aplikasi web statis berbasis **HTML5, CSS3, dan ES-Module JavaScript murni** yang terintegrasi langsung ke **Firebase** (**Firebase Authentication**, **Cloud Firestore**, **Firebase Storage**, dan **Firebase Hosting**), tanpa framework backend maupun step build wajib.

---

## Struktur Proyek

```text
revio-firebase/
├── index.html                 # Beranda marketplace (hero, kategori, shelf Expert & Bounty, jaminan escrow, alur 3 peran)
├── browse.html                # Pencarian & filter katalog Expert & Bounty terbuka
├── bounty.html                # Detail Bounty PDP (pipeline I->R->O, kalkulasi komisi 2,5%, proteksi UC-04, klaim Expert)
├── expert.html                # Detail Profil & Portofolio Expert terkurasi (gate kontak & CV UC-09)
├── portfolio.html             # Dokumen CV formal siap cetak (window.print) & unduhan PDF
├── legal.html                 # Syarat & Ketentuan serta Kebijakan Privasi
├── login.html                 # Login email/password + 5 tombol akun demo quick-seed
├── register.html              # Registrasi akun (Developer / Expert + skills / Perusahaan)
├── workspace-developer.html   # Ruang kerja Developer (Proyek Saya, Top-Up, Unggah & Kunci Bounty, Validasi/Revisi/Sengketa, Premium)
├── workspace-expert.html      # Ruang kerja Expert (Showcase Proyek, Klaim & Editor Review, Penarikan Saldo, Kurasi Portofolio & PDF)
├── workspace-company.html     # Ruang kerja Perusahaan (Paywall Langganan 30 Hari & Direktori Talenta Terkurasi)
├── workspace-admin.html       # Ruang kerja Admin (Pengawasan Escrow, Resolusi Sengketa Release/Refund, Moderasi Pengguna SM-06)
├── favicon.svg                # Ikon monokrom Revio
├── css/
│   └── styles.css             # Design system Raleway / Open Sans / JetBrains Mono + Anti-AI Slop UI
├── js/
│   ├── firebase-config.js     # Kredensial Firebase Web App Anda
│   ├── firebase.js            # Inisialisasi Firebase SDK v11.1.0 + auth & SM-06 status watcher
│   ├── domain.js              # Konstanta & fungsi domain murni (komisi 2,5%, pipeline, depth score, format Rupiah)
│   ├── services.js            # Layer transaksi Firestore, Auth, Storage, & demo auto-seeder
│   └── ui.js                  # Renderer komponen UI, header/footer adaptif, workspace shell, modal & toast
├── firebase.json              # Konfigurasi Firebase Hosting, Firestore & Storage
├── firestore.rules            # Keamanan akses per peran, SM-06, dan pemisahan project_secrets (UC-04)
├── firestore.indexes.json     # Composite index Firestore
└── storage.rules              # Batas unggah gambar proyek & CV PDF (maks. 2 MB)
```

---

## Cara Setup & Menjalankan

### 1. Siapkan Proyek di Firebase Console
1. Buat atau buka proyek di [Firebase Console](https://console.firebase.google.com/).
2. Aktifkan **Authentication** -> **Sign-in method** -> nyalakan provider **Email/Password**.
3. Aktifkan **Cloud Firestore** (buat database dalam mode produksi atau test).
4. Aktifkan **Firebase Storage** untuk unggahan gambar pratinjau proyek dan lampiran CV PDF Expert.
5. Buka **Project Settings** -> **Your apps** -> tambahkan **Web app**, lalu salin `firebaseConfig`.

### 2. Isi Konfigurasi Firebase
Buka [js/firebase-config.js](js/firebase-config.js) dan ganti placeholder `YOUR_FIREBASE_API_KEY` dan lainnya dengan nilai `firebaseConfig` proyek Anda.

### 3. Deploy Firestore & Storage Rules (Opsional via Firebase CLI)
Jika Anda menggunakan Firebase CLI (`npm install -g firebase-tools`):
```bash
firebase login
firebase use <project-id-anda>
firebase deploy --only firestore:rules,firestore:indexes,storage
```

### 4. Jalankan Secara Lokal
Karena seluruh file JavaScript menggunakan **ES Modules** (`type="module"`), buka proyek melalui server HTTP statis (bukan langsung `file://`):

```bash
# Menggunakan Node.js
npx serve .

# Atau menggunakan Python
python -m http.server 8080
```

Lalu buka `http://localhost:3000` (atau `http://localhost:8080`).

### 5. Uji Cepat dengan Akun Demo
Buka `login.html` dan klik salah satu dari 5 tombol **Akses Demo Cepat** (*Raka Developer*, *Sari Expert*, *Budi Algoritma*, *PT Teknologi Maju*, atau *Admin Revio*). Aplikasi otomatis membuat akun demo (password `123456`) dan mengisi 5 proyek contoh, klaim, hasil review, transaksi, dan notifikasi awal jika Firestore masih kosong.
