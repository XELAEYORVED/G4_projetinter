<?php
/** Messages flash affichés en toasts (fermeture automatique par assets/js/app.js). */
$messagesFlash = flash_lire();
?>
<?php if ($messagesFlash !== []): ?>
    <div class="toasts" role="status" aria-live="polite">
        <?php foreach ($messagesFlash as $flash): ?>
            <div class="toast toast-<?= e($flash['type']) ?>" data-toast<?= $flash['type'] === 'danger' ? ' role="alert"' : '' ?>>
                <?= icone_flash($flash['type']) ?>
                <p class="flex-1 text-fg"><?= e($flash['message']) ?></p>
                <button type="button" class="toast-close" data-toast-close aria-label="Fermer"><?= icone('fermer') ?></button>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
