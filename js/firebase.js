import { initializeApp } from "https://www.gstatic.com/firebasejs/11.1.0/firebase-app.js";
import { getAuth, onAuthStateChanged, signOut } from "https://www.gstatic.com/firebasejs/11.1.0/firebase-auth.js";
import {
  getFirestore,
  doc,
  getDoc,
  setDoc,
  addDoc,
  collection,
  serverTimestamp
} from "https://www.gstatic.com/firebasejs/11.1.0/firebase-firestore.js";
import { getStorage } from "https://www.gstatic.com/firebasejs/11.1.0/firebase-storage.js";
import { firebaseConfig } from "./firebase-config.js";

export function isFirebaseConfigured() {
  return Boolean(
    firebaseConfig &&
      firebaseConfig.apiKey &&
      !String(firebaseConfig.apiKey).includes("YOUR_") &&
      firebaseConfig.projectId &&
      !String(firebaseConfig.projectId).includes("YOUR_")
  );
}

export function requireFirebase() {
  if (!isFirebaseConfigured()) {
    throw new Error("Firebase belum dikonfigurasi. Isi kredensial di js/firebase-config.js.");
  }
}

const app = initializeApp(firebaseConfig);
export const auth = getAuth(app);
export const db = getFirestore(app);
export const storage = getStorage(app);

export function mapFirebaseError(err) {
  const code = err?.code || "";
  if (code === "permission-denied" || String(err?.message || "").includes("Missing or insufficient permissions")) {
    return "Izin Firestore ditolak. Pastikan firestore.rules terbaru sudah dipublikasikan di Firebase Console.";
  }
  if (code === "auth/account-disabled-revio") {
    return err.message;
  }
  if (code === "auth/operation-not-allowed") {
    return "Login Email/Password belum diaktifkan di Firebase Console -> Authentication -> Sign-in method.";
  }
  if (code === "auth/email-already-in-use") {
    return "Email ini sudah terdaftar. Silakan masuk melalui halaman Login atau gunakan email lain.";
  }
  if (code === "auth/invalid-credential" || code === "auth/wrong-password" || code === "auth/user-not-found") {
    return "Email atau kata sandi tidak sesuai.";
  }
  if (code === "auth/weak-password") {
    return "Kata sandi minimal 6 karakter.";
  }
  return err?.message || "Terjadi kesalahan koneksi Firebase.";
}

function inferDefaultRole(fbUser, preferredRole) {
  const email = String(fbUser?.email || "").toLowerCase();
  if (email === "expert.demo@revio.id") return "Expert";
  if (email === "company.demo@revio.id") return "Company";
  if (email === "developer.demo@revio.id") return "Developer";
  if (email === "admin.demo@revio.id") return "Admin";
  return ["Developer", "Expert", "Company", "Admin"].includes(preferredRole)
    ? preferredRole
    : "Developer";
}

export async function ensureUserProfile(fbUser, preferredRole = "Developer", extraData = {}) {
  if (!fbUser) return null;
  const userRef = doc(db, "users", fbUser.uid);
  const snap = await getDoc(userRef);

  if (snap.exists()) {
    const data = { id: snap.id, ...snap.data() };
    const status = data.account_status || "Active";
    if (status === "Inactive" || status === "Deleted") {
      await signOut(auth);
      const err = new Error(
        status === "Deleted"
          ? "Akun ini telah dihapus oleh Administrator Revio."
          : "Akun Anda sedang dinonaktifkan (Inactive) oleh Administrator Revio."
      );
      err.code = "auth/account-disabled-revio";
      throw err;
    }
    return data;
  }

  const role = inferDefaultRole(fbUser, preferredRole);

  const payload = {
    name: extraData.name || fbUser.displayName || fbUser.email?.split("@")[0] || "Pengguna Revio",
    email: fbUser.email || "",
    role,
    account_status: "Active",
    skills: role === "Expert" ? (extraData.skills?.length ? extraData.skills : ["Frontend", "Backend"]) : [],
    company_name: role === "Company" ? (extraData.company_name || "PT Teknologi Nusantara") : "",
    balance: 0,
    reputation_score: role === "Expert" ? 100 : 0,
    portfolio_public: true,
    hidden_review_ids: [],
    created_at: serverTimestamp()
  };

  await setDoc(userRef, payload);
  return { id: fbUser.uid, ...payload };
}

export function watchAuthProfile(callback) {
  if (!isFirebaseConfigured()) {
    callback(null, null, null);
    return () => {};
  }

  return onAuthStateChanged(auth, async (fbUser) => {
    if (!fbUser) {
      callback(null, null, null);
      return;
    }
    try {
      const profile = await ensureUserProfile(fbUser, "Developer");
      callback(fbUser, profile, null);
    } catch (err) {
      console.error("Gagal memuat profil Firestore:", err);
      callback(null, null, err);
    }
  });
}

export async function recordTransaction({
  userId,
  userName = "",
  transactionType,
  amount,
  paymentMethod = "Saldo Revio",
  transactionStatus = "Success",
  projectId = "",
  projectTitle = "",
  durationDays = 0,
  note = ""
}) {
  if (!userId) return;
  try {
    await addDoc(collection(db, "transactions"), {
      user_id: userId,
      user_name: userName,
      transaction_type: transactionType,
      amount: Number(amount || 0),
      payment_method: paymentMethod,
      transaction_status: transactionStatus,
      project_id: projectId,
      project_title: projectTitle,
      duration_days: Number(durationDays || 0),
      note,
      created_at: serverTimestamp()
    });
  } catch (err) {
    console.warn("Gagal mencatat log transaksi:", err);
  }
}

export async function sendNotification({ userId, title, message, link = "" }) {
  if (!userId || !message) return;
  try {
    await addDoc(collection(db, "notifications"), {
      user_id: userId,
      recipient_id: userId,
      actor_id: "system",
      actor_name: "Sistem Revio",
      actor_role: "Sistem",
      type: "system",
      title: title || "Pemberitahuan Revio",
      body: message,
      detail_text: "",
      link,
      is_read: false,
      created_at: serverTimestamp()
    });
  } catch (err) {
    console.warn("Gagal mengirim notifikasi in-app:", err);
  }
}