<?php $pct = $shop['total'] ? round($shop['done'] / $shop['total'] * 100) : 0; $n = 0; ?>
<section class="head">
  <div class="tags"><span class="tag" data-count><?= $shop['done'] ?> / <?= $shop['total'] ?></span><span class="tag">Dans le panier</span></div>
  <h1>Courses</h1>
</section>

<?php if (!$shop['total']): ?>
<section class="wrap empty">
  <p class="big">Rien à acheter pour l'instant.</p>
  <p class="muted">La liste se remplit à partir des plats de ta sélection.</p>
  <a class="btn" href="/">Choisir des plats</a>
</section>
<?php else: ?>
<section class="wrap"><div class="progress"><i style="width:<?= $pct ?>%" data-progress data-total="<?= $shop['total'] ?>"></i></div>
  <p class="small muted for">Pour : <?= e(implode(', ', array_map(fn($r) => $r['title'] . ' (' . $r['want'] . ' pers.)', $shop['recipes']))) ?: 'articles ajoutés à la main' ?></p></section>

<section class="wrap aisles">
  <?php foreach ($shop['aisles'] as $name => $items): $n++; ?>
  <div class="aisle">
    <div class="tags"><span class="tag"><?= $n ?></span><span class="tag"><?= count($items) ?> article<?= count($items) > 1 ? 's' : '' ?></span></div>
    <h2><?= e($name) ?></h2>
    <ul class="rows checks">
      <?php foreach ($items as $it): ?>
      <li>
        <form method="post" action="/courses" data-check><?= csrf_field() ?><input type="hidden" name="action" value="cocher"><input type="hidden" name="cle" value="<?= e($it['key']) ?>">
          <button class="check <?= $it['checked'] ? 'on' : '' ?>" aria-pressed="<?= $it['checked'] ? 'true' : 'false' ?>">
            <span class="box"><svg viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span>
            <span class="nm"><?= e($it['name']) ?></span>
            <span class="qt"><?= e(trim(qty($it['qty'], $it['unit']) . ' ' . $it['unit'])) ?></span>
          </button></form>
        <?php if (!empty($it['extra'])): ?><form method="post" action="/courses"><?= csrf_field() ?><input type="hidden" name="action" value="retirer"><input type="hidden" name="id" value="<?= (int)$it['extra'] ?>"><button class="link" aria-label="Retirer">×</button></form><?php endif; ?>
      </li>
      <?php endforeach; ?>
    </ul>
  </div>
  <?php endforeach; ?>
</section>
<?php endif; ?>

<section class="wrap between cta">
  <form class="all" method="post" action="/courses"><?= csrf_field() ?><input type="hidden" name="action" value="ajouter">
    <input class="line" name="nom" maxlength="120" placeholder="Ajouter un article…" required>
    <button class="btn ghost">Ajouter</button>
  </form>
  <div class="actions">
    <form method="post" action="/courses"><?= csrf_field() ?><input type="hidden" name="action" value="vider"><button class="btn ghost">Tout décocher</button></form>
    <button class="btn" type="button" data-share>Partager la liste</button>
    <button class="btn ghost desk" type="button" onclick="window.print()">Imprimer</button>
  </div>
</section>
