// L'Inventaire — bouton « Imprimer » (fichier séparé : la CSP interdit le JavaScript dans la page)
document.querySelectorAll('[data-imprimer]').forEach(function (bouton) {
    bouton.addEventListener('click', function () {
        window.print();
    });
});
