<?php
declare(strict_types=1);

/* ---------- Configuration & base de données ---------- */

function cfg(): array {
    static $c = null;
    if ($c === null) {
        $f = __DIR__ . '/../config.php';
        if (is_file($f)) $c = require $f;
        elseif (PHP_SAPI === 'cli-server') $c = ['db' => ['driver' => 'sqlite', 'path' => __DIR__ . '/../data/foody.sqlite']]; // développement local
        else { http_response_code(503); exit('Foody est presque prêt : il manque le fichier config.php à la racine du site (voir config.sample.php).'); }
    }
    return $c;
}

function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $d = cfg()['db'];
    if (($d['driver'] ?? 'mysql') === 'sqlite') {
        if (!is_dir(dirname($d['path']))) mkdir(dirname($d['path']), 0775, true);
        $pdo = new PDO('sqlite:' . $d['path']);
        $pdo->exec('PRAGMA foreign_keys = ON');
    } else {
        $dsn = 'mysql:host=' . $d['host'] . ';dbname=' . $d['name'] . ';charset=utf8mb4' . (isset($d['port']) ? ';port=' . $d['port'] : '');
        $pdo = new PDO($dsn, $d['user'], $d['pass']);
    }
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    migrate($pdo);
    return $pdo;
}

function migrate(PDO $pdo): void {
    try { $pdo->query('SELECT 1 FROM users LIMIT 1'); migrate_meals($pdo); migrate_requests($pdo); return; } catch (Throwable $e) {}
    $sqlite = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite';
    $ID  = $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT AUTO_INCREMENT PRIMARY KEY';
    $END = $sqlite ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
    $t = [
        "CREATE TABLE users (id $ID, name VARCHAR(80) NOT NULL, email VARCHAR(190) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL, bio TEXT, avatar VARCHAR(120), default_servings INT NOT NULL DEFAULT 4, keep_awake INT NOT NULL DEFAULT 1, timer_sound INT NOT NULL DEFAULT 1, visibility VARCHAR(10) NOT NULL DEFAULT 'amis', is_admin INT NOT NULL DEFAULT 0, created_at DATETIME NOT NULL)$END",
        "CREATE TABLE invites (id $ID, token VARCHAR(64) NOT NULL UNIQUE, created_by INT NOT NULL, used_by INT NULL, created_at DATETIME NOT NULL)$END",
        "CREATE TABLE recipes (id $ID, user_id INT NOT NULL, title VARCHAR(160) NOT NULL, intro VARCHAR(255), photo VARCHAR(120), prep_min INT NOT NULL DEFAULT 0, cook_min INT NOT NULL DEFAULT 0, servings INT NOT NULL DEFAULT 4, level VARCHAR(12) NOT NULL DEFAULT 'Facile', tip TEXT, status VARCHAR(12) NOT NULL DEFAULT 'published', created_at DATETIME NOT NULL)$END",
        "CREATE TABLE categories (id $ID, name VARCHAR(60) NOT NULL UNIQUE)$END",
        "CREATE TABLE recipe_categories (recipe_id INT NOT NULL, category_id INT NOT NULL, PRIMARY KEY (recipe_id, category_id))$END",
        "CREATE TABLE ingredients (id $ID, recipe_id INT NOT NULL, position INT NOT NULL, qty DOUBLE NULL, unit VARCHAR(30), name VARCHAR(120) NOT NULL)$END",
        "CREATE TABLE steps (id $ID, recipe_id INT NOT NULL, position INT NOT NULL, title VARCHAR(120), body TEXT NOT NULL, timer_min INT NOT NULL DEFAULT 0)$END",
        "CREATE TABLE selections (user_id INT NOT NULL, recipe_id INT NOT NULL, servings INT NOT NULL, PRIMARY KEY (user_id, recipe_id))$END",
        "CREATE TABLE shopping_checks (user_id INT NOT NULL, item_key VARCHAR(160) NOT NULL, PRIMARY KEY (user_id, item_key))$END",
        "CREATE TABLE shopping_extra (id $ID, user_id INT NOT NULL, name VARCHAR(120) NOT NULL)$END",
        "CREATE TABLE cooked (id $ID, user_id INT NOT NULL, recipe_id INT NOT NULL, created_at DATETIME NOT NULL)$END",
    ];
    foreach ($t as $sql) $pdo->exec($sql);
    $ins = $pdo->prepare('INSERT INTO categories (name) VALUES (?)');
    foreach (['Entrées', 'Plats', 'Desserts', 'Végé', 'Rapide', 'Brunch', 'Apéro'] as $c) $ins->execute([$c]);
    migrate_meals($pdo);
    migrate_requests($pdo);
}
function migrate_meals(PDO $pdo): void {
    try { $pdo->query('SELECT 1 FROM meals LIMIT 1'); return; } catch (Throwable $e) {}
    $sqlite = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite';
    $ID  = $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT AUTO_INCREMENT PRIMARY KEY';
    $END = $sqlite ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
    $pdo->exec("CREATE TABLE meals (id $ID, user_id INT NOT NULL, name VARCHAR(120) NOT NULL, meal_date DATE NULL, servings INT NOT NULL DEFAULT 4, note TEXT, created_at DATETIME NOT NULL)$END");
    $pdo->exec("CREATE TABLE meal_recipes (meal_id INT NOT NULL, recipe_id INT NOT NULL, position INT NOT NULL DEFAULT 0, servings INT NOT NULL DEFAULT 4, PRIMARY KEY (meal_id, recipe_id))$END");
}

function migrate_requests(PDO $pdo): void {
    try { $pdo->query('SELECT 1 FROM account_requests LIMIT 1'); return; } catch (Throwable $e) {}
    $sqlite = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite';
    $ID  = $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT AUTO_INCREMENT PRIMARY KEY';
    $END = $sqlite ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
    $pdo->exec("CREATE TABLE account_requests (id $ID, name VARCHAR(80) NOT NULL, email VARCHAR(190) NOT NULL, message TEXT, sent INT NOT NULL DEFAULT 0, created_at DATETIME NOT NULL)$END");
}

function q(string $sql, array $p = []): PDOStatement { $s = db()->prepare($sql); $s->execute($p); return $s; }
function row(string $sql, array $p = []): ?array { $r = q($sql, $p)->fetch(); return $r ?: null; }
function rows(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function val(string $sql, array $p = []) { return q($sql, $p)->fetchColumn(); }
function now(): string { return date('Y-m-d H:i:s'); }

/* ---------- HTTP, session, sécurité ---------- */

function start_session(): void {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_set_cookie_params(['lifetime' => 60 * 60 * 24 * 30, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => $secure]);
    session_name('foody');
    session_start();
}
function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function redirect(string $to): void { header('Location: ' . $to); exit; }
function back(string $fallback = '/'): void {
    $r = $_POST['retour'] ?? '';
    redirect(is_string($r) && preg_match('#^/[^/\\\\]#', $r . ' ') ? $r : $fallback);
}
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(16)); }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf() . '">'; }
function csrf_check(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) { http_response_code(400); exit('Session expirée, recharge la page.'); }
}
function flash(?string $msg = null): ?string {
    if ($msg !== null) { $_SESSION['flash'] = $msg; return null; }
    $m = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $m;
}
function user(): ?array {
    static $u = false;
    if ($u === false) $u = isset($_SESSION['uid']) ? row('SELECT * FROM users WHERE id = ?', [$_SESSION['uid']]) : null;
    return $u;
}
function post(string $k, string $d = ''): string { return trim((string)($_POST[$k] ?? $d)); }

/* ---------- Affichage ---------- */

function view(string $name, array $vars = [], ?string $active = null, string $layout = 'layout'): void {
    extract($vars);
    ob_start();
    require __DIR__ . '/../views/' . $name . '.php';
    $content = ob_get_clean();
    $title = $vars['title'] ?? 'Foody';
    require __DIR__ . '/../views/' . $layout . '.php';
    exit;
}
function photo_url(?string $f): string { return $f ? '/uploads/' . rawurlencode($f) : ''; }
function avatar(array $u, int $size = 38): string {
    $st = 'width:' . $size . 'px;height:' . $size . 'px;font-size:' . round($size * 0.42) . 'px';
    if (!empty($u['avatar'])) return '<span class="av" style="' . $st . ';background-image:url(' . e(photo_url($u['avatar'])) . ')"></span>';
    return '<span class="av" style="' . $st . '">' . e(mb_strtoupper(mb_substr($u['name'], 0, 1))) . '</span>';
}
function minutes(int $m): string {
    if ($m < 60) return $m . ' min';
    return intdiv($m, 60) . ' h' . ($m % 60 ? ' ' . str_pad((string)($m % 60), 2, '0', STR_PAD_LEFT) : '');
}
// Valeur brute, pour le formulaire d'édition (aucun arrondi d'affichage).
function qty_raw($n): string {
    if ($n === null || $n === '') return '';
    $n = round((float)$n, 2);
    return rtrim(rtrim(number_format($n, 2, ',', ' '), '0'), ',');
}
// Unités mesurées (poids, volume) : une décimale. Tout le reste se compte : entier.
function unit_measured(?string $unit): bool {
    $u = rtrim(mb_strtolower(trim((string)$unit)), '.');
    return in_array($u, ['g', 'gr', 'gramme', 'grammes', 'kg', 'kilo', 'kilos', 'mg', 'ml', 'cl', 'dl', 'l', 'litre', 'litres'], true);
}
// Affichage d'une quantité : cuillères, pièces et autres unités comptées arrondies
// à l'entier supérieur ; grammes, litres, etc. avec un seul chiffre après la virgule.
function qty($n, ?string $unit = ''): string {
    if ($n === null || $n === '') return '';
    $n = (float)$n;
    if ($n <= 0) return '';
    if (!unit_measured($unit)) return number_format(ceil(round($n, 6)), 0, ',', ' ');
    $n = max(0.1, round($n, 1));
    return rtrim(rtrim(number_format($n, 1, ',', ' '), '0'), ',');
}
function ago(string $date): string {
    $d = max(0, time() - strtotime($date));
    if ($d < 3600) return "à l'instant";
    if ($d < 86400) return 'il y a ' . intdiv($d, 3600) . ' h';
    if ($d < 86400 * 2) return 'hier';
    if ($d < 86400 * 30) return 'il y a ' . intdiv($d, 86400) . ' jours';
    return 'le ' . date('d/m/Y', strtotime($date));
}

/* ---------- Photos ---------- */

function save_photo(string $field, int $max = 1600): ?string {
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) return null;
    $tmp = $_FILES[$field]['tmp_name'];
    if ($_FILES[$field]['size'] > 12 * 1024 * 1024) return null;
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
    $img = match ($mime) {
        'image/jpeg' => @imagecreatefromjpeg($tmp),
        'image/png'  => @imagecreatefrompng($tmp),
        'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($tmp) : false,
        default      => false,
    };
    if (!$img) return null;
    if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
        $o = @exif_read_data($tmp)['Orientation'] ?? 1;
        if ($o == 3) $img = imagerotate($img, 180, 0); elseif ($o == 6) $img = imagerotate($img, -90, 0); elseif ($o == 8) $img = imagerotate($img, 90, 0);
    }
    $w = imagesx($img); $h = imagesy($img); $r = min(1, $max / max($w, $h));
    $nw = max(1, (int)round($w * $r)); $nh = max(1, (int)round($h * $r));
    $out = imagecreatetruecolor($nw, $nh);
    imagefill($out, 0, 0, imagecolorallocate($out, 244, 235, 211));
    imagecopyresampled($out, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
    $dir = __DIR__ . '/../uploads';
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    $name = bin2hex(random_bytes(12)) . '.jpg';
    imagejpeg($out, $dir . '/' . $name, 84);
    return $name;
}

/* ---------- Recettes ---------- */

function visible_sql(string $a = 'r'): string {
    // Une recette est visible si elle m'appartient, ou si elle est publiée par quelqu'un qui partage avec ses amis.
    return "($a.user_id = :me OR ($a.status = 'published' AND u.visibility = 'amis'))";
}
function recipe(int $id, int $me): ?array {
    $r = row("SELECT r.*, u.name AS author, u.avatar AS author_avatar FROM recipes r JOIN users u ON u.id = r.user_id WHERE r.id = :id AND " . visible_sql(), ['id' => $id, 'me' => $me]);
    if (!$r) return null;
    $r['ingredients'] = rows('SELECT * FROM ingredients WHERE recipe_id = ? ORDER BY position', [$id]);
    $r['steps'] = rows('SELECT * FROM steps WHERE recipe_id = ? ORDER BY position', [$id]);
    $r['categories'] = rows('SELECT c.* FROM categories c JOIN recipe_categories rc ON rc.category_id = c.id WHERE rc.recipe_id = ? ORDER BY c.name', [$id]);
    $r['cooked'] = (int)val('SELECT COUNT(*) FROM cooked WHERE recipe_id = ?', [$id]);
    return $r;
}
function recipes_list(int $me, array $f = []): array {
    $w = [visible_sql()]; $p = ['me' => $me];
    if (!empty($f['status'])) { $w[] = 'r.status = :st'; $p['st'] = $f['status']; } else { $w[] = "r.status = 'published'"; }
    if (!empty($f['user'])) { $w[] = 'r.user_id = :uid'; $p['uid'] = (int)$f['user']; }
    if (!empty($f['cat'])) { $w[] = 'EXISTS (SELECT 1 FROM recipe_categories rc WHERE rc.recipe_id = r.id AND rc.category_id = :cat)'; $p['cat'] = (int)$f['cat']; }
    if (($f['q'] ?? '') !== '') {
        $w[] = "(LOWER(r.title) LIKE :q1 OR EXISTS (SELECT 1 FROM ingredients i WHERE i.recipe_id = r.id AND LOWER(i.name) LIKE :q2) OR EXISTS (SELECT 1 FROM recipe_categories rc JOIN categories c ON c.id = rc.category_id WHERE rc.recipe_id = r.id AND LOWER(c.name) LIKE :q3))";
        $like = '%' . mb_strtolower($f['q']) . '%'; $p['q1'] = $like; $p['q2'] = $like; $p['q3'] = $like;
    }
    $list = rows("SELECT r.*, u.name AS author, u.avatar AS author_avatar  FROM recipes r JOIN users u ON u.id = r.user_id WHERE " . implode(' AND ', $w) . ' ORDER BY r.created_at DESC, r.id DESC', $p);
    $sel = sel_get($me);
    foreach ($list as &$r) { $r['selected'] = isset($sel[(int)$r['id']]) ? 1 : 0; }
    unset($r);
    foreach ($list as &$r) $r['cats'] = array_column(rows('SELECT c.name FROM categories c JOIN recipe_categories rc ON rc.category_id = c.id WHERE rc.recipe_id = ? ORDER BY c.name', [$r['id']]), 'name');
    return $list;
}
function parse_qty(string $s): ?float {
    $s = str_replace(',', '.', trim($s));
    if ($s === '') return null;
    if (preg_match('#^(\d+)\s*/\s*(\d+)$#', $s, $m) && (int)$m[2] > 0) return (int)$m[1] / (int)$m[2];
    return is_numeric($s) ? (float)$s : null;
}
function save_recipe(array $u, ?array $existing): int {
    $title = mb_substr(post('title'), 0, 160);
    if ($title === '') { flash('Donne un nom à ta recette.'); back('/nouvelle'); }
    $data = [
        'title' => $title, 'intro' => mb_substr(post('intro'), 0, 255),
        'prep' => max(0, (int)post('prep_min')), 'cook' => max(0, (int)post('cook_min')),
        'servings' => max(1, min(40, (int)post('servings', '4'))),
        'level' => in_array(post('level'), ['Facile', 'Moyen', 'Difficile'], true) ? post('level') : 'Facile',
        'tip' => post('tip'), 'status' => post('status') === 'draft' ? 'draft' : 'published',
    ];
    $photo = save_photo('photo');
    $pdo = db(); $pdo->beginTransaction();
    if ($existing) {
        $id = (int)$existing['id'];
        q('UPDATE recipes SET title=?, intro=?, prep_min=?, cook_min=?, servings=?, level=?, tip=?, status=?, photo=? WHERE id=?', [$data['title'], $data['intro'], $data['prep'], $data['cook'], $data['servings'], $data['level'], $data['tip'], $data['status'], $photo ?: $existing['photo'], $id]);
        foreach (['ingredients', 'steps', 'recipe_categories'] as $t) q("DELETE FROM $t WHERE recipe_id = ?", [$id]);
    } else {
        q('INSERT INTO recipes (user_id, title, intro, photo, prep_min, cook_min, servings, level, tip, status, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?)', [$u['id'], $data['title'], $data['intro'], $photo, $data['prep'], $data['cook'], $data['servings'], $data['level'], $data['tip'], $data['status'], now()]);
        $id = (int)$pdo->lastInsertId();
    }
    $pos = 0;
    foreach ((array)($_POST['ing_name'] ?? []) as $i => $name) {
        $name = mb_substr(trim((string)$name), 0, 120); if ($name === '') continue;
        q('INSERT INTO ingredients (recipe_id, position, qty, unit, name) VALUES (?,?,?,?,?)', [$id, $pos++, parse_qty((string)($_POST['ing_qty'][$i] ?? '')), mb_substr(trim((string)($_POST['ing_unit'][$i] ?? '')), 0, 30), $name]);
    }
    $pos = 0;
    foreach ((array)($_POST['step_body'] ?? []) as $i => $body) {
        $body = trim((string)$body); if ($body === '') continue;
        q('INSERT INTO steps (recipe_id, position, title, body, timer_min) VALUES (?,?,?,?,?)', [$id, $pos++, mb_substr(trim((string)($_POST['step_title'][$i] ?? '')), 0, 120), $body, max(0, (int)($_POST['step_timer'][$i] ?? 0))]);
    }
    $cats = array_map('intval', (array)($_POST['cats'] ?? []));
    $new = mb_substr(post('newcat'), 0, 60);
    if ($new !== '') {
        $cid = val('SELECT id FROM categories WHERE LOWER(name) = ?', [mb_strtolower($new)]);
        if (!$cid) { q('INSERT INTO categories (name) VALUES (?)', [$new]); $cid = $pdo->lastInsertId(); }
        $cats[] = (int)$cid;
    }
    foreach (array_unique($cats) as $cid) if (val('SELECT 1 FROM categories WHERE id = ?', [$cid])) q('INSERT INTO recipe_categories (recipe_id, category_id) VALUES (?,?)', [$id, $cid]);
    $pdo->commit();
    return $id;
}

/* ---------- Liste de courses ---------- */

function aisle(string $name): string {
    $n = mb_strtolower($name);
    $map = [
        'Fruits & légumes' => ['pomme', 'citron', 'oignon', 'ail', 'poivron', 'tomate', 'coriandre', 'thym', 'basilic', 'persil', 'carotte', 'courgette', 'salade', 'épinard', 'echalote', 'échalote', 'gingembre', 'menthe', 'champignon', 'aubergine', 'poireau', 'fraise', 'banane', 'orange', 'avocat', 'concombre', 'romarin', 'herbe', 'petits pois', 'piment'],
        'Boucherie & poisson' => ['poulet', 'bœuf', 'boeuf', 'porc', 'lardon', 'jambon', 'saumon', 'cabillaud', 'crevette', 'veau', 'agneau', 'dinde', 'saucisse', 'thon', 'poisson', 'canard'],
        'Crèmerie' => ['œuf', 'oeuf', 'beurre', 'crème', 'creme', 'lait', 'feta', 'parmesan', 'fromage', 'yaourt', 'mozzarella', 'burrata', 'comté', 'ricotta', 'mascarpone', 'chèvre'],
        'Boulangerie' => ['pain', 'baguette', 'brioche', 'pâte feuilletée', 'pâte brisée', 'pâte sablée'],
    ];
    if (str_contains($n, 'lait de coco') || str_contains($n, 'concassée')) return 'Épicerie';
    foreach ($map as $a => $words) foreach ($words as $w) if (str_contains($n, $w)) return $a;
    return 'Épicerie';
}
function shopping(int $me): array {
    $sel = sel_recipes($me);
    $items = [];
    foreach ($sel as $r) {
        $f = $r['want'] / max(1, (int)$r['servings']);
        foreach (rows('SELECT * FROM ingredients WHERE recipe_id = ? ORDER BY position', [$r['id']]) as $i) {
            $key = mb_strtolower(trim($i['name'])) . '|' . mb_strtolower(trim((string)$i['unit']));
            if (!isset($items[$key])) $items[$key] = ['key' => $key, 'name' => $i['name'], 'unit' => $i['unit'], 'qty' => null, 'aisle' => aisle($i['name'])];
            if ($i['qty'] !== null) $items[$key]['qty'] = ($items[$key]['qty'] ?? 0) + $i['qty'] * $f;
        }
    }
    foreach (extras_get($me) as $x) {
        $items['x' . $x['id']] = ['key' => 'x' . $x['id'], 'name' => $x['name'], 'unit' => '', 'qty' => null, 'aisle' => 'Ajoutés à la main', 'extra' => $x['id']];
    }
    $checked = array_flip(checks_get($me));
    $aisles = [];
    foreach ($items as $it) { $it['checked'] = isset($checked[$it['key']]); $aisles[$it['aisle']][] = $it; }
    $order = ['Fruits & légumes', 'Boucherie & poisson', 'Crèmerie', 'Boulangerie', 'Épicerie', 'Ajoutés à la main'];
    uksort($aisles, fn($a, $b) => array_search($a, $order) <=> array_search($b, $order));
    return ['recipes' => $sel, 'aisles' => $aisles, 'total' => count($items), 'done' => count(array_filter($items, fn($i) => isset($checked[$i['key']])))];
}

/* ---------- Ingrédients utilisés à chaque étape ---------- */

function norm_txt(string $s): string {
    $s = mb_strtolower($s);
    $s = strtr($s, ['à'=>'a','â'=>'a','ä'=>'a','á'=>'a','ç'=>'c','é'=>'e','è'=>'e','ê'=>'e','ë'=>'e','î'=>'i','ï'=>'i','í'=>'i','ô'=>'o','ö'=>'o','ó'=>'o','ù'=>'u','û'=>'u','ü'=>'u','ú'=>'u','ÿ'=>'y','œ'=>'oe','æ'=>'ae','’'=>"'"]);
    return trim(preg_replace('/\s+/', ' ', preg_replace("/[^a-z0-9' ]+/", ' ', $s)));
}
/** Mots à chercher dans le texte des étapes pour reconnaître un ingrédient. */
function ingredient_keys(string $name): array {
    $base = norm_txt(preg_replace('/\(.*?\)/u', '', $name));
    if ($base === '') return [];
    $skip = ['de','du','des','d','la','le','les','l','a','au','aux','en','et','frais','fraiche','fraiches','surgele','surgeles','surgelee','surgelees','rape','rapee','rapes','hache','hachee','emince','emincee','moulu','moulue','sec','seche','seches','bio','gros','grosse','petit','petite','petits','petites','entier','entiere','concasse','concassee','concassees','jus','zeste','pincee','botte','gousse','gousses','tranche','tranches'];
    $keys = [$base];
    $words = array_values(array_filter(preg_split("/[ ']+/", $base), fn($w) => strlen($w) >= 3 && !in_array($w, $skip, true)));
    if ($words) $keys[] = $words[0];                                   // nom principal : « basilic » dans « basilic frais »
    if (preg_match("/\b(?:de|d') ?([a-z]{3,})$/", $base, $m) && !in_array($m[1], $skip, true)) $keys[] = $m[1]; // complément : « poulet » dans « cuisses de poulet »
    if (preg_match('/^petits? pois/', $base)) $keys[] = 'petits pois';
    $out = [];
    foreach (array_unique($keys) as $k) {
        $out[] = $k;
        if (str_ends_with($k, 's') || str_ends_with($k, 'x')) $out[] = substr($k, 0, -1); // singulier
        else $out[] = $k . 's';                                                            // pluriel
    }
    return array_unique($out);
}
/** Pour chaque étape (même ordre), la liste des ingrédients qu'elle cite. */
function step_ingredients(array $steps, array $ingredients): array {
    $keys = array_map(fn($i) => ingredient_keys($i['name']), $ingredients);
    $res = [];
    foreach ($steps as $s) {
        $txt = ' ' . norm_txt(($s['title'] ?? '') . ' ' . $s['body']) . ' ';
        if (preg_match('/(?<![a-z])(saler|salez|salee?s?)(?![a-z])/', $txt)) $txt .= ' sel ';
        if (preg_match('/(?<![a-z])(poivrer|poivrez|poivree?s?)(?![a-z])/', $txt)) $txt .= ' poivre ';
        $found = [];
        foreach ($ingredients as $k => $i) {
            foreach ($keys[$k] as $key) {
                if (preg_match('/(?<![a-z])' . preg_quote($key, '/') . '(?![a-z])/', $txt)) { $found[] = $i; break; }
            }
        }
        $res[] = $found;
    }
    return $res;
}

/* ---------- Repas ---------- */

function meal(int $id, int $me): ?array {
    $m = row('SELECT * FROM meals WHERE id = ? AND user_id = ?', [$id, $me]);
    if (!$m) return null;
    $m['recipes'] = rows("SELECT mr.servings AS want, mr.position, r.*, u.name AS author, u.avatar AS author_avatar,
        (SELECT COUNT(*) FROM selections s WHERE s.recipe_id = r.id AND s.user_id = :me2) AS selected
        FROM meal_recipes mr JOIN recipes r ON r.id = mr.recipe_id JOIN users u ON u.id = r.user_id
        WHERE mr.meal_id = :mid AND " . visible_sql() . ' ORDER BY mr.position, r.title', ['mid' => $id, 'me' => $me, 'me2' => $me]);
    foreach ($m['recipes'] as &$r) $r['cats'] = array_column(rows('SELECT c.name FROM categories c JOIN recipe_categories rc ON rc.category_id = c.id WHERE rc.recipe_id = ? ORDER BY c.name', [$r['id']]), 'name');
    return $m;
}
function meals_list(int $me): array {
    $list = rows('SELECT * FROM meals WHERE user_id = ? ORDER BY (meal_date IS NULL), meal_date DESC, created_at DESC', [$me]);
    foreach ($list as &$m) $m['recipes'] = rows("SELECT r.id, r.title, r.photo FROM meal_recipes mr JOIN recipes r ON r.id = mr.recipe_id JOIN users u ON u.id = r.user_id WHERE mr.meal_id = :mid AND " . visible_sql() . ' ORDER BY mr.position', ['mid' => $m['id'], 'me' => $me]);
    return $list;
}
function save_meal(int $me, ?array $existing): int {
    $name = mb_substr(post('name'), 0, 120);
    if ($name === '') { flash('Donne un nom à ton repas.'); redirect($existing ? '/repas/' . $existing['id'] . '/modifier' : '/repas/nouveau'); }
    $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', post('meal_date')) ? post('meal_date') : null;
    $serv = max(1, min(40, (int)post('servings', '4')));
    $pdo = db(); $pdo->beginTransaction();
    if ($existing) {
        $id = (int)$existing['id'];
        $old = array_column(rows('SELECT recipe_id, servings FROM meal_recipes WHERE meal_id = ?', [$id]), 'servings', 'recipe_id');
        q('UPDATE meals SET name = ?, meal_date = ?, servings = ?, note = ? WHERE id = ?', [$name, $date, $serv, post('note'), $id]);
        q('DELETE FROM meal_recipes WHERE meal_id = ?', [$id]);
    } else {
        $old = [];
        q('INSERT INTO meals (user_id, name, meal_date, servings, note, created_at) VALUES (?,?,?,?,?,?)', [$me, $name, $date, $serv, post('note'), now()]);
        $id = (int)$pdo->lastInsertId();
    }
    $pos = 0;
    foreach (array_unique(array_map('intval', (array)($_POST['recettes'] ?? []))) as $rid) {
        $ok = val("SELECT 1 FROM recipes r JOIN users u ON u.id = r.user_id WHERE r.id = :id AND " . visible_sql(), ['id' => $rid, 'me' => $me]);
        if (!$ok) continue;
        $keep = $existing && isset($old[$rid]) && (int)$existing['servings'] === $serv ? (int)$old[$rid] : $serv;
        q('INSERT INTO meal_recipes (meal_id, recipe_id, position, servings) VALUES (?,?,?,?)', [$id, $rid, $pos++, $keep]);
    }
    $pdo->commit();
    return $id;
}
function date_fr(?string $d): string {
    if (!$d) return '';
    $j = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
    $mo = ['', 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    $t = strtotime($d);
    return $j[(int)date('w', $t)] . ' ' . (int)date('j', $t) . ' ' . $mo[(int)date('n', $t)] . (date('Y', $t) !== date('Y') ? ' ' . date('Y', $t) : '');
}

/* Grille des recettes : 2 colonnes (défaut) ou 3, choix mémorisé dans un cookie */
function grid_three(): bool { return ($_COOKIE['grille'] ?? '') === '3'; }
function grid_switch(): string {
    $t = grid_three();
    $b = fn($n, $on, $label, $path) => '<button type="button" class="sq ' . ($on ? '' : 'soft') . '" data-cols="' . $n . '" aria-pressed="' . ($on ? 'true' : 'false') . '" aria-label="' . $label . '" title="' . $label . '"><svg viewBox="0 0 24 24"><path d="' . $path . '"/></svg></button>';
    return '<div class="cols-switch" role="group" aria-label="Taille de la grille">'
        . $b(2, !$t, 'Grille à 2 colonnes', 'M4 4h7v16H4zM13 4h7v16h-7z')
        . $b(3, $t, 'Grille à 3 colonnes', 'M3 4h5v16H3zM9.5 4h5v16h-5zM16 4h5v16h-5z')
        . '</div>';
}

/* ---------- Sélection et courses : en base pour les membres, en session pour les visiteurs ---------- */

const GUEST = ['id' => 0, 'name' => 'Visiteur', 'avatar' => null, 'default_servings' => 4, 'keep_awake' => 1, 'timer_sound' => 1];
const ACCOUNT_REQUEST_TO = 'cetestudio.pro@gmail.com';

/** [id de recette => nombre de personnes] */
function sel_get(int $me): array {
    if ($me) return array_map('intval', array_column(rows('SELECT recipe_id, servings FROM selections WHERE user_id = ?', [$me]), 'servings', 'recipe_id'));
    return array_map('intval', $_SESSION['sel'] ?? []);
}
/** $pers = null retire la recette de la sélection. */
function sel_set(int $me, int $rid, ?int $pers): void {
    if ($pers !== null) $pers = max(1, min(40, $pers));
    if ($me) {
        q('DELETE FROM selections WHERE user_id = ? AND recipe_id = ?', [$me, $rid]);
        if ($pers !== null) q('INSERT INTO selections (user_id, recipe_id, servings) VALUES (?,?,?)', [$me, $rid, $pers]);
    } elseif ($pers === null) unset($_SESSION['sel'][$rid]);
    else $_SESSION['sel'][$rid] = $pers;
}
function sel_recipes(int $me): array {
    $out = [];
    foreach (sel_get($me) as $rid => $want) {
        $r = row('SELECT r.*, u.name AS author, (SELECT COUNT(*) FROM ingredients i WHERE i.recipe_id = r.id) AS n_ing FROM recipes r JOIN users u ON u.id = r.user_id WHERE r.id = :id AND ' . visible_sql(), ['id' => $rid, 'me' => $me]);
        if ($r) { $r['want'] = $want; $out[] = $r; }
    }
    usort($out, fn($a, $b) => strcasecmp($a['title'], $b['title']));
    return $out;
}
function checks_get(int $me): array {
    return $me ? array_column(rows('SELECT item_key FROM shopping_checks WHERE user_id = ?', [$me]), 'item_key') : array_keys($_SESSION['checks'] ?? []);
}
function check_toggle(int $me, string $key): void {
    if (!$me) { if (isset($_SESSION['checks'][$key])) unset($_SESSION['checks'][$key]); else $_SESSION['checks'][$key] = 1; return; }
    if (val('SELECT 1 FROM shopping_checks WHERE user_id = ? AND item_key = ?', [$me, $key])) q('DELETE FROM shopping_checks WHERE user_id = ? AND item_key = ?', [$me, $key]);
    else q('INSERT INTO shopping_checks (user_id, item_key) VALUES (?,?)', [$me, $key]);
}
function checks_clear(int $me): void { if ($me) q('DELETE FROM shopping_checks WHERE user_id = ?', [$me]); else unset($_SESSION['checks']); }
function extras_get(int $me): array {
    if ($me) return rows('SELECT id, name FROM shopping_extra WHERE user_id = ? ORDER BY id', [$me]);
    $o = []; foreach ($_SESSION['extras'] ?? [] as $id => $name) $o[] = ['id' => $id, 'name' => $name]; return $o;
}
function extra_add(int $me, string $name): void {
    if ($me) { q('INSERT INTO shopping_extra (user_id, name) VALUES (?,?)', [$me, $name]); return; }
    $_SESSION['extra_n'] = ($_SESSION['extra_n'] ?? 0) + 1; $_SESSION['extras'][$_SESSION['extra_n']] = $name;
}
function extra_del(int $me, int $id): void {
    if ($me) q('DELETE FROM shopping_extra WHERE user_id = ? AND id = ?', [$me, $id]); else unset($_SESSION['extras'][$id]);
    if ($me) q('DELETE FROM shopping_checks WHERE user_id = ? AND item_key = ?', [$me, 'x' . $id]); else unset($_SESSION['checks']['x' . $id]);
}
/** À la connexion, la sélection faite en visiteur rejoint celle du compte. */
function sel_merge_guest(int $me): void {
    $have = sel_get($me);
    foreach ($_SESSION['sel'] ?? [] as $rid => $pers) if (!isset($have[(int)$rid])) sel_set($me, (int)$rid, (int)$pers);
    unset($_SESSION['sel'], $_SESSION['checks'], $_SESSION['extras'], $_SESSION['extra_n']);
}

/** Envoie la demande de compte par e-mail. Renvoie true si le serveur a accepté le message. */
function send_account_request(string $name, string $email, string $message): bool {
    $host = preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? 'foody.cete.studio');
    $domain = preg_replace('/^foody\./', '', $host);
    $from = 'no-reply@' . $domain;
    $body = "Nouvelle demande de compte sur Foody\n\n"
        . "Prénom : $name\nE-mail : $email\n\n"
        . ($message !== '' ? "Message :\n$message\n\n" : '')
        . "Pour lui ouvrir un compte : connecte-toi sur https://$host, va dans « Moi » puis « Inviter des amis », "
        . "crée un lien d'invitation et envoie-le-lui en répondant à cet e-mail.\n";
    $headers = "From: Foody <$from>\r\nReply-To: $email\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit";
    $subject = '=?UTF-8?B?' . base64_encode("Foody · demande de compte de $name") . '?=';
    return @mail(ACCOUNT_REQUEST_TO, $subject, $body, $headers, '-f' . $from);
}

