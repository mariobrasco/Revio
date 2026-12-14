import { isFirebaseConfigured } from "./firebase.js";
import { logoutUser, fetchUserNotifications, markAllNotificationsRead } from "./services.js";
import {
    escapeHtml,
    formatRupiah,
    formatDate,
    pipelineStep,
    pipelineLabel,
    checkSubscription,
    isPremiumActive,
    dashboardHrefForRole,
    timeAgo
} from "./domain.js";

/* ==========================================================================
   Toast & Modal Helpers (100% parity with layouts/app.blade.php & marketplace.blade.php)
   ========================================================================== */
export function showToast(message, type = "ok") {
    const existing = document.getElementById("toastBanner");
    if (existing) existing.remove();

    const el = document.createElement("div");
    el.id = "toastBanner";
    el.setAttribute("role", type === "err" ? "alert" : "status");
    el.className =
        type === "err"
            ? "fixed bottom-5 right-5 z-50 max-w-md rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700 shadow-lg noprint"
            : "fixed bottom-5 right-5 z-50 max-w-md rounded-xl border border-emerald-200 bg-[#ECFDF5] px-4 py-3 text-sm font-medium text-[#047857] shadow-lg noprint";
    el.textContent = message;
    document.body.appendChild(el);

    setTimeout(() => el.remove(), 4500);
}

export function consumeFlashToast() {
    const ok = sessionStorage.getItem("revio_toast_ok");
    const err = sessionStorage.getItem("revio_toast_err");
    if (ok) {
        sessionStorage.removeItem("revio_toast_ok");
        showToast(ok, "ok");
    } else if (err) {
        sessionStorage.removeItem("revio_toast_err");
        showToast(err, "err");
    }
}

export function setFlashToast(message, type = "ok") {
    sessionStorage.setItem(type === "err" ? "revio_toast_err" : "revio_toast_ok", message);
}

export function openModal(id) {
    const el = document.getElementById(id);
    if (!el) return;
    el.classList.remove("hidden");
    el.classList.add("flex");
}

export function closeModal(id) {
    const el = document.getElementById(id);
    if (!el) return;
    el.classList.add("hidden");
    el.classList.remove("flex");
}

window.openModal = openModal;
window.closeModal = closeModal;

document.addEventListener("keydown", (event) => {
    if (event.key === "Escape") {
        document.querySelectorAll('[id^="modal"].flex').forEach((m) => {
            m.classList.add("hidden");
            m.classList.remove("flex");
        });
        const mDrawer = document.getElementById("mobileMarketplaceDrawer");
        if (mDrawer && !mDrawer.classList.contains("hidden")) {
            mDrawer.classList.add("hidden");
        }
        const wDrawer = document.getElementById("workspaceMobileDrawer");
        if (wDrawer && !wDrawer.classList.contains("hidden")) {
            wDrawer.classList.add("hidden");
        }
        const menu = document.getElementById("profileDropdownMenu");
        if (menu && !menu.classList.contains("hidden")) {
            menu.classList.add("hidden");
        }
    }
});

/* ==========================================================================
   Blade Component Equivalents (<x-revio-logo />, <x-status-chip />, etc.)
   ========================================================================== */
export function revioLogoHtml(variant = "dark", size = "md", layout = "horizontal") {
    const colorClass = variant === "light" ? "text-white" : "text-[#0F172A]";
    const iconSize = size === "sm" ? "w-6 h-6" : size === "lg" ? "w-11 h-11" : "w-8 h-8";
    const textSize = size === "sm" ? "text-lg" : size === "lg" ? "text-3xl" : "text-2xl";
    const layoutClass = layout === "stacked" ? "flex-col items-center gap-1.5" : "flex-row items-center gap-2.5";

    return `
        <span class="inline-flex ${layoutClass} ${colorClass} select-none">
            <svg class="${iconSize} shrink-0" viewBox="0 0 36 36" fill="none" aria-hidden="true">
                <circle cx="18" cy="8.5" r="4.2" fill="currentColor" />
                <path d="M9.5 18.2c0-3.2 3.8-5 8.5-5s8.5 1.8 8.5 5" fill="currentColor" />
                <path d="M6.2 19.6a1.2 1.2 0 0 1 1.2-1.2h21.2a1.2 1.2 0 0 1 1.2 1.2l-1.9 9a1 1 0 0 1-1 .8H9.1a1 1 0 0 1-1-.8l-1.9-9Z" fill="currentColor" />
                <rect x="4" y="30.8" width="28" height="2.6" rx="1.3" fill="currentColor" />
            </svg>
            <span class="font-heading font-extrabold tracking-tight leading-none lowercase ${textSize}">revio</span>
        </span>
    `;
}

export function statusChipHtml(status, tone = null) {
    const toneMap = {
        Completed: "emerald",
        Released: "emerald",
        Success: "emerald",
        Approved: "emerald",
        Validated: "emerald",
        Active: "emerald",
        Open: "emerald",
        "Escrow Secured": "emerald",
        "Dana Locked": "emerald",
        "Dana Released": "emerald",
        "Verified Expert": "emerald",
        "Audit Passed": "emerald",

        Pending: "amber",
        "Pending Validation": "amber",
        "In Review": "amber",
        "Klaim Pending": "amber",
        Premium: "amber",
        "Premium Expert": "amber",
        "Premium Aktif": "amber",
        "Premium Visibility": "amber",

        Disputed: "rose",
        "Dana Disputed": "rose",
        Failed: "rose",
        Rejected: "rose",
        "Klaim Rejected": "rose",
        Inactive: "rose",
        Deleted: "rose",
        Refunded: "rose",
        "Dana Refunded": "rose"
    };

    const resolved = tone || toneMap[status] || "slate";
    let classes = "bg-slate-100 text-slate-700 border-slate-200";
    if (resolved === "ok" || resolved === "emerald") {
        classes = "bg-[#ECFDF5] text-[#047857] border-emerald-200";
    } else if (resolved === "pr" || resolved === "amber" || resolved === "warn") {
        classes = "bg-[#FFFBEB] text-[#B45309] border-amber-200";
    } else if (resolved === "er" || resolved === "rose" || resolved === "danger") {
        classes = "bg-rose-50 text-rose-700 border-rose-200";
    } else if (resolved === "inn" || resolved === "info" || resolved === "blue") {
        classes = "bg-blue-50 text-[#2563EB] border-blue-200";
    }

    return `<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border whitespace-nowrap ${classes}">${escapeHtml(status)}</span>`;
}

export function pipelineHtml(project) {
    const step = pipelineStep(project);
    const stages = ["I", "R", "O"];
    let nodes = "";
    stages.forEach((key, idx) => {
        const isDone = step > idx || (step === 2 && idx === 2);
        const isCurrent = step === idx && step < 2;
        const circleCls = isDone ? "bg-[#0F172A] text-white" : isCurrent ? "bg-[#2563EB] text-white" : "bg-slate-200 text-slate-500";
        nodes += `<span class="inline-flex items-center justify-center w-6 h-6 rounded-full text-[11px] font-bold shrink-0 ${circleCls}">${key}</span>`;
        if (idx < 2) {
            const lineCls = step > idx ? "bg-[#0F172A]" : isCurrent ? "bg-[#2563EB]/40" : "bg-slate-200";
            nodes += `<span class="h-0.5 flex-1 rounded-full ${lineCls}"></span>`;
        }
    });
    return `
        <div class="space-y-1.5">
            <div class="flex items-center gap-1.5" aria-label="Status pipeline: ${escapeHtml(pipelineLabel(project))}">${nodes}</div>
            <p class="text-xs text-slate-600">${escapeHtml(pipelineLabel(project))}</p>
        </div>
    `;
}

export function projectThumbnailHtml(project) {
    const images = Array.isArray(project?.preview_images) ? project.preview_images : [];
    if (images.length > 0) {
        return `
            <div class="aspect-[16/9] w-full overflow-hidden rounded-lg border border-slate-200 bg-slate-100">
                <img src="${escapeHtml(images[0])}" alt="${escapeHtml(project.title)}" width="640" height="360" loading="lazy" class="w-full h-full object-cover">
            </div>
        `;
    }
    const monogramMap = { "HTML/CSS": "UI", JavaScript: "JS", Python: "PY", Algoritma: "AL" };
    const monogram = monogramMap[project?.skill_category] || "RV";
    return `
        <div class="aspect-[16/9] w-full rounded-lg border border-slate-200 bg-slate-50 p-4 flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <span class="inline-flex items-center justify-center w-9 h-9 rounded-lg bg-[#0F172A] text-white font-heading font-bold text-xs tracking-wider">${monogram}</span>
                <span class="text-xs font-medium text-slate-500 font-mono">${escapeHtml(project?.skill_category || "")}</span>
            </div>
            <div class="space-y-1.5" aria-hidden="true">
                <div class="h-1.5 w-3/4 rounded bg-slate-200"></div>
                <div class="h-1.5 w-1/2 rounded bg-slate-200"></div>
                <div class="h-1.5 w-2/3 rounded bg-slate-200/70"></div>
            </div>
        </div>
    `;
}

export function marketplaceCardHtml(type, item, options = {}) {
    if (type === "expert") {
        const initials = String(item.name || "EX")
            .trim()
            .split(/\s+/)
            .slice(0, 2)
            .map((p) => p.charAt(0).toUpperCase())
            .join("");
        const skills = Array.isArray(item.skills) ? item.skills.slice(0, 3) : [];
        const isFeatured = checkSubscription(item);
        const badge = isFeatured
            ? `<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#FFFBEB] text-[#B45309] border border-amber-200">Premium Expert</span>`
            : `<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#ECFDF5] text-[#047857] border border-emerald-200">
                <svg class="w-3.5 h-3.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.25 6.25 8.5 14l-4.75-4.75" />
                </svg>
                Verified Expert
               </span>`;
        const href = options.actionUrl || `expert.html?id=${encodeURIComponent(item.id)}`;
        const cta = options.actionLabel || "Lihat Portofolio";

        return `
            <article class="bg-white border border-slate-200 rounded-xl p-4 flex flex-col justify-between transition-colors hover:border-slate-400">
                <div>
                    <div class="flex items-start justify-between gap-3 mb-3">
                        <div class="w-11 h-11 rounded-full bg-[#0F172A] text-white font-heading font-bold text-sm flex items-center justify-center shrink-0">${escapeHtml(initials || "EX")}</div>
                        ${badge}
                    </div>
                    <h3 class="font-heading font-semibold text-base text-[#0F172A] line-clamp-2 leading-snug">${escapeHtml(item.name)}</h3>
                    <p class="mt-1 text-xs text-slate-600 line-clamp-2 min-h-[2rem]">${escapeHtml(item.portfolio_headline || "Code Reviewer Terverifikasi di Revio")}</p>
                    ${
                        skills.length
                            ? `<div class="mt-3 flex flex-wrap gap-1.5">${skills.map((s) => `<span class="text-xs text-slate-600 bg-slate-100 px-2 py-0.5 rounded">${escapeHtml(s)}</span>`).join("")}</div>`
                            : ""
                    }
                    <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-600">
                        <span class="inline-flex items-center gap-1 font-medium text-[#0F172A]">
                            <svg class="w-3.5 h-3.5 text-[#F59E0B]" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                            </svg>
                            Reputasi ${Number(item.reputation_score || 0)}
                        </span>
                        <span class="tabular-nums">${Number(item.validated_reviews_count || 0)} review valid</span>
                    </div>
                </div>
                <div class="mt-4">
                    <div class="flex items-baseline justify-between mb-3">
                        <span class="text-xs text-slate-500">Status</span>
                        <span class="font-heading font-bold text-base text-[#0F172A]">Siap Audit</span>
                    </div>
                    <a href="${href}" class="block w-full border border-[#0F172A] text-[#0F172A] hover:bg-[#0F172A] hover:text-white rounded-lg py-2 px-3 text-sm font-semibold transition-colors text-center">${escapeHtml(cta)}</a>
                </div>
            </article>
        `;
    }

    const monogramMap = { "HTML/CSS": "UI", JavaScript: "JS", Python: "PY", Algoritma: "AL" };
    const monogram = monogramMap[item.skill_category] || "RV";
    const badge = isPremiumActive(item)
        ? `<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#FFFBEB] text-[#B45309] border border-amber-200">Premium</span>`
        : `<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#ECFDF5] text-[#047857] border border-emerald-200">Escrow Secured</span>`;
    const href = options.actionUrl || `bounty.html?id=${encodeURIComponent(item.id)}`;
    const cta = options.actionLabel || "Lihat Detail Bounty";

    return `
        <article class="bg-white border border-slate-200 rounded-xl p-4 flex flex-col justify-between transition-colors hover:border-slate-400">
            <div>
                <div class="flex items-start justify-between gap-3 mb-3">
                    <div class="w-10 h-10 rounded-lg bg-slate-100 border border-slate-200 text-[#0F172A] font-heading font-bold text-xs flex items-center justify-center shrink-0">${monogram}</div>
                    <div class="flex flex-wrap justify-end gap-1">${badge}</div>
                </div>
                <h3 class="font-heading font-semibold text-base text-[#0F172A] line-clamp-2 leading-snug">${escapeHtml(item.title)}</h3>
                <div class="mt-2.5 flex flex-wrap gap-1.5">
                    <span class="text-xs text-slate-600 bg-slate-100 px-2 py-0.5 rounded">${escapeHtml(item.skill_category)}</span>
                    <span class="text-xs text-slate-600 bg-slate-100 px-2 py-0.5 rounded">${escapeHtml(item.project_status)}</span>
                </div>
                <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-600">
                    <span class="truncate max-w-[60%]">Oleh ${escapeHtml(item.developer_name || "Developer")}</span>
                    <span class="tabular-nums">${Number(item.pending_claims_count || 0)} klaim masuk</span>
                </div>
            </div>
            <div class="mt-4">
                <div class="flex items-baseline justify-between mb-3">
                    <span class="text-xs text-slate-500">Bounty Escrow</span>
                    <span class="font-heading font-bold text-lg text-[#B45309] tabular-nums">${formatRupiah(item.bounty_amount)}</span>
                </div>
                <a href="${href}" class="block w-full border border-[#0F172A] text-[#0F172A] hover:bg-[#0F172A] hover:text-white rounded-lg py-2 px-3 text-sm font-semibold transition-colors text-center">${escapeHtml(cta)}</a>
            </div>
        </article>
    `;
}

/* ==========================================================================
   Global Marketplace Chrome (100% Parity with marketplace-header & footer)
   ========================================================================== */
export function renderMarketplaceChrome({ userProfile = null, searchQuery = "", activeCategory = "all", activeType = "all", isPremium = false } = {}) {
    const headerHost = document.getElementById("siteHeader");
    const footerHost = document.getElementById("siteFooter");
    const setupBannerHost = document.getElementById("firebaseSetupBanner");

    if (setupBannerHost) {
        if (!isFirebaseConfigured()) {
            setupBannerHost.innerHTML = `
                <div class="bg-[#FFFBEB] border-b border-amber-200 text-[#B45309] px-4 py-2.5 text-xs text-center noprint">
                    <strong>Firebase belum dikonfigurasi:</strong> Buka <code>js/firebase-config.js</code> dan isi kredensial Web App Firebase Anda agar Auth, Firestore &amp; Escrow aktif penuh.
                </div>
            `;
        } else {
            setupBannerHost.innerHTML = "";
        }
    }

    const isBrowseRoute = window.location.pathname.includes("browse");
    const stripItems = [
        { label: "Semua", href: "browse.html", active: isBrowseRoute && activeCategory === "all" && activeType === "all" && !isPremium },
        { label: "HTML/CSS", href: "browse.html?cat=HTML%2FCSS", active: isBrowseRoute && activeCategory === "HTML/CSS" },
        { label: "JavaScript", href: "browse.html?cat=JavaScript", active: isBrowseRoute && activeCategory === "JavaScript" },
        { label: "Python", href: "browse.html?cat=Python", active: isBrowseRoute && activeCategory === "Python" },
        { label: "Algoritma", href: "browse.html?cat=Algoritma", active: isBrowseRoute && activeCategory === "Algoritma" },
        { label: "Expert Terverifikasi", href: "browse.html?type=experts", active: isBrowseRoute && activeType === "experts" },
        { label: "Bounty Terbuka", href: "browse.html?type=bounties", active: isBrowseRoute && activeType === "bounties" && !isPremium },
        { label: "Visibilitas Premium", href: "browse.html?type=bounties&premium=1", active: isBrowseRoute && isPremium }
    ];

    let rightNavHtml = "";
    if (!userProfile) {
        rightNavHtml = `
            <nav class="hidden lg:flex items-center gap-5 mr-2 text-sm font-medium text-slate-700">
                <a href="browse.html?type=experts" class="hover:text-[#2563EB] transition-colors ${isBrowseRoute && activeType === "experts" ? "text-[#2563EB] font-semibold" : ""}">Eksplorasi Expert</a>
                <a href="browse.html?type=bounties" class="hover:text-[#2563EB] transition-colors ${isBrowseRoute && activeType === "bounties" ? "text-[#2563EB] font-semibold" : ""}">Bounty Terbuka</a>
                <a href="index.html#cara-kerja-escrow" class="hover:text-[#2563EB] transition-colors">Cara Kerja Escrow</a>
            </nav>
            <a href="login.html" class="px-3.5 py-2 text-sm font-semibold text-[#0F172A] hover:text-[#2563EB] transition-colors">Masuk</a>
            <a href="register.html" class="px-4 py-2 text-sm font-semibold bg-[#0F172A] text-white hover:bg-slate-800 rounded-lg transition-colors">Daftar</a>
        `;
    } else {
        const dashHref = dashboardHrefForRole(userProfile.role);
        let roleNavLinks = "";
        let extraDropdownLink = "";
        if (userProfile.role === "Developer") {
            roleNavLinks = `
                <a href="workspace-developer.html?section=projects" class="hover:text-[#2563EB] transition-colors">Proyek Saya</a>
                <a href="workspace-developer.html?section=create" class="hover:text-[#2563EB] transition-colors">Unggah Proyek</a>
            `;
            extraDropdownLink = `<a href="workspace-developer.html?section=premium" class="block px-3.5 py-2 text-sm text-slate-700 hover:bg-slate-50 hover:text-[#2563EB]" role="menuitem">Visibilitas Premium</a>`;
        } else if (userProfile.role === "Expert") {
            roleNavLinks = `
                <a href="workspace-expert.html?section=showcase" class="hover:text-[#2563EB] transition-colors">Showcase</a>
                <a href="workspace-expert.html?section=claims" class="hover:text-[#2563EB] transition-colors">Klaim &amp; Review</a>
            `;
            extraDropdownLink = `<a href="workspace-expert.html?section=portfolio" class="block px-3.5 py-2 text-sm text-slate-700 hover:bg-slate-50 hover:text-[#2563EB]" role="menuitem">Kelola Portofolio</a>`;
        } else if (userProfile.role === "Perusahaan") {
            roleNavLinks = `<a href="workspace-company.html" class="hover:text-[#2563EB] transition-colors">Direktori Talenta</a>`;
        } else if (userProfile.role === "Admin") {
            roleNavLinks = `
                <a href="workspace-admin.html?section=escrow" class="hover:text-[#2563EB] transition-colors">Pengawasan Escrow</a>
                <a href="workspace-admin.html?section=users" class="hover:text-[#2563EB] transition-colors">Pengguna</a>
            `;
        }

        const balPill = ["Developer", "Expert"].includes(userProfile.role)
            ? `<a href="${userProfile.role === "Developer" ? "workspace-developer.html" : "workspace-expert.html?section=claims"}" class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-slate-100 border border-slate-200 text-xs font-semibold text-[#0F172A] hover:border-slate-400 transition-colors tabular-nums">
                    <span class="text-slate-500 font-normal">Saldo:</span>
                    ${formatRupiah(userProfile.balance)}
               </a>`
            : "";

        const initial = escapeHtml((userProfile.name || "U").trim().charAt(0).toUpperCase());

        rightNavHtml = `
            <nav class="hidden lg:flex items-center gap-4 text-sm font-medium text-slate-700">${roleNavLinks}</nav>
            ${balPill}
            <div class="relative" id="profileDropdownWrapper">
                <button type="button" id="profileDropdownBtn" aria-expanded="false" aria-haspopup="true" class="inline-flex items-center gap-2 pl-1.5 pr-2.5 py-1 rounded-full border border-slate-200 hover:border-slate-400 bg-white transition-colors">
                    <span class="w-7 h-7 rounded-full bg-[#0F172A] text-white text-xs font-bold flex items-center justify-center">${initial}</span>
                    <span class="hidden sm:inline text-xs font-semibold text-[#0F172A] max-w-[110px] truncate">${escapeHtml(userProfile.name)}</span>
                    <svg class="w-3.5 h-3.5 text-slate-500" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m6 8 4 4 4-4" />
                    </svg>
                </button>
                <div id="profileDropdownMenu" class="hidden absolute right-0 mt-2 w-56 bg-white border border-slate-200 rounded-xl shadow-lg py-1.5 z-50" role="menu">
                    <div class="px-3.5 py-2 border-b border-slate-100">
                        <p class="text-xs font-semibold text-[#0F172A] truncate">${escapeHtml(userProfile.name)}</p>
                        <p class="text-[11px] text-slate-500">${escapeHtml(userProfile.role)}</p>
                    </div>
                    <a href="${dashHref}" class="block px-3.5 py-2 text-sm text-slate-700 hover:bg-slate-50 hover:text-[#2563EB]" role="menuitem">Dashboard ${escapeHtml(userProfile.role)}</a>
                    ${extraDropdownLink}
                    <div class="border-t border-slate-100 mt-1 pt-1">
                        <button type="button" id="headerLogoutBtn" class="w-full text-left px-3.5 py-2 text-sm text-rose-700 hover:bg-rose-50" role="menuitem">Keluar</button>
                    </div>
                </div>
            </div>
        `;
    }

    if (headerHost) {
        headerHost.innerHTML = `
            <header class="sticky top-0 z-40 bg-white border-b border-slate-200 noprint">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3 shrink-0">
                        <button type="button" id="mobileNavOpenBtn" aria-label="Buka menu navigasi" aria-expanded="false" aria-controls="mobileMarketplaceDrawer" class="lg:hidden inline-flex items-center justify-center w-10 h-10 rounded-lg border border-slate-200 text-slate-700 hover:bg-slate-100 transition-colors">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                            </svg>
                        </button>
                        <a href="index.html" aria-label="Revio Beranda" class="inline-flex items-center">${revioLogoHtml("dark", "md")}</a>
                    </div>

                    <form action="browse.html" method="GET" class="hidden md:flex flex-1 max-w-xl">
                        <label for="global-marketplace-search" class="sr-only">Cari Expert, skill, atau bounty</label>
                        <div class="relative w-full">
                            <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35m0 0A7.5 7.5 0 1 0 6.05 6.05a7.5 7.5 0 0 0 10.6 10.6Z" />
                                </svg>
                            </span>
                            <input id="global-marketplace-search" name="q" type="search" value="${escapeHtml(searchQuery)}" placeholder="Cari Expert, keahlian (JavaScript, Python), atau bounty…" class="w-full pl-9 pr-20 py-2 text-sm bg-slate-100 border border-transparent rounded-lg text-[#0F172A] placeholder:text-slate-500 focus:bg-white focus:border-[#2563EB] focus:outline-none transition-colors">
                            <button type="submit" class="absolute right-1.5 top-1/2 -translate-y-1/2 px-3 py-1 rounded-md text-xs font-semibold text-slate-700 hover:bg-slate-200 transition-colors">Cari</button>
                        </div>
                    </form>

                    <div class="flex items-center gap-2 sm:gap-3 shrink-0">${rightNavHtml}</div>
                </div>

                <div class="md:hidden px-4 pb-3">
                    <form action="browse.html" method="GET" class="relative">
                        <label for="mobile-marketplace-search" class="sr-only">Cari Expert atau bounty</label>
                        <input id="mobile-marketplace-search" name="q" type="search" value="${escapeHtml(searchQuery)}" placeholder="Cari Expert, skill, atau bounty…" class="w-full pl-9 pr-4 py-2 text-sm bg-slate-100 border border-transparent rounded-lg text-[#0F172A] placeholder:text-slate-500 focus:bg-white focus:border-[#2563EB] focus:outline-none">
                        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35m0 0A7.5 7.5 0 1 0 6.05 6.05a7.5 7.5 0 0 0 10.6 10.6Z" />
                            </svg>
                        </span>
                    </form>
                </div>

                <div class="border-t border-slate-200 bg-white">
                    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                        <nav aria-label="Kategori Marketplace" class="flex items-center gap-2 py-2.5 overflow-x-auto no-scrollbar text-sm">
                            ${stripItems
                                .map(
                                    (s) => `
                                <a href="${s.href}" class="shrink-0 px-3 py-1 rounded-full text-xs font-medium transition-colors border ${
                                        s.active
                                            ? "bg-[#0F172A] text-white border-[#0F172A]"
                                            : "bg-white text-slate-600 border-slate-200 hover:border-slate-400 hover:text-[#0F172A]"
                                    }">${escapeHtml(s.label)}</a>
                            `
                                )
                                .join("")}
                        </nav>
                    </div>
                </div>
            </header>

            <div id="mobileMarketplaceDrawer" class="hidden fixed inset-0 z-50 lg:hidden" role="dialog" aria-modal="true" aria-label="Menu Navigasi">
                <div id="mobileDrawerBackdrop" class="fixed inset-0 bg-slate-900/40"></div>
                <div class="fixed inset-y-0 left-0 w-72 max-w-full bg-white border-r border-slate-200 p-5 flex flex-col justify-between shadow-lg">
                    <div>
                        <div class="flex items-center justify-between pb-4 border-b border-slate-200">
                            ${revioLogoHtml("dark", "sm")}
                            <button type="button" id="closeMobileDrawerBtn" aria-label="Tutup menu" class="w-8 h-8 rounded-lg border border-slate-200 flex items-center justify-center text-slate-600 hover:bg-slate-100">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                        <nav class="mt-4 space-y-1 text-sm">
                            <a href="index.html" class="block px-3 py-2.5 rounded-lg font-medium text-slate-700 hover:bg-slate-100">Beranda</a>
                            <a href="browse.html?type=experts" class="block px-3 py-2.5 rounded-lg font-medium text-slate-700 hover:bg-slate-100">Eksplorasi Expert</a>
                            <a href="browse.html?type=bounties" class="block px-3 py-2.5 rounded-lg font-medium text-slate-700 hover:bg-slate-100">Bounty Terbuka</a>
                            <a href="index.html#cara-kerja-escrow" id="drawerEscrowLink" class="block px-3 py-2.5 rounded-lg font-medium text-slate-700 hover:bg-slate-100">Cara Kerja Escrow</a>
                            ${
                                userProfile
                                    ? `<div class="pt-3 mt-3 border-t border-slate-200">
                                        <p class="px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Workspace ${escapeHtml(userProfile.role)}</p>
                                        <a href="${dashboardHrefForRole(userProfile.role)}" class="mt-1 block px-3 py-2.5 rounded-lg font-semibold text-[#2563EB] bg-blue-50">Buka Dashboard</a>
                                       </div>`
                                    : ""
                            }
                        </nav>
                    </div>
                    <div class="pt-4 border-t border-slate-200 space-y-2">
                        ${
                            userProfile
                                ? `<button type="button" id="drawerLogoutBtn" class="w-full py-2.5 rounded-lg border border-rose-200 text-sm font-semibold text-rose-700 hover:bg-rose-50">Keluar</button>`
                                : `<a href="login.html" class="block w-full text-center py-2.5 rounded-lg border border-slate-300 text-sm font-semibold text-[#0F172A]">Masuk</a>
                                   <a href="register.html" class="block w-full text-center py-2.5 rounded-lg bg-[#0F172A] text-sm font-semibold text-white">Daftar</a>`
                        }
                    </div>
                </div>
            </div>
        `;

        const mobileBtn = document.getElementById("mobileNavOpenBtn");
        const closeBtn = document.getElementById("closeMobileDrawerBtn");
        const drawer = document.getElementById("mobileMarketplaceDrawer");
        const backdrop = document.getElementById("mobileDrawerBackdrop");

        const closeMob = () => {
            drawer?.classList.add("hidden");
            mobileBtn?.setAttribute("aria-expanded", "false");
        };
        mobileBtn?.addEventListener("click", () => {
            drawer?.classList.remove("hidden");
            mobileBtn.setAttribute("aria-expanded", "true");
        });
        closeBtn?.addEventListener("click", () => {
            closeMob();
            mobileBtn?.focus();
        });
        backdrop?.addEventListener("click", closeMob);
        document.getElementById("drawerEscrowLink")?.addEventListener("click", closeMob);

        const profBtn = document.getElementById("profileDropdownBtn");
        const profMenu = document.getElementById("profileDropdownMenu");
        const profWrap = document.getElementById("profileDropdownWrapper");
        profBtn?.addEventListener("click", (e) => {
            e.stopPropagation();
            const isHidden = profMenu.classList.contains("hidden");
            profMenu.classList.toggle("hidden");
            profBtn.setAttribute("aria-expanded", isHidden ? "true" : "false");
        });
        document.addEventListener("click", (ev) => {
            if (profWrap && profMenu && !profWrap.contains(ev.target)) {
                profMenu.classList.add("hidden");
                profBtn?.setAttribute("aria-expanded", "false");
            }
        });

        const handleLogout = async () => {
            await logoutUser();
            setFlashToast("Anda telah keluar dari akun.");
            window.location.href = "index.html";
        };
        document.getElementById("headerLogoutBtn")?.addEventListener("click", handleLogout);
        document.getElementById("drawerLogoutBtn")?.addEventListener("click", handleLogout);
    }

    if (footerHost) {
        footerHost.innerHTML = `
            <footer class="bg-[#0F172A] text-slate-300 border-t border-slate-800 noprint">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                        <div class="md:col-span-2 space-y-3">
                            <a href="index.html" class="inline-flex items-center">${revioLogoHtml("light", "md")}</a>
                            <p class="text-sm text-slate-400 max-w-md leading-relaxed">
                                Marketplace code review asinkron dan portofolio talenta teknis dengan mekanisme escrow transparan. Dana bounty hanya cair setelah Developer memvalidasi hasil audit Expert.
                            </p>
                            <p class="text-xs text-slate-500">
                                Komisi platform tetap 2,5% per pencairan bounty yang tervalidasi.
                            </p>
                        </div>

                        <div>
                            <h4 class="font-heading text-sm font-bold text-white uppercase tracking-wider mb-3">Marketplace</h4>
                            <ul class="space-y-2 text-sm">
                                <li><a href="browse.html" class="hover:text-white transition-colors">Semua Katalog</a></li>
                                <li><a href="browse.html?type=experts" class="hover:text-white transition-colors">Expert Terverifikasi</a></li>
                                <li><a href="browse.html?type=bounties" class="hover:text-white transition-colors">Bounty Terbuka</a></li>
                                <li><a href="index.html#cara-kerja-escrow" class="hover:text-white transition-colors">Alur Kerja Escrow</a></li>
                            </ul>
                        </div>

                        <div>
                            <h4 class="font-heading text-sm font-bold text-white uppercase tracking-wider mb-3">Akun &amp; Legal</h4>
                            <ul class="space-y-2 text-sm">
                                ${
                                    userProfile
                                        ? `<li><a href="${dashboardHrefForRole(userProfile.role)}" class="hover:text-white transition-colors">Dashboard ${escapeHtml(userProfile.role)}</a></li>`
                                        : `<li><a href="login.html" class="hover:text-white transition-colors">Masuk ke Akun</a></li>
                                           <li><a href="register.html" class="hover:text-white transition-colors">Daftar Developer / Expert / Perusahaan</a></li>`
                                }
                                <li><a href="legal.html?page=terms" class="hover:text-white transition-colors">Syarat &amp; Ketentuan</a></li>
                                <li><a href="legal.html?page=privacy" class="hover:text-white transition-colors">Kebijakan Privasi</a></li>
                            </ul>
                        </div>
                    </div>

                    <div class="mt-10 pt-6 border-t border-slate-800 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 text-xs text-slate-500">
                        <p>&copy; ${new Date().getFullYear()} Revio. Platform Review Input Output untuk talenta rekayasa perangkat lunak.</p>
                        <p>Escrow Terlindung &middot; Audit Asinkron &middot; Reputasi Terverifikasi</p>
                    </div>
                </div>
            </footer>
        `;
    }
}

/* ==========================================================================
   Authenticated Workspace Chrome (100% Parity with layouts/app.blade.php)
   ========================================================================== */
export async function renderWorkspaceChrome({ userProfile, navItems, activeSection, onSelectSection }) {
    const shellSidebar = document.getElementById("workspaceSidebar");
    const shellTopbar = document.getElementById("workspaceTopbar");
    const drawerHost = document.getElementById("workspaceDrawerHost");
    const modalHost = document.getElementById("workspaceNotificationsHost");

    const buildNavHtml = (items) =>
        items
            .map((item) => {
                if (item.href) {
                    return `<a href="${item.href}" class="flex items-center justify-between px-3 py-2.5 rounded-lg text-sm text-slate-600 font-medium hover:bg-slate-100 hover:text-[#0F172A] transition-colors">${escapeHtml(item.label)}</a>`;
                }
                const isAct = item.id === activeSection;
                return `
                    <button type="button" data-nav-section="${item.id}" class="w-full text-left flex items-center justify-between px-3 py-2.5 rounded-lg text-sm transition-colors ${isAct ? "bg-blue-50 text-[#2563EB] font-semibold" : "text-slate-600 font-medium hover:bg-slate-100 hover:text-[#0F172A]"}">
                        <span>${escapeHtml(item.label)}</span>
                        ${isAct ? `<span class="w-1.5 h-1.5 rounded-full bg-[#2563EB]" aria-hidden="true"></span>` : ""}
                    </button>
                `;
            })
            .join("");

    let balanceBoxHtml = "";
    if (["Developer", "Expert"].includes(userProfile.role)) {
        balanceBoxHtml = `
            <div class="rounded-xl bg-[#F8FAFC] border border-slate-200 p-3.5">
                <span class="block text-xs text-slate-500">Saldo Tersedia</span>
                <span class="mt-0.5 block font-heading font-bold text-lg text-[#0F172A] tabular-nums">${formatRupiah(userProfile.balance)}</span>
                ${
                    userProfile.role === "Expert"
                        ? `<span class="mt-1 inline-flex items-center gap-1 text-xs font-medium text-[#B45309]">Reputasi: <strong class="tabular-nums">${Number(userProfile.reputation_score || 0)}</strong></span>`
                        : ""
                }
            </div>
        `;
    } else if (userProfile.role === "Perusahaan") {
        const activeSub = checkSubscription(userProfile);
        balanceBoxHtml = `
            <div class="rounded-xl bg-[#F8FAFC] border border-slate-200 p-3.5">
                <span class="block text-xs text-slate-500">Status Langganan</span>
                ${
                    activeSub
                        ? `<span class="mt-1 inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-[#ECFDF5] text-[#047857]">Aktif</span>
                           <span class="mt-1 block text-[11px] text-slate-500">s/d ${escapeHtml(formatDate(userProfile.subscription_expiry))}</span>`
                        : `<span class="mt-1 inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-slate-200 text-slate-700">Belum Aktif</span>`
                }
            </div>
        `;
    }

    const groupTitle =
        userProfile.role === "Admin" ? "Pengawasan" : userProfile.role === "Perusahaan" ? "Rekrutmen" : "Workspace";
    const initial = escapeHtml((userProfile.name || "U").trim().charAt(0).toUpperCase());

    if (shellSidebar) {
        shellSidebar.innerHTML = `
            <div class="h-16 px-5 flex items-center border-b border-slate-200">
                <a href="index.html" aria-label="Revio Beranda" class="inline-flex items-center">${revioLogoHtml("dark", "md")}</a>
            </div>
            <div class="flex-1 overflow-y-auto px-3 py-5 space-y-6">
                <div>
                    <p class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">${groupTitle}</p>
                    <nav class="space-y-1">${buildNavHtml(navItems)}</nav>
                </div>
                <div>
                    <p class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Eksplorasi</p>
                    <nav class="space-y-1">
                        <a href="index.html" class="flex items-center justify-between px-3 py-2.5 rounded-lg text-sm text-slate-600 font-medium hover:bg-slate-100 hover:text-[#0F172A] transition-colors">Marketplace Publik</a>
                    </nav>
                </div>
            </div>
            <div class="p-4 border-t border-slate-200 space-y-3">
                ${balanceBoxHtml}
                <div class="flex items-center gap-2.5 px-1">
                    <div class="w-8 h-8 rounded-full bg-[#0F172A] text-white text-xs font-bold flex items-center justify-center shrink-0">${initial}</div>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-semibold text-[#0F172A] truncate">${escapeHtml(userProfile.name)}</p>
                        <p class="text-[11px] text-slate-500">${escapeHtml(userProfile.role)}</p>
                    </div>
                </div>
            </div>
        `;
    }

    let notifications = [];
    try {
        notifications = await fetchUserNotifications(userProfile.id);
    } catch (e) {
        console.warn("Notifications load warning:", e);
    }
    const unreadCount = notifications.filter((n) => !n.is_read).length;

    if (shellTopbar) {
        shellTopbar.innerHTML = `
            <div class="flex items-center gap-3">
                <button type="button" id="workspaceDrawerBtn" aria-label="Buka navigasi workspace" aria-expanded="false" aria-controls="workspaceMobileDrawer" class="lg:hidden inline-flex items-center justify-center w-10 h-10 rounded-lg border border-slate-200 text-slate-700 hover:bg-slate-100">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                </button>
                <a href="index.html" class="lg:hidden inline-flex items-center">${revioLogoHtml("dark", "sm")}</a>
                <form action="browse.html" method="GET" class="hidden md:block w-72 lg:w-80">
                    <label for="workspace-global-search" class="sr-only">Cari di Marketplace</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35m0 0A7.5 7.5 0 1 0 6.05 6.05a7.5 7.5 0 0 0 10.6 10.6Z" />
                            </svg>
                        </span>
                        <input id="workspace-global-search" name="q" type="search" placeholder="Cari Expert atau bounty di marketplace…" class="w-full pl-9 pr-3 py-1.5 text-sm bg-slate-100 border border-transparent rounded-lg text-[#0F172A] placeholder:text-slate-500 focus:bg-white focus:border-[#2563EB] focus:outline-none">
                    </div>
                </form>
            </div>
            <div class="flex items-center gap-2 sm:gap-3">
                <a href="index.html" class="hidden sm:inline-flex px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-600 hover:text-[#2563EB] hover:bg-slate-100 transition-colors">Beranda Marketplace</a>
                <button type="button" id="openNotifBtn" aria-label="Notifikasi" class="relative inline-flex items-center justify-center w-9 h-9 rounded-lg border border-slate-200 bg-white text-slate-700 hover:border-slate-400 transition-colors">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                    </svg>
                    ${
                        unreadCount > 0
                            ? `<span class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-[#2563EB] text-white text-[10px] font-bold flex items-center justify-center tabular-nums">${unreadCount}</span>`
                            : ""
                    }
                </button>
                <button type="button" id="wsLogoutBtn" class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700 hover:border-slate-400 hover:bg-slate-50 transition-colors">Keluar</button>
            </div>
        `;
    }

    if (drawerHost) {
        drawerHost.innerHTML = `
            <div id="workspaceMobileDrawer" class="hidden fixed inset-0 z-50 lg:hidden noprint" role="dialog" aria-modal="true" aria-label="Menu Workspace">
                <div id="wsDrawerBackdrop" class="fixed inset-0 bg-slate-900/40"></div>
                <div class="fixed inset-y-0 left-0 w-72 max-w-full bg-white border-r border-slate-200 p-5 flex flex-col justify-between shadow-lg">
                    <div>
                        <div class="flex items-center justify-between pb-4 border-b border-slate-200">
                            ${revioLogoHtml("dark", "sm")}
                            <button type="button" id="closeWsDrawerBtn" aria-label="Tutup menu" class="w-8 h-8 rounded-lg border border-slate-200 flex items-center justify-center text-slate-600 hover:bg-slate-100">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                        <div class="mt-4 space-y-5">
                            <div>
                                <p class="px-3 mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">${groupTitle}</p>
                                <nav class="space-y-1">${buildNavHtml(navItems)}</nav>
                            </div>
                            <div>
                                <p class="px-3 mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Eksplorasi</p>
                                <nav class="space-y-1">
                                    <a href="index.html" class="block px-3 py-2.5 rounded-lg text-sm text-slate-700 font-medium hover:bg-slate-100">Marketplace Publik</a>
                                </nav>
                            </div>
                        </div>
                    </div>
                    <div>${balanceBoxHtml}</div>
                </div>
            </div>
        `;
    }

    if (modalHost) {
        modalHost.innerHTML = `
            <div id="modalNotifications" class="hidden fixed inset-0 z-50 bg-slate-900/50 p-4 items-center justify-center noprint" onclick="if(event.target===this)closeModal('modalNotifications')">
                <div class="bg-white border border-slate-200 rounded-xl shadow-lg w-full max-w-lg max-h-[85vh] flex flex-col overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between gap-3">
                        <h3 class="font-heading font-bold text-base text-[#0F172A]">Notifikasi</h3>
                        <div class="flex items-center gap-2">
                            ${
                                unreadCount > 0
                                    ? `<button type="button" id="markAllReadBtn" class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50">Tandai semua dibaca</button>`
                                    : ""
                            }
                            <button type="button" onclick="closeModal('modalNotifications')" aria-label="Tutup" class="w-8 h-8 rounded-lg border border-slate-200 flex items-center justify-center text-slate-500 hover:bg-slate-50">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                    </div>
                    <div class="p-5 overflow-y-auto space-y-2.5">
                        ${
                            notifications.length
                                ? notifications
                                      .map(
                                          (n) => `
                                <div class="rounded-lg border p-3 text-sm ${n.is_read ? "border-slate-200 bg-white text-slate-600" : "border-blue-200 bg-blue-50/60 text-[#0F172A]"}">
                                    <p>${escapeHtml(n.message)}</p>
                                    <p class="mt-1 text-xs text-slate-400">${escapeHtml(timeAgo(n.created_at))}</p>
                                </div>
                            `
                                      )
                                      .join("")
                                : `<p class="text-sm text-slate-500 text-center py-6">Belum ada notifikasi aktivitas.</p>`
                        }
                    </div>
                </div>
            </div>
        `;
    }

    document.querySelectorAll("[data-nav-section]").forEach((btn) => {
        btn.addEventListener("click", () => {
            const sec = btn.getAttribute("data-nav-section");
            document.getElementById("workspaceMobileDrawer")?.classList.add("hidden");
            onSelectSection(sec);
        });
    });

    document.getElementById("openNotifBtn")?.addEventListener("click", () => openModal("modalNotifications"));
    document.getElementById("markAllReadBtn")?.addEventListener("click", async () => {
        await markAllNotificationsRead(userProfile.id);
        showToast("Semua notifikasi ditandai telah dibaca.");
        closeModal("modalNotifications");
        renderWorkspaceChrome({ userProfile, navItems, activeSection, onSelectSection });
    });

    const wsDrawerBtn = document.getElementById("workspaceDrawerBtn");
    const wsCloseBtn = document.getElementById("closeWsDrawerBtn");
    const wsDrawerBackdrop = document.getElementById("wsDrawerBackdrop");
    const wsDrawer = document.getElementById("workspaceMobileDrawer");
    const closeWs = () => {
        wsDrawer?.classList.add("hidden");
        wsDrawerBtn?.setAttribute("aria-expanded", "false");
    };
    wsDrawerBtn?.addEventListener("click", () => {
        wsDrawer?.classList.remove("hidden");
        wsDrawerBtn.setAttribute("aria-expanded", "true");
    });
    wsCloseBtn?.addEventListener("click", () => {
        closeWs();
        wsDrawerBtn?.focus();
    });
    wsDrawerBackdrop?.addEventListener("click", closeWs);

    document.getElementById("wsLogoutBtn")?.addEventListener("click", async () => {
        await logoutUser();
        setFlashToast("Anda telah keluar dari akun.");
        window.location.href = "index.html";
    });
}
