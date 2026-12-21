<?php
$link = function (array $over) use ($f) {
    $p = array_filter(['q' => $f['q'], 'cat' => $f['cat'] ?: null, 'de' => $f['user'] ?: null], fn($v) => $v !== null && $v !== '');
    foreach ($over as $k => $v) { if ($v) $p[$k] = $v; else unset($p[$k]); }
    return '/' . ($p ? '?' . http_build_query($p) : '');
};
$filtered = $f['q'] !== '' || $f['cat'] || $f['user'];
?>
<section class="head">
  <div class="tags"><span class="tag"><?= $filtered ? count($recipes) : $total ?></span><span class="tag"><?= $filtered ? 'Résultats' : 'Recettes' ?></span></div>
  <h1>Recettes</h1>
</section>

<section class="wrap tools" id="recherche">
  <form class="search" method="get" action="/">
    <svg viewBox="0 0 24 24"><path d="M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14zM20 20l-3.6-3.6"/></svg>
    <input type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Rechercher une recette, un ingrédient…" autocomplete="off" data-hotkey="/">
    <?php if ($f['cat']): ?><input type="hidden" name="cat" value="<?= (int)$f['cat'] ?>"><?php endif; ?>
    <?php if ($f['user']): ?><input type="hidden" name="de" value="<?= (int)$f['user'] ?>"><?php endif; ?>
    <?php if ($f['q'] !== ''): ?><a class="sq soft" href="<?= e($link(['q' => null])) ?>" aria-label="Effacer"><svg viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></svg></a><?php else: ?><span class="tag desk">/</span><?php endif; ?>
  </form>
  <div class="scroller">
    <span class="lbl">Carnets</span>
    <a class="tag <?= !$f['user'] ? 'solid' : '' ?>" href="<?= e($link(['de' => null])) ?>">Tout le monde</a>
    <?php foreach ($people as $p): ?>
      <a class="tag <?= $f['user'] === (int)$p['id'] ? 'solid' : '' ?>" href="<?= e($link(['de' => $p['id']])) ?>"><?= (int)$p['id'] === (int)user()['id'] ? 'Mes recettes' : e($p['name']) ?></a>
    <?php endforeach; ?>
  </div>
  <div class="tools-row">
  <div class="scroller">
    <a class="tag <?= !$f['cat'] ? 'solid' : '' ?>" href="<?= e($link(['cat' => null])) ?>">Tout</a>
    <?php foreach ($cats as $c): ?>
      <a class="tag <?= $f['cat'] === (int)$c['id'] ? 'solid' : '' ?>" href="<?= e($link(['cat' => $c['id']])) ?>"><?= e($c['name']) ?></a>
    <?php endforeach; ?>
  </div>
  <?= grid_switch() ?>
  </div>
</section>

<?php if ($recipes): ?>
<section class="wrap grid<?= grid_three() ? ' three' : '' ?>" data-grid>
  <?php foreach ($recipes as $r) require __DIR__ . '/_carte.php'; ?>
</section>
<?php else: ?>
<section class="wrap empty">
  <p class="big"><?= $filtered ? 'Aucune recette ne correspond.' : 'Le carnet est encore vide.' ?></p>
  <p class="muted"><?= $filtered ? 'La recherche regarde les titres, les ingrédients et les catégories.' : 'Ajoute ta première recette pour commencer.' ?></p>
  <?php if ($filtered): ?><a class="btn ghost" href="/">Tout afficher</a><?php endif; ?>
</section>
<?php endif; ?>

<section class="wrap duo">
  <a class="block" href="/nouvelle"><span class="big">Ajouter<br>une recette</span><span class="btn">Commencer <svg viewBox="0 0 24 24"><path d="M7 17L17 7M8 7h9v9"/></svg></span></a>
  <a class="block" href="/moi#amis"><span class="big">Inviter<br>des amis</span><span class="btn ghost">Créer un lien <svg viewBox="0 0 24 24"><path d="M7 17L17 7M8 7h9v9"/></svg></span></a>
</section>
