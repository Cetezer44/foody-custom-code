<?php $msg = flash(); ?>
<div class="auth-photo"><strong>Foody.</strong><p>Les recettes<br>de la bande,<br>au même endroit.</p></div>
<div class="auth-form">
  <div class="tags right">
    <a class="tag <?= $mode === 'login' ? 'solid' : '' ?>" href="/connexion">Connexion</a>
    <?php if ($mode === 'signup'): ?><span class="tag solid">Créer un compte</span>
    <?php else: ?><a class="tag <?= $mode === 'request' ? 'solid' : '' ?>" href="/demande">Demander un compte</a><?php endif; ?>
  </div>
  <div class="auth-body">
    <?php if ($mode === 'login'): ?>
      <h1>Bon retour.</h1>
      <?php if ($msg): ?><p class="flash in"><?= e($msg) ?></p><?php endif; ?>
      <form method="post" action="/connexion"><?= csrf_field() ?>
        <label class="field"><span class="tag">E-mail</span><input class="line lg" type="email" name="email" required autocomplete="email" autofocus></label>
        <label class="field"><span class="tag">Mot de passe</span><input class="line lg" type="password" name="password" required autocomplete="current-password"></label>
        <button class="btn big">Se connecter <svg viewBox="0 0 24 24"><path d="M7 17L17 7M8 7h9v9"/></svg></button>
      </form>
      <a class="btn ghost big" href="/">Voir les recettes sans compte</a>

    <?php elseif ($mode === 'request'): ?>
      <?php if ($done): ?>
        <h1>Merci <?= e($done) ?>.</h1>
        <p class="lead dark">Ta demande est partie. Tu recevras un lien pour créer ton compte par e-mail.</p>
        <a class="btn big" href="/">Voir les recettes <svg viewBox="0 0 24 24"><path d="M7 17L17 7M8 7h9v9"/></svg></a>
      <?php else: ?>
        <h1>Rejoindre le carnet.</h1>
        <p class="muted">Les comptes sont ouverts à la main. Laisse ton prénom et ton e-mail : tu recevras un lien pour créer le tien.</p>
        <?php if ($msg): ?><p class="flash in"><?= e($msg) ?></p><?php endif; ?>
        <form method="post" action="/demande"><?= csrf_field() ?>
          <label class="field"><span class="tag">Prénom</span><input class="line lg" name="name" required maxlength="80" autocomplete="given-name" autofocus></label>
          <label class="field"><span class="tag">E-mail</span><input class="line lg" type="email" name="email" required autocomplete="email"></label>
          <label class="field"><span class="tag">Un mot (facultatif)</span><textarea class="line" name="message" rows="3" maxlength="1000" placeholder="Qui es-tu, comment as-tu connu Foody…"></textarea></label>
          <label class="hp" aria-hidden="true">Site <input name="site" tabindex="-1" autocomplete="off"></label>
          <button class="btn big">Envoyer la demande <svg viewBox="0 0 24 24"><path d="M7 17L17 7M8 7h9v9"/></svg></button>
        </form>
      <?php endif; ?>

    <?php elseif (!$allowed): ?>
      <h1>Sur invitation.</h1>
      <p class="lead dark">Ce lien d'invitation n'est plus valable. Tu peux demander un compte, ou continuer à consulter les recettes.</p>
      <a class="btn big" href="/demande">Demander un compte</a>
      <a class="btn ghost big" href="/">Voir les recettes</a>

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
  <p class="small muted"><?= $mode === 'login' ? 'Sans compte, tu peux consulter les recettes, faire ta sélection et ta liste de courses.' : 'Les recettes restent consultables sans compte.' ?></p>
</div>
