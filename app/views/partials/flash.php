<?php
/** Messages flash : bandeau en haut du contenu (bouton de fermeture géré par assets/js/app.js). */
$messagesFlash = flash_lire();
?>
<?php if ($messagesFlash !== []): ?>
    <div class="flashes" role="status" aria-live="polite">
        <?php foreach ($messagesFlash as $flash): ?>
            <div class="flash flash-<?= e($flash['type']) ?>" data-flash<?= $flash['type'] === 'danger' ? ' role="alert"' : '' ?>>
                <?= icone_flash($flash['type']) ?>
                <p class="flex-1"><?= e($flash['message']) ?></p>
                <button type="button" class="flash-close" data-flash-close aria-label="Fermer"><?= icone('fermer') ?></button>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
