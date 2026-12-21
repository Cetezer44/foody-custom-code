<section class="head">
  <div class="tags"><a class="tag" href="/moi">Mon espace</a><span class="tag">Paramètres</span></div>
  <h1>Paramètres</h1>
</section>

<section class="wrap set-cols">
  <nav class="set-menu">
    <div class="tags"><span class="tag">5</span><span class="tag">Rubriques</span></div>
    <ul class="rows"><li><a href="#profil">Profil</a></li><li><a href="#compte">Compte</a></li><li><a href="#cuisine">Cuisine et partage</a></li><li><a href="#application">Application</a></li><li><a href="#donnees">Données</a></li></ul>
  </nav>

  <div class="set-main">
    <form id="profil" class="set" method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="action" value="profil">
      <div class="tags"><span class="tag">1</span><span class="tag">Profil</span></div><h2>Profil</h2>
      <div class="set-row"><div class="set-photo"><?= avatar($u, 96) ?><div><b>Photo de profil</b><em>Visible par tes amis à côté de tes recettes.</em></div></div>
        <div class="actions"><label class="btn">Changer la photo<input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" hidden data-autosubmit></label>
          <?php if ($u['avatar']): ?><button class="btn ghost" name="retirer_avatar" value="1">Retirer</button><?php endif; ?></div></div>
      <label class="set-row"><div><b>Prénom</b><em>Le nom affiché sous tes recettes.</em></div><input class="line" name="name" maxlength="80" required value="<?= e($u['name']) ?>"></label>
      <label class="set-row"><div><b>Présentation</b><em>Une phrase ou deux sur ta cuisine.</em></div><textarea class="line" name="bio" rows="2" maxlength="300"><?= e($u['bio']) ?></textarea></label>
      <div class="set-foot"><button class="btn">Enregistrer le profil</button></div>
    </form>

    <form id="compte" class="set" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="compte">
      <div class="tags"><span class="tag">2</span><span class="tag">Compte</span></div><h2>Compte</h2>
      <label class="set-row"><div><b>E-mail</b><em>Sert à te connecter.</em></div><input class="line" type="email" name="email" required value="<?= e($u['email']) ?>" autocomplete="email"></label>
      <label class="set-row"><div><b>Nouveau mot de passe</b><em>Laisse vide pour le garder. 8 caractères minimum.</em></div><input class="line" type="password" name="password" autocomplete="new-password"></label>
      <label class="set-row"><div><b>Mot de passe actuel</b><em>Demandé pour valider ces changements.</em></div><input class="line" type="password" name="current" required autocomplete="current-password"></label>
      <div class="set-foot"><button class="btn">Enregistrer le compte</button></div>
    </form>

    <form id="cuisine" class="set" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="cuisine">
      <div class="tags"><span class="tag">3</span><span class="tag">Cuisine et partage</span></div><h2>Cuisine et partage</h2>
      <label class="set-row"><div><b>Nombre de personnes par défaut</b><em>Appliqué aux nouvelles recettes et à ta sélection.</em></div><input class="line mini" type="number" min="1" max="40" name="default_servings" value="<?= (int)$u['default_servings'] ?>"></label>
      <label class="set-row"><div><b>Garder l'écran allumé</b><em>Pendant « Lire la recette », le téléphone ne se met pas en veille.</em></div><span class="toggle"><input type="checkbox" name="keep_awake" value="1" <?= $u['keep_awake'] ? 'checked' : '' ?>><i></i></span></label>
      <label class="set-row"><div><b>Minuteur sonore</b><em>Une sonnerie à la fin de chaque minuteur.</em></div><span class="toggle"><input type="checkbox" name="timer_sound" value="1" <?= $u['timer_sound'] ? 'checked' : '' ?>><i></i></span></label>
      <div class="set-row"><div><b>Qui voit mes recettes</b><em>Les brouillons restent toujours privés.</em></div>
        <div class="seg"><label><input type="radio" name="visibility" value="amis" <?= $u['visibility'] !== 'moi' ? 'checked' : '' ?>><span>Mes amis</span></label><label><input type="radio" name="visibility" value="moi" <?= $u['visibility'] === 'moi' ? 'checked' : '' ?>><span>Moi seul</span></label></div></div>
      <div class="set-foot"><button class="btn">Enregistrer les réglages</button></div>
    </form>

    <div id="application" class="set">
      <div class="tags"><span class="tag">4</span><span class="tag">Application</span></div><h2>Application</h2>
      <div class="set-row"><div><b>Installer Foody</b><em data-install-help>Ajoute Foody à ton écran d'accueil ou à ton ordinateur : il s'ouvre comme une application, sans barre de navigateur.</em></div><button class="btn" type="button" data-install hidden>Installer</button><span class="tag" data-installed hidden>Déjà installée</span></div>
      <div class="set-row"><div><b>Hors connexion</b><em>Les recettes déjà ouvertes sur cet appareil restent lisibles sans réseau.</em></div></div>
    </div>

    <div id="donnees" class="set">
      <div class="tags"><span class="tag">5</span><span class="tag">Données</span></div><h2>Données</h2>
      <div class="set-row"><div><b>Exporter mes recettes</b><em>Un fichier JSON avec toutes tes recettes.</em></div><a class="btn ghost" href="/export">Exporter</a></div>
      <div class="set-row"><div><b>Se déconnecter</b><em>Sur cet appareil uniquement.</em></div><form method="post" action="/deconnexion"><?= csrf_field() ?><button class="btn ghost">Se déconnecter</button></form></div>
      <form class="set-row" method="post" data-confirm="Supprimer ton compte et toutes tes recettes ? Cette action est définitive."><?= csrf_field() ?><input type="hidden" name="action" value="supprimer">
        <div><b>Supprimer mon compte</b><em>Tes recettes sont retirées du carnet commun. Action définitive.</em></div>
        <div class="actions"><input class="line" type="password" name="current" placeholder="Mot de passe" required autocomplete="current-password"><button class="btn ghost">Supprimer</button></div></form>
    </div>
  </div>
</section>
