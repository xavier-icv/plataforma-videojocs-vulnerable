// ============================================================
// main.js — JavaScript global de l'aplicació Arcade Hub
// ============================================================
// Propòsit: Funcions d'utilitat generals que s'usen a múltiples
// pàgines. Les lògiques específiques dels jocs estan a plataforma.php.
// ============================================================

'use strict';

// ---- Gestió del logout via URL (?accio=logout) ----
// Permet tancar sessió amb un simple enllaç <a href="...?accio=logout">
// sense necessitat d'un formulari POST separat.
// La pàgina index.php detecta el paràmetre i crida a logout().
(function gestionarLogoutPerURL() {
    const params = new URLSearchParams(window.location.search);
    if (params.get('accio') === 'logout') {
        // Fem una petició al mateix servidor perquè gestioni el logout
        // La implementació real del logout és a PHP (auth.php)
        window.location.href = '/index.php?accio=logout_confirm';
    }
})();

// ---- Millora UX: feedback visual en prémer botons ----
document.addEventListener('click', function(e) {
    const btn = e.target.closest('.btn');
    if (!btn || btn.disabled) return;
    // El CSS ja gestiona el :active, però podem afegir un ripple si volguéssim
});

// ---- Validació en temps real de l'email ----
// Afegim feedback visual als camps d'email mentre l'usuari escriu
document.querySelectorAll('input[type="email"]').forEach(function(input) {
    input.addEventListener('blur', function() {
        const valid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(this.value);
        if (this.value && !valid) {
            this.style.borderColor = 'var(--color-perill)';
        } else {
            this.style.borderColor = '';
        }
    });
    input.addEventListener('focus', function() {
        this.style.borderColor = '';
    });
});

// ---- Tancament del modal en fer clic al backdrop ----
// (el modal dels jocs l'escolta directament a plataforma.php,
//  però ho posem aquí per si s'usa en altres contexts)
document.addEventListener('click', function(e) {
    const overlay = document.getElementById('modal-joc');
    if (overlay && e.target === overlay) {
        // Si el clic és al backdrop (no al contingut), tanquem
        if (typeof tancarModal === 'function') tancarModal();
    }
});

// ---- Prevenció d'enviament múltiple de formularis ----
// Evita que l'usuari enviï un formulari dues vegades per error
document.querySelectorAll('form').forEach(function(formulari) {
    formulari.addEventListener('submit', function() {
        const botoSubmit = this.querySelector('[type="submit"]');
        if (botoSubmit) {
            botoSubmit.disabled = true;
            botoSubmit.textContent = 'Processant...';
        }
    });
});

// ---- Format de números grans ----
// Utilitat per formatar puntuacions: 12500 → "12.500"
function formatarNombre(n) {
    return n.toLocaleString('ca-ES');
}

// ---- Consola d'informació per a estudiants ----
// Missatge educatiu a la consola del navegador
console.log(
    '%cArcade Hub — Plataforma de Videojocs\n' +
    '%cAquest projecte és una aplicació d\'exemple per aprendre:\n' +
    '· PHP 8.3 monolític (sense MVC)\n' +
    '· Docker: Nginx + Apache + MariaDB\n' +
    '· CI/CD amb GitHub Actions i self-hosted runner\n' +
    '· Bones pràctiques de seguretat web',
    'color: #6366f1; font-size: 16px; font-weight: bold;',
    'color: #94a3b8; font-size: 12px;'
);
