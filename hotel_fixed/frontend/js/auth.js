// ============================================================
// auth.js — Gestion de la session côté frontend
// Inclure dans toutes les pages HTML
// ============================================================

const API_BASE = '/hotel/hotel_fixed/backend/api';

// Vérifie le statut de connexion et met à jour la navbar
async function checkAuthStatus() {
    try {
        const res = await fetch(`${API_BASE}/auth.php?action=status`);
        const data = await res.json();
        updateNavbar(data);
        return data;
    } catch (e) {
        console.error('Erreur auth check:', e);
        return { logged_in: false };
    }
}

// Met à jour le bouton connexion/déconnexion dans la navbar
function updateNavbar(data) {
    const navAuth = document.getElementById('nav-auth');
    if (!navAuth) return;

    if (data.logged_in) {
        const isAdmin = data.is_admin;
        navAuth.innerHTML = `
            <div class="d-flex align-items-center gap-2 flex-wrap">
                ${isAdmin
                    ? `<a class="btn btn-outline-warning btn-sm" href="/hotel/hotel_fixed/frontend/admin.html">
                           <i class="fas fa-cog me-1"></i>Admin
                       </a>`
                    : `<a class="btn btn-outline-light btn-sm" href="/hotel/hotel_fixed/frontend/pages/mon-compte.html">
                           <i class="fas fa-user me-1"></i>${data.user.nom}
                       </a>`
                }
                <button class="btn btn-danger btn-sm" onclick="logout()">
                    <i class="fas fa-sign-out-alt me-1"></i>Déconnexion
                </button>
            </div>`;
    } else {
        navAuth.innerHTML = `
            <a class="btn btn-warning" href="/hotel/hotel_fixed/frontend/pages/login.html">
                <i class="fas fa-user me-1"></i>Connexion
            </a>`;
    }
}

// Déconnexion
async function logout() {
    await fetch(`${API_BASE}/auth.php?action=logout`);
    window.location.href = '/hotel/hotel_fixed/frontend/index.html';
}

// Exécuter au chargement
document.addEventListener('DOMContentLoaded', checkAuthStatus);
