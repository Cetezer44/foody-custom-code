<?php $edit = (bool)$m; $chosenSet = array_flip($chosen); ?>
<section class="head">
  <div class="tags"><a class="tag" href="/repas">Repas</a><span class="tag"><?= $edit ? 'Modifier' : 'Nouveau' ?></span></div>
  <h1><?= $edit ? 'Modifier' : 'Nouveau repas' ?></h1>
</section>

<form class="wrap meal-form" method="post" action="<?= $edit ? '/repas/' . (int)$m['id'] . '/modifier' : '/repas/nouveau' ?>" data-meal-form>
  <?= csrf_field() ?>
  <div class="meal-fields">
    <label class="field"><span class="tag">Nom du repas</span><input class="line xl" name="name" required maxlength="120" value="<?= e($m['name'] ?? '') ?>" placeholder="Dîner du samedi"></label>
    <div class="row4 three">
      <label class="field"><span class="tag">Date (facultatif)</span><input class="line" type="date" name="meal_date" value="<?= e($m['meal_date'] ?? '') ?>"></label>
      <label class="field"><span class="tag">Pour (pers.)</span><input class="line" type="number" min="1" max="40" name="servings" value="<?= (int)($m['servings'] ?? $u['default_servings']) ?>"></label>
      <label class="field"><span class="tag">Note (facultatif)</span><input class="line" name="note" maxlength="300" value="<?= e($m['note'] ?? '') ?>" placeholder="Anniversaire de Léa"></label>
    </div>
  </div>

  <div class="field">
    <div class="between full">
      <div class="tags"><span class="tag">Recettes</span><span class="tag solid" data-count><?= count($chosen) ?> choisie<?= count($chosen) > 1 ? 's' : '' ?></span></div>
      <div class="actions"><input class="line mini" type="search" placeholder="Filtrer les recettes…" data-filter></div>
    </div>
    <div class="scroller" data-cats>
      <button type="button" class="tag solid" data-cat="">Tout</button>
      <?php foreach ($cats as $c): ?><button type="button" class="tag" data-cat="<?= e(mb_strtolower($c['name'])) ?>"><?= e($c['name']) ?></button><?php endforeach; ?>
    </div>
    <?php if (!$recipes): ?>
      <p class="muted">Aucune recette publiée pour l'instant. <a class="link" href="/nouvelle">Ajouter une recette</a></p>
    <?php endif; ?>
    <div class="picker">
      <?php foreach ($recipes as $r): $on = isset($chosenSet[(int)$r['id']]); ?>
      <label class="pickr" data-search="<?= e(mb_strtolower($r['title'] . ' ' . $r['author'] . ' ' . implode(' ', $r['cats']))) ?>" data-cats="<?= e(mb_strtolower('|' . implode('|', $r['cats']) . '|')) ?>">
        <input type="checkbox" name="recettes[]" value="<?= (int)$r['id'] ?>" <?= $on ? 'checked' : '' ?>>
        <span class="pickr-photo" <?= $r['photo'] ? 'style="background-image:url(' . e(photo_url($r['photo'])) . ')"' : '' ?>><?= $r['photo'] ? '' : '<i>' . e(mb_substr($r['title'], 0, 1)) . '</i>' ?><span class="sq light pickr-box"><svg viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span></span>
        <span class="pickr-t"><?= e($r['title']) ?></span>
        <span class="pickr-m"><?= e($r['author']) ?><?= !empty($r['cats'][0]) ? ' · ' . e($r['cats'][0]) : '' ?></span>
      </label>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="meal-save">
    <a class="link" href="<?= $edit ? '/repas/' . (int)$m['id'] : '/repas' ?>">Annuler</a>
    <button class="btn big">Enregistrer le repas <svg viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></button>
  </div>
</form>
