<section class="head">
  <div class="tags"><span class="tag"><?= count($cats) ?></span><span class="tag">Catégories</span></div>
  <h1>Catégories</h1>
</section>
<section class="wrap recap cats">
  <?php foreach ($cats as $c): ?>
  <a class="line-big" href="/?cat=<?= (int)$c['id'] ?>"><span><?= (int)$c['n'] ?> recette<?= $c['n'] > 1 ? 's' : '' ?></span><b><?= e($c['name']) ?></b></a>
  <?php endforeach; ?>
  <p class="small muted">Une nouvelle catégorie se crée depuis le formulaire de recette.</p>
</section>
