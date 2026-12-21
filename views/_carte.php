<?php /* Carte recette : attend $r (ligne de recipes_list) */ ?>
<article class="card">
  <a class="photo" href="/recette/<?= (int)$r['id'] ?>" <?= $r['photo'] ? 'style="background-image:url(' . e(photo_url($r['photo'])) . ')"' : '' ?> aria-label="<?= e($r['title']) ?>">
    <?php if (!$r['photo']): ?><span class="nophoto"><?= e(mb_substr($r['title'], 0, 1)) ?></span><?php endif; ?>
  </a>
  <form class="pick" method="post" action="/recette/<?= (int)$r['id'] ?>/selection">
    <?= csrf_field() ?><input type="hidden" name="retour" value="<?= e($_SERVER['REQUEST_URI']) ?>">
    <button class="sq <?= $r['selected'] ? '' : 'light' ?>" aria-label="<?= $r['selected'] ? 'Retirer de ma sélection' : 'Ajouter à ma sélection' ?>">
      <svg viewBox="0 0 24 24"><path d="<?= $r['selected'] ? 'M5 12.5l4.5 4.5L19 7.5' : 'M12 5v14M5 12h14' ?>"/></svg>
    </button>
  </form>
  <div class="cap">
    <a class="t" href="/recette/<?= (int)$r['id'] ?>"><?= e($r['title']) ?></a>
    <div class="tags">
      <?php if ($r['status'] === 'draft'): ?><span class="tag solid">Brouillon</span><?php endif; ?>
      <span class="tag"><?= minutes((int)$r['prep_min'] + (int)$r['cook_min']) ?></span>
      <span class="tag"><?= (int)$r['servings'] ?> pers.</span>
      <?php if (!empty($r['cats'][0])): ?><span class="tag"><?= e($r['cats'][0]) ?></span><?php endif; ?>
    </div>
  </div>
  <a class="by" href="/cuisinier/<?= (int)$r['user_id'] ?>"><?= avatar(['name' => $r['author'], 'avatar' => $r['author_avatar']], 24) ?> <span><?= e($r['author']) ?></span> <em>· <?= e(ago($r['created_at'])) ?></em></a>
</article>
