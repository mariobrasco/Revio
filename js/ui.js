import { signOut } from "https://www.gstatic.com/firebasejs/11.1.0/firebase-auth.js";
import {
  collection,
  doc,
  addDoc,
  updateDoc,
  query,
  where,
  onSnapshot,
  serverTimestamp
} from "https://www.gstatic.com/firebasejs/11.1.0/firebase-firestore.js";
import { auth, db } from "./firebase.js";
import { escapeHtml, formatDate, dashboardHrefForRole } from "./domain.js";

const BRAND_LOGO_HTML = `<img src="favicon.svg" alt="Logo Revio" class="rv-brand-logo">`;
let activeNotifUnsub = null;

export function syncBrandLogos() {
  document.querySelectorAll(".rv-brand-badge").forEach((badge) => {
    const img = document.createElement("img");
    img.src = "favicon.svg";
    img.alt = "Logo Revio";
    img.className = "rv-brand-logo";
    badge.replaceWith(img);
  });
}

/* =========================================================
   ANIMASI MASUK SECTION HALUS (INTERSECTION OBSERVER)
   ========================================================= */
export function initSectionMotion(root = document) {
  const targets = root.querySelectorAll(
    "main > section, [data-enter], .rv-form-card, .rv-kpi-card, .rv-light-card, .rv-dark-card"
  );
  if (!targets.length) return;

  if (typeof IntersectionObserver === "undefined") {
    targets.forEach((el) => el.classList.add("is-visible"));
    return;
  }

  const observer = new IntersectionObserver(
    (entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add("is-visible");
          observer.unobserve(entry.target);
        }
      });
    },
    { threshold: 0.06, rootMargin: "0px 0px -24px 0px" }
  );

  targets.forEach((el, idx) => {
    if (!el.classList.contains("rv-sec-reveal")) {
      el.classList.add("rv-sec-reveal");
      el.style.transitionDelay = `${Math.min((idx % 4) * 55, 180)}ms`;
    }
    observer.observe(el);
  });
}

if (typeof document !== "undefined") {
  const bootMotion = () => {
    syncBrandLogos();
    initSectionMotion(document);
  };
  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", bootMotion);
  } else {
    bootMotion();
  }
}

/* =========================================================
   NOTIFIKASI AKTIVITAS REAL-TIME LINTAS PERAN
   ========================================================= */
export async function createNotification({
  recipientId,
  actorId,
  actorName = "Pengguna Revio",
  actorRole = "",
  type = "activity",
  title = "Aktivitas Baru",
  body = "",
  detailText = "",
  link = ""
} = {}) {
  if (!recipientId || !actorId || recipientId === actorId) return;
  try {
    await addDoc(collection(db, "notifications"), {
      user_id: recipientId,
      recipient_id: recipientId,
      actor_id: actorId,
      actor_name: actorName,
      actor_role: actorRole,
      type,
      title,
      body,
      detail_text: detailText,
      link,
      is_read: false,
      created_at: serverTimestamp()
    });
  } catch (err) {
    console.warn("Gagal menyimpan notifikasi:", err);
  }
}

function notifBellButtonHtml(prefix) {
  return `
    <div class="rv-notif-wrap" id="${prefix}NotifWrap">
      <button type="button" id="${prefix}NotifBtn" class="rv-notif-btn" aria-expanded="false" aria-label="Notifikasi aktivitas">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
          <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
        </svg>
        <span class="hidden sm:inline">Notifikasi</span>
        <span id="${prefix}NotifBadge" class="rv-notif-badge hidden">0</span>
      </button>
      <div id="${prefix}NotifPanel" class="rv-notif-panel hidden" role="dialog" aria-label="Daftar notifikasi">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;padding-bottom:10px;border-bottom:1px solid #E2E8F0;margin-bottom:10px;">
          <strong style="font-family:var(--font-heading);font-size:14px;font-weight:800;color:#0F172A;">Aktivitas &amp; Notifikasi</strong>
          <button type="button" id="${prefix}MarkAllReadBtn" style="font-size:12px;font-weight:700;color:#0D0D0E;background:none;border:none;cursor:pointer;text-decoration:underline;">
            Tandai dibaca
          </button>
        </div>
        <div id="${prefix}NotifList" class="space-y-2.5">
          <p style="font-size:13px;color:#64748B;">Memuat notifikasi…</p>
        </div>
      </div>
    </div>
  `;
}

function bindNotificationWidget(userProfile, prefix) {
  if (!userProfile?.id) return;

  const btn = document.getElementById(`${prefix}NotifBtn`);
  const panel = document.getElementById(`${prefix}NotifPanel`);
  const badge = document.getElementById(`${prefix}NotifBadge`);
  const listEl = document.getElementById(`${prefix}NotifList`);
  const markAllBtn = document.getElementById(`${prefix}MarkAllReadBtn`);

  if (!btn || !panel || !listEl) return;

  btn.addEventListener("click", (e) => {
    e.stopPropagation();
    const willOpen = panel.classList.contains("hidden");
    panel.classList.toggle("hidden", !willOpen);
    btn.setAttribute("aria-expanded", String(willOpen));
  });

  document.addEventListener("click", (e) => {
    const wrap = document.getElementById(`${prefix}NotifWrap`);
    if (wrap && !wrap.contains(e.target)) {
      panel.classList.add("hidden");
      btn.setAttribute("aria-expanded", "false");
    }
  });

  let latestItems = [];

  markAllBtn?.addEventListener("click", async () => {
    const unread = latestItems.filter((item) => !item.is_read);
    await Promise.all(
      unread.map((item) => updateDoc(doc(db, "notifications", item.id), { is_read: true }))
    );
  });

  if (activeNotifUnsub) {
    activeNotifUnsub();
    activeNotifUnsub = null;
  }

  const q = query(collection(db, "notifications"), where("recipient_id", "==", userProfile.id));
  activeNotifUnsub = onSnapshot(
    q,
    (snap) => {
      latestItems = snap.docs
        .map((d) => ({ id: d.id, ...d.data() }))
        .sort((a, b) => (b.created_at?.toMillis?.() || 0) - (a.created_at?.toMillis?.() || 0));

      const unreadCount = latestItems.filter((x) => !x.is_read).length;
      if (badge) {
        badge.textContent = String(unreadCount);
        badge.classList.toggle("hidden", unreadCount === 0);
      }

      if (!latestItems.length) {
        listEl.innerHTML = `<p style="font-size:13px;color:#64748B;padding:12px 4px;">Belum ada notifikasi aktivitas baru.</p>`;
        return;
      }

      listEl.innerHTML = latestItems
        .slice(0, 20)
        .map((item) => {
          const roleTag = item.actor_role
            ? `<span style="font-family:var(--font-mono);font-size:10.5px;font-weight:700;padding:2px 7px;border-radius:6px;background:#F4F4F5;color:#18181B;">${escapeHtml(item.actor_role)}</span>`
            : "";
          return `
            <div class="rv-notif-item ${item.is_read ? "" : "is-unread"}" data-notif-id="${item.id}" data-notif-link="${escapeHtml(item.link || "")}" style="cursor:pointer;">
              <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">
                <div style="display:flex;align-items:center;gap:6px;min-width:0;">
                  ${roleTag}
                  <strong style="font-size:13px;color:#0F172A;" class="truncate">${escapeHtml(item.title)}</strong>
                </div>
                <span style="font-size:11px;color:#64748B;flex-shrink:0;">${escapeHtml(formatDate(item.created_at))}</span>
              </div>
              <p style="font-size:12.5px;line-height:1.5;color:#334155;margin-top:5px;">${escapeHtml(item.body)}</p>
              ${
                item.detail_text
                  ? `<div class="rv-notif-detail-quote">${escapeHtml(item.detail_text)}</div>`
                  : ""
              }
            </div>
          `;
        })
        .join("");

      listEl.querySelectorAll("[data-notif-id]").forEach((card) => {
        card.addEventListener("click", async () => {
          const nid = card.getAttribute("data-notif-id");
          const href = card.getAttribute("data-notif-link");
          try {
            await updateDoc(doc(db, "notifications", nid), { is_read: true });
          } catch {}
          if (href) {
            window.location.href = href;
          }
        });
      });
    },
    (err) => {
      console.warn("Listener notifikasi dilewati:", err.message);
    }
  );
}

/* =========================================================
   TOAST & MODAL HELPERS
   ========================================================= */
export function setFlashToast(message, type = "ok") {
  try {
    sessionStorage.setItem("revio_flash_toast", JSON.stringify({ message, type }));
  } catch (_e) {}
}

export function showToast(message, type = "ok") {
  if (!message) return;
  let host = document.getElementById("rvToastHost");
  if (!host) {
    host = document.createElement("div");
    host.id = "rvToastHost";
    host.style.cssText =
      "position:fixed;bottom:20px;right:20px;z-index:90;display:flex;flex-direction:column;gap:8px;max-width:360px;";
    document.body.appendChild(host);
  }

  const item = document.createElement("div");
  const isErr = type === "err";
  item.style.cssText = `
    padding:12px 16px;
    border-radius:14px;
    font-size:13px;
    font-weight:600;
    line-height:1.45;
    box-shadow:0 12px 30px rgba(13,13,14,0.22);
    background:${isErr ? "#9F1239" : "#0D0D0E"};
    color:#FFFFFF;
    border:1px solid ${isErr ? "#FDA4AF" : "#27272A"};
  `;
  item.textContent = message;
  host.appendChild(item);

  setTimeout(() => {
    item.style.opacity = "0";
    item.style.transition = "opacity 0.25s ease";
    setTimeout(() => item.remove(), 260);
  }, 3600);
}

export function consumeFlashToast() {
  try {
    const raw = sessionStorage.getItem("revio_flash_toast");
    if (!raw) return;
    sessionStorage.removeItem("revio_flash_toast");
    const parsed = JSON.parse(raw);
    if (parsed?.message) showToast(parsed.message, parsed.type || "ok");
  } catch (_e) {}
}

export function openModal(id) {
  const el = document.getElementById(id);
  if (!el) return;
  el.classList.remove("hidden");
  el.style.display = "flex";
}

export function closeModal(id) {
  const el = document.getElementById(id);
  if (!el) return;
  el.classList.add("hidden");
  el.style.display = "none";
}

if (typeof window !== "undefined") {
  window.openModal = openModal;
  window.closeModal = closeModal;
}

export function statusChipHtml(label, tone = "") {
  const text = String(label || "-");
  const lower = text.toLowerCase();

  let resolvedTone = tone;
  if (!resolvedTone) {
    if (
      lower.includes("approved") ||
      lower.includes("validated") ||
      lower.includes("released") ||
      lower.includes("completed") ||
      lower.includes("escrow") ||
      lower.includes("accepted")
    ) {
      resolvedTone = "emerald";
    } else if (
      lower.includes("pending") ||
      lower.includes("review") ||
      lower.includes("revision") ||
      lower.includes("draft")
    ) {
      resolvedTone = "amber";
    } else if (lower.includes("reject") || lower.includes("disput") || lower.includes("cancel") || lower.includes("declin") || lower.includes("disqual")) {
      resolvedTone = "rose";
    } else {
      resolvedTone = "neutral";
    }
  }

  const styles = {
    emerald: "background:#ECFDF5;color:#047857;border-color:#A7F3D0;",
    amber: "background:#FFFBEB;color:#B45309;border-color:#FDE68A;",
    info: "background:#F4F4F5;color:#18181B;border-color:#D4D4D8;",
    rose: "background:#FFF1F2;color:#BE123C;border-color:#FECDD3;",
    neutral: "background:#F4F4F5;color:#27272A;border-color:#D4D4D8;"
  };

  return `<span style="display:inline-flex;align-items:center;padding:4px 12px;border-radius:9999px;border:1px solid;font-size:13px;font-weight:700;line-height:1.4;${styles[resolvedTone] || styles.neutral}">${escapeHtml(text)}</span>`;
}

export function pipelineHtml(project) {
  const status = String(project?.project_status || "Open");
  const bountyStatus = String(project?.bounty_status || "");

  if (status === "Cancelled" || status === "Refunded" || bountyStatus === "Refunded") {
    return `
      <div style="border-radius:10px;background:#FFF1F2;border:1px solid #FECDD3;padding:10px 14px;font-size:13.5px;font-weight:700;color:#BE123C;">
        Status Akhir: ${status === "Refunded" ? "Dana Dikembalikan (Refunded)" : "Dibatalkan & Dana Dikembalikan 100% (Cancelled · Refunded)"}
      </div>
    `;
  }

  if (status === "Disputed" || bountyStatus === "Disputed") {
    return `
      <div style="border-radius:10px;background:#FFF1F2;border:1px solid #FECDD3;padding:10px 14px;font-size:13.5px;font-weight:700;color:#BE123C;">
        Status Sengketa Aktif — Dana Ditahan Sementara Menunggu Resolusi Admin
      </div>
    `;
  }

  const stages = [
    { key: "Open", label: "1. Terbuka" },
    { key: "In Review", label: "2. Audit" },
    { key: "Pending Validation", label: "3. Validasi" },
    { key: "Completed", label: "4. Selesai" }
  ];
  const currentIndex = Math.max(0, stages.findIndex((s) => s.key === status));

  return `
    <div style="display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;">
      ${stages
        .map((st, idx) => {
          const done = idx < currentIndex || (status === "Completed" && idx === currentIndex);
          const active = idx === currentIndex && status !== "Completed";
          const barColor = done ? "#059669" : active ? "#0D0D0E" : "#E2E8F0";
          const textColor = done ? "#047857" : active ? "#0D0D0E" : "#64748B";
          return `
            <div>
              <div style="height:5px;border-radius:9999px;background:${barColor};margin-bottom:6px;"></div>
              <span style="display:block;font-size:13px;font-weight:${active || done ? "700" : "600"};color:${textColor};">${st.label}</span>
            </div>
          `;
        })
        .join("")}
    </div>
  `;
}

export function projectThumbnailHtml(project) {
  const cat = escapeHtml(project?.skill_category || "Software");
  const title = escapeHtml(project?.title || "Proyek Code Review");
  const images = Array.isArray(project?.preview_images)
    ? project.preview_images.filter((u) => typeof u === "string" && u.trim().length > 0)
    : [];
  const firstImg = images[0] || project?.thumbnail_url || "";

  if (firstImg) {
    return `
      <div style="position:relative;border-radius:14px;overflow:hidden;border:1px solid #E2E8F0;background:#F1F5F9;aspect-ratio:16/9;">
        <img src="${escapeHtml(firstImg)}" alt="Thumbnail ${title}" style="width:100%;height:100%;object-fit:cover;display:block;">
        ${
          images.length > 1
            ? `<span style="position:absolute;bottom:10px;right:10px;background:rgba(15,23,42,0.86);color:#FFFFFF;font-family:var(--font-mono);font-size:12px;font-weight:700;padding:4px 10px;border-radius:9999px;">+${images.length - 1} gambar</span>`
            : ""
        }
      </div>
    `;
  }

  return `
    <div style="border-radius:14px;background:#0D0D0E;border:1px solid #27272A;padding:16px 18px;min-height:138px;display:flex;flex-direction:column;justify-content:space-between;color:#E4E4E7;">
      <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;font-family:var(--font-mono);font-size:12px;">
        <span style="color:#FFFFFF;font-weight:700;">${cat}</span>
        <span style="color:#A1A1AA;letter-spacing:0.05em;">ESCROW VERIFIED</span>
      </div>
      <div style="font-family:var(--font-mono);font-size:12.5px;color:#A1A1AA;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
        // ${title}
      </div>
    </div>
  `;
}

/* =========================================================
   PUBLIC NAVBAR DENGAN ADAPTIVE SURFACE & SCROLL-SPY POSISI KONTEN
   ========================================================= */
export function renderPublicNavbar({ activePath = "", userProfile = null, dark = false } = {}) {
  const host = document.getElementById("publicNavbarHost");
  if (!host) return;

  const links = [
    { href: "index.html", hash: "#beranda", label: "Beranda" },
    { href: "browse.html", hash: "#showcase", label: "Showcase Proyek" },
    { href: "index.html#alur-kerja", hash: "#alur-kerja", label: "Alur Escrow" },
    { href: "index.html#perusahaan", hash: "#perusahaan", label: "Rekrutmen" },
    { href: "legal.html", hash: "#ketentuan", label: "Ketentuan" }
  ];

  const authCtaHtml = userProfile
    ? `
      ${notifBellButtonHtml("pub")}
      <a href="${dashboardHrefForRole(userProfile.role)}" class="rv-btn rv-btn-obsidian rv-btn-sm">Workspace ${escapeHtml(userProfile.role)}</a>
      <button type="button" data-public-logout class="rv-btn rv-btn-light rv-btn-sm">Keluar</button>
    `
    : `
      <a href="login.html" class="rv-nav-link">Masuk</a>
      <a href="register.html" class="rv-btn rv-btn-obsidian rv-btn-sm">Mulai Sekarang</a>
    `;

  host.innerHTML = `
    <div id="rvNavShell" class="rv-nav-shell">
      <nav id="rvPillNav" class="rv-pill-nav ${dark ? "rv-pill-nav--dark" : ""}" aria-label="Navigasi utama">
        <a href="index.html" class="rv-brand-mark">
          ${BRAND_LOGO_HTML}
          <span>revio</span>
        </a>
        <div class="rv-nav-links">
          ${links
            .map(
              (l) =>
                `<a href="${l.href}" data-nav-hash="${l.hash}" class="rv-nav-link ${activePath === l.href ? "is-active" : ""}">${escapeHtml(l.label)}</a>`
            )
            .join("")}
        </div>
        <div class="rv-nav-actions">
          ${authCtaHtml}
          <button type="button" id="rvMobileNavOpen" class="rv-mobile-toggle" aria-expanded="false" aria-controls="rvMobileNavSheet" aria-label="Buka menu navigasi">
            &#9776;
          </button>
        </div>
      </nav>
    </div>
    <div class="rv-nav-spacer" aria-hidden="true"></div>

    <div id="rvMobileNavSheet" class="rv-mobile-sheet" hidden>
      <div>
        <div style="display:flex;align-items:center;justify-content:space-between;padding-bottom:24px;border-bottom:1px solid #27272A;">
          <a href="index.html" class="rv-brand-mark" style="color:#FFFFFF;">
            ${BRAND_LOGO_HTML}
            <span>revio</span>
          </a>
          <button type="button" id="rvMobileNavClose" class="rv-btn rv-btn-ghost-dark rv-btn-sm" aria-label="Tutup menu">Tutup</button>
        </div>
        <div style="display:flex;flex-direction:column;gap:8px;margin-top:24px;">
          ${links
            .map(
              (l) =>
                `<a href="${l.href}" style="padding:14px 16px;border-radius:12px;font-family:var(--font-heading);font-size:20px;font-weight:700;color:#FFFFFF;background:${activePath === l.href ? "#18181B" : "transparent"};">${escapeHtml(l.label)}</a>`
            )
            .join("")}
        </div>
      </div>
      <div style="display:flex;flex-direction:column;gap:10px;padding-top:20px;border-top:1px solid #27272A;">
        ${
          userProfile
            ? `
              <a href="${dashboardHrefForRole(userProfile.role)}" class="rv-btn rv-btn-light w-full">Buka Workspace ${escapeHtml(userProfile.role)}</a>
              <button type="button" data-public-logout class="rv-btn rv-btn-ghost-dark w-full">Keluar Akun</button>
            `
            : `
              <a href="register.html" class="rv-btn rv-btn-light w-full">Daftar Akun Baru</a>
              <a href="login.html" class="rv-btn rv-btn-ghost-dark w-full">Masuk ke Akun</a>
            `
        }
      </div>
    </div>
  `;

  if (userProfile) {
    bindNotificationWidget(userProfile, "pub");
  }

  document.querySelectorAll("[data-public-logout]").forEach((btn) => {
    btn.addEventListener("click", async () => {
      await signOut(auth);
      setFlashToast("Sesi akun telah dikeluarkan.");
      window.location.href = "login.html";
    });
  });

  const navShell = document.getElementById("rvNavShell");
  const pillNav = document.getElementById("rvPillNav");

  // Deteksi posisi konten untuk mengubah background navbar & item aktif secara dinamis
  const syncNavbarPositionState = () => {
    const scrolled = window.scrollY > 18;
    navShell?.classList.toggle("is-scrolled", scrolled);
    pillNav?.classList.toggle("is-scrolled", scrolled);

    if (!pillNav) return;

    const probeY = Math.min(window.innerHeight - 1, Math.max(44, pillNav.getBoundingClientRect().bottom + 6));
    const probeX = Math.floor(window.innerWidth / 2);

    // 1. Cek apakah elemen di bawah navbar adalah section gelap
    const hitEls = document.elementsFromPoint ? document.elementsFromPoint(probeX, probeY) : [];
    const surfaceBand = hitEls.find((el) =>
      el.matches?.(
        ".rv-band-obsidian, .rv-band-alabaster, [data-nav-theme], main > section, footer"
      )
    );

    if (surfaceBand) {
      const explicitTheme = surfaceBand.getAttribute("data-nav-theme");
      const isDarkBand =
        explicitTheme === "dark" ||
        surfaceBand.classList.contains("rv-band-obsidian") ||
        surfaceBand.tagName === "FOOTER";
      pillNav.classList.toggle("rv-pill-nav--dark", isDarkBand);
    } else {
      pillNav.classList.toggle("rv-pill-nav--dark", Boolean(dark));
    }

    // 2. Scroll-spy: sorot tautan navbar yang sesuai dengan section yang sedang dibaca
    const sectionedTargets = links
      .map((l) => {
        const target = l.hash ? document.querySelector(l.hash) : null;
        return target ? { link: l, el: target } : null;
      })
      .filter(Boolean);

    if (sectionedTargets.length) {
      let currentHash = "";
      for (const item of sectionedTargets) {
        const rect = item.el.getBoundingClientRect();
        if (rect.top <= 160 && rect.bottom > 120) {
          currentHash = item.link.hash;
        }
      }
      if (currentHash) {
        pillNav.querySelectorAll(".rv-nav-link").forEach((a) => {
          a.classList.toggle("is-active", a.getAttribute("data-nav-hash") === currentHash);
        });
      }
    }
  };

  syncNavbarPositionState();
  window.addEventListener("scroll", syncNavbarPositionState, { passive: true });
  window.addEventListener("resize", syncNavbarPositionState, { passive: true });

  const openBtn = document.getElementById("rvMobileNavOpen");
  const closeBtn = document.getElementById("rvMobileNavClose");
  const sheet = document.getElementById("rvMobileNavSheet");

  openBtn?.addEventListener("click", () => {
    sheet.hidden = false;
    openBtn.setAttribute("aria-expanded", "true");
    document.body.style.overflow = "hidden";
    closeBtn?.focus();
  });

  closeBtn?.addEventListener("click", () => {
    sheet.hidden = true;
    openBtn.setAttribute("aria-expanded", "false");
    document.body.style.overflow = "";
    openBtn?.focus();
  });

  syncBrandLogos();
  initSectionMotion(document);
}

export function renderPublicFooter() {
  const host = document.getElementById("publicFooterHost");
  if (!host) return;

  host.innerHTML = `
    <footer class="rv-band-obsidian" style="padding:56px 0 40px;border-top:1px solid #27272A;">
      <div class="rv-wrap space-y-10">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:32px;">
          <div class="space-y-3">
            <a href="index.html" class="rv-brand-mark" style="color:#FFFFFF;">
              ${BRAND_LOGO_HTML}
              <span>revio</span>
            </a>
            <p style="font-size:14px;color:#A1A1AA;line-height:1.6;">
              Infrastruktur code review asinkron berbasis escrow dan portofolio talenta teknis terverifikasi.
            </p>
            <p style="font-family:var(--font-mono);font-size:12.5px;color:#A1A1AA;">
              Komisi platform 2,5% &middot; Auto-release SLA 7 hari
            </p>
          </div>

          <div class="space-y-2.5" style="font-size:13px;">
            <p class="font-heading font-bold text-white">Platform</p>
            <div style="display:flex;flex-direction:column;gap:8px;color:#A1A1AA;">
              <a href="browse.html" class="hover:text-white">Showcase Proyek</a>
              <a href="index.html#alur-kerja" class="hover:text-white">Alur Escrow</a>
              <a href="bounty.html" class="hover:text-white">Kalkulator Bounty</a>
            </div>
          </div>

          <div class="space-y-2.5" style="font-size:13px;">
            <p class="font-heading font-bold text-white">Peran Pengguna</p>
            <div style="display:flex;flex-direction:column;gap:8px;color:#A1A1AA;">
              <a href="register.html?role=Developer" class="hover:text-white">Untuk Developer</a>
              <a href="register.html?role=Expert" class="hover:text-white">Untuk Expert Reviewer</a>
              <a href="register.html?role=Company" class="hover:text-white">Untuk Perusahaan</a>
              <a href="login.html" class="hover:text-white">Masuk ke Workspace</a>
            </div>
          </div>

          <div class="space-y-2.5" style="font-size:13px;">
            <p class="font-heading font-bold text-white">Tata Kelola</p>
            <div style="display:flex;flex-direction:column;gap:8px;color:#A1A1AA;">
              <a href="legal.html#ketentuan" class="hover:text-white">Ketentuan Layanan</a>
              <a href="legal.html#privasi" class="hover:text-white">Kebijakan Privasi</a>
              <a href="legal.html#escrow" class="hover:text-white">Aturan Escrow &amp; Sengketa</a>
            </div>
          </div>
        </div>

        <div style="padding-top:24px;border-top:1px solid #27272A;display:flex;flex-wrap:wrap;justify-content:space-between;gap:12px;font-size:12px;color:#71717A;">
          <span>&copy; 2026 Revio. Seluruh hak cipta dilindungi.</span>
          <span>Bandung &amp; Jakarta, Indonesia</span>
        </div>
      </div>
    </footer>
  `;
}

export async function renderWorkspaceChrome({ userProfile, navItems = [], activeSection = "", onSelectSection = () => {} } = {}) {
  const sidebar = document.getElementById("workspaceSidebar");
  const topbar = document.getElementById("workspaceTopbar");
  const drawerHost = document.getElementById("workspaceDrawerHost");

  const role = userProfile?.role || "Pengguna";
  const name = userProfile?.name || "Akun Revio";
  const email = userProfile?.email || "";
  const activeItem = navItems.find((item) => item.id === activeSection) || navItems[0] || { label: "Workspace" };

  const navButtonsHtml = navItems
    .map((item) => {
      const active = item.id === activeSection;
      const badgeHtml = item.badge
        ? `<span style="padding:2px 8px;border-radius:9999px;font-size:12px;font-weight:700;background:${active ? "#FFFFFF" : "#FFF1F2"};color:${active ? "#0D0D0E" : "#BE123C"};">${escapeHtml(String(item.badge))}</span>`
        : "";
      return `
        <button type="button" data-ws-nav="${escapeHtml(item.id)}"
          style="width:100%;display:flex;align-items:center;justify-content:space-between;gap:8px;text-align:left;padding:12px 15px;border-radius:12px;font-size:15px;font-weight:${active ? "700" : "600"};background:${active ? "#0D0D0E" : "transparent"};color:${active ? "#FFFFFF" : "#334155"};transition:background 0.15s ease, color 0.15s ease;">
          <span>${escapeHtml(item.label)}</span>
          ${badgeHtml}
        </button>
      `;
    })
    .join("");

  if (sidebar) {
    sidebar.innerHTML = `
      <div style="display:flex;flex-direction:column;justify-content:space-between;height:100%;padding:22px 16px;">
        <div class="space-y-6">
          <div style="padding:4px 8px;">
            <a href="index.html" class="rv-brand-mark">
              ${BRAND_LOGO_HTML}
              <span>revio</span>
            </a>
          </div>

          <div style="padding:14px 16px;border-radius:14px;background:#F8FAFC;border:1px solid #E2E8F0;" class="space-y-1">
            <span style="display:inline-block;font-family:var(--font-mono);font-size:12px;font-weight:700;color:#2563EB;text-transform:uppercase;">${escapeHtml(role)}</span>
            <p class="font-heading font-extrabold text-base text-[#0F172A] truncate">${escapeHtml(name)}</p>
            <p class="text-sm text-slate-600 truncate">${escapeHtml(email)}</p>
          </div>

          <nav aria-label="Menu workspace" style="display:flex;flex-direction:column;gap:6px;">
            ${navButtonsHtml}
          </nav>
        </div>

        <div style="padding-top:16px;border-top:1px solid #E2E8F0;display:flex;flex-direction:column;gap:10px;">
          <a href="browse.html" class="rv-btn rv-btn-light w-full" style="font-size:14.5px;">Showcase Publik</a>
          <button type="button" data-ws-logout class="rv-btn rv-btn-obsidian w-full" style="font-size:14.5px;">Keluar Akun</button>
        </div>
      </div>
    `;
  }

  if (topbar) {
    topbar.innerHTML = `
      <div style="display:flex;align-items:center;gap:12px;">
        <button type="button" id="wsMobileDrawerBtn" class="lg:hidden rv-btn rv-btn-light rv-btn-sm" aria-label="Buka menu">&#9776;</button>
        <div>
          <span style="display:block;font-size:13px;font-weight:700;color:#475569;">Workspace ${escapeHtml(role)}</span>
          <h2 class="font-heading font-extrabold text-lg text-[#0F172A]">${escapeHtml(activeItem.label)}</h2>
        </div>
      </div>
      <div style="display:flex;align-items:center;gap:10px;">
        ${notifBellButtonHtml("ws")}
        <a href="index.html" class="rv-btn rv-btn-light rv-btn-sm" style="font-size:14px;">Beranda</a>
        <button type="button" data-ws-logout class="rv-btn rv-btn-obsidian rv-btn-sm" style="font-size:14px;">Keluar</button>
      </div>
    `;
  }

  if (drawerHost) {
    drawerHost.innerHTML = `
      <div id="wsMobileDrawer" class="hidden fixed inset-0 z-50 bg-slate-900/50 p-4" onclick="if(event.target===this)this.classList.add('hidden')">
        <div class="bg-white rounded-2xl p-5 max-w-xs w-full space-y-4">
          <div style="display:flex;align-items:center;justify-content:space-between;">
            <a href="index.html" class="rv-brand-mark">${BRAND_LOGO_HTML}<span>revio</span></a>
            <button type="button" onclick="document.getElementById('wsMobileDrawer').classList.add('hidden')" class="rv-btn rv-btn-light rv-btn-sm">Tutup</button>
          </div>
          <div style="display:flex;flex-direction:column;gap:4px;">${navButtonsHtml}</div>
          <button type="button" data-ws-logout class="rv-btn rv-btn-obsidian rv-btn-sm w-full">Keluar Akun</button>
        </div>
      </div>
    `;
  }

  bindNotificationWidget(userProfile, "ws");

  document.getElementById("wsMobileDrawerBtn")?.addEventListener("click", () => {
    document.getElementById("wsMobileDrawer")?.classList.remove("hidden");
  });

  document.querySelectorAll("[data-ws-nav]").forEach((btn) => {
    btn.addEventListener("click", () => {
      document.getElementById("wsMobileDrawer")?.classList.add("hidden");
      onSelectSection(btn.getAttribute("data-ws-nav"));
    });
  });

  document.querySelectorAll("[data-ws-logout]").forEach((btn) => {
    btn.addEventListener("click", async () => {
      await signOut(auth);
      setFlashToast("Anda telah keluar dari akun.");
      window.location.href = "login.html";
    });
  });

  syncBrandLogos();
  initSectionMotion(document);
}