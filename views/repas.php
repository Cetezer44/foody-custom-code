<?php $n = count($meal['recipes']); $portions = array_sum(array_column($meal['recipes'], 'want')); $minutes = array_sum(array_map(fn($r) => (int)$r['prep_min'] + (int)$r['cook_min'], $meal['recipes'])); ?>
<section class="head">
  <div class="tags">
    <a class="tag" href="/repas">Repas</a>
    <?php if ($meal['meal_date']): ?><span class="tag"><?= e(ucfirst(date_fr($meal['meal_date']))) ?></span><?php endif; ?>
    <span class="tag"><?= (int)$meal['servings'] ?> pers.</span>
  </div>
  <h1><?= e($meal['name']) ?></h1>
</section>

<section class="wrap between intro">
  <p class="lead dark"><?= $meal['note'] ? e($meal['note']) : ($n ? $n . ' plat' . ($n > 1 ? 's' : '') . ' · environ ' . minutes($minutes) . ' de cuisine au total' : 'Aucun plat pour l\'instant.') ?></p>
  <div class="actions">
    <?php if ($n): ?>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="selection"><input type="hidden" name="ensuite" value="courses">
      <button class="btn big">Faire les courses <svg viewBox="0 0 24 24"><path d="M7 17L17 7M8 7h9v9"/></svg></button></form>
    <?php endif; ?>
    <a class="btn ghost big" href="/repas/<?= (int)$meal['id'] ?>/modifier">Modifier</a>
  </div>
</section>

<?php if ($n): ?>
<section class="wrap grid three">
  <?php foreach ($meal['recipes'] as $r): ?>
  <article class="card">
    <a class="photo" href="/recette/<?= (int)$r['id'] ?>?pers=<?= (int)$r['want'] ?>" <?= $r['photo'] ? 'style="background-image:url(' . e(photo_url($r['photo'])) . ')"' : '' ?>><?php if (!$r['photo']): ?><span class="nophoto"><?= e(mb_substr($r['title'], 0, 1)) ?></span><?php endif; ?></a>
    <form class="pick" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="retirer"><input type="hidden" name="recette" value="<?= (int)$r['id'] ?>">
      <button class="sq light" aria-label="Retirer du repas"><svg viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></svg></button></form>
    <div class="cap"><a class="t" href="/recette/<?= (int)$r['id'] ?>?pers=<?= (int)$r['want'] ?>"><?= e($r['title']) ?></a></div>
    <div class="between">
      <div class="tags"><?php if (!empty($r['cats'][0])): ?><span class="tag"><?= e($r['cats'][0]) ?></span><?php endif; ?><span class="tag"><?= minutes((int)$r['prep_min'] + (int)$r['cook_min']) ?></span></div>
      <form class="stepper" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="pers"><input type="hidden" name="recette" value="<?= (int)$r['id'] ?>">
        <button class="sq soft" name="pers" value="<?= max(1, (int)$r['want'] - 1) ?>" aria-label="Moins"><svg viewBox="0 0 24 24"><path d="M5 12h14"/></svg></button>
        <span><?= (int)$r['want'] ?> pers.</span>
        <button class="sq" name="pers" value="<?= (int)$r['want'] + 1 ?>" aria-label="Plus"><svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg></button>
      </form>
    </div>
    <?php if ($r['status'] === 'published'): ?><a class="by" href="/recette/<?= (int)$r['id'] ?>/lire?pers=<?= (int)$r['want'] ?>"><svg viewBox="0 0 24 24"><path d="M8 5l11 7-11 7V5z"/></svg> <span>Lire la recette</span> <em>· de <?= e($r['author']) ?></em></a><?php endif; ?>
  </article>
  <?php endforeach; ?>
</section>

<section class="wrap recap">
  <div class="tags"><span class="tag">Récap</span></div>
  <div class="line-big"><span>plat<?= $n > 1 ? 's' : '' ?></span><b><?= $n ?></b></div>
  <div class="line-big"><span>portions</span><b><?= $portions ?></b></div>
</section>
<?php else: ?>
<section class="wrap empty"><p class="big">Ce repas est vide.</p><a class="btn" href="/repas/<?= (int)$meal['id'] ?>/modifier">Choisir des recettes</a></section>
<?php endif; ?>

<section class="wrap between cta">
  <form class="all" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="tous">
    <span>Même nombre de personnes pour tous les plats</span>
    <input class="line mini" type="number" min="1" max="40" name="pers" value="<?= (int)$meal['servings'] ?>">
    <button class="btn ghost">Appliquer</button>
  </form>
  <div class="actions">
    <?php if ($n): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="selection"><button class="btn ghost">Ajouter à ma sélection</button></form><?php endif; ?>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="dupliquer"><button class="btn ghost">Dupliquer</button></form>
    <form method="post" data-confirm="Supprimer ce repas ? Les recettes, elles, restent dans le carnet."><?= csrf_field() ?><input type="hidden" name="action" value="supprimer"><button class="btn ghost">Supprimer</button></form>
  </div>
</section>
