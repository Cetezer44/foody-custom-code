<?php
$edit = (bool)$r;
$mycats = $edit ? array_column($r['categories'], 'id') : [];
$ings = $edit && $r['ingredients'] ? $r['ingredients'] : [['qty' => null, 'unit' => '', 'name' => ''], ['qty' => null, 'unit' => '', 'name' => ''], ['qty' => null, 'unit' => '', 'name' => '']];
$steps = $edit && $r['steps'] ? $r['steps'] : [['title' => '', 'body' => '', 'timer_min' => 0], ['title' => '', 'body' => '', 'timer_min' => 0]];
$units = ['', 'g', 'kg', 'ml', 'cl', 'l', 'c. à c.', 'c. à s.', 'pincée', 'gousse', 'boîte', 'botte', 'tranche', 'sachet'];
?>
<section class="head">
  <div class="tags"><span class="tag"><?= $edit ? 'Modifier' : 'Nouvelle recette' ?></span></div>
  <h1><?= $edit ? 'Modifier' : 'Nouvelle recette' ?></h1>
</section>

<form class="wrap form-cols" method="post" enctype="multipart/form-data" action="<?= $edit ? '/recette/' . (int)$r['id'] . '/modifier' : '/nouvelle' ?>">
  <?= csrf_field() ?>
  <div class="form-main">
    <label class="field"><span class="tag">Nom de la recette</span><input class="line xl" name="title" required maxlength="160" value="<?= e($r['title'] ?? '') ?>" placeholder="Curry de pois chiches"></label>
    <label class="field"><span class="tag">En une phrase</span><input class="line" name="intro" maxlength="255" value="<?= e($r['intro'] ?? '') ?>" placeholder="Le classique du dimanche soir."></label>

    <div class="field"><span class="tag">Catégories</span>
      <div class="chips">
        <?php foreach ($cats as $c): ?>
        <label class="chip"><input type="checkbox" name="cats[]" value="<?= (int)$c['id'] ?>" <?= in_array($c['id'], $mycats) ? 'checked' : '' ?>><span><?= e($c['name']) ?></span></label>
        <?php endforeach; ?>
        <input class="line mini" name="newcat" maxlength="60" placeholder="+ Créer une catégorie">
      </div>
    </div>

    <div class="row4">
      <label class="field"><span class="tag">Préparation (min)</span><input class="line" type="number" min="0" name="prep_min" value="<?= (int)($r['prep_min'] ?? 15) ?>"></label>
      <label class="field"><span class="tag">Cuisson (min)</span><input class="line" type="number" min="0" name="cook_min" value="<?= (int)($r['cook_min'] ?? 20) ?>"></label>
      <label class="field"><span class="tag">Pour (pers.)</span><input class="line" type="number" min="1" max="40" name="servings" value="<?= (int)($r['servings'] ?? user()['default_servings']) ?>"></label>
      <div class="field"><span class="tag">Niveau</span>
        <div class="seg"><?php foreach (['Facile', 'Moyen', 'Difficile'] as $l): ?><label><input type="radio" name="level" value="<?= $l ?>" <?= ($r['level'] ?? 'Facile') === $l ? 'checked' : '' ?>><span><?= $l ?></span></label><?php endforeach; ?></div>
      </div>
    </div>

    <div class="field"><div class="tags"><span class="tag">Ingrédients</span><span class="tag">quantité · unité · nom</span></div>
      <div data-list>
        <?php foreach ($ings as $i): ?>
        <div class="ing" data-item>
          <input class="line" name="ing_qty[]" inputmode="decimal" placeholder="400" value="<?= e(qty_raw($i['qty'])) ?>">
          <input class="line" name="ing_unit[]" list="unites" placeholder="g" value="<?= e($i['unit']) ?>">
          <input class="line" name="ing_name[]" placeholder="Tomates concassées" value="<?= e($i['name']) ?>">
          <button class="sq soft" type="button" data-remove aria-label="Retirer"><svg viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
        </div>
        <?php endforeach; ?>
      </div>
      <button class="link" type="button" data-add>+ Ajouter un ingrédient</button>
      <datalist id="unites"><?php foreach ($units as $x): ?><option value="<?= e($x) ?>"><?php endforeach; ?></datalist>
    </div>

    <div class="field"><div class="tags"><span class="tag">Étapes</span><span class="tag">une action par étape</span></div>
      <div data-list>
        <?php foreach ($steps as $s): ?>
        <div class="stp" data-item>
          <input class="line" name="step_title[]" maxlength="120" placeholder="Titre court (facultatif)" value="<?= e($s['title']) ?>">
          <textarea class="line" name="step_body[]" rows="2" placeholder="Ce qu'il faut faire à cette étape."><?= e($s['body']) ?></textarea>
          <div class="stp-foot"><label class="small">Minuteur (min) <input class="line mini" type="number" min="0" name="step_timer[]" value="<?= (int)$s['timer_min'] ?: '' ?>" placeholder="0"></label>
            <button class="link" type="button" data-remove>Retirer l'étape</button></div>
        </div>
        <?php endforeach; ?>
      </div>
      <button class="link" type="button" data-add>+ Ajouter une étape</button>
    </div>

    <label class="field"><span class="tag">Mon astuce (facultatif)</span><textarea class="line" name="tip" rows="2" placeholder="Le petit truc qui change tout."><?= e($r['tip'] ?? '') ?></textarea></label>
  </div>

  <aside class="form-side">
    <label class="drop" <?= !empty($r['photo']) ? 'style="background-image:url(' . e(photo_url($r['photo'])) . ')"' : '' ?> data-drop>
      <span class="tag glass">Photo principale</span>
      <span class="btn light"><?= !empty($r['photo']) ? 'Changer la photo' : 'Choisir une photo' ?></span>
      <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" hidden>
    </label>
    <p class="small muted">JPG, PNG ou WebP, 12 Mo maximum.</p>
    <div class="save">
      <button class="btn big" name="status" value="published"><?= $edit ? 'Enregistrer' : 'Publier la recette' ?></button>
      <button class="btn ghost big" name="status" value="draft">Brouillon</button>
    </div>
    <a class="link" href="<?= $edit ? '/recette/' . (int)$r['id'] : '/' ?>">Annuler</a>
  </aside>
</form>
