<?php
declare(strict_types=1);
require __DIR__ . '/app/lib.php';

// Serveur PHP intégré (développement) : laisser passer les fichiers statiques.
if (PHP_SAPI === 'cli-server') {
    $f = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($f) && preg_match('#^/((assets|uploads)/|sw\.js$|manifest\.webmanifest$|offline\.html$)#', parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))) return false;
}

start_session();
$path = '/' . trim((string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
$POST = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($POST) csrf_check();
$u = user();
$nobody = (int)val('SELECT COUNT(*) FROM users') === 0;

/* ---------- Connexion, inscription ---------- */

if ($path === '/connexion') {
    if ($u) redirect('/');
    if ($nobody) redirect('/inscription');
    if ($POST) {
        $x = row('SELECT * FROM users WHERE email = ?', [mb_strtolower(post('email'))]);
        if ($x && password_verify((string)($_POST['password'] ?? ''), $x['password_hash'])) {
            $keep = $_SESSION['sel'] ?? []; session_regenerate_id(true); $_SESSION['uid'] = $x['id']; $_SESSION['sel'] = $keep; sel_merge_guest((int)$x['id']); redirect('/');
        }
        flash('E-mail ou mot de passe incorrect.'); redirect('/connexion');
    }
    view('connexion', ['title' => 'Connexion — Foody', 'mode' => 'login'], null, 'layout_auth');
}
if ($path === '/inscription') {
    if ($u) redirect('/');
    $token = (string)($_GET['invitation'] ?? $_POST['invitation'] ?? '');
    $invite = $token !== '' ? row('SELECT * FROM invites WHERE token = ? AND used_by IS NULL', [$token]) : null;
    $allowed = $nobody || $invite;
    if (!$allowed && $token === '') redirect('/demande');
    if ($POST && $allowed) {
        $name = mb_substr(post('name'), 0, 80); $email = mb_strtolower(post('email')); $pw = (string)($_POST['password'] ?? '');
        $err = $name === '' ? 'Indique ton prénom.' : (!filter_var($email, FILTER_VALIDATE_EMAIL) ? 'Adresse e-mail invalide.' : (strlen($pw) < 8 ? 'Le mot de passe doit faire au moins 8 caractères.' : (val('SELECT 1 FROM users WHERE email = ?', [$email]) ? 'Un compte existe déjà avec cet e-mail.' : null)));
        if ($err) { flash($err); redirect('/inscription' . ($token ? '?invitation=' . urlencode($token) : '')); }
        q('INSERT INTO users (name, email, password_hash, is_admin, created_at) VALUES (?,?,?,?,?)', [$name, $email, password_hash($pw, PASSWORD_DEFAULT), $nobody ? 1 : 0, now()]);
        $id = (int)db()->lastInsertId();
        if ($invite) q('UPDATE invites SET used_by = ? WHERE id = ?', [$id, $invite['id']]);
        session_regenerate_id(true); $_SESSION['uid'] = $id; redirect('/');
    }
    view('connexion', ['title' => 'Créer un compte — Foody', 'mode' => 'signup', 'allowed' => $allowed, 'first' => $nobody, 'token' => $token], null, 'layout_auth');
}
if ($path === '/demande') {
    if ($u) redirect('/');
    if ($nobody) redirect('/inscription');
    if ($POST) {
        if (post('site') !== '') redirect('/demande'); // champ piège pour les robots
        $name = mb_substr(preg_replace('/\s+/u', ' ', post('name')), 0, 80); $email = mb_strtolower(post('email')); $msg = mb_substr(post('message'), 0, 1000);
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $email)) { flash('Indique ton prénom et une adresse e-mail valide.'); redirect('/demande'); }
        if (($_SESSION['demande_at'] ?? 0) > time() - 600) { $_SESSION['demande_ok'] = $name; redirect('/demande'); }
        q('INSERT INTO account_requests (name, email, message, sent, created_at) VALUES (?,?,?,?,?)', [$name, $email, $msg, 0, now()]);
        $rid = (int)db()->lastInsertId();
        if (send_account_request($name, $email, $msg)) q('UPDATE account_requests SET sent = 1 WHERE id = ?', [$rid]);
        $_SESSION['demande_at'] = time(); $_SESSION['demande_ok'] = $name;
        redirect('/demande');
    }
    $done = $_SESSION['demande_ok'] ?? null; unset($_SESSION['demande_ok']);
    view('connexion', ['title' => 'Demander un compte — Foody', 'mode' => 'request', 'done' => $done], null, 'layout_auth');
}

/* ---------- Visiteurs : lecture des recettes publiées, sélection et courses en session ---------- */

$me = $u ? (int)$u['id'] : 0;
if (!$u) {
    if ($nobody) redirect('/inscription');
    $open = in_array($path, ['/', '/categories', '/selection', '/courses'], true)
        || preg_match('#^/recette/\d+(?:/(?:lire|selection))?$#', $path) || preg_match('#^/cuisinier/\d+$#', $path);
    if (!$open) { flash('Connecte-toi pour accéder à cette page.'); redirect('/connexion'); }
}
$uu = $u ?: GUEST;

if ($path === '/deconnexion' && $POST) { $_SESSION = []; session_destroy(); redirect('/'); }

/* ---------- Recettes ---------- */

if ($path === '/') {
    $f = ['q' => trim((string)($_GET['q'] ?? '')), 'cat' => (int)($_GET['cat'] ?? 0), 'user' => (int)($_GET['de'] ?? 0)];
    view('recettes', [
        'title' => 'Recettes — Foody', 'f' => $f, 'recipes' => recipes_list($me, $f),
        'cats' => rows('SELECT * FROM categories ORDER BY id'), 'people' => rows('SELECT id, name FROM users ORDER BY name'),
        'total' => count(recipes_list($me)),
    ], 'recettes');
}
if ($path === '/categories') {
    $cats = rows('SELECT c.*, (SELECT COUNT(*) FROM recipe_categories rc JOIN recipes r ON r.id = rc.recipe_id WHERE rc.category_id = c.id AND r.status = \'published\') AS n FROM categories c ORDER BY c.name');
    view('categories', ['title' => 'Catégories — Foody', 'cats' => $cats], 'categories');
}
if ($path === '/nouvelle') {
    if ($POST) { $id = save_recipe($u, null); flash('Recette enregistrée.'); redirect('/recette/' . $id); }
    view('formulaire', ['title' => 'Nouvelle recette — Foody', 'r' => null, 'cats' => rows('SELECT * FROM categories ORDER BY id')], null);
}
if (preg_match('#^/recette/(\d+)(?:/(\w+))?$#', $path, $m)) {
    $r = recipe((int)$m[1], $me); $act = $m[2] ?? '';
    if (!$r) { http_response_code(404); view('message', ['title' => 'Introuvable — Foody', 'big' => 'Introuvable', 'text' => "Cette recette n'existe pas ou n'est pas partagée."]); }
    $mine = (int)$r['user_id'] === $me;
    if ($act === '') {
        $s = sel_get($me); $sel = isset($s[(int)$r['id']]) ? ['servings' => $s[(int)$r['id']]] : null;
        $want = max(1, (int)($_GET['pers'] ?? ($sel['servings'] ?? $r['servings'])));
        view('recette', ['title' => $r['title'] . ' — Foody', 'r' => $r, 'mine' => $mine, 'sel' => $sel, 'want' => $want], 'recettes');
    }
    if ($act === 'lire') {
        $want = max(1, (int)($_GET['pers'] ?? $r['servings']));
        view('lire', ['title' => 'Lire — ' . $r['title'], 'r' => $r, 'want' => $want, 'u' => $uu], null, 'layout_bare');
    }
    if ($act === 'selection' && $POST) {
        if (isset(sel_get($me)[(int)$r['id']])) sel_set($me, (int)$r['id'], null);
        else sel_set($me, (int)$r['id'], (int)post('pers', (string)$uu['default_servings']));
        back('/recette/' . $r['id']);
    }
    if ($act === 'cuisinee' && $POST) { q('INSERT INTO cooked (user_id, recipe_id, created_at) VALUES (?,?,?)', [$me, $r['id'], now()]); flash('Bien joué, c\'est noté.'); redirect('/recette/' . $r['id']); }
    if ($act === 'modifier' && $mine) {
        if ($POST) { save_recipe($u, $r); flash('Recette mise à jour.'); redirect('/recette/' . $r['id']); }
        view('formulaire', ['title' => 'Modifier — Foody', 'r' => $r, 'cats' => rows('SELECT * FROM categories ORDER BY id')], null);
    }
    if ($act === 'supprimer' && $mine && $POST) {
        foreach (['ingredients', 'steps', 'recipe_categories', 'selections', 'cooked', 'meal_recipes'] as $t) q("DELETE FROM $t WHERE recipe_id = ?", [$r['id']]);
        q('DELETE FROM recipes WHERE id = ?', [$r['id']]); flash('Recette supprimée.'); redirect('/moi');
    }
    redirect('/recette/' . $r['id']);
}

/* ---------- Repas ---------- */

if ($path === '/repas') {
    view('repas_liste', ['title' => 'Repas — Foody', 'meals' => meals_list($me)], 'repas');
}
if ($path === '/repas/nouveau') {
    if ($POST) { $id = save_meal($me, null); flash('Repas enregistré.'); redirect('/repas/' . $id); }
    $pre = array_filter(array_map('intval', explode(',', (string)($_GET['avec'] ?? ''))));
    view('repas_form', ['title' => 'Nouveau repas — Foody', 'm' => null, 'chosen' => $pre, 'recipes' => recipes_list($me), 'cats' => rows('SELECT * FROM categories ORDER BY id'), 'u' => $u], 'repas');
}
if (preg_match('#^/repas/(\d+)(?:/(\w+))?$#', $path, $m)) {
    $meal = meal((int)$m[1], $me); $act = $m[2] ?? '';
    if (!$meal) { http_response_code(404); view('message', ['title' => 'Introuvable — Foody', 'big' => 'Introuvable', 'text' => "Ce repas n'existe pas."]); }
    if ($act === 'modifier') {
        if ($POST) { save_meal($me, $meal); flash('Repas mis à jour.'); redirect('/repas/' . $meal['id']); }
        view('repas_form', ['title' => 'Modifier le repas — Foody', 'm' => $meal, 'chosen' => array_map('intval', array_column($meal['recipes'], 'id')), 'recipes' => recipes_list($me), 'cats' => rows('SELECT * FROM categories ORDER BY id'), 'u' => $u], 'repas');
    }
    if ($POST) {
        $a = post('action'); $rid = (int)post('recette');
        if ($a === 'pers') q('UPDATE meal_recipes SET servings = ? WHERE meal_id = ? AND recipe_id = ?', [max(1, min(40, (int)post('pers'))), $meal['id'], $rid]);
        elseif ($a === 'tous') { $p = max(1, min(40, (int)post('pers'))); q('UPDATE meals SET servings = ? WHERE id = ?', [$p, $meal['id']]); q('UPDATE meal_recipes SET servings = ? WHERE meal_id = ?', [$p, $meal['id']]); }
        elseif ($a === 'retirer') q('DELETE FROM meal_recipes WHERE meal_id = ? AND recipe_id = ?', [$meal['id'], $rid]);
        elseif ($a === 'selection') {
            foreach ($meal['recipes'] as $r) sel_set($me, (int)$r['id'], (int)$r['want']);
            flash('Les plats du repas sont dans ta sélection.'); redirect(post('ensuite') === 'courses' ? '/courses' : '/selection');
        } elseif ($a === 'dupliquer') {
            q('INSERT INTO meals (user_id, name, meal_date, servings, note, created_at) VALUES (?,?,?,?,?,?)', [$me, mb_substr($meal['name'] . ' (copie)', 0, 120), null, $meal['servings'], $meal['note'], now()]);
            $nid = (int)db()->lastInsertId();
            foreach ($meal['recipes'] as $r) q('INSERT INTO meal_recipes (meal_id, recipe_id, position, servings) VALUES (?,?,?,?)', [$nid, $r['id'], $r['position'], $r['want']]);
            flash('Repas dupliqué.'); redirect('/repas/' . $nid . '/modifier');
        } elseif ($a === 'supprimer') { q('DELETE FROM meal_recipes WHERE meal_id = ?', [$meal['id']]); q('DELETE FROM meals WHERE id = ?', [$meal['id']]); flash('Repas supprimé.'); redirect('/repas'); }
        redirect('/repas/' . $meal['id']);
    }
    view('repas', ['title' => $meal['name'] . ' — Foody', 'meal' => $meal], 'repas');
}

/* ---------- Sélection et courses ---------- */

if ($path === '/selection') {
    if ($POST) {
        $rid = (int)post('recette'); $pers = max(1, min(40, (int)post('pers', '4')));
        $cur = sel_get($me);
        if (post('action') === 'retirer') sel_set($me, $rid, null);
        elseif (post('action') === 'tous') { foreach (array_keys($cur) as $x) sel_set($me, (int)$x, $pers); }
        elseif (isset($cur[$rid])) sel_set($me, $rid, $pers);
        redirect('/selection');
    }
    view('selection', ['title' => 'Sélection — Foody', 'list' => sel_recipes($me), 'shop' => shopping($me), 'u' => $uu], 'selection');
}
if ($path === '/courses') {
    if ($POST) {
        $act = post('action'); $key = mb_substr(post('cle'), 0, 160);
        if ($act === 'cocher') check_toggle($me, $key);
        elseif ($act === 'ajouter' && post('nom') !== '') extra_add($me, mb_substr(post('nom'), 0, 120));
        elseif ($act === 'retirer') extra_del($me, (int)post('id'));
        elseif ($act === 'vider') checks_clear($me);
        if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch') { http_response_code(204); exit; }
        redirect('/courses');
    }
    view('courses', ['title' => 'Courses — Foody', 'shop' => shopping($me)], 'courses');
}

/* ---------- Espaces, invitations, paramètres ---------- */

if ($path === '/moi' || preg_match('#^/cuisinier/(\d+)$#', $path, $m)) {
    $pid = $path === '/moi' ? $me : (int)$m[1];
    $p = row('SELECT * FROM users WHERE id = ?', [$pid]);
    if (!$p) redirect('/');
    $own = $pid === $me; $tab = $own && ($_GET['onglet'] ?? '') === 'brouillons' ? 'draft' : 'published';
    view('espace', [
        'title' => $p['name'] . ' — Foody', 'p' => $p, 'own' => $own, 'tab' => $tab,
        'recipes' => recipes_list($me, ['user' => $pid, 'status' => $tab]),
        'n_pub' => (int)val("SELECT COUNT(*) FROM recipes WHERE user_id = ? AND status = 'published'", [$pid]),
        'n_draft' => (int)val("SELECT COUNT(*) FROM recipes WHERE user_id = ? AND status = 'draft'", [$pid]),
        'n_cooked' => (int)val('SELECT COUNT(*) FROM cooked c JOIN recipes r ON r.id = c.recipe_id WHERE r.user_id = ? AND c.user_id <> ?', [$pid, $pid]),
        'friends' => rows("SELECT u.*, (SELECT COUNT(*) FROM recipes r WHERE r.user_id = u.id AND r.status = 'published') AS n FROM users u WHERE u.id <> ? ORDER BY u.name", [$pid]),
        'invite' => $_SESSION['invite_link'] ?? null,
    ], $own ? 'moi' : null);
}
if ($path === '/invitation' && $POST) {
    $t = bin2hex(random_bytes(16));
    q('INSERT INTO invites (token, created_by, created_at) VALUES (?,?,?)', [$t, $me, now()]);
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $_SESSION['invite_link'] = $scheme . '://' . $_SERVER['HTTP_HOST'] . '/inscription?invitation=' . $t;
    redirect('/moi#amis');
}
if ($path === '/parametres') {
    if ($POST) {
        $act = post('action');
        if ($act === 'profil') {
            $av = save_photo('avatar', 400);
            q('UPDATE users SET name = ?, bio = ?, avatar = ? WHERE id = ?', [mb_substr(post('name'), 0, 80) ?: $u['name'], mb_substr(post('bio'), 0, 300), post('retirer_avatar') ? null : ($av ?: $u['avatar']), $me]);
            flash('Profil mis à jour.');
        } elseif ($act === 'compte') {
            $email = mb_strtolower(post('email')); $pw = (string)($_POST['password'] ?? ''); $cur = (string)($_POST['current'] ?? '');
            if (!password_verify($cur, $u['password_hash'])) flash('Mot de passe actuel incorrect.');
            elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || val('SELECT 1 FROM users WHERE email = ? AND id <> ?', [$email, $me])) flash('Adresse e-mail invalide ou déjà utilisée.');
            elseif ($pw !== '' && strlen($pw) < 8) flash('Le nouveau mot de passe doit faire au moins 8 caractères.');
            else { q('UPDATE users SET email = ?, password_hash = ? WHERE id = ?', [$email, $pw !== '' ? password_hash($pw, PASSWORD_DEFAULT) : $u['password_hash'], $me]); flash('Compte mis à jour.'); }
        } elseif ($act === 'cuisine') {
            q('UPDATE users SET default_servings = ?, keep_awake = ?, timer_sound = ?, visibility = ? WHERE id = ?', [max(1, min(40, (int)post('default_servings', '4'))), post('keep_awake') ? 1 : 0, post('timer_sound') ? 1 : 0, post('visibility') === 'moi' ? 'moi' : 'amis', $me]);
            flash('Réglages enregistrés.');
        } elseif ($act === 'supprimer') {
            if (!password_verify((string)($_POST['current'] ?? ''), $u['password_hash'])) { flash('Mot de passe incorrect, compte conservé.'); redirect('/parametres#donnees'); }
            foreach (array_column(rows('SELECT id FROM recipes WHERE user_id = ?', [$me]), 'id') as $rid) foreach (['ingredients', 'steps', 'recipe_categories', 'selections', 'cooked'] as $t) q("DELETE FROM $t WHERE recipe_id = ?", [$rid]);
            foreach (array_column(rows('SELECT id FROM meals WHERE user_id = ?', [$me]), 'id') as $mid) q('DELETE FROM meal_recipes WHERE meal_id = ?', [$mid]);
            foreach (['recipes', 'selections', 'shopping_checks', 'shopping_extra', 'cooked', 'meals'] as $t) q("DELETE FROM $t WHERE user_id = ?", [$me]);
            q('DELETE FROM invites WHERE created_by = ? AND used_by IS NULL', [$me]); q('DELETE FROM users WHERE id = ?', [$me]);
            $_SESSION = []; session_destroy(); redirect('/connexion');
        }
        redirect('/parametres');
    }
    view('parametres', ['title' => 'Paramètres — Foody', 'u' => $u], 'moi');
}
if ($path === '/export') {
    $out = [];
    foreach (rows('SELECT id FROM recipes WHERE user_id = ? ORDER BY id', [$me]) as $x) {
        $r = recipe((int)$x['id'], $me);
        $out[] = ['titre' => $r['title'], 'presentation' => $r['intro'], 'preparation_min' => (int)$r['prep_min'], 'cuisson_min' => (int)$r['cook_min'], 'personnes' => (int)$r['servings'], 'niveau' => $r['level'], 'statut' => $r['status'], 'astuce' => $r['tip'], 'photo' => $r['photo'],
            'categories' => array_column($r['categories'], 'name'),
            'ingredients' => array_map(fn($i) => ['quantite' => $i['qty'], 'unite' => $i['unit'], 'nom' => $i['name']], $r['ingredients']),
            'etapes' => array_map(fn($s) => ['titre' => $s['title'], 'texte' => $s['body'], 'minuteur_min' => (int)$s['timer_min']], $r['steps'])];
    }
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="foody-mes-recettes.json"');
    echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit;
}

http_response_code(404);
view('message', ['title' => 'Introuvable — Foody', 'big' => '404', 'text' => "Cette page n'existe pas."]);
