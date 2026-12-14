// Konfigurasi Firebase Web App (project: revio-db)
// Jangan menggunakan import "firebase/app" di sini karena aplikasi berjalan tanpa bundler.
export const firebaseConfig = {
    apiKey: "AIzaSyAwGqIC5OZSV4hCOHpDpCv89U93GYbDFAU",
    authDomain: "revio-db.firebaseapp.com",
    databaseURL: "https://revio-db-default-rtdb.asia-southeast1.firebasedatabase.app",
    projectId: "revio-db",
    storageBucket: "revio-db.firebasestorage.app",
    messagingSenderId: "100215049788",
    appId: "1:100215049788:web:9e30ce3355262618dcbd39",
    measurementId: "G-PSHLNDNWX4"
};

export function isFirebaseConfigured() {
    return (
        typeof firebaseConfig.apiKey === "string" &&
        firebaseConfig.apiKey.trim() !== "" &&
        !firebaseConfig.apiKey.includes("YOUR_FIREBASE_API_KEY") &&
        typeof firebaseConfig.projectId === "string" &&
        !firebaseConfig.projectId.includes("YOUR_PROJECT_ID")
    );
}
