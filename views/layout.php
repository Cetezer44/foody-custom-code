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
<link rel="stylesheet" href="/assets/app.css?v=12">
</head>
<body>
<header class="nav">
  <a class="logo" href="/">Foody.</a>
  <nav class="nav-r">
    <div class="nav-c">
    <div class="links">
      <a href="/" class="<?= $__a === 'recettes' ? 'on' : '' ?>">Recettes</a>
      <?php if ($__u): ?><a href="/repas" class="<?= $__a === 'repas' ? 'on' : '' ?>">Repas</a><?php endif; ?>
      <a href="/categories" class="<?= $__a === 'categories' ? 'on' : '' ?>">Catégories</a>
      <a href="/selection" class="<?= $__a === 'selection' ? 'on' : '' ?>">Sélection (<?= $__n ?>)</a>
      <a href="/courses" class="<?= $__a === 'courses' ? 'on' : '' ?>">Courses</a>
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
  <a href="/" class="<?= $__a === 'recettes' ? 'on' : '' ?>">Recettes</a>
  <?php if ($__u): ?><a href="/repas" class="<?= $__a === 'repas' ? 'on' : '' ?>">Repas</a><?php else: ?><a href="/categories" class="<?= $__a === 'categories' ? 'on' : '' ?>">Catégories</a><?php endif; ?>
  <a href="/selection" class="<?= $__a === 'selection' ? 'on' : '' ?>">Sélection<?php if ($__n): ?><sup><?= $__n ?></sup><?php endif; ?></a>
  <a href="/courses" class="<?= $__a === 'courses' ? 'on' : '' ?>">Courses</a>
  <?php if ($__u): ?>
  <a href="/moi" class="<?= $__a === 'moi' ? 'on' : '' ?>">Moi</a>
  <a href="/nouvelle" class="plus" aria-label="Nouvelle recette"><svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg></a>
  <?php else: ?>
  <a href="/connexion">Connexion</a>
  <?php endif; ?>
</nav>
<script src="/assets/app.js?v=12" defer></script>
</body>
</html>
