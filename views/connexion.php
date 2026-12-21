<?php $msg = flash(); $signup = $mode === 'signup'; ?>
<div class="auth-photo"><strong>Foody.</strong><p>Les recettes<br>de la bande,<br>au même endroit.</p></div>
<div class="auth-form">
  <div class="tags right"><a class="tag <?= !$signup ? 'solid' : '' ?>" href="/connexion">Connexion</a><span class="tag <?= $signup ? 'solid' : '' ?>">Créer un compte</span></div>
  <div class="auth-body">
    <?php if (!$signup): ?>
      <h1>Bon retour.</h1>
      <?php if ($msg): ?><p class="flash in"><?= e($msg) ?></p><?php endif; ?>
      <form method="post" action="/connexion"><?= csrf_field() ?>
        <label class="field"><span class="tag">E-mail</span><input class="line lg" type="email" name="email" required autocomplete="email" autofocus></label>
        <label class="field"><span class="tag">Mot de passe</span><input class="line lg" type="password" name="password" required autocomplete="current-password"></label>
        <button class="btn big">Se connecter <svg viewBox="0 0 24 24"><path d="M7 17L17 7M8 7h9v9"/></svg></button>
      </form>
    <?php elseif (!$allowed): ?>
      <h1>Sur invitation.</h1>
      <p class="lead dark">Foody est un carnet entre amis. Pour créer ton compte, ouvre le lien d'invitation qu'un membre t'a envoyé.</p>
      <a class="btn ghost big" href="/connexion">J'ai déjà un compte</a>
    <?php else: ?>
      <h1><?= $first ? 'Premier compte.' : 'Bienvenue.' ?></h1>
      <?php if ($first): ?><p class="muted">Ce premier compte sera celui de l'administrateur du carnet.</p><?php endif; ?>
      <?php if ($msg): ?><p class="flash in"><?= e($msg) ?></p><?php endif; ?>
      <form method="post" action="/inscription"><?= csrf_field() ?><input type="hidden" name="invitation" value="<?= e($token) ?>">
        <label class="field"><span class="tag">Prénom</span><input class="line lg" name="name" required maxlength="80" autocomplete="given-name" autofocus></label>
        <label class="field"><span class="tag">E-mail</span><input class="line lg" type="email" name="email" required autocomplete="email"></label>
        <label class="field"><span class="tag">Mot de passe · 8 caractères minimum</span><input class="line lg" type="password" name="password" required minlength="8" autocomplete="new-password"></label>
        <button class="btn big">Créer mon compte <svg viewBox="0 0 24 24"><path d="M7 17L17 7M8 7h9v9"/></svg></button>
      </form>
    <?php endif; ?>
  </div>
  <p class="small muted">Invité par un ami ? Ouvre son lien d'invitation pour créer ton compte et rejoindre le carnet commun.</p>
</div>
