
import {
    createUserWithEmailAndPassword,
    signInWithEmailAndPassword,
    signOut
} from "https://www.gstatic.com/firebasejs/11.1.0/firebase-auth.js";
import {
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

import {
    SKILLS, PREMIUM_PACKAGES, MONTHLY_SUBSCRIPTION_PRICE, calculateCommission,
    netBountyAmount, checkSubscription, isPremiumActive, isFutureTimestamp,
    isValidHttpUrl, formatRupiah, toDate, toMillis, depthScore,
    AUDIT_DEADLINE_MS, VALIDATION_SLA_MS, isAuditDeadlineExpired,
    isValidationSlaExpired, canCancelProject, formatDeadlineCountdown
} from "./domain.js";

/* ==========================================================================
   Notification Helpers
   ========================================================================== */
export async function createNotification(userId, message, link = null, title = "Pemberitahuan Sistem") {
    requireFirebase();
    await addDoc(collection(db, "notifications"), {
        user_id: userId,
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
    const uid = auth.currentUser?.uid;
    if (!uid) return [];
    const profile = (await getDoc(doc(db,"users",uid))).data();
    if (!profile || !["Developer","Expert"].includes(profile.role)) return [];
    const field = profile.role === "Developer" ? "developer_id" : "expert_id";
    const owned = await getDocs(query(collection(db, "projects"),where(field,"==",uid)));
    const inReviewSnap = {docs:owned.docs.filter(d=>d.data().project_status === "In Review")};
    if (!inReviewSnap.docs.length) return [];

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
        const disqualified = Array.isArray(project.disqualified_expert_ids)
            ? [...project.disqualified_expert_ids] : [];
        if (!disqualified.includes(expertId)) disqualified.push(expertId);

        try {
            const changed = await runTransaction(db, async batch => {
                const fresh = (await batch.get(pDoc.ref)).data();
                if (fresh?.bounty_status !== "Locked" || !isAuditDeadlineExpired(fresh) ||
                    (fresh.expert_id || fresh.approved_expert_id) !== expertId) return false;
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
                claimsSnap.docs.forEach((c) =>
                    batch.update(c.ref, { claim_status: "Disqualified" })
                );
                // Draft lama Expert yang didiskualifikasi dibatalkan agar tidak tampil ke Expert berikutnya
                revSnap.docs.forEach((r) => batch.update(r.ref, { review_status: "Voided" }));
        
                return true;
            });
            if (!changed) continue;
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
   7-Day Validation Auto-Release Engine (Revisi #4 / SM-01 / SM-02)
   ========================================================================== */
// Pemeriksaan saat dashboard dibuka. Penjadwal server tetap diperlukan saat semua klien tutup.
export async function autoReleaseExpiredValidations(actorRole = "") {
    requireFirebase();
    const uid = auth.currentUser?.uid;
    if (!uid || !["Admin","Developer","Expert"].includes(actorRole)) return [];
    const condition = actorRole === "Admin"
        ? where("project_status", "==", "Pending Validation")
        : where(actorRole === "Expert" ? "expert_id" : "developer_id", "==", uid);
    const projects = await getDocs(query(collection(db,"projects"),condition));
    const released = [];
    for (const project of projects.docs) {
        const candidate = project.data();
        if (candidate.project_status !== "Pending Validation" || candidate.bounty_status !== "Locked") continue;
        const expertId = candidate.expert_id || candidate.approved_expert_id;
        if (!expertId || candidate.payout_retry_pending) continue;
        try {
            const rows = await getDocs(query(collection(db,"review_results"),
                where("project_id","==",project.id),where("expert_id","==",expertId)));
            const reports = rows.docs.filter(d => d.data().review_status === "Submitted");
            if (reports.length !== 1) continue;
            const report = reports[0];
            const paid = await runTransaction(db, async tx => {
                const p = (await tx.get(project.ref)).data();
                const r = (await tx.get(report.ref)).data();
                if (!p || !r || p.project_status !== "Pending Validation" || p.bounty_status !== "Locked" ||
                    p.payout_retry_pending || p.deleted_at || (p.dispute_reason && !p.dispute_resolution) ||
                    (p.expert_id || p.approved_expert_id) !== expertId ||
                    (p.submitted_review_id && p.submitted_review_id !== report.id) ||
                    r.review_status !== "Submitted" || r.project_id !== project.id ||
                    r.expert_id !== expertId || r.developer_id !== p.developer_id ||
                    !Number.isSafeInteger(p.bounty_amount) || p.bounty_amount < 50000) return false;
                const submitted = toMillis(r.submit_date);
                const start = Math.max(submitted, toMillis(p.review_submitted_at) || 0);
                if (!submitted || Date.now() < start + VALIDATION_SLA_MS) return false;
                const expert = doc(db,"users",expertId);
                const user = (await tx.get(expert)).data();
                if (user?.role !== "Expert" || user.account_status !== "Active") return false;
                const net = netBountyAmount(p.bounty_amount);
                const stamp = serverTimestamp();
                tx.update(expert,{balance:Number(user.balance || 0) + net});
                tx.update(report.ref,{review_status:"Validated",validated_date:stamp,validated_at:stamp});
                tx.update(project.ref,{project_status:"Completed",bounty_status:"Released",auto_released:true,
                    released_date:stamp,completed_at:stamp,commission_amount:calculateCommission(p.bounty_amount)});
                tx.set(doc(db,"transactions","sla_"+project.id),{
                    project_id:project.id,user_id:expertId,user_name:user.name || "Expert",amount:net,
                    transaction_type:"Pencairan Bounty",transaction_status:"Success",
                    payment_method:"Escrow SLA 7 hari",commission_amount:calculateCommission(p.bounty_amount),created_at:stamp
                });
                for (const id of [expertId,p.developer_id]) {
                    tx.set(doc(collection(db,"notifications")),{user_id:id,recipient_id:id,
                        title:"Pencairan otomatis",body:"Bounty "+p.title+" dicairkan setelah tujuh hari.",
                        is_read:false,created_at:stamp});
                }
                return true;
            });
            if (paid) released.push(project.id);
        } catch (error) {
            console.warn("Pemeriksaan SLA gagal",project.id,error.message);
        }
    }
    return released;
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

export async function compressImageFileToDataUrl(file, maxWidth = 840, quality = 0.72) {
    return new Promise((resolve, reject) => {
        const reader = new FileReader();
        reader.onerror = () => reject(new Error("Gagal membaca file gambar."));
        reader.onload = () => {
            const img = new Image();
            img.onerror = () => reject(new Error("File bukan gambar yang valid."));
            img.onload = () => {
                const scale = Math.min(1, maxWidth / Math.max(1, img.width));
                const w = Math.round(img.width * scale);
                const h = Math.round(img.height * scale);
                const canvas = document.createElement("canvas");
                canvas.width = w;
                canvas.height = h;
                const ctx = canvas.getContext("2d");
                ctx.drawImage(img, 0, 0, w, h);
                resolve(canvas.toDataURL("image/jpeg", quality));
            };
            img.src = reader.result;
        };
        reader.readAsDataURL(file);
    });
}

export async function lockBountyAndCreateProject(developer, projectData, imageFiles = [], simulateError = false) {
    requireFirebase();
    const bounty = Number(projectData.bounty_amount);
    const isPremium = Boolean(projectData.is_premium);
    const premiumDays = isPremium ? Number(projectData.premium_days || 7) : 0;
    const premiumCost = isPremium ? Number(projectData.premium_cost ?? 50000) : 0;
    const totalNeeded = bounty + premiumCost;

    if (!projectData.title?.trim()) throw new Error("Judul proyek wajib diisi.");
    if (!isValidHttpUrl(projectData.repository_link)) throw new Error("Tautan repository harus diawali http(s)://.");
    if (!isValidHttpUrl(projectData.sandbox_link)) throw new Error("Tautan cloud sandbox harus diawali http(s)://.");
    if (!SKILLS.includes(projectData.skill_category)) throw new Error("Kategori keahlian tidak valid.");
    if (!Number.isSafeInteger(bounty) || bounty < 50000) {
        throw new Error("Nominal bounty wajib berupa rupiah bulat, minimal Rp50.000.");
    }

    if (simulateError) {
        throw new Error("Gagal mengunggah proyek. Koneksi gerbang pembayaran terputus, dana tidak dikunci.");
    }

    // NFR-08 Idempotency Key check
    const idempotencyKey = projectData.idempotency_key || `${developer.id}_${Date.now()}`;
    if (projectData.idempotency_key) {
        const dupSnap = await getDocs(
            query(
                collection(db, "projects"),
                where("developer_id", "==", developer.id),
                where("idempotency_key", "==", idempotencyKey)
            )
        );
        if (!dupSnap.empty) {
            return dupSnap.docs[0].id;
        }
    }

    const uploadedUrls = [];
    if (imageFiles && imageFiles.length > 0) {
        const filesToUpload = Array.from(imageFiles).slice(0, 4);
        for (const file of filesToUpload) {
            if (!String(file.type || "").startsWith("image/")) continue;
            let url = "";
            if (storage) {
                try {
                    const path = `projects/${developer.id}/${Date.now()}_${file.name.replace(/[^a-zA-Z0-9._-]/g, "_")}`;
                    const sRef = storageRef(storage, path);
                    await uploadBytes(sRef, file);
                    url = await getDownloadURL(sRef);
                } catch {
                    url = "";
                }
            }
            if (!url) {
                // Fallback terkompresi agar thumbnail proyek tetap tampil tanpa Storage Blaze
                url = await compressImageFileToDataUrl(file);
            }
            if (url) uploadedUrls.push(url);
        }
    }

    if (uploadedUrls.join("").length > 750000) throw new Error("Ukuran gabungan gambar terlalu besar. Kurangi jumlah atau resolusinya.");
    const projectRef = doc(db, "projects", idempotencyKey);
    const premiumExpiry = isPremium ? Timestamp.fromMillis(Date.now() + premiumDays * 86400000) : null;

    await runTransaction(db, async (t) => {

        const devRef = doc(db, "users", developer.id);
        const devSnap = await t.get(devRef);
        if (!devSnap.exists()) throw new Error("Akun Developer tidak ditemukan.");
        if (devSnap.data().last_publish_key === idempotencyKey) return;
        const currBal = Number(devSnap.data().balance || 0);
        if (currBal < totalNeeded) {
            throw new Error(`Saldo tidak mencukupi (${formatRupiah(currBal)}). Dibutuhkan ${formatRupiah(totalNeeded)}.`);
        }

        t.update(devRef, { last_publish_key:idempotencyKey, balance: currBal - totalNeeded });
        t.set(projectRef, {
            developer_id: developer.id,
            developer_name: developer.name,
            expert_id: null,
            expert_name: null,
            approved_expert_id: "",
            approved_expert_name: "",
            title: projectData.title.trim(),
            description: String(projectData.description || "").trim(),
            skill_category: projectData.skill_category,
            bounty_amount: bounty,
            project_status: "Open",
            bounty_status: "Locked",
            is_premium: isPremium,
            premium_expiry: premiumExpiry,
            pending_claims_count: 0,
            locked_date: serverTimestamp(),
            released_date: null,
            commission_amount: 0,
            preview_images: uploadedUrls,
            idempotency_key: idempotencyKey,
            resolution_decision: null,
            resolved_by: null,
            resolved_date: null,
            resolution_note: null,
            created_at: serverTimestamp()
        });
        t.set(doc(db, "project_secrets", projectRef.id), {
            developer_id: developer.id,
            allowed_expert_id: "",
            repository_link: projectData.repository_link.trim(),
            sandbox_link: projectData.sandbox_link.trim(),
            updated_at: serverTimestamp()
        });
        t.set(doc(db,"transactions","lock_"+projectRef.id), {
            user_id: developer.id, user_name:developer.name, project_id:projectRef.id,
            transaction_type:isPremium ? "Kunci Bounty + Visibilitas Premium" : "Kunci Bounty",
            amount:totalNeeded, payment_method:"Saldo Dompet Revio", transaction_status:"Success",
            duration_days:premiumDays || null,created_at:serverTimestamp()
        });
    });

    return projectRef.id;
}

export async function cancelProject(project, developer) {
    requireFirebase();
    if (project.developer_id !== developer.id) {
        throw new Error("Anda tidak memiliki akses membatalkan proyek ini.");
    }
    if (!canCancelProject(project)) {
        throw new Error("Proyek hanya dapat dibatalkan saat masih Open (tanpa Expert disetujui) atau In Review yang melewati batas waktu 7 hari.");
    }

    const refundAmount = Number(project.bounty_amount || 0);
    const [claimsSnap, revSnap] = await Promise.all([
        getDocs(query(collection(db, "review_claims"), where("project_id", "==", project.id))),
        getDocs(query(collection(db, "review_results"), where("project_id", "==", project.id)))
    ]);

    await runTransaction(db, async (t) => {
        const pRef = doc(db, "projects", project.id);
        const pSnap = await t.get(pRef);
        if (!pSnap.exists()) throw new Error("Proyek tidak ditemukan.");
        const pData = pSnap.data();
        if (pData.developer_id !== developer.id || Number(pData.bounty_amount) !== refundAmount || !canCancelProject({ id: project.id, ...pData })) {
            throw new Error("Status proyek sudah berubah dan tidak dapat dibatalkan.");
        }

        const devRef = doc(db, "users", developer.id);
        const devSnap = await t.get(devRef);
        if (!devSnap.exists()) throw new Error("Akun Developer tidak ditemukan.");

        const currBal = Number(devSnap.data().balance || 0);
        t.update(devRef, { balance: currBal + refundAmount });
        t.update(pRef, {
            project_status: "Cancelled",
            bounty_status: "Refunded",
            cancelled_date: serverTimestamp(), deleted_at: serverTimestamp(),
            pending_claims_count: 0
        });

        claimsSnap.docs.forEach((cDoc) => {
            if (cDoc.data().claim_status === "Pending" || cDoc.data().claim_status === "Approved") {
                t.update(cDoc.ref, { claim_status: "Rejected" });
            }
        });
        revSnap.docs.forEach((rDoc) => {
            const st = rDoc.data().review_status;
            if (st === "Draft" || st === "Needs Revision") {
                t.update(rDoc.ref, { review_status: "Closed" });
            }
        });
        t.set(doc(db,"transactions","refund_"+project.id), {
            created_at: serverTimestamp(), transaction_status: "Success",
        user_id: developer.id,
        user_name: developer.name,
        project_id: project.id,
        transaction_type: "Pengembalian Dana (Pembatalan Proyek)",
        amount: refundAmount,
        payment_method: "Escrow Refund 100%",
        notes: `Pembatalan proyek "${project.title}" — dana dikembalikan 100% tanpa komisi (BR-05).`
    });
    });



    const notifiedExperts = new Set();
    for (const cDoc of claimsSnap.docs) {
        const eid = cDoc.data()?.expert_id;
        if (eid && !notifiedExperts.has(eid)) {
            notifiedExperts.add(eid);
            await createNotification(
                eid,
                `Proyek "${project.title}" dibatalkan oleh Developer sebelum audit selesai.`,
                "workspace-expert.html",
                "Proyek Dibatalkan"
            ).catch(() => {});
        }
    }

    return refundAmount;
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
        const current = (await t.get(chosenRef)).data();
        if (!current || current.claim_status !== "Pending" || current.project_id !== claim.project_id || current.expert_id !== claim.expert_id || project.bounty_status !== "Locked") throw new Error("Klaim sudah tidak tersedia.");
        t.set(doc(db,"project_secrets",claim.project_id), {developer_id:developer.id,allowed_expert_id:claim.expert_id}, {merge:true});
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
            pending_claims_count: 0, review_deadline: reviewDeadline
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

export async function validateReview(project, developer, options = {}) {
    requireFirebase();
    const simulateGatewayError = typeof options === "boolean" ? options : Boolean(options?.simulateGatewayError);
    const rating = typeof options === "object" && options?.rating ? Number(options.rating) : null;
    const feedbackComment = typeof options === "object" ? String(options?.comment || "").trim() : "";

    if (project.developer_id !== developer.id) {
        throw new Error("Anda tidak berhak memvalidasi proyek ini.");
    }
    if (project.project_status !== "Pending Validation" || !project.reviewResult) {
        throw new Error("Belum ada hasil review yang siap divalidasi.");
    }
    if (project.bounty_status === "Disputed") {
        throw new Error("Proyek sedang dalam status sengketa dan menunggu keputusan Admin.");
    }

    const expertId = project.expert_id || project.approved_expert_id;
    const expertName = project.expert_name || project.approved_expert_name || "Expert";
    const repGain = 10;
    async function checkReport(tx) {
        const fresh = (await tx.get(doc(db,"projects",project.id))).data();
        const review = (await tx.get(doc(db,"review_results",project.reviewResult.id))).data();
        if (!fresh || fresh.project_status !== "Pending Validation" || fresh.bounty_status !== "Locked" ||
            fresh.developer_id !== developer.id || !review || review.review_status !== "Submitted" ||
            review.project_id !== project.id || review.expert_id !== expertId ||
            (fresh.submitted_review_id && fresh.submitted_review_id !== project.reviewResult.id))
            throw new Error("Validasi tidak tersedia. Muat ulang status laporan.");
    }
    if (rating && (!Number.isInteger(rating) || rating < 1 || rating > 5 || !feedbackComment)) throw new Error("Lengkapi rating dan komentar.");

    // SM-01 #7 & SM-02 #3: Jika payout gateway gagal, ReviewResult tetap Validated agar retryPayout() dapat dijalankan tanpa validasi ulang
    if (simulateGatewayError) {
        await runTransaction(db, async (t) => {
        await checkReport(t);
            t.update(doc(db, "review_results", project.reviewResult.id), {
                review_status: "Validated",
                validated_date: serverTimestamp(),
                validated_at: serverTimestamp(),
                ...(rating ? { developer_rating: rating } : {})
            });
            t.update(doc(db, "projects", project.id), {
                payout_retry_pending: true
            });
        });
        throw new Error("Sistem pembayaran mengalami gangguan sementara. Review sudah berstatus Validated dan dana tetap aman Locked; klik 'Coba Cairkan Ulang'.");
    }

    const commission = calculateCommission(project.bounty_amount);
    const net = netBountyAmount(project.bounty_amount);

    await runTransaction(db, async (t) => {
        await checkReport(t);
        const pRef = doc(db, "projects", project.id);
        const pSnap = await t.get(pRef);
        const pData = pSnap.data();

        if (pData.project_status !== "Pending Validation" || pData.bounty_status !== "Locked" || pData.bounty_amount !== project.bounty_amount || (pData.expert_id || pData.approved_expert_id) !== expertId) {
            throw new Error("Dana proyek ini sudah diproses sebelumnya.");
        }

        const expRef = doc(db, "users", expertId);
        const expSnap = await t.get(expRef);
        if (!expSnap.exists()) throw new Error("Akun Expert tidak ditemukan.");

        const currBal = Number(expSnap.data().balance || 0);
        const currRep = Number(expSnap.data().reputation_score || 0);

        t.update(doc(db, "review_results", project.reviewResult.id), {
            review_status: "Validated",
            validated_date: serverTimestamp(),
            validated_at: serverTimestamp(),
            ...(rating ? { developer_rating: rating } : {})
        });

        t.update(expRef, {
            balance: currBal + net,
            reputation_score: currRep + repGain
        });

        t.update(pRef, {
            commission_amount: commission,
            bounty_status: "Released",
            project_status: "Completed",
            released_date: serverTimestamp(),
            completed_at: serverTimestamp(),
            payout_retry_pending: false
        });
        t.set(doc(db,"transactions","pay_"+project.id), {
            created_at: serverTimestamp(), transaction_status: "Success",
        user_id: expertId,
        user_name: expertName,
        project_id: project.id,
        transaction_type: "Pencairan Bounty",
        amount: net,
        payment_method: "Escrow System",
        notes: `Pencairan bounty "${project.title}" (Komisi platform: ${formatRupiah(commission)})`
    });
    });

    if (rating && expertId) {
        await submitExpertReview({
            projectId: project.id,
            projectTitle: project.title,
            reviewId: project.reviewResult.id,
            expertId,
            developerId: developer.id,
            developerName: developer.name,
            rating,
            comment: feedbackComment
        }).catch(error => { throw new Error("Dana sudah cair. Ulasan gagal disimpan, coba lewat profil Expert. " + error.message); });
    }
    await createNotification(
        expertId,
        `Bounty "${project.title}" cair ${formatRupiah(net)} (komisi 2,5% dipotong). Reputasi +${repGain}!`,
        "workspace-expert.html?section=wallet"
    );
}

export async function retryPayout(project, developer, simulateGatewayError = false) {
    requireFirebase();
    if (project.developer_id !== developer.id) {
        throw new Error("Akses ditolak.");
    }
    if (project.project_status !== "Pending Validation" || project.bounty_status !== "Locked") {
        throw new Error("Proyek tidak dalam status menunggu pencairan ulang.");
    }
    if (simulateGatewayError) {
        throw new Error("Gangguan sistem pembayaran masih berlangsung. Dana tetap aman Locked di escrow.");
    }

    const expertId = project.expert_id || project.approved_expert_id;
    const expertName = project.expert_name || project.approved_expert_name || "Expert";
    const commission = calculateCommission(project.bounty_amount);
    const net = netBountyAmount(project.bounty_amount);

    await runTransaction(db, async (t) => {
        const pRef = doc(db, "projects", project.id);
        const pSnap = await t.get(pRef);
        const pData = pSnap.data();
        if (pData.project_status !== "Pending Validation" || !pData.payout_retry_pending || pData.bounty_status !== "Locked") {
            throw new Error("Dana proyek ini sudah diproses sebelumnya.");
        }
        const expRef = doc(db, "users", expertId);
        const expSnap = await t.get(expRef);
        if (!expSnap.exists()) throw new Error("Akun Expert tidak ditemukan.");

        t.update(expRef, {
            balance: Number(expSnap.data().balance || 0) + net,
            reputation_score: Number(expSnap.data().reputation_score || 0) + 10
        });
        t.update(pRef, {
            commission_amount: commission,
            bounty_status: "Released",
            project_status: "Completed",
            released_date: serverTimestamp(),
            completed_at: serverTimestamp(),
            payout_retry_pending: false
        });
        t.set(doc(db,"transactions","pay_"+project.id), {
            created_at: serverTimestamp(), transaction_status: "Success",
        user_id: expertId,
        user_name: expertName,
        project_id: project.id,
        transaction_type: "Pencairan Bounty (Retry)",
        amount: net,
        payment_method: "Escrow Retry Payout",
        notes: `Pencairan ulang berhasil untuk "${project.title}" (Komisi: ${formatRupiah(commission)})`
    });
    });



    await createNotification(
        expertId,
        `Pencairan ulang bounty "${project.title}" berhasil: ${formatRupiah(net)} masuk ke saldo Anda.`,
        "workspace-expert.html?section=wallet"
    );
}

/* ==========================================================================
   Developer Reviews & Rating for Expert Profile (Revisi #3)
   ========================================================================== */
export async function submitExpertReview({ projectId, projectTitle = "", reviewId = null, expertId, developerId, developerName = "Developer", rating, comment = "" }) {
    requireFirebase();
    const numericRating = Number(rating);
    if (!Number.isInteger(numericRating) || numericRating < 1 || numericRating > 5) {
        throw new Error("Rating wajib antara 1 hingga 5 bintang.");
    }
    const cleanComment = String(comment || "").trim();
    if (!cleanComment || cleanComment.length > 1500) {
        throw new Error("Tuliskan komentar ulasan untuk Expert (maksimal 1.500 karakter).");
    }

    const legacy = await getDocs(query(collection(db,"expert_reviews"),where("project_id","==",projectId),where("developer_id","==",developerId)));
    const savedId = legacy.docs.find(d => d.id === projectId)?.id || legacy.docs[0]?.id || projectId;
    await runTransaction(db, async tx => {
        const project = (await tx.get(doc(db, "projects", projectId))).data();
        if (!project || project.developer_id !== auth.currentUser?.uid || developerId !== project.developer_id ||
            project.project_status !== "Completed" || project.bounty_status !== "Released" ||
            (project.expert_id || project.approved_expert_id) !== expertId || !reviewId)
            throw new Error("Ulasan memerlukan proyek Anda yang sudah selesai dan dicairkan.");
        const result = doc(db,"review_results", reviewId);
        const report = (await tx.get(result)).data();
        if (!report || report.project_id !== projectId || report.expert_id !== expertId || report.review_status !== "Validated")
            throw new Error("Laporan tervalidasi tidak ditemukan.");
        tx.set(doc(db,"expert_reviews",savedId), {
            project_id: projectId, project_title: project.title, review_result_id: reviewId,
            expert_id: expertId, developer_id: developerId, developer_name: developerName,
            rating: numericRating, comment: cleanComment, created_at: serverTimestamp()
        });
        tx.update(result, {developer_rating: numericRating});
    });

    // Perbarui agregat rating pada profil Expert & skor reputasi jika ulasan baru
    const allReviewsSnap = await getDocs(
        query(collection(db, "expert_reviews"), where("expert_id", "==", expertId))
    );
    const total = allReviewsSnap.docs.length;
    const sum = allReviewsSnap.docs.reduce((acc, d) => acc + Number(d.data().rating || 0), 0);
    const ratingAvg = total ? Math.round((sum / total) * 10) / 10 : numericRating;

    const expSnap = await getDoc(doc(db, "users", expertId));
    if (expSnap.exists()) {
        await updateDoc(doc(db, "users", expertId), {rating_avg:ratingAvg, rating_count:total});
    }
    return savedId;
}

export async function fetchExpertReviews(expertId) {
    requireFirebase();
    const snap = await getDocs(
        query(collection(db, "expert_reviews"), where("expert_id", "==", expertId))
    );
    return snap.docs
        .map((d) => ({ id: d.id, ...d.data() }))
        .sort((a, b) => toMillis(b.created_at) - toMillis(a.created_at));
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
        const fresh = (await t.get(doc(db,"projects",project.id))).data();
        if (fresh?.project_status !== "Pending Validation" || fresh.bounty_status !== "Locked" || fresh.payout_retry_pending ||
            (fresh.submitted_review_id && fresh.submitted_review_id !== project.reviewResult.id)) throw new Error("Status laporan berubah.");
        t.update(doc(db, "review_results", project.reviewResult.id), {
            review_status: "Needs Revision",
            revision_note: note
        });
        t.update(doc(db, "projects", project.id), {
            project_status: "In Review", validation_deadline:null, review_submitted_at:null, submitted_review_id:null,
            review_deadline: Timestamp.fromMillis(Date.now() + AUDIT_DEADLINE_MS)
        });
    });

    await createNotification(
        project.expert_id,
        `Review "${project.title}" memerlukan revisi: ${note}`,
        "workspace-expert.html"
    );

}

export async function raiseDispute(project, initiator, reason = "") {
    requireFirebase();
    if (project.bounty_status !== "Locked") {
        throw new Error("Hanya dana berstatus Locked yang dapat disengketakan.");
    }
    const cleanReason = String(reason || "").trim() || "Meminta mediasi Admin terkait hasil review atau validasi.";
    await runTransaction(db, async tx => {
        const ref = doc(db,"projects",project.id);
        const fresh = (await tx.get(ref)).data();
        if (fresh?.bounty_status !== "Locked" || fresh.project_status !== project.project_status) throw new Error("Status escrow berubah.");
        tx.update(ref, {
        project_status: "Disputed",
        bounty_status: "Disputed",
        disputed_by: `${initiator.name} (${initiator.role})`,
        dispute_reason: cleanReason,
        disputed_at: serverTimestamp()
        });
    });

    const expertId = project.expert_id || project.approved_expert_id;
    const otherPartyId = initiator.id === project.developer_id ? expertId : project.developer_id;
    if (otherPartyId) {
        await createNotification(
            otherPartyId,
            `Sengketa diajukan untuk proyek "${project.title}": ${cleanReason}`,
            initiator.id === project.developer_id ? "workspace-expert.html" : "workspace-developer.html",
            "Sengketa Escrow Diajukan"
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
        await updateDoc(doc(db, "projects", project.id), {
            project_status: "Pending Validation",
            review_submitted_at: serverTimestamp(),
            validation_deadline: Timestamp.fromMillis(Date.now() + VALIDATION_SLA_MS)
        });
        await createNotification(
            project.developer_id,
            `Hasil review untuk "${project.title}" telah dikirim oleh ${expert.name}. Anda memiliki 7 hari untuk memvalidasi sebelum dana otomatis dirilis.`,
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

    const targetExpertId = project.expert_id || project.approved_expert_id;
    const targetExpertName = project.expert_name || project.approved_expert_name || "Expert";

    if (decision === "Release") {
        const commission = calculateCommission(project.bounty_amount);
        const net = netBountyAmount(project.bounty_amount);
        const revSnap = await getDocs(query(collection(db, "review_results"), where("project_id", "==", project.id)));

        await runTransaction(db, async (t) => {
            const pRef = doc(db, "projects", project.id);
            const expRef = doc(db, "users", targetExpertId);
            const expSnap = await t.get(expRef);

            const currBal = Number(expSnap.data().balance || 0);

            // BR-10 & SM-02 No. 7: Reputasi tidak bertambah lewat resolusi sengketa Admin
            t.update(expRef, { balance: currBal + net });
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
                t.update(rDoc.ref, { review_status: "Closed" });
            });
        });

        await recordTransaction({
            userId: targetExpertId,
            userName: targetExpertName,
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
            targetExpertId,
            `Sengketa "${project.title}" diselesaikan Admin: bounty ${formatRupiah(net)} dicairkan ke saldo Anda.`,
            "workspace-expert.html"
        );
        return;
    }

    if (decision === "Refund") {
        const refundAmount = Number(project.bounty_amount || 0);
        const revSnap = await getDocs(query(collection(db, "review_results"), where("project_id", "==", project.id)));
        await runTransaction(db, async (t) => {
            const pRef = doc(db, "projects", project.id);
            const devRef = doc(db, "users", project.developer_id);
            const devSnap = await t.get(devRef);
            const currBal = Number(devSnap.data().balance || 0);

            t.update(devRef, { balance: currBal + refundAmount });
            t.update(pRef, {
                bounty_status: "Refunded",
                project_status: "Refunded",
                resolution_decision: "Refund",
                resolved_by: admin.id,
                resolved_date: serverTimestamp(),
                resolution_note: note.trim() || "Keputusan Admin: dana bounty dikembalikan penuh ke Developer."
            });

            revSnap.docs.forEach((rDoc) => {
                t.update(rDoc.ref, { review_status: "Closed" });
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
        if (targetExpertId) {
            await createNotification(
                targetExpertId,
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
