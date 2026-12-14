export const ROLES = ["Developer", "Expert", "Perusahaan", "Admin"];
export const SKILLS = ["HTML/CSS", "JavaScript", "Python", "Algoritma"];
export const COMMISSION_RATE = 0.025; // FR-07: 2.5% platform commission
export const MONTHLY_SUBSCRIPTION_PRICE = 150000;

export const PREMIUM_PACKAGES = {
    7: { days: 7, price: 25000, label: "Paket Boost 7 Hari" },
    30: { days: 30, price: 80000, label: "Paket Spotlight 30 Hari" }
};

export function escapeHtml(value) {
    return String(value ?? "")
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#39;");
}

export function formatRupiah(amount) {
    const num = Number(amount || 0);
    return "Rp " + Math.round(num).toLocaleString("id-ID");
}

export function toDate(ts) {
    if (!ts) return null;
    if (typeof ts.toDate === "function") return ts.toDate();
    if (ts instanceof Date) return ts;
    const d = new Date(ts);
    return Number.isNaN(d.getTime()) ? null : d;
}

export function formatDate(ts, withTime = false) {
    const d = toDate(ts);
    if (!d) return "-";
    const opts = withTime
        ? { day: "2-digit", month: "short", year: "numeric", hour: "2-digit", minute: "2-digit" }
        : { day: "2-digit", month: "short", year: "numeric" };
    return d.toLocaleDateString("id-ID", opts);
}

export function timeAgo(ts) {
    const d = toDate(ts);
    if (!d) return "";
    const diffSec = Math.max(0, Math.floor((Date.now() - d.getTime()) / 1000));
    if (diffSec < 60) return "baru saja";
    const mins = Math.floor(diffSec / 60);
    if (mins < 60) return `${mins} menit lalu`;
    const hours = Math.floor(mins / 60);
    if (hours < 24) return `${hours} jam lalu`;
    const days = Math.floor(hours / 24);
    return `${days} hari lalu`;
}

export function isFutureTimestamp(ts) {
    const d = toDate(ts);
    return d !== null && d.getTime() > Date.now();
}

export function isPremiumActive(project) {
    return isFutureTimestamp(project?.premium_expiry);
}

export function checkSubscription(user) {
    return isFutureTimestamp(user?.subscription_expiry);
}

export function calculateCommission(bountyAmount) {
    return Math.round(Number(bountyAmount || 0) * COMMISSION_RATE * 100) / 100;
}

export function netBountyAmount(bountyAmount) {
    const gross = Number(bountyAmount || 0);
    return Math.round((gross - calculateCommission(gross)) * 100) / 100;
}

export function pipelineStep(project) {
    switch (project?.project_status) {
        case "Open":
            return 0;
        case "In Review":
        case "Pending Validation":
            return 1;
        case "Completed":
            return 2;
        default:
            return 0;
    }
}

export function pipelineLabel(project) {
    switch (project?.project_status) {
        case "Open":
            return "Input · menunggu Expert";
        case "In Review":
            return "Review · Expert menulis";
        case "Pending Validation":
            return "Review · menunggu validasi";
        case "Completed":
            return "Output · selesai";
        default:
            return project?.project_status || "";
    }
}

export function depthScore(review) {
    const fields = [
        review?.annotation,
        review?.comment,
        review?.problem_identification,
        review?.improvement_suggestion
    ];
    const filledCount = fields.filter((v) => String(v ?? "").trim() !== "").length;
    const totalChars = fields.map((v) => String(v ?? "")).join("").length;
    return Math.min(100, filledCount * 15 + Math.min(40, Math.round(totalChars / 12)));
}

export function depthLabel(review) {
    const score = depthScore(review);
    if (score < 50) return "Ringkas";
    if (score < 75) return "Cukup detail";
    return "Mendalam";
}

export function problemCount(review) {
    return String(review?.problem_identification ?? "")
        .split(/\r\n|\r|\n/)
        .filter((line) => line.trim() !== "").length;
}

export function isValidHttpUrl(str) {
    try {
        const u = new URL(String(str || "").trim());
        return u.protocol === "http:" || u.protocol === "https:";
    } catch {
        return false;
    }
}

export function dashboardHrefForRole(role) {
    switch (role) {
        case "Developer":
            return "workspace-developer.html";
        case "Expert":
            return "workspace-expert.html";
        case "Perusahaan":
            return "workspace-company.html";
        case "Admin":
            return "workspace-admin.html";
        default:
            return "login.html";
    }
}
