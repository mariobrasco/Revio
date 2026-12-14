<?php

namespace Database\Seeders;

use App\Models\Notification;
use App\Models\Project;
use App\Models\ReviewClaim;
use App\Models\ReviewResult;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $dev = User::create([
            'name' => 'Raka Developer',
            'email' => 'dev@revio.id',
            'password' => '123456',
            'role' => 'Developer',
            'account_status' => 'Active',
            'balance' => 2000000,
        ]);

        $expert1 = User::create([
            'name' => 'Sari Expert',
            'email' => 'expert@revio.id',
            'password' => '123456',
            'role' => 'Expert',
            'account_status' => 'Active',
            'balance' => 0,
            'reputation_score' => 40,
            'skills' => ['JavaScript', 'HTML/CSS'],
            'portfolio_headline' => 'Frontend & UI Architecture Reviewer · 3 Tahun Pengalaman',
            'portfolio_bio' => 'Spesialis audit kode HTML5 semantik, aksesibilitas antarmuka, dan arsitektur JavaScript modern.',
            'portfolio_link' => 'https://github.com/sari-expert',
            'contact_email' => 'expert@revio.id',
            'contact_phone' => '+62 812-3456-7890',
            'portfolio_public' => true,
        ]);

        $expert2 = User::create([
            'name' => 'Budi Algoritma',
            'email' => 'budi@revio.id',
            'password' => '123456',
            'role' => 'Expert',
            'account_status' => 'Active',
            'balance' => 390000,
            'reputation_score' => 75,
            'skills' => ['Python', 'Algoritma'],
            'portfolio_headline' => 'Backend Engineer & Algorithm Specialist',
            'portfolio_bio' => 'Berpengalaman dalam optimasi kompleksitas waktu/memori, REST API Python, dan pengujian edge-case.',
            'portfolio_link' => 'https://github.com/budi-algo',
            'contact_email' => 'budi@revio.id',
            'contact_phone' => '+62 821-9876-5432',
            'portfolio_public' => true,
        ]);

        $company = User::create([
            'name' => 'PT Teknologi Maju',
            'email' => 'company@revio.id',
            'password' => '123456',
            'role' => 'Perusahaan',
            'account_status' => 'Active',
            'subscription_expiry' => null,
        ]);

        $admin = User::create([
            'name' => 'Admin Revio',
            'email' => 'admin@revio.id',
            'password' => '123456',
            'role' => 'Admin',
            'account_status' => 'Active',
        ]);

        // Project 1: Open with 2 competing claims (UC-03, UC-04)
        $p1 = Project::create([
            'developer_id' => $dev->id,
            'title' => 'Landing page toko kopi',
            'repository_link' => 'https://github.com/raka/landing-kopi',
            'sandbox_link' => 'https://codesandbox.io/s/landing-kopi',
            'skill_category' => 'HTML/CSS',
            'bounty_amount' => 150000,
            'project_status' => 'Open',
            'bounty_status' => 'Locked',
            'locked_date' => now()->subDays(2),
        ]);

        ReviewClaim::create([
            'project_id' => $p1->id,
            'expert_id' => $expert1->id,
            'claim_status' => 'Pending',
            'pitch_note' => 'Siap mengaudit layout responsif, kontras warna, dan struktur CSS.',
        ]);

        ReviewClaim::create([
            'project_id' => $p1->id,
            'expert_id' => $expert2->id,
            'claim_status' => 'Pending',
            'pitch_note' => 'Saya akan memeriksa performa rendering aset dan struktur DOM.',
        ]);

        // Project 2: Premium Pinned Project (UC-08, FR-08)
        $p2 = Project::create([
            'developer_id' => $dev->id,
            'title' => 'Kalkulator cicilan KPR & simulasi bunga',
            'repository_link' => 'https://github.com/raka/kalkulator-cicilan',
            'sandbox_link' => 'https://codesandbox.io/s/kalkulator-cicilan',
            'skill_category' => 'JavaScript',
            'bounty_amount' => 250000,
            'project_status' => 'Open',
            'bounty_status' => 'Locked',
            'premium_expiry' => now()->addDays(5),
            'locked_date' => now()->subDay(),
        ]);

        ReviewClaim::create([
            'project_id' => $p2->id,
            'expert_id' => $expert1->id,
            'claim_status' => 'Pending',
            'pitch_note' => 'Akan menguji presisi floating-point perhitungan bunga anuitas.',
        ]);

        // Project 3: Open Algoritma Project
        $p3 = Project::create([
            'developer_id' => $dev->id,
            'title' => 'Pencari rute terpendek Dijkstra & A*',
            'repository_link' => 'https://github.com/raka/shortest-path',
            'sandbox_link' => 'https://codesandbox.io/s/shortest-path',
            'skill_category' => 'Algoritma',
            'bounty_amount' => 300000,
            'project_status' => 'Open',
            'bounty_status' => 'Locked',
            'locked_date' => now()->subHours(18),
        ]);

        ReviewClaim::create([
            'project_id' => $p3->id,
            'expert_id' => $expert2->id,
            'claim_status' => 'Pending',
        ]);

        // Project 4: Pending Validation (UC-05 Submitted -> UC-06 Ready for Developer Validation)
        $p4 = Project::create([
            'developer_id' => $dev->id,
            'expert_id' => $expert1->id,
            'title' => 'Form validasi pendaftaran multi-step',
            'repository_link' => 'https://github.com/raka/form-validasi',
            'sandbox_link' => 'https://codesandbox.io/s/form-validasi',
            'skill_category' => 'JavaScript',
            'bounty_amount' => 200000,
            'project_status' => 'Pending Validation',
            'bounty_status' => 'Locked',
            'locked_date' => now()->subDays(3),
        ]);

        $claim4 = ReviewClaim::create([
            'project_id' => $p4->id,
            'expert_id' => $expert1->id,
            'claim_status' => 'Approved',
        ]);

        ReviewResult::create([
            'project_id' => $p4->id,
            'review_claim_id' => $claim4->id,
            'expert_id' => $expert1->id,
            'annotation' => 'Baris 24 pada `validator.js`: regex email `/\S+@\S+/` terlalu longgar sehingga domain tanpa TLD lolos.',
            'comment' => 'Struktur komponen form sudah rapi dan modular, namun validasi sisi klien antar-step belum sinkron ketika pengguna menekan tombol kembali.',
            'problem_identification' => "Input email 'a@b' lolos validasi klien.
State error tidak di-reset saat berpindah langkah.",
            'improvement_suggestion' => "Gunakan satu fungsi terpusat `validateStep(stepIndex)` sebelum transisi.
Perketat pola validasi email dan tampilkan pesan error per-field.",
            'sandbox_fork_link' => 'https://codesandbox.io/s/form-validasi-fork-sari',
            'review_status' => 'Submitted',
            'submit_date' => now()->subHours(2),
        ]);

        // Project 5: Completed & Bounty Released (UC-06, UC-07, UC-14, UC-15)
        $p5 = Project::create([
            'developer_id' => $dev->id,
            'expert_id' => $expert2->id,
            'title' => 'API kasir sederhana & manajemen stok',
            'repository_link' => 'https://github.com/raka/api-kasir',
            'sandbox_link' => 'https://codesandbox.io/s/api-kasir',
            'skill_category' => 'Python',
            'bounty_amount' => 400000,
            'project_status' => 'Completed',
            'bounty_status' => 'Released',
            'locked_date' => now()->subDays(5),
            'released_date' => now()->subDay(),
            'commission_amount' => 10000, // 2.5% of 400,000
        ]);

        $claim5 = ReviewClaim::create([
            'project_id' => $p5->id,
            'expert_id' => $expert2->id,
            'claim_status' => 'Approved',
        ]);

        ReviewResult::create([
            'project_id' => $p5->id,
            'review_claim_id' => $claim5->id,
            'expert_id' => $expert2->id,
            'annotation' => 'Endpoint `POST /checkout` di `main.py:88` belum membungkus pengurangan stok dalam database transaction.',
            'comment' => 'Endpoint transaksi bersih, terstruktur, dan mudah dibaca dengan pemisahan layer service yang baik.',
            'problem_identification' => "Tidak ada pengecekan stok minus saat checkout konkuren.
Status HTTP 500 muncul ketika payload item kosong.",
            'improvement_suggestion' => "Gunakan row-level locking (`SELECT ... FOR UPDATE`) saat mengurangi stok produk.
Tambahkan validasi Pydantic untuk memastikan daftar item minimal berisi 1 elemen.",
            'review_status' => 'Validated',
            'submit_date' => now()->subDays(2),
            'validated_date' => now()->subDay(),
        ]);

        // Transactions history
        Transaction::create([
            'user_id' => $dev->id,
            'project_id' => $p5->id,
            'transaction_type' => 'Kunci Bounty',
            'amount' => 400000,
            'payment_method' => 'Escrow System',
            'transaction_status' => 'Success',
            'notes' => 'Escrow terkunci untuk proyek "API kasir sederhana & manajemen stok"',
        ]);

        Transaction::create([
            'user_id' => $expert2->id,
            'project_id' => $p5->id,
            'transaction_type' => 'Pencairan Bounty',
            'amount' => 390000,
            'payment_method' => 'Escrow System',
            'transaction_status' => 'Success',
            'notes' => 'Pencairan bounty "API kasir sederhana & manajemen stok" (Komisi platform: Rp 10.000)',
        ]);

        Transaction::create([
            'user_id' => $dev->id,
            'project_id' => $p2->id,
            'transaction_type' => 'Visibilitas Premium',
            'amount' => 25000,
            'payment_method' => 'QRIS',
            'transaction_status' => 'Success',
            'duration_days' => 7,
            'notes' => 'Paket Boost 7 Hari untuk proyek "Kalkulator cicilan KPR & simulasi bunga"',
        ]);

        // Initial Notifications
        Notification::create([
            'user_id' => $dev->id,
            'message' => 'Hasil review untuk "Form validasi pendaftaran multi-step" telah dikirim oleh Sari Expert. Silakan validasi.',
            'link' => '/developer/projects',
            'is_read' => false,
        ]);

        Notification::create([
            'user_id' => $dev->id,
            'message' => '2 Expert mengajukan klaim pada proyek "Landing page toko kopi".',
            'link' => '/developer/projects',
            'is_read' => false,
        ]);
    }
}
