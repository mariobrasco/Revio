import { initializeApp, getApps, getApp } from "https://www.gstatic.com/firebasejs/11.1.0/firebase-app.js";
import { getAuth, onAuthStateChanged, signOut } from "https://www.gstatic.com/firebasejs/11.1.0/firebase-auth.js";
import { getFirestore, doc, getDoc } from "https://www.gstatic.com/firebasejs/11.1.0/firebase-firestore.js";
import { getStorage } from "https://www.gstatic.com/firebasejs/11.1.0/firebase-storage.js";
import { firebaseConfig, isFirebaseConfigured } from "./firebase-config.js";

let app = null;
let auth = null;
let db = null;
let storage = null;

if (isFirebaseConfigured()) {
    app = getApps().length ? getApp() : initializeApp(firebaseConfig);
    auth = getAuth(app);
    db = getFirestore(app);
    storage = getStorage(app);
}

export { app, auth, db, storage, isFirebaseConfigured };

export function requireFirebase() {
    if (!isFirebaseConfigured() || !auth || !db) {
        throw new Error("Firebase belum dikonfigurasi. Lengkapi js/firebase-config.js dengan kredensial proyek Firebase Anda.");
    }
}

/**
 * Watches Firebase Auth state and resolves the user's Firestore profile.
 * Enforces SM-06: Inactive or Deleted accounts are signed out immediately.
 */
export function watchAuthProfile(callback) {
    if (!isFirebaseConfigured() || !auth || !db) {
        callback(null, null);
        return () => {};
    }

    return onAuthStateChanged(auth, async (firebaseUser) => {
        if (!firebaseUser) {
            callback(null, null);
            return;
        }

        try {
            const snap = await getDoc(doc(db, "users", firebaseUser.uid));
            if (!snap.exists()) {
                callback(firebaseUser, null);
                return;
            }
            const profile = { id: snap.id, ...snap.data() };
            if (profile.account_status !== "Active") {
                await signOut(auth);
                sessionStorage.setItem(
                    "revio_toast_err",
                    "Akun Anda dinonaktifkan atau dihapus. Hubungi Admin."
                );
                callback(null, null);
                return;
            }
            callback(firebaseUser, profile);
        } catch (err) {
            console.error("Gagal memuat profil pengguna:", err);
            callback(firebaseUser, null);
        }
    });
}
