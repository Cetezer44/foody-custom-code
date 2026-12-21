<?php $portions = array_sum(array_column($list, 'want')); ?>
<section class="head">
  <div class="tags"><span class="tag"><?= count($list) ?></span><span class="tag">Plat<?= count($list) > 1 ? 's' : '' ?></span></div>
  <h1>Sélection</h1>
</section>

<?php if (!$list): ?>
<section class="wrap empty">
  <p class="big">Aucun plat sélectionné.</p>
  <p class="muted">Ajoute des recettes avec le « + » sur leur photo : la liste de courses se calcule toute seule.</p>
  <a class="btn" href="/">Voir les recettes</a>
</section>
<?php else: ?>
<section class="wrap grid three">
  <?php foreach ($list as $r): ?>
  <article class="card">
    <a class="photo" href="/recette/<?= (int)$r['id'] ?>" <?= $r['photo'] ? 'style="background-image:url(' . e(photo_url($r['photo'])) . ')"' : '' ?>><?php if (!$r['photo']): ?><span class="nophoto"><?= e(mb_substr($r['title'], 0, 1)) ?></span><?php endif; ?></a>
    <form class="pick" method="post" action="/selection"><?= csrf_field() ?><input type="hidden" name="recette" value="<?= (int)$r['id'] ?>">
      <button class="sq light" name="action" value="retirer" aria-label="Retirer de la sélection"><svg viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></svg></button></form>
    <div class="cap"><a class="t" href="/recette/<?= (int)$r['id'] ?>?pers=<?= (int)$r['want'] ?>"><?= e($r['title']) ?></a></div>
    <div class="between">
      <div class="tags"><span class="tag"><?= (int)$r['n_ing'] ?> ingrédients</span><span class="tag"><?= minutes((int)$r['prep_min'] + (int)$r['cook_min']) ?></span></div>
      <form class="stepper" method="post" action="/selection"><?= csrf_field() ?><input type="hidden" name="recette" value="<?= (int)$r['id'] ?>">
        <button class="sq soft" name="pers" value="<?= max(1, (int)$r['want'] - 1) ?>" aria-label="Moins"><svg viewBox="0 0 24 24"><path d="M5 12h14"/></svg></button>
        <span><?= (int)$r['want'] ?> pers.</span>
        <button class="sq" name="pers" value="<?= (int)$r['want'] + 1 ?>" aria-label="Plus"><svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg></button>
      </form>
    </div>
  </article>
  <?php endforeach; ?>
</section>

<section class="wrap recap">
  <div class="tags"><span class="tag">Récap</span></div>
  <div class="line-big"><span>plat<?= count($list) > 1 ? 's' : '' ?></span><b><?= count($list) ?></b></div>
  <div class="line-big"><span>portions</span><b><?= $portions ?></b></div>
  <div class="line-big"><span>ingrédients</span><b><?= $shop['total'] ?></b></div>
</section>

<section class="wrap between cta">
  <form class="all" method="post" action="/selection"><?= csrf_field() ?><input type="hidden" name="action" value="tous">
    <span>Même nombre de personnes pour tous les plats</span>
    <input class="line mini" type="number" min="1" max="40" name="pers" value="<?= (int)$u['default_servings'] ?>">
    <button class="btn ghost">Appliquer</button>
  </form>
  <a class="btn big" href="/courses">Voir la liste de courses <svg viewBox="0 0 24 24"><path d="M7 17L17 7M8 7h9v9"/></svg></a>
</section>
<?php endif; ?>
