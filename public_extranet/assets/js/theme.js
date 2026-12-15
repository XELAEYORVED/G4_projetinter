// L'Inventaire — thème clair / sombre. Chargé dans le <head> SANS defer :
// la classe .dark est posée avant l'affichage, donc pas de flash blanc en mode sombre.
(function () {
    var sombre;
    try {
        var choix = localStorage.getItem('theme');
        sombre = choix ? choix === 'sombre' : window.matchMedia('(prefers-color-scheme: dark)').matches;
    } catch (e) {
        sombre = false;
    }
    document.documentElement.classList.toggle('dark', sombre);
})();
