<?php
/** Modèles de boîte. Variables : $modeles. */
?>
<h1 class="h3 mb-3">Modèles de boîte</h1>

<div class="table-responsive bg-white rounded shadow-sm">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th scope="col">Code</th>
            <th scope="col">Jeu</th>
            <th scope="col" class="text-end">Pièces différentes</th>
            <th scope="col" class="text-end">Boîtes possibles</th>
            <th scope="col">Pièce limitante</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($modeles as $m): ?>
            <?php $bas = $m['boites_possibles'] < STOCK_ALERTE_BOITES; ?>
            <tr<?= $bas ? ' class="table-warning"' : '' ?>>
                <td><a class="fw-semibold" href="<?= e(url('modele.show', ['id' => $m['id_modele']])) ?>"><?= e($m['code_modele']) ?></a></td>
                <td><?= e($m['nom']) ?></td>
                <td class="text-end"><?= e($m['nb_pieces']) ?></td>
                <td class="text-end fw-semibold">
                    <?= e($m['boites_possibles']) ?>
                    <?php if ($bas): ?><span class="badge text-bg-warning ms-1">Stock bas</span><?php endif; ?>
                </td>
                <td>
                    <?php if ($m['piece_limitante'] === null): ?>
                        <span class="text-secondary">—</span>
                    <?php else: ?>
                        <a href="<?= e(url('element.show', ['id' => $m['id_piece_limitante']])) ?>"><?= e($m['piece_limitante']) ?></a>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<p class="small text-secondary mt-2">
    <strong>Boîtes possibles</strong> : avec les pièces encore libres (non réservées).
    <strong>Pièce limitante</strong> : celle qui s'épuisera en premier ; c'est elle qu'il faut recommander.
</p>
