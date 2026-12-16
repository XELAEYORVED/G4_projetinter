<?php
/**
 * <head> commun à tous les gabarits. Variables : $titre (optionnel), $titreDefaut.
 * theme.js est chargé SANS defer : il pose la classe .dark avant l'affichage (pas de flash).
 */
?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light dark">
<title><?= e($titre ?? $titreDefaut) ?> · <?= e(APP_NAME) ?></title>
<link rel="preload" href="assets/fonts/inter-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="icon" href="assets/img/logo.svg" type="image/svg+xml">
<link rel="stylesheet" href="assets/css/app.css">
<script src="assets/js/theme.js"></script>
<script src="assets/js/app.js" defer></script>
