<?php $today = date('Y-m-d'); $next = array_values(array_filter($meals, fn($m) => $m['meal_date'] && $m['meal_date'] >= $today)); ?>
<section class="head">
  <div class="tags"><span class="tag"><?= count($meals) ?></span><span class="tag">Repas</span></div>
  <h1>Repas</h1>
</section>

<section class="wrap between intro">
  <p class="lead dark">Compose un repas à partir de tes recettes et de celles de tes amis, puis envoie-le en un clic vers ta liste de courses.</p>
  <a class="btn big" href="/repas/nouveau">Nouveau repas <svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg></a>
</section>

<?php if (!$meals): ?>
<section class="wrap empty">
  <p class="big">Aucun repas pour l'instant.</p>
  <p class="muted">Un dîner entre amis, le déjeuner de dimanche, un menu de fête : donne-lui un nom et choisis les recettes.</p>
  <a class="btn" href="/repas/nouveau">Créer mon premier repas</a>
</section>
<?php else: ?>
<section class="wrap meals">
  <?php foreach ($meals as $m): $n = count($m['recipes']); $past = $m['meal_date'] && $m['meal_date'] < $today; ?>
  <a class="meal <?= $past ? 'past' : '' ?>" href="/repas/<?= (int)$m['id'] ?>">
    <div class="meal-photos">
      <?php foreach (array_slice($m['recipes'], 0, 4) as $r): ?>
        <span <?= $r['photo'] ? 'style="background-image:url(' . e(photo_url($r['photo'])) . ')"' : '' ?>><?= $r['photo'] ? '' : e(mb_substr($r['title'], 0, 1)) ?></span>
      <?php endforeach; ?>
      <?php if (!$n): ?><span class="nophoto-sm">Aucun plat</span><?php endif; ?>
    </div>
    <div class="meal-cap">
      <div class="tags">
        <?php if ($m['meal_date']): ?><span class="tag <?= $next && $next[count($next) - 1]['id'] === $m['id'] ? 'solid' : '' ?>"><?= e(ucfirst(date_fr($m['meal_date']))) ?></span><?php endif; ?>
        <span class="tag"><?= (int)$m['servings'] ?> pers.</span>
        <span class="tag"><?= $n ?> plat<?= $n > 1 ? 's' : '' ?></span>
      </div>
      <b><?= e($m['name']) ?></b>
      <em><?= e(implode(' · ', array_column($m['recipes'], 'title'))) ?></em>
    </div>
  </a>
  <?php endforeach; ?>
</section>
<?php endif; ?>
