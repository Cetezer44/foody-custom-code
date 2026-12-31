<?php
$__u = user();
$__n = count(sel_get($__u ? (int)$__u['id'] : 0));
$__a = $active ?? null;
$__msg = flash();
?><!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#F4EBD3">
<link rel="manifest" href="/manifest.webmanifest">
<link rel="icon" type="image/png" sizes="32x32" href="/assets/icons/favicon-32.png">
<link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="Foody">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<title><?= e($title) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Archivo:wght@400;500;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/assets/app.css?v=13">
</head>
<?php
$__ico = [
  'recettes' => 'M12 6.5C10.5 5 8.3 4.5 4 4.5v13c4.3 0 6.5.5 8 2 1.5-1.5 3.7-2 8-2v-13c-4.3 0-6.5.5-8 2zM12 6.5v13',
  'repas' => 'M6 3v6a3 3 0 0 0 6 0V3M9 3v18M17 21V3c-2 1.5-3 4-3 7v3h3',
  'categories' => 'M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z',
  'selection' => 'M6 4h12v17l-6-4-6 4V4z',
  'courses' => 'M4 9h16l-1.5 10h-13L4 9zM8 9l3-5M16 9l-3-5',
  'moi' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 21c0-4 3.6-6 8-6s8 2 8 6',
];
$__item = function (string $href, string $key, string $label, int $badge = 0) use ($__ico, $__a) {
    return '<a href="' . $href . '" class="' . ($__a === $key ? 'on' : '') . '" aria-label="' . e($label . ($badge ? ' (' . $badge . ')' : '')) . '" title="' . e($label) . '"'
        . ($__a === $key ? ' aria-current="page"' : '') . '><svg viewBox="0 0 24 24" aria-hidden="true"><path d="' . $__ico[$key] . '"/></svg>'
        . ($badge ? '<sup>' . $badge . '</sup>' : '') . '</a>';
};
?>
<body>
<header class="nav">
  <a class="logo" href="/">Foody.</a>
  <nav class="nav-r">
    <div class="nav-c">
    <div class="links">
      <?= $__item('/', 'recettes', 'Recettes') ?>
      <?php if ($__u): ?><?= $__item('/repas', 'repas', 'Repas') ?><?php endif; ?>
      <?= $__item('/categories', 'categories', 'Catégories') ?>
      <?= $__item('/selection', 'selection', 'Sélection', (int)$__n) ?>
      <?= $__item('/courses', 'courses', 'Courses') ?>
    </div>
    <a class="sq soft" href="/#recherche" aria-label="Rechercher"><svg viewBox="0 0 24 24"><path d="M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14zM20 20l-3.6-3.6"/></svg></a>
    </div>
    <?php if ($__u): ?>
    <a class="btn desk" href="/nouvelle">Nouvelle recette <svg viewBox="0 0 24 24"><path d="M7 17L17 7M8 7h9v9"/></svg></a>
    <a href="/moi" aria-label="Mon espace"><?= avatar($__u) ?></a>
    <?php else: ?>
    <a class="btn" href="/connexion">Se connecter</a>
    <?php endif; ?>
  </nav>
</header>
<?php if ($__msg): ?><p class="flash"><?= e($__msg) ?></p><?php endif; ?>
<main><?= $content ?></main>
<footer class="foot">
  <strong>Foody.</strong>
  <span>Carnet de recettes partagé · <?= (int)val("SELECT COUNT(*) FROM recipes WHERE status = 'published'") ?> recettes · <?= (int)val('SELECT COUNT(*) FROM users') ?> cuisiniers</span>
  <button class="link" type="button" data-install hidden>Installer l'application</button>
</footer>
<nav class="tabbar">
  <?= $__item('/', 'recettes', 'Recettes') ?>
  <?php if ($__u): ?><?= $__item('/repas', 'repas', 'Repas') ?><?php else: ?><?= $__item('/categories', 'categories', 'Catégories') ?><?php endif; ?>
  <?= $__item('/selection', 'selection', 'Sélection', (int)$__n) ?>
  <?= $__item('/courses', 'courses', 'Courses') ?>
  <?php if ($__u): ?>
  <?= $__item('/moi', 'moi', 'Moi') ?>
  <a href="/nouvelle" class="plus" aria-label="Nouvelle recette" title="Nouvelle recette"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg></a>
  <?php else: ?>
  <a href="/connexion" aria-label="Connexion" title="Connexion"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?= $__ico['moi'] ?>"/></svg></a>
  <?php endif; ?>
</nav>
<script src="/assets/app.js?v=13" defer></script>
</body>
</html>
