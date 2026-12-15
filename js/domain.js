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
  if (typeof ts.toMillis === "function") return ts.toMillis();
  if (typeof ts === "number") return ts;
  if (ts.seconds) return ts.seconds * 1000;
  const parsed = Date.parse(ts);
  return Number.isNaN(parsed) ? 0 : parsed;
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

export function depthScore(review) {
  if (!review) return 0;
  const fields = [
    review.annotation,
    review.comment,
    review.problem_identification,
    review.improvement_suggestion
  ];
  const filledCount = fields.filter((v) => String(v || "").trim().length > 0).length;
  const totalChars = fields.map((v) => String(v || "").trim()).join("").length;
  return Math.min(100, filledCount * 15 + Math.min(40, Math.round(totalChars / 12)));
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