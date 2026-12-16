<?php
/** Modèles de boîte. Variables : $modeles. */
?>
<div class="page-header anim-entree">
    <div>
        <h1 class="page-title">Modèles de boîte</h1>
        <p class="page-sub">Combien de boîtes l'atelier peut-il encore assembler ?</p>
    </div>
</div>

<div class="table-wrap anim-entree" style="--i:1">
    <table class="table table-hover anim-lignes">
        <thead>
        <tr>
            <th scope="col">Code</th>
            <th scope="col">Jeu</th>
            <th scope="col" class="text-right">Pièces différentes</th>
            <th scope="col" class="text-right">Boîtes possibles</th>
            <th scope="col">Pièce limitante</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($modeles as $m): ?>
            <?php $bas = $m['boites_possibles'] < STOCK_ALERTE_BOITES; ?>
            <tr<?= $bas ? ' class="row-warning"' : '' ?>>
                <td><a class="font-semibold" href="<?= e(url('modele.show', ['id' => $m['id_modele']])) ?>"><?= e($m['code_modele']) ?></a></td>
                <td><?= e($m['nom']) ?></td>
                <td class="text-right tabular-nums text-muted"><?= e($m['nb_pieces']) ?></td>
                <td class="text-right font-semibold tabular-nums">
                    <?php if ($bas): ?><span class="badge badge-warning mr-1">Stock bas</span><?php endif; ?>
                    <?= e($m['boites_possibles']) ?>
                </td>
                <td>
                    <?php if ($m['piece_limitante'] === null): ?>
                        <span class="text-muted">—</span>
                    <?php else: ?>
                        <a href="<?= e(url('element.show', ['id' => $m['id_piece_limitante']])) ?>"><?= e($m['piece_limitante']) ?></a>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<p class="anim-entree mt-3 text-xs text-muted" style="--i:2">
    <strong class="text-fg">Boîtes possibles</strong> : avec les pièces encore libres (non réservées).
    <strong class="text-fg">Pièce limitante</strong> : celle qui s'épuisera en premier ; c'est elle qu'il faut recommander.
</p>
