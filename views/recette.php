<?php
$factor = $want / max(1, (int)$r['servings']);
$words = explode(' ', $r['title']); $half = (int)ceil(count($words) / 2);
$t1 = implode(' ', array_slice($words, 0, $half)); $t2 = implode(' ', array_slice($words, $half));
?>
<section class="hero-wrap">
  <div class="hero" <?= $r['photo'] ? 'style="background-image:linear-gradient(180deg,rgba(13,18,0,.6),rgba(13,18,0,.15) 40%,rgba(13,18,0,.25) 60%,rgba(13,18,0,.8)),url(' . e(photo_url($r['photo'])) . ')"' : '' ?>>
    <h1 class="h-top"><?= e($t1) ?></h1>
    <div class="h-bot">
      <div class="h-info">
        <div class="tags">
          <?php foreach ($r['categories'] as $c): ?><span class="tag glass"><?= e($c['name']) ?></span><?php endforeach; ?>
          <?php if ($r['status'] === 'draft'): ?><span class="tag glass">Brouillon</span><?php endif; ?>
        </div>
        <?php if ($r['intro']): ?><p class="lead"><?= e($r['intro']) ?></p><?php endif; ?>
        <div class="actions">
          <?php if ($r['steps']): ?><a class="btn light" href="/recette/<?= (int)$r['id'] ?>/lire?pers=<?= $want ?>"><svg viewBox="0 0 24 24"><path d="M8 5l11 7-11 7V5z"/></svg> Lire la recette</a><?php endif; ?>
          <?php if (user()): ?><a class="btn light" href="/repas/nouveau?avec=<?= (int)$r['id'] ?>">Créer un repas</a><?php endif; ?>
          <form method="post" action="/recette/<?= (int)$r['id'] ?>/selection"><?= csrf_field() ?><input type="hidden" name="pers" value="<?= $want ?>">
            <button class="btn light"><?= $sel ? 'Dans ma sélection ✓' : 'Ajouter à ma sélection' ?></button></form>
        </div>
      </div>
      <?php if ($t2 !== ''): ?><p class="h-end"><?= e($t2) ?></p><?php endif; ?>
    </div>
  </div>
</section>

<section class="stats">
  <div><span class="tag">1</span><p><b><?= minutes((int)$r['prep_min']) ?></b><span>Préparation</span></p></div>
  <div><span class="tag">2</span><p><b><?= minutes((int)$r['cook_min']) ?></b><span>Cuisson</span></p></div>
  <div><span class="tag">3</span><p><b><?= e($r['level']) ?></b><span>Niveau</span></p></div>
  <div><span class="tag">4</span><p><b><?= (int)$r['cooked'] ?> fois</b><span>Déjà cuisinée</span></p></div>
</section>

<section class="wrap by-line">
  <a class="by" href="/cuisinier/<?= (int)$r['user_id'] ?>"><?= avatar(['name' => $r['author'], 'avatar' => $r['author_avatar']], 38) ?> <span>Par <?= e($r['author']) ?></span> <em>· publiée <?= e(ago($r['created_at'])) ?></em></a>
  <div class="actions">
    <?php if ($r['status'] === 'published'): ?>
    <button class="btn ghost" type="button" data-copy-link="/recette/<?= (int)$r['id'] ?>" aria-live="polite"><svg viewBox="0 0 24 24"><path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/></svg> <span>Copier le lien</span></button>
    <?php endif; ?>
    <?php if ($mine): ?>
    <a class="btn ghost" href="/recette/<?= (int)$r['id'] ?>/modifier">Modifier</a>
    <form method="post" action="/recette/<?= (int)$r['id'] ?>/supprimer" data-confirm="Supprimer définitivement cette recette ?"><?= csrf_field() ?><button class="btn ghost">Supprimer</button></form>
    <?php endif; ?>
  </div>
</section>

<section class="wrap cols">
  <div class="col-ing">
    <div class="between">
      <div class="tags"><span class="tag"><?= count($r['ingredients']) ?></span><span class="tag">Ingrédients</span></div>
      <div class="stepper">
        <a class="sq soft" href="?pers=<?= max(1, $want - 1) ?>" aria-label="Une personne de moins"><svg viewBox="0 0 24 24"><path d="M5 12h14"/></svg></a>
        <span><?= $want ?> pers.</span>
        <a class="sq" href="?pers=<?= $want + 1 ?>" aria-label="Une personne de plus"><svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg></a>
      </div>
    </div>
    <h2>Ingrédients</h2>
    <ul class="rows">
      <?php foreach ($r['ingredients'] as $i): ?>
      <li><span><?= e($i['name']) ?></span><span class="muted"><?= e(trim(qty($i['qty'] === null ? null : $i['qty'] * $factor, $i['unit']) . ' ' . $i['unit'])) ?></span></li>
      <?php endforeach; ?>
    </ul>
    <p class="small muted">Quantités recalculées pour <?= $want ?> personne<?= $want > 1 ? 's' : '' ?>.</p>
  </div>
  <div class="col-steps">
    <div class="tags"><span class="tag"><?= count($r['steps']) ?></span><span class="tag">Étapes</span></div>
    <h2>Préparation</h2>
    <?php foreach ($r['steps'] as $n => $s): ?>
    <div class="step">
      <span class="tag"><?= $n + 1 ?></span>
      <?php if ($s['title']): ?><h3><?= e($s['title']) ?></h3><?php endif; ?>
      <p><?= nl2br(e($s['body'])) ?></p>
      <?php if ($s['timer_min']): ?><span class="tag">Minuteur · <?= (int)$s['timer_min'] ?> min</span><?php endif; ?>
    </div>
    <?php endforeach; ?>
    <?php if ($r['tip']): ?><div class="tip"><span class="tag glass">Mon astuce</span><p><?= nl2br(e($r['tip'])) ?></p></div><?php endif; ?>
  </div>
</section>
<?php if ($r['steps']): ?><a class="fixed-cta btn" href="/recette/<?= (int)$r['id'] ?>/lire?pers=<?= $want ?>"><svg viewBox="0 0 24 24"><path d="M8 5l11 7-11 7V5z"/></svg> Lire la recette</a><?php endif; ?>
