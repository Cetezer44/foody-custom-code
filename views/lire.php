<?php
$factor = $want / max(1, (int)$r['servings']);
$n = count($r['steps']);
$total = $n + 2;
$byStep = step_ingredients($r['steps'], $r['ingredients']);
?>
<div class="cook-app" data-cook data-awake="<?= (int)$u['keep_awake'] ?>" data-sound="<?= (int)$u['timer_sound'] ?>">
  <header class="cook-top">
    <a class="sq glass" href="/recette/<?= (int)$r['id'] ?>" aria-label="Quitter"><svg viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></svg></a>
    <span class="cook-title"><?= e($r['title']) ?></span>
    <span class="tag glass" data-awake-tag hidden>Écran allumé</span>
  </header>
  <div class="cook-bar"><?php for ($i = 0; $i < $total; $i++): ?><i></i><?php endfor; ?></div>

  <section class="cook-slide" data-slide>
    <div class="tags"><span class="tag glass">Avant de commencer</span><span class="tag glass"><?= $want ?> personne<?= $want > 1 ? 's' : '' ?></span></div>
    <h1>Sors tes ingrédients.</h1>
    <ul class="cook-list">
      <?php foreach ($r['ingredients'] as $i): ?>
      <li><label><input type="checkbox"><span class="box"></span><span class="nm"><?= e($i['name']) ?></span><span class="qt"><?= e(trim(qty($i['qty'] === null ? null : $i['qty'] * $factor, $i['unit']) . ' ' . $i['unit'])) ?></span></label></li>
      <?php endforeach; ?>
    </ul>
  </section>

  <?php foreach ($r['steps'] as $k => $s): ?>
  <section class="cook-slide" data-slide hidden>
    <div class="tags"><span class="tag glass">Étape <?= $k + 1 ?> sur <?= $n ?></span><?php if ($s['title']): ?><span class="tag glass"><?= e($s['title']) ?></span><?php endif; ?></div>
    <p class="cook-text"><?= nl2br(e($s['body'])) ?></p>
    <?php if ($byStep[$k]): ?>
    <div class="cook-ing">
      <span class="small">Pour cette étape</span>
      <ul>
        <?php foreach ($byStep[$k] as $i): ?>
        <li><span class="nm"><?= e($i['name']) ?></span><span class="qt"><?= e(trim(qty($i['qty'] === null ? null : $i['qty'] * $factor, $i['unit']) . ' ' . $i['unit'])) ?></span></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <?php endif; ?>
    <?php if ($s['timer_min']): ?>
    <div class="timer" data-timer="<?= (int)$s['timer_min'] * 60 ?>">
      <div><span class="small">Minuteur</span><b data-clock><?= sprintf('%02d:00', (int)$s['timer_min']) ?></b></div>
      <button class="btn light" type="button" data-timer-btn>Lancer</button>
    </div>
    <?php endif; ?>
  </section>
  <?php endforeach; ?>

  <section class="cook-slide cook-end" data-slide hidden>
    <?php if ($r['photo']): ?><div class="cook-photo" style="background-image:url(<?= e(photo_url($r['photo'])) ?>)"></div><?php endif; ?>
    <div class="tags"><span class="tag glass"><?= $n ?> étape<?= $n > 1 ? 's' : '' ?></span><span class="tag glass">Terminé</span></div>
    <h1>Bon appétit.</h1>
    <p class="cook-sub"><?= e($r['title']) ?>, pour <?= $want ?> personne<?= $want > 1 ? 's' : '' ?>. La recette de <?= e($r['author']) ?>.</p>
    <?php if (user()): ?><form method="post" action="/recette/<?= (int)$r['id'] ?>/cuisinee"><?= csrf_field() ?><button class="btn light big">Je l'ai cuisinée</button></form><?php endif; ?>
    <a class="btn glass big" href="/recette/<?= (int)$r['id'] ?>">Retour à la recette</a>
  </section>

  <footer class="cook-nav">
    <button class="btn glass big" type="button" data-prev>← Précédent</button>
    <button class="btn light big" type="button" data-next>Commencer →</button>
  </footer>
</div>
