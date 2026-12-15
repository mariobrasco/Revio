# Revio Design System (`DESIGN.md`)

## 1. Identitas & Klasifikasi Sistem
- **Jenis Produk (`site-kind` / `page-type`):** `software` — Platform *code review* asinkron berbasis *escrow* dan kurasi portofolio talenta teknis.
- **Referensi Visual:** Ritme editorial kontras tinggi bergaya `#paid` (`hashtagpaid.com`) yang memadukan kanvas terang hangat (*Warm Alabaster*) dengan pita kontras gelap (*Deep Obsidian*) dan antarmuka produk nyata (*live code diff & escrow breakdown*).
- **Prinsip Anti-Slop:**
  - Tanpa warna ungu/violet atau gradasi pelangi generik.
  - Tanpa lencana *eyebrow* dekoratif di atas `<h1>` yang mengulang isi judul.
  - Tanpa emoji dekoratif pada judul, tombol, atau tabel.
  - Seluruh metrik dan angka mencerminkan aturan bisnis nyata Revio (komisi platform `2,5%`, *auto-release* `15 hari`, *Depth Score* `0–100`, 3 peran pengguna).

## 2. Token Warna
| Token | Nilai Hex | Peran Visual |
| :--- | :--- | :--- |
| `--rv-alabaster` | `#F7F5F2` | Kanvas utama halaman publik & area kerja terang |
| `--rv-stone` | `#EFECE6` | Permukaan kartu sekunder & *hover surface* lembut |
| `--rv-surface` | `#FFFFFF` | Permukaan kartu utama, modal, dan formulir terang |
| `--rv-obsidian` | `#0D0D0E` | Pita kontras gelap, panggung *login*, panel bukti, dan *footer* |
| `--rv-charcoal` | `#161618` | Kartu terangkat di atas latar *obsidian* |
| `--rv-ink` | `#0F172A` | Teks utama kontras tinggi di atas latar terang |
| `--rv-ink-muted` | `#475569` | Teks deskripsi sekunder |
| `--rv-cobalt` | `#2563EB` | Aksen interaktif tunggal (tautan aktif, fokus input, CTA sekunder) |
| `--rv-emerald` | `#047857` | Status dana *escrow* aman, validasi selesai, pencairan bersih |
| `--rv-amber` | `#B45309` | Skor reputasi, nominal *bounty*, status *Premium* & revisi |
| `--rv-rose` | `#BE123C` | Anotasi baris kode bermasalah (*diff remove*) & sengketa |

## 3. Tipografi & Skala
- **Display & Heading (`--font-heading`):** `Raleway`, bobot `700`–`800`, `letter-spacing: -0.035em`, `line-height: 1.06`.
- **Body & UI (`--font-sans`):** `Open Sans`, bobot `400`–`600`, `line-height: 1.6`.
- **Kode & Angka Tabular (`--font-mono`):** `JetBrains Mono`, `font-variant-numeric: tabular-nums` untuk seluruh nominal Rupiah, jumlah klaim, dan anotasi baris kode (`file:baris`).

## 4. Komponen Khas & Gerak (*Motion*)
- **Floating Pill Navbar (`.rv-pill-nav`):** Navigasi mengambang berbentuk kapsul di atas layar dengan transisi latar dan penanda halaman aktif.
- **Fanned Product Stage (`.rv-fan-stage`):** Tiga kartu pratinjau produk nyata (*Code Diff*, *Escrow Split*, *Verified Portfolio*) yang merespons *hover* dengan rotasi halus `0deg` dan elevasi `4px`.
- **Micro-Interactions:** Kartu tautan terangkat `-2px` (`180ms cubic-bezier(0.22, 1, 0.36, 1)`), tombol menekan `scale(0.985)` saat aktif, dan seluruh animasi otomatis berhenti saat `prefers-reduced-motion: reduce` aktif.