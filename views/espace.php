<section class="head">
  <div class="who"><?= avatar($p, 88) ?>
    <div class="tags"><span class="tag"><?= $n_pub ?> recette<?= $n_pub > 1 ? 's' : '' ?></span><span class="tag">Membre depuis <?= date('Y', strtotime($p['created_at'])) ?></span></div>
  </div>
  <h1><?= e($p['name']) ?></h1>
</section>

<section class="wrap between intro">
  <p class="lead dark"><?= $p['bio'] ? nl2br(e($p['bio'])) : ($own ? 'Ajoute une présentation dans tes paramètres.' : '') ?></p>
  <?php if ($own): ?>
  <div class="actions">
    <a class="btn" href="/nouvelle">Nouvelle recette <svg viewBox="0 0 24 24"><path d="M7 17L17 7M8 7h9v9"/></svg></a>
    <a class="btn ghost" href="/parametres">Paramètres</a>
  </div>
  <?php endif; ?>
</section>

<section class="stats">
  <div><span class="tag">1</span><p><b><?= $n_pub ?></b><span>Recettes publiées</span></p></div>
  <?php if ($own): ?><div><span class="tag">2</span><p><b><?= $n_draft ?></b><span>Brouillons</span></p></div><?php endif; ?>
  <div><span class="tag"><?= $own ? 3 : 2 ?></span><p><b><?= $n_cooked ?></b><span>Fois cuisinées par les amis</span></p></div>
  <div><span class="tag"><?= $own ? 4 : 3 ?></span><p><b><?= count($friends) + 1 ?></b><span>Cuisiniers dans le carnet</span></p></div>
</section>

<section class="wrap tools">
  <div class="scroller">
    <a class="tag <?= $tab === 'published' ? 'solid' : '' ?>" href="<?= $own ? '/moi' : '/cuisinier/' . (int)$p['id'] ?>"><?= $own ? 'Mes recettes' : 'Ses recettes' ?> · <?= $n_pub ?></a>
    <?php if ($own): ?><a class="tag <?= $tab === 'draft' ? 'solid' : '' ?>" href="/moi?onglet=brouillons">Brouillons · <?= $n_draft ?></a><?php endif; ?>
  </div>
</section>

<?php if ($recipes): ?>
<section class="wrap grid<?= grid_three() ? ' three' : '' ?>" data-grid><?php foreach ($recipes as $r) require __DIR__ . '/_carte.php'; ?></section>
<?php else: ?>
<section class="wrap empty"><p class="big"><?= $tab === 'draft' ? 'Aucun brouillon.' : 'Pas encore de recette publiée.' ?></p></section>
<?php endif; ?>

<?php if ($own): ?>
<section class="wrap friends" id="amis">
  <div class="tags"><span class="tag"><?= count($friends) ?></span><span class="tag">Amis</span></div>
  <h2>Mes amis</h2>
  <ul class="rows">
    <?php foreach ($friends as $fr): ?>
    <li><a class="friend" href="/cuisinier/<?= (int)$fr['id'] ?>"><?= avatar($fr, 48) ?><span><b><?= e($fr['name']) ?></b><em><?= (int)$fr['n'] ?> recette<?= $fr['n'] > 1 ? 's' : '' ?></em></span></a><a class="btn ghost" href="/cuisinier/<?= (int)$fr['id'] ?>">Voir son espace</a></li>
    <?php endforeach; ?>
    <?php if (!$friends): ?><li><span class="muted">Personne d'autre pour l'instant. Crée un lien d'invitation et envoie-le à un ami.</span></li><?php endif; ?>
  </ul>
  <?php if ($invite): ?>
  <div class="invite"><span class="tag glass">Lien d'invitation · usage unique</span><input class="line" readonly value="<?= e($invite) ?>" data-copy><button class="btn light" type="button" data-copy-btn>Copier le lien</button></div>
  <?php endif; ?>
  <form method="post" action="/invitation"><?= csrf_field() ?><button class="link">+ Créer un lien d'invitation</button></form>
</section>
<?php endif; ?>
