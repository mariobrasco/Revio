export const SKILLS = [
  "Frontend",
  "Backend",
  "Full-Stack",
  "Mobile",
  "Security",
  "Database",
  "DevOps",
  "Python",
  "UI/UX"
];

export const PLATFORM_COMMISSION_RATE = 0.025; // 2.5%

export const BOUNTY_ESTIMATE_PRESETS = [
  { amount: 75000, label: "Rp 75 rb", scope: "Audit UI / Bug Ringan" },
  { amount: 150000, label: "Rp 150 rb", scope: "Audit Komponen / Query" },
  { amount: 300000, label: "Rp 300 rb", scope: "Audit API & Keamanan" },
  { amount: 600000, label: "Rp 600 rb", scope: "Audit Modul Full-Stack" },
  { amount: 1000000, label: "Rp 1 jt", scope: "Audit Arsitektur Kompleks" }
];

export const PAYMENT_METHODS = [
  "Virtual Account BCA / Mandiri",
  "QRIS Instan",
  "Transfer Bank (RTGS/BI-FAST)",
  "E-Wallet (GoPay / OVO / Dana)"
];

export const PREMIUM_PACKAGES = [
  { id: "prem_7", name: "Boost 7 Hari", days: 7, price: 50000, desc: "Tampil di urutan teratas Showcase selama 7 hari." },
  { id: "prem_14", name: "Boost 14 Hari", days: 14, price: 90000, desc: "Prioritas pencarian & sorotan lencana emas selama 14 hari." },
  { id: "prem_30", name: "Boost 30 Hari", days: 30, price: 150000, desc: "Visibilitas maksimum sepanjang siklus audit proyek (30 hari)." }
];

export const SUBSCRIPTION_PLANS = [
  {
    id: "sub_monthly",
    name: "Paket Rekrutmen Bulanan",
    days: 30,
    price: 499000,
    badge: "Paling Populer",
    desc: "Akses penuh ke direktori Expert terverifikasi, studi kasus audit, CV PDF, dan pengiriman penawaran kerja tanpa batas selama 30 hari."
  },
  {
    id: "sub_quarterly",
    name: "Paket Rekrutmen Kuartalan",
    days: 90,
    price: 1299000,
    badge: "Hemat 13%",
    desc: "Akses penuh seluruh fitur pencarian talenta dan rekrutmen selama 90 hari untuk kebutuhan ekspansi tim engineering."
  }
];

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
  return new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    maximumFractionDigits: 0
  }).format(num);
}

export function platformFeeAmount(grossAmount) {
  return Math.round(Number(grossAmount || 0) * PLATFORM_COMMISSION_RATE);
}

export function netBountyAmount(grossAmount) {
  const gross = Number(grossAmount || 0);
  return Math.max(0, gross - platformFeeAmount(gross));
}

export function toMillis(ts) {
  if (!ts) return 0;
  if (ts instanceof Date) return ts.getTime();
  if (typeof ts.toMillis === "function") return ts.toMillis();
  if (typeof ts === "number") return ts;
  if (ts.seconds) return ts.seconds * 1000;
  const parsed = Date.parse(ts);
  return Number.isNaN(parsed) ? 0 : parsed;
}

export function toDate(ts) {
  const ms = toMillis(ts);
  return ms ? new Date(ms) : null;
}

export const AUDIT_DEADLINE_DAYS = 7;
export const AUDIT_DEADLINE_MS = 7 * 24 * 60 * 60 * 1000; // 604,800,000 ms
export const VALIDATION_SLA_DAYS = 7;
export const VALIDATION_SLA_MS = 7 * 24 * 60 * 60 * 1000; // 7 hari batas validasi sebelum auto-release

export function getValidationDeadlineMs(submittedAt) {
  const startMs = toMillis(submittedAt);
  if (!startMs) return 0;
  return startMs + VALIDATION_SLA_MS;
}

export function isValidationSlaExpired(project, review = null) {
  if (!project) return false;
  if (String(project.project_status || "") !== "Pending Validation") return false;
  if (String(project.bounty_status || "") === "Disputed" || String(project.bounty_status || "") === "Released" || String(project.bounty_status || "") === "Refunded") {
    return false;
  }
  let deadlineMs = toMillis(project.validation_deadline);
  if (!deadlineMs) {
    const submitted = project.review_submitted_at || review?.submit_date || review?.updated_at;
    deadlineMs = getValidationDeadlineMs(submitted);
  }
  if (!deadlineMs) return false;
  return Date.now() > deadlineMs;
}

export function canCancelProject(project) {
  if (!project) return false;
  if (project.bounty_status !== "Locked") return false;
  if (project.project_status === "Open" && !project.expert_id && !project.approved_expert_id) return true;
  if (project.project_status === "In Review" && isAuditDeadlineExpired(project)) return true;
  return false;
}

export function getAuditDeadlineMs(acceptedAt) {
  const startMs = toMillis(acceptedAt);
  if (!startMs) return 0;
  return startMs + AUDIT_DEADLINE_MS;
}

export function isAuditDeadlineExpired(project) {
  if (!project) return false;
  const status = String(project.project_status || "");
  if (status !== "In Review") return false;
  let deadlineMs = toMillis(project.review_deadline);
  if (!deadlineMs && project.accepted_at) {
    deadlineMs = getAuditDeadlineMs(project.accepted_at);
  }
  if (!deadlineMs) return false;
  return Date.now() > deadlineMs;
}

export function formatDeadlineCountdown(deadlineTs) {
  const ms = toMillis(deadlineTs);
  if (!ms) return "-";
  const diff = ms - Date.now();
  if (diff <= 0) return "Tenggat Terlewati";
  const days = Math.floor(diff / (1000 * 60 * 60 * 24));
  const hours = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
  const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
  if (days > 0) {
    return `${days} hari ${hours} jam lagi`;
  }
  if (hours > 0) {
    return `${hours} jam ${minutes} menit lagi`;
  }
  return `${minutes} menit lagi`;
}

export function formatDate(ts) {
  const ms = toMillis(ts);
  if (!ms) return "-";
  return new Intl.DateTimeFormat("id-ID", {
    day: "2-digit",
    month: "short",
    year: "numeric"
  }).format(new Date(ms));
}

export function isPremiumActive(project) {
  if (!project) return false;
  const expiryMs = toMillis(project.premium_expiry);
  if (expiryMs > Date.now()) return true;
  return Boolean(project.is_premium && !expiryMs);
}

export function isSubscriptionActive(profile) {
  if (!profile) return false;
  const expiryMs = toMillis(profile.subscription_expiry);
  return expiryMs > Date.now();
}

export function remainingDays(ts) {
  const ms = toMillis(ts);
  if (!ms || ms <= Date.now()) return 0;
  return Math.ceil((ms - Date.now()) / (1000 * 60 * 60 * 24));
}

export function depthScore(review, developerRating = null) {
  if (!review) return 0;
  const fields = [
    review.annotation,
    review.comment,
    review.problem_identification,
    review.improvement_suggestion
  ];
  const filledCount = fields.filter((v) => String(v || "").trim().length > 0).length;
  const totalChars = fields.map((v) => String(v || "").trim()).join("").length;

  // Skor teknis kelengkapan audit (maks 60 jika memakai rating ulasan, atau 100 jika belum ada rating)
  const techScore100 = Math.min(100, filledCount * 15 + Math.min(40, Math.round(totalChars / 12)));
  const ratingVal = Number(developerRating ?? review.developer_rating ?? 0);
  if (ratingVal >= 1 && ratingVal <= 5) {
    const techComponent = Math.round(techScore100 * 0.6); // 60% kualitas kelengkapan laporan audit
    const ratingComponent = Math.round((ratingVal / 5) * 40); // 40% ulasan bintang Developer
    return Math.min(100, techComponent + ratingComponent);
  }
  return techScore100;
}

export function checkProjectSource(secrets) {
  if (!secrets) return { ok: false, reason: "Dokumen kredensial repositori proyek tidak ditemukan." };
  const repo = String(secrets.repository_link || "").trim();
  const sandbox = String(secrets.sandbox_link || "").trim();
  const hasValidRepo = /^https?:\/\/.+/i.test(repo);
  const hasValidSandbox = !sandbox || /^https?:\/\/.+/i.test(sandbox);
  if (!hasValidRepo) {
    return { ok: false, reason: "Tautan repository proyek tidak valid atau belum tersedia." };
  }
  if (!hasValidSandbox) {
    return { ok: false, reason: "Tautan cloud sandbox tidak menggunakan protokol http(s):// yang valid." };
  }
  return { ok: true, repository_link: repo, sandbox_link: sandbox };
}

export function dashboardHrefForRole(role) {
  const normalized = String(role || "");
  if (normalized === "Expert") return "workspace-expert.html";
  if (normalized === "Company" || normalized === "Perusahaan") return "workspace-company.html";
  if (normalized === "Admin") return "workspace-admin.html";
  return "workspace-developer.html";
}

export const MONTHLY_SUBSCRIPTION_PRICE = 499000;

export function calculateCommission(grossAmount) {
  return platformFeeAmount(grossAmount);
}
export function checkSubscription(profile) {
  return isSubscriptionActive(profile);
}
export function isFutureTimestamp(ts) {
  return toMillis(ts) > Date.now();
}
export function isValidHttpUrl(value) {
  try {
    const u = new URL(String(value || "").trim());
    return u.protocol === "http:" || u.protocol === "https:";
  } catch {
    return false;
  }
}

// Tingkat urgensi countdown: "ok" | "warn" (<48 jam) | "danger" (<12 jam / lewat)
export function deadlineUrgency(deadlineTs) {
  const ms = toMillis(deadlineTs);
  if (!ms) return "ok";
  const left = ms - Date.now();
  if (left <= 12 * 3600000) return "danger";
  if (left <= 48 * 3600000) return "warn";
  return "ok";
}

export function isCompanyRole(role) {
  return role === "Company" || role === "Perusahaan";
}

// items: review_results tervalidasi + { category, depth, accepted_at, review_deadline } dari projects
export function computeTalentStats(items) {
  const list = [...items].sort((a, b) => toMillis(a.validated_date) - toMillis(b.validated_date));
  const count = list.length;
  const avg = (arr) => (arr.length ? arr.reduce((s, v) => s + v, 0) / arr.length : 0);
  const depths = list.map((r) => Number(r.depth ?? depthScore(r)));

  let trend = null; // separuh audit terbaru vs separuh awal, butuh minimal 4 audit
  if (count >= 4) {
    const h = Math.floor(count / 2);
    trend = Math.round(avg(depths.slice(-h)) - avg(depths.slice(0, h)));
  }

  const days = [];
  let onTimeCount = 0;
  let onTimeSample = 0;
  list.forEach((r) => {
    const submit = toMillis(r.submit_date);
    const accepted = toMillis(r.accepted_at);
    const deadline = toMillis(r.review_deadline);
    if (submit && accepted && submit >= accepted) days.push((submit - accepted) / 86400000);
    if (submit && deadline) {
      onTimeSample += 1;
      if (submit <= deadline) onTimeCount += 1;
    }
  });

  const revisedCount = list.filter((r) => String(r.revision_note || "").trim()).length;

  const cats = {};
  list.forEach((r, i) => {
    (cats[r.category || "Lainnya"] ||= []).push(depths[i]);
  });
  const byCategory = Object.entries(cats)
    .map(([category, arr]) => ({ category, count: arr.length, avg: Math.round(avg(arr)) }))
    .sort((a, b) => b.count - a.count || b.avg - a.avg);

  return {
    count,
    avgDepth: Math.round(avg(depths)),
    trend,
    avgDays: days.length ? avg(days) : null,
    daysSample: days.length,
    onTimeRate: onTimeSample ? onTimeCount / onTimeSample : null,
    onTimeCount,
    onTimeSample,
    revisionRate: count ? revisedCount / count : null,
    revisedCount,
    byCategory
  };
}