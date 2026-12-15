// L'Inventaire — interactions de l'interface (fichier séparé : la CSP interdit le JavaScript dans la page).
(function () {
    'use strict';

    var racine = document.documentElement;
    var reduireAnimations = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // ---------- Thème clair / sombre ----------
    document.querySelectorAll('[data-theme-toggle]').forEach(function (bouton) {
        bouton.addEventListener('click', function () {
            var basculer = function () {
                var sombre = racine.classList.toggle('dark');
                try { localStorage.setItem('theme', sombre ? 'sombre' : 'clair'); } catch (e) { /* navigation privée */ }
            };
            // Transition douce du thème si le navigateur sait le faire
            if (document.startViewTransition && !reduireAnimations) {
                document.startViewTransition(basculer);
            } else {
                basculer();
            }
        });
    });

    // ---------- Menu latéral (mobile) ----------
    var fermerMenu = function () { document.body.classList.remove('sidebar-ouverte'); };
    document.querySelectorAll('[data-sidebar-open]').forEach(function (b) {
        b.addEventListener('click', function () { document.body.classList.add('sidebar-ouverte'); });
    });
    document.querySelectorAll('[data-sidebar-close]').forEach(function (b) {
        b.addEventListener('click', fermerMenu);
    });

    // ---------- Menu replié (extranet, mobile) ----------
    document.querySelectorAll('[data-menu-toggle]').forEach(function (bouton) {
        var menu = document.getElementById(bouton.getAttribute('data-menu-toggle'));
        if (!menu) { return; }
        bouton.addEventListener('click', function () {
            var ouvert = menu.hasAttribute('hidden');
            menu.toggleAttribute('hidden', !ouvert);
            bouton.setAttribute('aria-expanded', String(ouvert));
        });
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') { fermerMenu(); }
    });

    // ---------- Toasts (messages flash) ----------
    var fermerToast = function (toast) {
        if (toast.classList.contains('is-leaving')) { return; }
        toast.classList.add('is-leaving');
        toast.addEventListener('animationend', function () { toast.remove(); }, { once: true });
        if (reduireAnimations) { toast.remove(); }
    };
    document.querySelectorAll('[data-toast]').forEach(function (toast, i) {
        var bouton = toast.querySelector('[data-toast-close]');
        if (bouton) { bouton.addEventListener('click', function () { fermerToast(toast); }); }
        // Les erreurs restent plus longtemps à l'écran
        var duree = toast.classList.contains('toast-danger') ? 9000 : 5000;
        var minuteur = setTimeout(function () { fermerToast(toast); }, duree + i * 400);
        toast.addEventListener('mouseenter', function () { clearTimeout(minuteur); });
    });

    // ---------- Fenêtres de confirmation (<dialog>) ----------
    document.querySelectorAll('[data-dialog-open]').forEach(function (bouton) {
        var dialog = document.getElementById(bouton.getAttribute('data-dialog-open'));
        if (!dialog || typeof dialog.showModal !== 'function') { return; }
        bouton.addEventListener('click', function () { dialog.showModal(); });
    });
    document.querySelectorAll('dialog').forEach(function (dialog) {
        dialog.querySelectorAll('[data-dialog-close]').forEach(function (b) {
            b.addEventListener('click', function () { dialog.close(); });
        });
        // Clic sur le fond assombri : fermeture
        dialog.addEventListener('click', function (e) {
            if (e.target === dialog) { dialog.close(); }
        });
    });

    // ---------- Compteurs animés ----------
    var formatNombre = new Intl.NumberFormat('fr-FR');
    var animerCompteur = function (el) {
        var cible = parseInt(el.getAttribute('data-compteur'), 10);
        if (isNaN(cible) || reduireAnimations) { return; }
        var duree = 1100;
        var debut = null;
        var etape = function (t) {
            if (debut === null) { debut = t; }
            var p = Math.min((t - debut) / duree, 1);
            var adouci = 1 - Math.pow(1 - p, 4);       // easeOutQuart
            el.textContent = formatNombre.format(Math.round(cible * adouci));
            if (p < 1) { requestAnimationFrame(etape); }
        };
        el.textContent = '0';
        requestAnimationFrame(etape);
    };
    var compteurs = document.querySelectorAll('[data-compteur]');
    if ('IntersectionObserver' in window) {
        var observateur = new IntersectionObserver(function (entrees) {
            entrees.forEach(function (entree) {
                if (entree.isIntersecting) {
                    animerCompteur(entree.target);
                    observateur.unobserve(entree.target);
                }
            });
        }, { threshold: 0.4 });
        compteurs.forEach(function (c) { observateur.observe(c); });
    } else {
        compteurs.forEach(animerCompteur);
    }
})();
