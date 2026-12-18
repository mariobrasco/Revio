import { initializeApp, deleteApp } from "https://www.gstatic.com/firebasejs/11.1.0/firebase-app.js";
import {
    getAuth,
    createUserWithEmailAndPassword,
    signInWithEmailAndPassword,
    signOut
} from "https://www.gstatic.com/firebasejs/11.1.0/firebase-auth.js";
import {
    getFirestore,
    collection,
    doc,
    getDoc,
    getDocs,
    addDoc,
    setDoc,
    updateDoc,
    deleteDoc,
    query,
    where,
    orderBy,
    limit,
    runTransaction,
    serverTimestamp,
    Timestamp,
    writeBatch
} from "https://www.gstatic.com/firebasejs/11.1.0/firebase-firestore.js";
import {
    ref as storageRef,
    uploadBytes,
    getDownloadURL,
    deleteObject
} from "https://www.gstatic.com/firebasejs/11.1.0/firebase-storage.js";
import { auth, db, storage, requireFirebase } from "./firebase.js";
import { firebaseConfig } from "./firebase-config.js";
import {
    SKILLS, PREMIUM_PACKAGES, MONTHLY_SUBSCRIPTION_PRICE, calculateCommission,
    netBountyAmount, checkSubscription, isPremiumActive, isFutureTimestamp,
    isValidHttpUrl, formatRupiah, toDate, toMillis,
    AUDIT_DEADLINE_MS, isAuditDeadlineExpired, formatDeadlineCountdown
} from "./domain.js";

/* ==========================================================================
   Notification Helpers
   ========================================================================== */
export async function createNotification(userId, message, link = null, title = "Pemberitahuan Sistem") {
    requireFirebase();
    await addDoc(collection(db, "notifications"), {
        recipient_id: userId,
        actor_id: "system",
        actor_name: "Sistem Revio",
        actor_role: "Sistem",
        type: "system",
        title,
        body: message,
        detail_text: "",
        link: link || "",
        is_read: false,
        created_at: serverTimestamp()
    });
}

export async function notifyAdmins(message, link = null) {
    requireFirebase();
    const q = query(
        collection(db, "users"),
        where("role", "==", "Admin"),
        where("account_status", "==", "Active")
    );
    const snap = await getDocs(q);
    await Promise.all(snap.docs.map((d) => createNotification(d.id, message, link)));
}

export async function fetchUserNotifications(userId) {
    requireFirebase();
    const q = query(collection(db, "notifications"), where("user_id", "==", userId));
    const snap = await getDocs(q);
    return snap.docs
        .map((d) => ({ id: d.id, ...d.data() }))
        .sort((a, b) => (toDate(b.created_at)?.getTime() || 0) - (toDate(a.created_at)?.getTime() || 0))
        .slice(0, 20);
}

export async function markAllNotificationsRead(userId) {
    requireFirebase();
    const q = query(
        collection(db, "notifications"),
        where("user_id", "==", userId),
        where("is_read", "==", false)
    );
    const snap = await getDocs(q);
    const batch = writeBatch(db);
    snap.docs.forEach((d) => batch.update(d.ref, { is_read: true }));
    await batch.commit();
}

/* ==========================================================================
   7-Day Audit Deadline & Auto-Disqualification Engine
   ========================================================================== */
export async function autoDisqualifyExpiredAudits() {
    requireFirebase();
    const inReviewSnap = await getDocs(
        query(collection(db, "projects"), where("project_status", "==", "In Review"))
    );
    if (inReviewSnap.empty) return [];

    const nowMs = Date.now();
    const updatedProjectIds = [];

    for (const pDoc of inReviewSnap.docs) {
        const project = { id: pDoc.id, ...pDoc.data() };
        let deadlineMs = toMillis(project.review_deadline);
        if (!deadlineMs && project.accepted_at) {
            deadlineMs = toMillis(project.accepted_at) + AUDIT_DEADLINE_MS;
        }
        if (!deadlineMs || nowMs <= deadlineMs) continue;

        const expertId = project.expert_id || project.approved_expert_id;
        if (!expertId) continue;
        const expertName = project.expert_name || project.approved_expert_name || "Expert";

        // Review yang sudah dikirim oleh Expert terpilih menghentikan diskualifikasi
        const revSnap = await getDocs(
            query(
                collection(db, "review_results"),
                where("project_id", "==", project.id),
                where("expert_id", "==", expertId)
            )
        );
        const hasSubmitted = revSnap.docs.some((d) =>
            ["Submitted", "Pending Validation", "Validated"].includes(String(d.data()?.review_status || ""))
        );
        if (hasSubmitted) continue;

        const claimsSnap = await getDocs(
            query(collection(db, "review_claims"),
                where("project_id", "==", project.id), where("expert_id", "==", expertId))
        );
        const legacySnap = await getDocs(
            query(collection(db, "claims"),
                where("project_id", "==", project.id), where("expert_id", "==", expertId))
        );

        const disqualified = Array.isArray(project.disqualified_expert_ids)
            ? [...project.disqualified_expert_ids] : [];
        if (!disqualified.includes(expertId)) disqualified.push(expertId);

        const batch = writeBatch(db);
        batch.update(doc(db, "projects", project.id), {
            project_status: "Open",
            expert_id: null,
            expert_name: null,
            approved_expert_id: "",
            approved_expert_name: "",
            accepted_at: null,
            review_deadline: null,
            pending_claims_count: 0,
            disqualified_expert_ids: disqualified
        });
        batch.update(doc(db, "project_secrets", project.id), { allowed_expert_id: "" });
        [...claimsSnap.docs, ...legacySnap.docs].forEach((c) =>
            batch.update(c.ref, { claim_status: "Disqualified" })
        );
        // Draft lama Expert yang didiskualifikasi dibatalkan agar tidak tampil ke Expert berikutnya
        revSnap.docs.forEach((r) => batch.update(r.ref, { review_status: "Voided" }));

        try {
            await batch.commit();
        } catch (err) {
            console.warn("Auto-disqualify gagal untuk", project.id, err.message);
            continue;
        }

        if (project.developer_id) {
            await createNotification(
                project.developer_id,
                `Tenggat audit 7 hari untuk "${project.title}" terlewati. ${expertName} otomatis didiskualifikasi dan proyek kembali "Terbuka" untuk Expert lain.`,
                "workspace-developer.html",
                "Expert Didiskualifikasi (Tenggat 7 Hari)"
            ).catch(() => {});
        }
        await createNotification(
            expertId,
            `Anda tidak mengirim laporan audit "${project.title}" dalam 7 hari. Anda didiskualifikasi dan tidak dapat mengajukan klaim lagi pada proyek ini.`,
            "workspace-expert.html",
            "Anda Didiskualifikasi"
        ).catch(() => {});

        updatedProjectIds.push(project.id);
    }
    return updatedProjectIds;
}

/* ==========================================================================
   Payment / Transaction Recording (FR-13, SM-05)
   ========================================================================== */
export async function recordTransaction({
    userId,
    userName = "",
    projectId = null,
    type,
    amount,
    paymentMethod = "QRIS",
    durationDays = null,
    simulateFailure = false,
    notes = ""
}) {
    requireFirebase();
    const status = simulateFailure ? "Failed" : "Success";
    const txRef = await addDoc(collection(db, "transactions"), {
        user_id: userId,
        user_name: userName,
        project_id: projectId,
        transaction_type: type,
        amount: Number(amount),
        payment_method: paymentMethod,
        transaction_status: status,
        duration_days: durationDays,
        notes,
        created_at: serverTimestamp()
    });
    return { id: txRef.id, transaction_status: status };
}

/* ==========================================================================
   Auth & Registration (UC-10, UC-11, SM-06)
   ========================================================================== */
export async function registerUser({ role, name, email, password, skills = [] }) {
    requireFirebase();
    if (!["Developer", "Expert", "Perusahaan", "Company"].includes(role)) {
        throw new Error("Peran akun tidak valid.");
    }
    if (!name.trim()) throw new Error("Nama wajib diisi.");
    if (role === "Expert" && (!skills || skills.length === 0)) {
        throw new Error("Pilih minimal satu keahlian untuk Expert.");
    }
    if (String(password).length < 6) {
        throw new Error("Password minimal 6 karakter.");
    }

    const cred = await createUserWithEmailAndPassword(auth, email.trim(), password);
    await setDoc(doc(db, "users", cred.user.uid), {
        name: name.trim(),
        email: email.trim().toLowerCase(),
        role,
        account_status: "Active",
        balance: 0,
        reputation_score: 0,
        skills: role === "Expert" ? skills : [],
        portfolio_headline: null,
        portfolio_bio: null,
        portfolio_link: null,
        contact_email: email.trim().toLowerCase(),
        contact_phone: null,
        portfolio_public: true,
        hidden_review_ids: [],
        portfolio_file: null,
        portfolio_file_name: null,
        portfolio_upload_date: null,
        subscription_expiry: null,
        created_at: serverTimestamp()
    });

    await signOut(auth);
    return cred.user;
}

export async function loginUser(email, password) {
    requireFirebase();
    const cred = await signInWithEmailAndPassword(auth, email.trim(), password);
    const snap = await getDoc(doc(db, "users", cred.user.uid));
    if (!snap.exists()) {
        await signOut(auth);
        throw new Error("Profil pengguna tidak ditemukan di Firestore.");
    }
    const profile = { id: snap.id, ...snap.data() };
    if (profile.account_status === "Deleted") {
        await signOut(auth);
        throw new Error("Email atau password salah.");
    }
    if (profile.account_status === "Inactive") {
        await signOut(auth);
        throw new Error("Akun dinonaktifkan. Hubungi Admin.");
    }
    return profile;
}

export async function logoutUser() {
    requireFirebase();
    await signOut(auth);
}

/* ==========================================================================
   Demo Accounts Provisioner & Quick Sign-In
   ========================================================================== */
export const DEMO_ACCOUNTS = [
    {
        key: "developer",
        name: "Raka Developer",
        email: "dev@revio.id",
        role: "Developer",
        balance: 2000000,
        reputation_score: 0,
        skills: []
    },
    {
        key: "expert1",
        name: "Sari Expert",
        email: "expert@revio.id",
        role: "Expert",
        balance: 0,
        reputation_score: 40,
        skills: ["JavaScript", "HTML/CSS"],
        portfolio_headline: "Frontend & UI Architecture Reviewer · 3 Tahun Pengalaman",
        portfolio_bio: "Spesialis audit kode HTML5 semantik, aksesibilitas antarmuka, dan arsitektur JavaScript modern.",
        portfolio_link: "https://github.com/sari-expert",
        contact_phone: "+62 812-3456-7890",
        portfolio_public: true
    },
    {
        key: "expert2",
        name: "Budi Algoritma",
        email: "budi@revio.id",
        role: "Expert",
        balance: 390000,
        reputation_score: 75,
        skills: ["Python", "Algoritma"],
        portfolio_headline: "Backend Engineer & Algorithm Specialist",
        portfolio_bio: "Berpengalaman dalam optimasi kompleksitas waktu/memori, REST API Python, dan pengujian edge-case.",
        portfolio_link: "https://github.com/budi-algo",
        contact_phone: "+62 821-9876-5432",
        portfolio_public: true
    },
    {
        key: "company",
        name: "PT Teknologi Maju",
        email: "company@revio.id",
        role: "Perusahaan",
        balance: 0,
        reputation_score: 0,
        skills: []
    },
    {
        key: "admin",
        name: "Admin Revio",
        email: "admin@revio.id",
        role: "Admin",
        balance: 0,
        reputation_score: 0,
        skills: []
    }
];

async function createDemoActorSession(accountSpec) {
    const secApp = initializeApp(firebaseConfig, "RevioSeeder_" + accountSpec.key + "_" + Date.now() + "_" + Math.random().toString(36).slice(2, 6));
    const secAuth = getAuth(secApp);
    const secDb = getFirestore(secApp);

    let uid = null;
    try {
        const c = await signInWithEmailAndPassword(secAuth, accountSpec.email, "123456");
        uid = c.user.uid;
    } catch {
        const c = await createUserWithEmailAndPassword(secAuth, accountSpec.email, "123456");
        uid = c.user.uid;
    }

    const userDocRef = doc(secDb, "users", uid);
    const existing = await getDoc(userDocRef);
    if (!existing.exists()) {
        await setDoc(userDocRef, {
            name: accountSpec.name,
            email: accountSpec.email,
            role: accountSpec.role,
            account_status: "Active",
            balance: accountSpec.balance ?? 0,
            reputation_score: accountSpec.reputation_score ?? 0,
            skills: accountSpec.skills ?? [],
            portfolio_headline: accountSpec.portfolio_headline ?? null,
            portfolio_bio: accountSpec.portfolio_bio ?? null,
            portfolio_link: accountSpec.portfolio_link ?? null,
            contact_email: accountSpec.email,
            contact_phone: accountSpec.contact_phone ?? null,
            portfolio_public: accountSpec.portfolio_public ?? true,
            hidden_review_ids: [],
            portfolio_file: null,
            portfolio_file_name: null,
            portfolio_upload_date: null,
            subscription_expiry: null,
            created_at: serverTimestamp()
        });
    }

    return {
        uid,
        secDb,
        cleanup: async () => {
            await signOut(secAuth).catch(() => {});
            await deleteApp(secApp).catch(() => {});
        }
    };
}

export async function seedDemoProjectsIfEmpty(sessionsByKey) {
    const devSession = sessionsByKey.developer;
    const exp1Session = sessionsByKey.expert1;
    const exp2Session = sessionsByKey.expert2;
    const devDb = devSession.secDb;
    const exp1Db = exp1Session.secDb;
    const exp2Db = exp2Session.secDb;

    const existingProjects = await getDocs(
        query(collection(devDb, "projects"), where("developer_id", "==", devSession.uid), limit(1))
    );
    if (!existingProjects.empty) return;

    const devId = devSession.uid;
    const exp1Id = exp1Session.uid;
    const exp2Id = exp2Session.uid;
    const nowMs = Date.now();

    // 1. Create all 5 projects as Open/Locked by Developer (per firestore.rules)
    const p1Ref = await addDoc(collection(devDb, "projects"), {
        developer_id: devId,
        developer_name: "Raka Developer",
        expert_id: null,
        expert_name: null,
        title: "Landing page toko kopi",
        skill_category: "HTML/CSS",
        bounty_amount: 150000,
        project_status: "Open",
        bounty_status: "Locked",
        premium_expiry: null,
        locked_date: Timestamp.fromMillis(nowMs - 2 * 86400000),
        released_date: null,
        commission_amount: 0,
        preview_images: [],
        created_at: Timestamp.fromMillis(nowMs - 2 * 86400000)
    });
    await setDoc(doc(devDb, "project_secrets", p1Ref.id), {
        developer_id: devId,
        repository_link: "https://github.com/raka/landing-kopi",
        sandbox_link: "https://codesandbox.io/s/landing-kopi"
    });

    const p2Ref = await addDoc(collection(devDb, "projects"), {
        developer_id: devId,
        developer_name: "Raka Developer",
        expert_id: null,
        expert_name: null,
        title: "Kalkulator cicilan KPR & simulasi bunga",
        skill_category: "JavaScript",
        bounty_amount: 250000,
        project_status: "Open",
        bounty_status: "Locked",
        premium_expiry: Timestamp.fromMillis(nowMs + 5 * 86400000),
        locked_date: Timestamp.fromMillis(nowMs - 86400000),
        released_date: null,
        commission_amount: 0,
        preview_images: [],
        created_at: Timestamp.fromMillis(nowMs - 86400000)
    });
    await setDoc(doc(devDb, "project_secrets", p2Ref.id), {
        developer_id: devId,
        repository_link: "https://github.com/raka/kalkulator-cicilan",
        sandbox_link: "https://codesandbox.io/s/kalkulator-cicilan"
    });

    const p3Ref = await addDoc(collection(devDb, "projects"), {
        developer_id: devId,
        developer_name: "Raka Developer",
        expert_id: null,
        expert_name: null,
        title: "Pencari rute terpendek Dijkstra & A*",
        skill_category: "Algoritma",
        bounty_amount: 300000,
        project_status: "Open",
        bounty_status: "Locked",
        premium_expiry: null,
        locked_date: Timestamp.fromMillis(nowMs - 18 * 3600000),
        released_date: null,
        commission_amount: 0,
        preview_images: [],
        created_at: Timestamp.fromMillis(nowMs - 18 * 3600000)
    });
    await setDoc(doc(devDb, "project_secrets", p3Ref.id), {
        developer_id: devId,
        repository_link: "https://github.com/raka/shortest-path",
        sandbox_link: "https://codesandbox.io/s/shortest-path"
    });

    const p4Ref = await addDoc(collection(devDb, "projects"), {
        developer_id: devId,
        developer_name: "Raka Developer",
        expert_id: null,
        expert_name: null,
        title: "Form validasi pendaftaran multi-step",
        skill_category: "JavaScript",
        bounty_amount: 200000,
        project_status: "Open",
        bounty_status: "Locked",
        premium_expiry: null,
        locked_date: Timestamp.fromMillis(nowMs - 3 * 86400000),
        released_date: null,
        commission_amount: 0,
        preview_images: [],
        created_at: Timestamp.fromMillis(nowMs - 3 * 86400000)
    });
    await setDoc(doc(devDb, "project_secrets", p4Ref.id), {
        developer_id: devId,
        repository_link: "https://github.com/raka/form-validasi",
        sandbox_link: "https://codesandbox.io/s/form-validasi"
    });

    const p5Ref = await addDoc(collection(devDb, "projects"), {
        developer_id: devId,
        developer_name: "Raka Developer",
        expert_id: null,
        expert_name: null,
        title: "API kasir sederhana & manajemen stok",
        skill_category: "Python",
        bounty_amount: 400000,
        project_status: "Open",
        bounty_status: "Locked",
        premium_expiry: null,
        locked_date: Timestamp.fromMillis(nowMs - 5 * 86400000),
        released_date: null,
        commission_amount: 0,
        preview_images: [],
        created_at: Timestamp.fromMillis(nowMs - 5 * 86400000)
    });
    await setDoc(doc(devDb, "project_secrets", p5Ref.id), {
        developer_id: devId,
        repository_link: "https://github.com/raka/api-kasir",
        sandbox_link: "https://codesandbox.io/s/api-kasir"
    });

    // 2. Experts submit Pending claims using their own sessions
    await addDoc(collection(exp1Db, "review_claims"), {
        project_id: p1Ref.id,
        expert_id: exp1Id,
        expert_name: "Sari Expert",
        claim_status: "Pending",
        pitch_note: "Siap mengaudit layout responsif, kontras warna, dan struktur CSS.",
        created_at: serverTimestamp()
    });
    await addDoc(collection(exp2Db, "review_claims"), {
        project_id: p1Ref.id,
        expert_id: exp2Id,
        expert_name: "Budi Algoritma",
        claim_status: "Pending",
        pitch_note: "Saya akan memeriksa performa rendering aset dan struktur DOM.",
        created_at: serverTimestamp()
    });
    await addDoc(collection(exp1Db, "review_claims"), {
        project_id: p2Ref.id,
        expert_id: exp1Id,
        expert_name: "Sari Expert",
        claim_status: "Pending",
        pitch_note: "Akan menguji presisi floating-point perhitungan bunga anuitas.",
        created_at: serverTimestamp()
    });

    const claim4Ref = await addDoc(collection(exp1Db, "review_claims"), {
        project_id: p4Ref.id,
        expert_id: exp1Id,
        expert_name: "Sari Expert",
        claim_status: "Pending",
        pitch_note: "",
        created_at: Timestamp.fromMillis(nowMs - 3 * 86400000)
    });
    const claim5Ref = await addDoc(collection(exp2Db, "review_claims"), {
        project_id: p5Ref.id,
        expert_id: exp2Id,
        expert_name: "Budi Algoritma",
        claim_status: "Pending",
        pitch_note: "",
        created_at: Timestamp.fromMillis(nowMs - 5 * 86400000)
    });

    // 3. Developer approves claim4 & claim5 and assigns Experts
    await updateDoc(doc(devDb, "review_claims", claim4Ref.id), { claim_status: "Approved" });
    await updateDoc(doc(devDb, "projects", p4Ref.id), {
        project_status: "Pending Validation",
        expert_id: exp1Id,
        expert_name: "Sari Expert"
    });

    await updateDoc(doc(devDb, "review_claims", claim5Ref.id), { claim_status: "Approved" });
    await updateDoc(doc(devDb, "projects", p5Ref.id), {
        project_status: "Completed",
        bounty_status: "Released",
        expert_id: exp2Id,
        expert_name: "Budi Algoritma",
        released_date: Timestamp.fromMillis(nowMs - 86400000),
        commission_amount: 10000
    });

    // 4. Experts write their review_results
    await addDoc(collection(exp1Db, "review_results"), {
        project_id: p4Ref.id,
        review_claim_id: claim4Ref.id,
        expert_id: exp1Id,
        annotation: "Baris 24 pada `validator.js`: regex email `/\\S+@\\S+/` terlalu longgar sehingga domain tanpa TLD lolos.",
        comment: "Struktur komponen form sudah rapi dan modular, namun validasi sisi klien antar-step belum sinkron ketika pengguna menekan tombol kembali.",
        problem_identification: "Input email 'a@b' lolos validasi klien.\nState error tidak di-reset saat berpindah langkah.",
        improvement_suggestion: "Gunakan satu fungsi terpusat `validateStep(stepIndex)` sebelum transisi.\nPerketat pola validasi email dan tampilkan pesan error per-field.",
        sandbox_fork_link: "https://codesandbox.io/s/form-validasi-fork-sari",
        review_status: "Submitted",
        submit_date: Timestamp.fromMillis(nowMs - 2 * 3600000),
        validated_date: null,
        revision_note: null,
        created_at: Timestamp.fromMillis(nowMs - 2 * 3600000)
    });

    await addDoc(collection(exp2Db, "review_results"), {
        project_id: p5Ref.id,
        review_claim_id: claim5Ref.id,
        expert_id: exp2Id,
        annotation: "Endpoint `POST /checkout` di `main.py:88` belum membungkus pengurangan stok dalam database transaction.",
        comment: "Endpoint transaksi bersih, terstruktur, dan mudah dibaca dengan pemisahan layer service yang baik.",
        problem_identification: "Tidak ada pengecekan stok minus saat checkout konkuren.\nStatus HTTP 500 muncul ketika payload item kosong.",
        improvement_suggestion: "Gunakan row-level locking (`SELECT ... FOR UPDATE`) saat mengurangi stok produk.\nTambahkan validasi Pydantic untuk memastikan daftar item minimal berisi 1 elemen.",
        sandbox_fork_link: null,
        review_status: "Validated",
        submit_date: Timestamp.fromMillis(nowMs - 2 * 86400000),
        validated_date: Timestamp.fromMillis(nowMs - 86400000),
        revision_note: null,
        created_at: Timestamp.fromMillis(nowMs - 2 * 86400000)
    });

    // 5. Transactions & Notifications
    await addDoc(collection(devDb, "transactions"), {
        user_id: devId,
        user_name: "Raka Developer",
        project_id: p5Ref.id,
        transaction_type: "Kunci Bounty",
        amount: 400000,
        payment_method: "Escrow System",
        transaction_status: "Success",
        notes: 'Escrow terkunci untuk proyek "API kasir sederhana & manajemen stok"',
        created_at: Timestamp.fromMillis(nowMs - 5 * 86400000)
    });
    await addDoc(collection(exp2Db, "transactions"), {
        user_id: exp2Id,
        user_name: "Budi Algoritma",
        project_id: p5Ref.id,
        transaction_type: "Pencairan Bounty",
        amount: 390000,
        payment_method: "Escrow System",
        transaction_status: "Success",
        notes: 'Pencairan bounty "API kasir sederhana & manajemen stok" (Komisi platform: Rp 10.000)',
        created_at: Timestamp.fromMillis(nowMs - 86400000)
    });
    await addDoc(collection(devDb, "transactions"), {
        user_id: devId,
        user_name: "Raka Developer",
        project_id: p2Ref.id,
        transaction_type: "Visibilitas Premium",
        amount: 25000,
        payment_method: "QRIS",
        transaction_status: "Success",
        duration_days: 7,
        notes: 'Paket Boost 7 Hari untuk proyek "Kalkulator cicilan KPR & simulasi bunga"',
        created_at: Timestamp.fromMillis(nowMs - 86400000)
    });

    await addDoc(collection(exp1Db, "notifications"), {
        user_id: devId,
        message: 'Hasil review untuk "Form validasi pendaftaran multi-step" telah dikirim oleh Sari Expert. Silakan validasi.',
        link: "workspace-developer.html",
        is_read: false,
        created_at: serverTimestamp()
    });
    await addDoc(collection(exp1Db, "notifications"), {
        user_id: devId,
        message: '2 Expert mengajukan klaim pada proyek "Landing page toko kopi".',
        link: "workspace-developer.html",
        is_read: false,
        created_at: serverTimestamp()
    });
}

export async function demoLoginOrProvision(accountKey) {
    requireFirebase();
    const spec = DEMO_ACCOUNTS.find((a) => a.key === accountKey);
    if (!spec) throw new Error("Akun demo tidak ditemukan.");

    const sessionsByKey = {};
    try {
        for (const acc of DEMO_ACCOUNTS) {
            sessionsByKey[acc.key] = await createDemoActorSession(acc);
        }
        await seedDemoProjectsIfEmpty(sessionsByKey);
    } finally {
        await Promise.all(Object.values(sessionsByKey).map((s) => s.cleanup()));
    }

    return await loginUser(spec.email, "123456");
}

/* ==========================================================================
   Public Marketplace Queries (Home, Browse, Bounty PDP, Expert PDP)
   ========================================================================== */
export async function fetchMarketplaceHome() {
    requireFirebase();
    await autoDisqualifyExpiredAudits().catch(() => {});

    const [expertsSnap, projectsSnap, claimsSnap, validatedReviewsSnap] = await Promise.all([
        getDocs(
            query(
                collection(db, "users"),
                where("role", "==", "Expert"),
                where("account_status", "==", "Active"),
                where("portfolio_public", "==", true)
            )
        ),
        getDocs(query(collection(db, "projects"), where("project_status", "==", "Open"))),
        getDocs(query(collection(db, "review_claims"), where("claim_status", "==", "Pending"))),
        getDocs(query(collection(db, "review_results"), where("review_status", "==", "Validated")))
    ]);

    const reviewCountByExpert = {};
    validatedReviewsSnap.docs.forEach((d) => {
        const expId = d.data().expert_id;
        reviewCountByExpert[expId] = (reviewCountByExpert[expId] || 0) + 1;
    });

    const claimCountByProject = {};
    claimsSnap.docs.forEach((d) => {
        const pid = d.data().project_id;
        claimCountByProject[pid] = (claimCountByProject[pid] || 0) + 1;
    });

    const publicExperts = expertsSnap.docs
        .map((d) => ({
            id: d.id,
            ...d.data(),
            validated_reviews_count: reviewCountByExpert[d.id] || 0
        }))
        .filter((u) => u.portfolio_public !== false)
        .sort((a, b) => {
            const aSub = checkSubscription(a) ? 0 : 1;
            const bSub = checkSubscription(b) ? 0 : 1;
            if (aSub !== bSub) return aSub - bSub;
            return (b.reputation_score || 0) - (a.reputation_score || 0);
        });

    const openBounties = projectsSnap.docs
        .map((d) => ({
            id: d.id,
            ...d.data(),
            pending_claims_count: claimCountByProject[d.id] || 0
        }))
        .filter((p) => p.bounty_status === "Locked")
        .sort((a, b) => {
            const aPrem = isPremiumActive(a) ? 0 : 1;
            const bPrem = isPremiumActive(b) ? 0 : 1;
            if (aPrem !== bPrem) return aPrem - bPrem;
            return (toDate(b.created_at)?.getTime() || 0) - (toDate(a.created_at)?.getTime() || 0);
        });

    const categoryCounts = {};
    SKILLS.forEach((sk) => (categoryCounts[sk] = 0));
    openBounties.forEach((p) => {
        if (categoryCounts[p.skill_category] !== undefined) {
            categoryCounts[p.skill_category] += 1;
        }
    });

    const lockedEscrow = openBounties.reduce((sum, p) => sum + Number(p.bounty_amount || 0), 0);

    return {
        experts: publicExperts.slice(0, 4),
        bounties: openBounties.slice(0, 4),
        featuredBounty: openBounties[0] || null,
        categoryCounts,
        platformStats: {
            open_bounties: openBounties.length,
            active_experts: expertsSnap.docs.length,
            locked_escrow: lockedEscrow
        }
    };
}

export async function fetchMarketplaceBrowse({ q = "", cat = "all", type = "all", sort = "terbaru", premium = false }) {
    requireFirebase();
    await autoDisqualifyExpiredAudits().catch(() => {});
    const search = q.trim().toLowerCase();

    const [expertsSnap, projectsSnap, claimsSnap, validatedReviewsSnap] = await Promise.all([
        getDocs(
            query(
                collection(db, "users"),
                where("role", "==", "Expert"),
                where("account_status", "==", "Active"),
                where("portfolio_public", "==", true)
            )
        ),
        getDocs(query(collection(db, "projects"), where("project_status", "==", "Open"))),
        getDocs(query(collection(db, "review_claims"), where("claim_status", "==", "Pending"))),
        getDocs(query(collection(db, "review_results"), where("review_status", "==", "Validated")))
    ]);

    const reviewCountByExpert = {};
    validatedReviewsSnap.docs.forEach((d) => {
        const expId = d.data().expert_id;
        reviewCountByExpert[expId] = (reviewCountByExpert[expId] || 0) + 1;
    });

    const claimCountByProject = {};
    claimsSnap.docs.forEach((d) => {
        const pid = d.data().project_id;
        claimCountByProject[pid] = (claimCountByProject[pid] || 0) + 1;
    });

    let bounties = [];
    if (type === "all" || type === "bounties") {
        bounties = projectsSnap.docs
            .map((d) => ({
                id: d.id,
                ...d.data(),
                pending_claims_count: claimCountByProject[d.id] || 0
            }))
            .filter((p) => p.bounty_status === "Locked");

        if (SKILLS.includes(cat)) {
            bounties = bounties.filter((p) => p.skill_category === cat);
        }
        if (premium) {
            bounties = bounties.filter((p) => isPremiumActive(p));
        }
        if (search) {
            bounties = bounties.filter(
                (p) =>
                    String(p.title || "").toLowerCase().includes(search) ||
                    String(p.skill_category || "").toLowerCase().includes(search) ||
                    String(p.developer_name || "").toLowerCase().includes(search)
            );
        }

        bounties.sort((a, b) => {
            const aPrem = isPremiumActive(a) ? 0 : 1;
            const bPrem = isPremiumActive(b) ? 0 : 1;
            if (aPrem !== bPrem) return aPrem - bPrem;
            if (sort === "bounty") return Number(b.bounty_amount || 0) - Number(a.bounty_amount || 0);
            return (toDate(b.created_at)?.getTime() || 0) - (toDate(a.created_at)?.getTime() || 0);
        });
    }

    let experts = [];
    if ((type === "all" || type === "experts") && !premium) {
        experts = expertsSnap.docs
            .map((d) => ({
                id: d.id,
                ...d.data(),
                validated_reviews_count: reviewCountByExpert[d.id] || 0
            }))
            .filter((u) => u.portfolio_public !== false);

        if (SKILLS.includes(cat)) {
            experts = experts.filter((u) => Array.isArray(u.skills) && u.skills.includes(cat));
        }
        if (search) {
            experts = experts.filter(
                (u) =>
                    String(u.name || "").toLowerCase().includes(search) ||
                    String(u.portfolio_headline || "").toLowerCase().includes(search) ||
                    String(u.portfolio_bio || "").toLowerCase().includes(search) ||
                    (Array.isArray(u.skills) && u.skills.some((s) => s.toLowerCase().includes(search)))
            );
        }

        experts.sort((a, b) => {
            const aSub = checkSubscription(a) ? 0 : 1;
            const bSub = checkSubscription(b) ? 0 : 1;
            if (aSub !== bSub) return aSub - bSub;
            if (sort === "terbaru") {
                return (toDate(b.created_at)?.getTime() || 0) - (toDate(a.created_at)?.getTime() || 0);
            }
            return Number(b.reputation_score || 0) - Number(a.reputation_score || 0);
        });
    }

    return { bounties, experts };
}

export async function fetchBountyDetail(projectId, viewer) {
    requireFirebase();
    const pSnap = await getDoc(doc(db, "projects", projectId));
    if (!pSnap.exists()) throw new Error("Bounty proyek tidak ditemukan.");
    const project = { id: pSnap.id, ...pSnap.data() };

    const pendingClaimsSnap = await getDocs(
        query(
            collection(db, "review_claims"),
            where("project_id", "==", projectId),
            where("claim_status", "==", "Pending")
        )
    );
    project.pending_claims_count = pendingClaimsSnap.size;

    let myClaim = null;
    if (viewer && viewer.role === "Expert") {
        const myClaimSnap = await getDocs(
            query(
                collection(db, "review_claims"),
                where("project_id", "==", projectId),
                where("expert_id", "==", viewer.id)
            )
        );
        if (!myClaimSnap.empty) {
            const d = myClaimSnap.docs[0];
            myClaim = { id: d.id, ...d.data() };
        }
    }

    const canSeeSourceLinks = Boolean(
        viewer &&
            (viewer.id === project.developer_id || viewer.id === project.expert_id || viewer.role === "Admin")
    );

    let secrets = null;
    if (canSeeSourceLinks) {
        const sSnap = await getDoc(doc(db, "project_secrets", projectId));
        if (sSnap.exists()) secrets = sSnap.data();
    }

    const relatedSnap = await getDocs(
        query(
            collection(db, "projects"),
            where("project_status", "==", "Open"),
            where("skill_category", "==", project.skill_category)
        )
    );
    const relatedBounties = relatedSnap.docs
        .map((d) => ({ id: d.id, ...d.data() }))
        .filter((p) => p.id !== projectId && p.bounty_status === "Locked")
        .slice(0, 4);

    return { project, myClaim, canSeeSourceLinks, secrets, relatedBounties };
}

export async function fetchExpertDetail(expertId, viewer) {
    requireFirebase();
    const uSnap = await getDoc(doc(db, "users", expertId));
    if (!uSnap.exists()) throw new Error("Expert tidak ditemukan.");
    const expert = { id: uSnap.id, ...uSnap.data() };
    if (expert.role !== "Expert" || expert.account_status === "Deleted") {
        throw new Error("Expert tidak ditemukan.");
    }

    const isOwner = viewer && viewer.id === expert.id;
    const isAdmin = viewer && viewer.role === "Admin";
    if (expert.portfolio_public === false && !isOwner && !isAdmin) {
        throw new Error("Expert ini menyembunyikan portofolionya dari publik.");
    }

    const revSnap = await getDocs(
        query(
            collection(db, "review_results"),
            where("expert_id", "==", expert.id),
            where("review_status", "==", "Validated")
        )
    );

    const hiddenIds = Array.isArray(expert.hidden_review_ids) ? expert.hidden_review_ids : [];
    const allValidatedReviews = revSnap.docs.map((d) => ({ id: d.id, ...d.data() }));

    // Enrich with project titles
    const projectIds = [...new Set(allValidatedReviews.map((r) => r.project_id).filter(Boolean))];
    const projectsMap = {};
    await Promise.all(
        projectIds.map(async (pid) => {
            const ps = await getDoc(doc(db, "projects", pid));
            if (ps.exists()) projectsMap[pid] = { id: ps.id, ...ps.data() };
        })
    );

    const visibleReviews = allValidatedReviews
        .filter((r) => !hiddenIds.includes(r.id))
        .map((r) => ({ ...r, project: projectsMap[r.project_id] || null }))
        .sort((a, b) => (toDate(b.validated_date)?.getTime() || 0) - (toDate(a.validated_date)?.getTime() || 0));

    let canViewPrivateContact = false;
    if (isOwner || isAdmin) {
        canViewPrivateContact = true;
    } else if (viewer && (viewer.role === "Perusahaan" || viewer.role === "Company") && checkSubscription(viewer)) {
        canViewPrivateContact = true;
    } else if (viewer && viewer.role === "Developer") {
        const devProjectsSnap = await getDocs(
            query(collection(db, "projects"), where("developer_id", "==", viewer.id))
        );
        for (const pDoc of devProjectsSnap.docs) {
            const p = pDoc.data();
            if (p.expert_id === expert.id) {
                canViewPrivateContact = true;
                break;
            }
            const cSnap = await getDocs(
                query(
                    collection(db, "review_claims"),
                    where("project_id", "==", pDoc.id),
                    where("expert_id", "==", expert.id)
                )
            );
            if (!cSnap.empty) {
                canViewPrivateContact = true;
                break;
            }
        }
    }

    return { expert, reviews: visibleReviews, canViewPrivateContact };
}

/* ==========================================================================
   Developer Actions (UC-01, UC-04, UC-06, UC-08, UC-12, UC-14)
   ========================================================================== */
export async function topUpBalance(developer, amount, paymentMethod, simulateFail = false) {
    requireFirebase();
    const numeric = Math.round(Number(amount || 0) * 100) / 100;
    if (numeric < 10000) throw new Error("Nominal top-up minimal Rp 10.000.");

    const tx = await recordTransaction({
        userId: developer.id,
        userName: developer.name,
        type: "Top-Up",
        amount: numeric,
        paymentMethod,
        simulateFailure: simulateFail,
        notes: "Top-up saldo akun Developer"
    });

    if (tx.transaction_status !== "Success") {
        throw new Error("Pembayaran top-up gagal atau ditolak.");
    }

    await runTransaction(db, async (t) => {
        const uRef = doc(db, "users", developer.id);
        const uSnap = await t.get(uRef);
        const curr = Number(uSnap.data().balance || 0);
        t.update(uRef, { balance: curr + numeric });
    });

    return numeric;
}

export async function lockBountyAndCreateProject(developer, projectData, imageFiles = [], simulateError = false) {
    requireFirebase();
    const bounty = Math.round(Number(projectData.bounty_amount || 0) * 100) / 100;
    if (!projectData.title?.trim()) throw new Error("Judul proyek wajib diisi.");
    if (!isValidHttpUrl(projectData.repository_link)) throw new Error("Tautan repository harus diawali http(s)://.");
    if (!isValidHttpUrl(projectData.sandbox_link)) throw new Error("Tautan cloud sandbox harus diawali http(s)://.");
    if (!SKILLS.includes(projectData.skill_category)) throw new Error("Kategori keahlian tidak valid.");
    if (bounty < 10000) throw new Error("Nominal bounty minimal Rp 10.000.");

    if (simulateError) {
        throw new Error("Gagal mengunggah proyek. Koneksi gerbang pembayaran terputus, dana tidak dikunci.");
    }

    const uploadedUrls = [];
    if (imageFiles && imageFiles.length > 0 && storage) {
        const filesToUpload = Array.from(imageFiles).slice(0, 5);
        for (const file of filesToUpload) {
            const path = `projects/${developer.id}/${Date.now()}_${file.name.replace(/[^a-zA-Z0-9._-]/g, "_")}`;
            const sRef = storageRef(storage, path);
            await uploadBytes(sRef, file);
            uploadedUrls.push(await getDownloadURL(sRef));
        }
    }

    const projectRef = doc(collection(db, "projects"));

    await runTransaction(db, async (t) => {
        const devRef = doc(db, "users", developer.id);
        const devSnap = await t.get(devRef);
        if (!devSnap.exists()) throw new Error("Akun Developer tidak ditemukan.");
        const currBal = Number(devSnap.data().balance || 0);
        if (currBal < bounty) {
            throw new Error("Saldo tidak mencukupi untuk mengunci dana bounty.");
        }

        t.update(devRef, { balance: currBal - bounty });
        t.set(projectRef, {
            developer_id: developer.id,
            developer_name: developer.name,
            expert_id: null,
            expert_name: null,
            title: projectData.title.trim(),
            skill_category: projectData.skill_category,
            bounty_amount: bounty,
            project_status: "Open",
            bounty_status: "Locked",
            premium_expiry: null,
            locked_date: serverTimestamp(),
            released_date: null,
            commission_amount: 0,
            preview_images: uploadedUrls,
            resolution_decision: null,
            resolved_by: null,
            resolved_date: null,
            resolution_note: null,
            created_at: serverTimestamp()
        });
        t.set(doc(db, "project_secrets", projectRef.id), {
            developer_id: developer.id,
            repository_link: projectData.repository_link.trim(),
            sandbox_link: projectData.sandbox_link.trim()
        });
    });

    await recordTransaction({
        userId: developer.id,
        userName: developer.name,
        projectId: projectRef.id,
        type: "Kunci Bounty",
        amount: bounty,
        paymentMethod: "Escrow System",
        notes: `Escrow terkunci untuk proyek "${projectData.title.trim()}"`
    });

    return projectRef.id;
}

export async function fetchDeveloperWorkspace(developerId) {
    requireFirebase();
    await autoDisqualifyExpiredAudits().catch(() => {});
    const pSnap = await getDocs(query(collection(db, "projects"), where("developer_id", "==", developerId)));
    const projects = pSnap.docs.map((d) => ({ id: d.id, ...d.data() }));
    projects.sort((a, b) => (toDate(b.created_at)?.getTime() || 0) - (toDate(a.created_at)?.getTime() || 0));

    await Promise.all(
        projects.map(async (p) => {
            const [cSnap, rSnap, sSnap] = await Promise.all([
                getDocs(query(collection(db, "review_claims"), where("project_id", "==", p.id), where("claim_status", "==", "Pending"))),
                getDocs(query(collection(db, "review_results"), where("project_id", "==", p.id))),
                getDoc(doc(db, "project_secrets", p.id))
            ]);
            p.pendingClaims = cSnap.docs.map((d) => ({ id: d.id, ...d.data() }));
            for (const c of p.pendingClaims) {
                const expSnap = await getDoc(doc(db, "users", c.expert_id));
                c.expert = expSnap.exists() ? { id: expSnap.id, ...expSnap.data() } : null;
            }
            const reviews = rSnap.docs
                .map((d) => ({ id: d.id, ...d.data() }))
                .sort((a, b) => (toDate(b.submit_date || b.created_at)?.getTime() || 0) - (toDate(a.submit_date || a.created_at)?.getTime() || 0));
            p.reviewResult = reviews[0] || null;
            p.secrets = sSnap.exists() ? sSnap.data() : {};
        })
    );

    return projects;
}

export async function approveClaim(claim, developer) {
    requireFirebase();
    const allClaimsSnap = await getDocs(
        query(
            collection(db, "review_claims"),
            where("project_id", "==", claim.project_id),
            where("claim_status", "==", "Pending")
        )
    );

    const nowMs = Date.now();
    const acceptedAt = Timestamp.fromMillis(nowMs);
    const reviewDeadline = Timestamp.fromMillis(nowMs + AUDIT_DEADLINE_MS);

    await runTransaction(db, async (t) => {
        const pRef = doc(db, "projects", claim.project_id);
        const pSnap = await t.get(pRef);
        if (!pSnap.exists()) throw new Error("Proyek tidak ditemukan.");
        const project = pSnap.data();

        if (project.developer_id !== developer.id) {
            throw new Error("Anda tidak memiliki akses menyetujui klaim proyek ini.");
        }
        if (project.project_status !== "Open") {
            throw new Error("Proyek ini sudah memiliki Expert yang disetujui.");
        }

        const chosenRef = doc(db, "review_claims", claim.id);
        t.update(chosenRef, { claim_status: "Approved" });

        allClaimsSnap.docs.forEach((otherDoc) => {
            if (otherDoc.id !== claim.id) {
                t.update(otherDoc.ref, { claim_status: "Rejected" });
            }
        });

        t.update(pRef, {
            project_status: "In Review",
            expert_id: claim.expert_id,
            expert_name: claim.expert_name || "Expert",
            approved_expert_id: claim.expert_id,
            approved_expert_name: claim.expert_name || "Expert",
            accepted_at: acceptedAt,
            review_deadline: reviewDeadline
        });
    });

    const pSnap = await getDoc(doc(db, "projects", claim.project_id));
    const projectTitle = pSnap.data()?.title || "Proyek";

    await createNotification(
        claim.expert_id,
        `Klaim Anda untuk "${projectTitle}" disetujui! Anda memiliki tenggat tepat 7 hari untuk mengunggah laporan audit.`,
        "workspace-expert.html"
    );

    await Promise.all(
        allClaimsSnap.docs
            .filter((d) => d.id !== claim.id)
            .map((d) =>
                createNotification(
                    d.data().expert_id,
                    `Klaim Anda untuk proyek "${projectTitle}" tidak dipilih oleh Developer.`,
                    "workspace-expert.html"
                )
            )
    );
}

export async function validateReview(project, developer, simulateGatewayError = false) {
    requireFirebase();
    if (project.developer_id !== developer.id) {
        throw new Error("Anda tidak berhak memvalidasi proyek ini.");
    }
    if (project.project_status !== "Pending Validation" || !project.reviewResult) {
        throw new Error("Belum ada hasil review yang siap divalidasi.");
    }
    if (project.bounty_status === "Disputed") {
        throw new Error("Proyek sedang dalam status sengketa dan menunggu keputusan Admin.");
    }
    if (simulateGatewayError) {
        throw new Error("Sistem pembayaran mengalami gangguan internal. Pencairan tertunda, dana tetap aman di escrow.");
    }

    const commission = calculateCommission(project.bounty_amount);
    const net = netBountyAmount(project.bounty_amount);

    await runTransaction(db, async (t) => {
        const pRef = doc(db, "projects", project.id);
        const pSnap = await t.get(pRef);
        const pData = pSnap.data();

        if (pData.bounty_status === "Released" || pData.bounty_status === "Refunded") {
            throw new Error("Dana proyek ini sudah diproses sebelumnya.");
        }

        const expRef = doc(db, "users", pData.expert_id);
        const expSnap = await t.get(expRef);
        if (!expSnap.exists()) throw new Error("Akun Expert tidak ditemukan.");

        const currBal = Number(expSnap.data().balance || 0);
        const currRep = Number(expSnap.data().reputation_score || 0);

        t.update(doc(db, "review_results", project.reviewResult.id), {
            review_status: "Validated",
            validated_date: serverTimestamp()
        });

        t.update(expRef, {
            balance: currBal + net,
            reputation_score: currRep + 10
        });

        t.update(pRef, {
            commission_amount: commission,
            bounty_status: "Released",
            project_status: "Completed",
            released_date: serverTimestamp()
        });
    });

    await recordTransaction({
        userId: project.expert_id,
        userName: project.expert_name || "Expert",
        projectId: project.id,
        type: "Pencairan Bounty",
        amount: net,
        paymentMethod: "Escrow System",
        notes: `Pencairan bounty "${project.title}" (Komisi platform: ${formatRupiah(commission)})`
    });

    await createNotification(
        project.expert_id,
        `Bounty "${project.title}" cair ${formatRupiah(net)} (komisi 2,5% dipotong). Reputasi +10!`,
        "workspace-expert.html"
    );
}

export async function requestRevision(project, developer, revisionNote) {
    requireFirebase();
    if (project.developer_id !== developer.id) {
        throw new Error("Anda tidak berhak meminta revisi pada proyek ini.");
    }
    if (!project.reviewResult) {
        throw new Error("Hasil review tidak ditemukan.");
    }
    const note = String(revisionNote || "").trim() || "Mohon lengkapi detail analisis dan saran perbaikan.";

    await runTransaction(db, async (t) => {
        t.update(doc(db, "review_results", project.reviewResult.id), {
            review_status: "Needs Revision",
            revision_note: note
        });
        t.update(doc(db, "projects", project.id), {
            project_status: "In Review",
            review_deadline: Timestamp.fromMillis(Date.now() + AUDIT_DEADLINE_MS)
        });
    });

    await createNotification(
        project.expert_id,
        `Review "${project.title}" memerlukan revisi: ${note}`,
        "workspace-expert.html"
    );

}

export async function raiseDispute(project, initiator) {
    requireFirebase();
    if (project.bounty_status !== "Locked") {
        throw new Error("Hanya dana berstatus Locked yang dapat disengketakan.");
    }
    await updateDoc(doc(db, "projects", project.id), { bounty_status: "Disputed" });

    const otherPartyId = initiator.id === project.developer_id ? project.expert_id : project.developer_id;
    if (otherPartyId) {
        await createNotification(
            otherPartyId,
            `Sengketa diajukan untuk proyek "${project.title}". Dana ditahan sementara oleh Admin.`
        );
    }
    await notifyAdmins(
        `Sengketa baru membutuhkan investigasi: "${project.title}".`,
        "workspace-admin.html"
    );
}

export async function purchasePremium(project, developer, days, paymentMethod, simulateFail = false) {
    requireFirebase();
    const pkg = PREMIUM_PACKAGES[Number(days)];
    if (!pkg) throw new Error("Paket Visibilitas Premium tidak valid.");
    if (project.developer_id !== developer.id) throw new Error("Akses ditolak.");

    const tx = await recordTransaction({
        userId: developer.id,
        userName: developer.name,
        projectId: project.id,
        type: "Visibilitas Premium",
        amount: pkg.price,
        paymentMethod,
        durationDays: pkg.days,
        simulateFailure: simulateFail,
        notes: `${pkg.label} untuk proyek "${project.title}"`
    });

    if (tx.transaction_status !== "Success") {
        throw new Error("Pembayaran gagal atau ditolak. Visibilitas premium tidak diaktifkan.");
    }

    const baseMs = isPremiumActive(project) ? toDate(project.premium_expiry).getTime() : Date.now();
    const nextExpiry = Timestamp.fromMillis(baseMs + pkg.days * 86400000);
    await updateDoc(doc(db, "projects", project.id), { premium_expiry: nextExpiry });
}

/* ==========================================================================
   Expert Actions (UC-02, UC-03, UC-05, Portfolio)
   ========================================================================== */
export async function fetchExpertShowcase(expert) {
    requireFirebase();
    await autoDisqualifyExpiredAudits().catch(() => {});
    const [pSnap, myClaimsSnap, allPendingSnap] = await Promise.all([
        getDocs(query(collection(db, "projects"), where("project_status", "==", "Open"))),
        getDocs(query(collection(db, "review_claims"), where("expert_id", "==", expert.id))),
        getDocs(query(collection(db, "review_claims"), where("claim_status", "==", "Pending")))
    ]);

    const myClaimsByProject = {};
    const disqualifiedOrRejectedProjectIds = new Set();
    myClaimsSnap.docs.forEach((d) => {
        const c = { id: d.id, ...d.data() };
        myClaimsByProject[c.project_id] = c;
        if (c.claim_status === "Rejected" || c.claim_status === "Disqualified") {
            disqualifiedOrRejectedProjectIds.add(c.project_id);
        }
    });

    const pendingCounts = {};
    allPendingSnap.docs.forEach((d) => {
        const pid = d.data().project_id;
        pendingCounts[pid] = (pendingCounts[pid] || 0) + 1;
    });

    const projects = pSnap.docs
        .map((d) => ({
            id: d.id,
            ...d.data(),
            pending_claims_count: pendingCounts[d.id] || 0
        }))
        .filter((p) => {
            if (p.bounty_status !== "Locked") return false;
            const disqList = Array.isArray(p.disqualified_expert_ids) ? p.disqualified_expert_ids : [];
            if (disqList.includes(expert.id)) return false;
            return !disqualifiedOrRejectedProjectIds.has(p.id);
        })
        .sort((a, b) => {
            const aPrem = isPremiumActive(a) ? 0 : 1;
            const bPrem = isPremiumActive(b) ? 0 : 1;
            if (aPrem !== bPrem) return aPrem - bPrem;
            return (toDate(b.created_at)?.getTime() || 0) - (toDate(a.created_at)?.getTime() || 0);
        });

    return { projects, myClaimsByProject };
}

export async function submitClaim(project, expert, pitchNote = "") {
    requireFirebase();
    await autoDisqualifyExpiredAudits().catch(() => {});
    if (project.project_status !== "Open") {
        throw new Error("Proyek sudah disetujui untuk Expert lain atau tidak lagi terbuka.");
    }
    const disqualifiedList = Array.isArray(project.disqualified_expert_ids) ? project.disqualified_expert_ids : [];
    if (disqualifiedList.includes(expert.id)) {
        throw new Error("Anda telah didiskualifikasi dari proyek ini karena melewati batas waktu audit 7 hari sebelumnya.");
    }

    const existingSnap = await getDocs(
        query(
            collection(db, "review_claims"),
            where("project_id", "==", project.id),
            where("expert_id", "==", expert.id)
        )
    );
    if (!existingSnap.empty) {
        const existing = existingSnap.docs[0];
        const cStatus = existing.data()?.claim_status;
        if (cStatus === "Disqualified") {
            throw new Error("Anda telah didiskualifikasi dari proyek ini karena melewati batas waktu audit 7 hari sebelumnya.");
        }
        if (cStatus === "Rejected") {
            // Proyek terbuka kembali: hapus klaim lama agar bisa mengajukan ulang
            await deleteDoc(existing.ref);
        } else {
            throw new Error("Anda sudah mengajukan klaim pada proyek ini.");
        }
    }

    await addDoc(collection(db, "review_claims"), {
        project_id: project.id,
        expert_id: expert.id,
        expert_name: expert.name,
        claim_status: "Pending",
        pitch_note: String(pitchNote || "").trim() || null,
        created_at: serverTimestamp()
    });

    await createNotification(
        project.developer_id,
        `${expert.name} mengajukan klaim review untuk "${project.title}".`,
        "workspace-developer.html"
    );
}

export async function cancelClaim(claim, expert) {
    requireFirebase();
    if (claim.expert_id !== expert.id) throw new Error("Akses ditolak.");
    if (claim.claim_status !== "Pending") {
        throw new Error("Klaim sudah diproses oleh Developer dan tidak dapat dibatalkan.");
    }
    const pSnap = await getDoc(doc(db, "projects", claim.project_id));
    await deleteDoc(doc(db, "review_claims", claim.id));
    if (pSnap.exists()) {
        const p = pSnap.data();
        await createNotification(
            p.developer_id,
            `${expert.name} membatalkan pengajuan klaim untuk proyek "${p.title}".`
        );
    }
}

export async function fetchExpertClaimsAndReviews(expertId) {
    requireFirebase();
    await autoDisqualifyExpiredAudits().catch(() => {});
    const cSnap = await getDocs(query(collection(db, "review_claims"), where("expert_id", "==", expertId)));
    const claims = cSnap.docs.map((d) => ({ id: d.id, ...d.data() }));
    claims.sort((a, b) => (toDate(b.created_at)?.getTime() || 0) - (toDate(a.created_at)?.getTime() || 0));

    let validatedCount = 0;
    await Promise.all(
        claims.map(async (c) => {
            const [pSnap, rSnap, sSnap] = await Promise.all([
                getDoc(doc(db, "projects", c.project_id)),
                getDocs(
                    query(
                        collection(db, "review_results"),
                        where("project_id", "==", c.project_id),
                        where("expert_id", "==", expertId)
                    )
                ),
                c.claim_status === "Approved" ? getDoc(doc(db, "project_secrets", c.project_id)) : Promise.resolve(null)
            ]);
            c.project = pSnap.exists() ? { id: pSnap.id, ...pSnap.data() } : null;
            const revs = rSnap.docs.map((d) => ({ id: d.id, ...d.data() }));
            c.reviewResult = revs[0] || null;
            if (c.reviewResult?.review_status === "Validated") validatedCount += 1;
            c.secrets = sSnap && sSnap.exists() ? sSnap.data() : {};
        })
    );

    return { claims: claims.filter((c) => c.project !== null), validatedCount };
}

export async function saveOrSubmitReview(project, expert, data, submitFinal = true) {
    requireFirebase();
    if (project.expert_id !== expert.id && project.approved_expert_id !== expert.id) {
        throw new Error("Anda tidak berhak menulis review pada proyek ini.");
    }
    if (isAuditDeadlineExpired(project)) {
        await autoDisqualifyExpiredAudits().catch(() => {});
        throw new Error("Batas waktu 7 hari audit telah terlampaui. Kerja sama dibatalkan secara otomatis dan Anda didiskualifikasi dari proyek ini.");
    }
    if (submitFinal) {
        if (!String(data.comment || "").trim()) throw new Error("Komentar umum wajib diisi sebelum mengirim review.");
        if (!String(data.problem_identification || "").trim()) throw new Error("Identifikasi masalah wajib diisi sebelum mengirim review.");
        if (!String(data.improvement_suggestion || "").trim()) throw new Error("Saran perbaikan wajib diisi sebelum mengirim review.");
    }
    if (data.sandbox_fork_link && !isValidHttpUrl(data.sandbox_fork_link)) {
        throw new Error("Tautan fork sandbox harus diawali http(s)://.");
    }

    const existingSnap = await getDocs(
        query(
            collection(db, "review_results"),
            where("project_id", "==", project.id),
            where("expert_id", "==", expert.id)
        )
    );

    const payload = {
        project_id: project.id,
        expert_id: expert.id,
        annotation: String(data.annotation || "").trim() || null,
        comment: String(data.comment || "").trim() || null,
        problem_identification: String(data.problem_identification || "").trim() || null,
        improvement_suggestion: String(data.improvement_suggestion || "").trim() || null,
        sandbox_fork_link: String(data.sandbox_fork_link || "").trim() || null
    };

    if (submitFinal) {
        payload.review_status = "Submitted";
        payload.submit_date = serverTimestamp();
    } else if (existingSnap.empty || existingSnap.docs[0].data().review_status !== "Needs Revision") {
        payload.review_status = "Draft";
    }

    if (existingSnap.empty) {
        await addDoc(collection(db, "review_results"), {
            ...payload,
            validated_date: null,
            revision_note: null,
            created_at: serverTimestamp()
        });
    } else {
        await updateDoc(existingSnap.docs[0].ref, payload);
    }

    if (submitFinal) {
        await updateDoc(doc(db, "projects", project.id), { project_status: "Pending Validation" });
        await createNotification(
            project.developer_id,
            `Hasil review untuk "${project.title}" telah dikirim oleh ${expert.name}. Silakan lakukan validasi.`,
            "workspace-developer.html"
        );
    }
}

export async function withdrawExpertBalance(expert) {
    requireFirebase();
    let withdrawn = 0;

    await runTransaction(db, async (t) => {
        const expRef = doc(db, "users", expert.id);
        const expSnap = await t.get(expRef);
        const curr = Number(expSnap.data().balance || 0);
        if (curr <= 0) return;
        withdrawn = curr;
        t.update(expRef, { balance: 0 });
    });

    if (withdrawn <= 0) {
        throw new Error("Saldo Anda saat ini Rp 0.");
    }

    await recordTransaction({
        userId: expert.id,
        userName: expert.name,
        type: "Penarikan Saldo",
        amount: withdrawn,
        paymentMethod: "Bank Transfer",
        notes: "Penarikan saldo bounty Expert ke rekening terdaftar"
    });

    return withdrawn;
}

export async function fetchAllValidatedReviewsForExpert(expertId) {
    requireFirebase();
    const revSnap = await getDocs(
        query(
            collection(db, "review_results"),
            where("expert_id", "==", expertId),
            where("review_status", "==", "Validated")
        )
    );
    const reviews = revSnap.docs.map((d) => ({ id: d.id, ...d.data() }));
    await Promise.all(
        reviews.map(async (r) => {
            const pSnap = await getDoc(doc(db, "projects", r.project_id));
            r.project = pSnap.exists() ? { id: pSnap.id, ...pSnap.data() } : null;
        })
    );
    return reviews.sort((a, b) => (toDate(b.validated_date)?.getTime() || 0) - (toDate(a.validated_date)?.getTime() || 0));
}

export async function updateExpertPortfolio(expert, payload, pdfFile = null) {
    requireFirebase();
    if (!payload.skills || payload.skills.length === 0) {
        throw new Error("Pilih minimal satu keahlian.");
    }
    if (payload.portfolio_link && !isValidHttpUrl(payload.portfolio_link)) {
        throw new Error("Tautan portofolio harus diawali http(s)://.");
    }

    const updateData = {
        portfolio_headline: String(payload.portfolio_headline || "").trim() || null,
        portfolio_bio: String(payload.portfolio_bio || "").trim() || null,
        portfolio_link: String(payload.portfolio_link || "").trim() || null,
        contact_email: String(payload.contact_email || "").trim() || expert.email,
        contact_phone: String(payload.contact_phone || "").trim() || null,
        skills: payload.skills,
        portfolio_public: Boolean(payload.portfolio_public),
        hidden_review_ids: payload.hidden_review_ids || []
    };

    if (pdfFile) {
        if (pdfFile.type !== "application/pdf") throw new Error("File lampiran harus berformat PDF.");
        if (pdfFile.size > 2 * 1024 * 1024) throw new Error("Ukuran maksimal PDF adalah 2 MB.");
        if (!storage) throw new Error("Firebase Storage belum diaktifkan.");

        const path = `portfolios/${expert.id}/cv_${Date.now()}.pdf`;
        const sRef = storageRef(storage, path);
        await uploadBytes(sRef, pdfFile);
        updateData.portfolio_file = await getDownloadURL(sRef);
        updateData.portfolio_file_path = path;
        updateData.portfolio_upload_date = serverTimestamp();
    }

    await updateDoc(doc(db, "users", expert.id), updateData);
}

export async function deleteExpertPdf(expert) {
    requireFirebase();
    if (expert.portfolio_file_path && storage) {
        await deleteObject(storageRef(storage, expert.portfolio_file_path)).catch(() => {});
    }
    await updateDoc(doc(db, "users", expert.id), {
        portfolio_file: null,
        portfolio_file_path: null,
        portfolio_upload_date: null
    });
}

/* ==========================================================================
   Company Actions (UC-09)
   ========================================================================== */
export async function subscribeCompany(company, plan, paymentMethod, simulateFail = false) {
    requireFirebase();
    if (!plan || !plan.days || !plan.price) throw new Error("Paket langganan tidak valid.");

    const tx = await recordTransaction({
        userId: company.id,
        userName: company.company_name || company.name,
        type: "Langganan Bulanan",
        amount: plan.price,
        paymentMethod,
        durationDays: plan.days,
        simulateFailure: simulateFail,
        notes: `${plan.name} (${plan.days} hari)`
    });

    if (tx.transaction_status !== "Success") {
        throw new Error("Pembayaran langganan gagal atau ditolak. Akses talenta tetap dikunci.");
    }

    const baseMs = checkSubscription(company) ? toDate(company.subscription_expiry).getTime() : Date.now();
    await updateDoc(doc(db, "users", company.id), {
        subscription_expiry: Timestamp.fromMillis(baseMs + plan.days * 86400000)
    });
}

export async function fetchCompanyTalents(skill = "all", qText = "") {
    requireFirebase();
    const [expSnap, revSnap] = await Promise.all([
        getDocs(query(collection(db, "users"), where("role", "==", "Expert"), where("account_status", "==", "Active"))),
        getDocs(query(collection(db, "review_results"), where("review_status", "==", "Validated")))
    ]);

    const revCounts = {};
    revSnap.docs.forEach((d) => {
        const eid = d.data().expert_id;
        revCounts[eid] = (revCounts[eid] || 0) + 1;
    });

    let talents = expSnap.docs.map((d) => ({
        id: d.id,
        ...d.data(),
        validated_reviews_count: revCounts[d.id] || 0
    }));

    if (SKILLS.includes(skill)) {
        talents = talents.filter((t) => Array.isArray(t.skills) && t.skills.includes(skill));
    }
    const qLower = qText.trim().toLowerCase();
    if (qLower) {
        talents = talents.filter(
            (t) =>
                String(t.name || "").toLowerCase().includes(qLower) ||
                String(t.portfolio_headline || "").toLowerCase().includes(qLower)
        );
    }

    talents.sort((a, b) => {
        const aSub = isFutureTimestamp(a.subscription_expiry) ? 0 : 1;
        const bSub = isFutureTimestamp(b.subscription_expiry) ? 0 : 1;
        if (aSub !== bSub) return aSub - bSub;
        return Number(b.reputation_score || 0) - Number(a.reputation_score || 0);
    });

    return talents;
}

/* ==========================================================================
   Admin Actions (UC-16, UC-17, SM-02, SM-06)
   ========================================================================== */
export async function fetchAdminEscrowData() {
    requireFirebase();
    const [pSnap, tSnap] = await Promise.all([
        getDocs(collection(db, "projects")),
        getDocs(collection(db, "transactions"))
    ]);

    const projects = pSnap.docs
        .map((d) => ({ id: d.id, ...d.data() }))
        .sort((a, b) => (toDate(b.created_at)?.getTime() || 0) - (toDate(a.created_at)?.getTime() || 0));

    const transactions = tSnap.docs
        .map((d) => ({ id: d.id, ...d.data() }))
        .sort((a, b) => (toDate(b.created_at)?.getTime() || 0) - (toDate(a.created_at)?.getTime() || 0))
        .slice(0, 30);

    return { projects, transactions };
}

export async function adminResolveDispute(project, admin, decision, note = "") {
    requireFirebase();
    if (project.bounty_status !== "Disputed") {
        throw new Error("Proyek ini tidak berada dalam status sengketa.");
    }

    if (decision === "Release") {
        const commission = calculateCommission(project.bounty_amount);
        const net = netBountyAmount(project.bounty_amount);
        const revSnap = await getDocs(query(collection(db, "review_results"), where("project_id", "==", project.id)));

        await runTransaction(db, async (t) => {
            const pRef = doc(db, "projects", project.id);
            const expRef = doc(db, "users", project.expert_id);
            const expSnap = await t.get(expRef);

            const currBal = Number(expSnap.data().balance || 0);
            const currRep = Number(expSnap.data().reputation_score || 0);

            t.update(expRef, { balance: currBal + net, reputation_score: currRep + 10 });
            t.update(pRef, {
                commission_amount: commission,
                bounty_status: "Released",
                project_status: "Completed",
                released_date: serverTimestamp(),
                resolution_decision: "Release",
                resolved_by: admin.id,
                resolved_date: serverTimestamp(),
                resolution_note: note.trim() || "Keputusan Admin: hasil review valid, dana dicairkan ke Expert."
            });

            revSnap.docs.forEach((rDoc) => {
                t.update(rDoc.ref, { review_status: "Validated", validated_date: serverTimestamp() });
            });
        });

        await recordTransaction({
            userId: project.expert_id,
            userName: project.expert_name || "Expert",
            projectId: project.id,
            type: "Pencairan Bounty",
            amount: net,
            paymentMethod: "Escrow System",
            notes: `Pencairan bounty sengketa "${project.title}" (Komisi: ${formatRupiah(commission)})`
        });

        await createNotification(
            project.developer_id,
            `Sengketa "${project.title}" diselesaikan Admin: dana dicairkan ke Expert.`,
            "workspace-developer.html"
        );
        await createNotification(
            project.expert_id,
            `Sengketa "${project.title}" diselesaikan Admin: bounty ${formatRupiah(net)} dicairkan ke saldo Anda.`,
            "workspace-expert.html"
        );
        return;
    }

    if (decision === "Refund") {
        const refundAmount = Number(project.bounty_amount || 0);
        await runTransaction(db, async (t) => {
            const pRef = doc(db, "projects", project.id);
            const devRef = doc(db, "users", project.developer_id);
            const devSnap = await t.get(devRef);
            const currBal = Number(devSnap.data().balance || 0);

            t.update(devRef, { balance: currBal + refundAmount });
            t.update(pRef, {
                bounty_status: "Refunded",
                project_status: "Completed",
                resolution_decision: "Refund",
                resolved_by: admin.id,
                resolved_date: serverTimestamp(),
                resolution_note: note.trim() || "Keputusan Admin: dana bounty dikembalikan penuh ke Developer."
            });
        });

        await recordTransaction({
            userId: project.developer_id,
            userName: project.developer_name || "Developer",
            projectId: project.id,
            type: "Pengembalian Dana",
            amount: refundAmount,
            paymentMethod: "Escrow System",
            notes: `Pengembalian dana sengketa proyek "${project.title}"`
        });

        await createNotification(
            project.developer_id,
            `Sengketa "${project.title}" diselesaikan Admin: dana ${formatRupiah(refundAmount)} dikembalikan ke saldo Anda.`,
            "workspace-developer.html"
        );
        if (project.expert_id) {
            await createNotification(
                project.expert_id,
                `Sengketa "${project.title}" diselesaikan Admin: dana dikembalikan ke Developer.`,
                "workspace-expert.html"
            );
        }
        return;
    }

    throw new Error("Keputusan sengketa tidak valid.");
}

export async function fetchAllUsers() {
    requireFirebase();
    const snap = await getDocs(collection(db, "users"));
    return snap.docs
        .map((d) => ({ id: d.id, ...d.data() }))
        .sort((a, b) => (toDate(b.created_at)?.getTime() || 0) - (toDate(a.created_at)?.getTime() || 0));
}

export async function adminUpdateUserStatus(targetUser, newStatus) {
    requireFirebase();
    if (targetUser.role === "Admin") {
        throw new Error("Akun Admin sistem tidak dapat diubah statusnya.");
    }
    if (targetUser.account_status === "Deleted") {
        throw new Error("Akun yang sudah dihapus bersifat permanen (final state SM-06).");
    }
    if (!["Active", "Inactive", "Deleted"].includes(newStatus)) {
        throw new Error("Status akun tidak valid.");
    }
    await updateDoc(doc(db, "users", targetUser.id), { account_status: newStatus });
}
