<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';

date_default_timezone_set('Africa/Tunis');

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Strict',
        'secure' => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
}

/** URL absolue (depuis la racine du site) d'une page de l'application, utilisable depuis /admin aussi. */
function app_url(string $path = ''): string {
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    $dir = preg_replace('#/admin(/api)?$#', '', $dir);
    return $dir . '/' . ltrim($path, '/');
}
function json_out($data, int $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP); exit;
}
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function redirect(string $url) { header('Location: ' . $url); exit; }
function get_str(string $k): string { return (isset($_GET[$k]) && is_string($_GET[$k])) ? $_GET[$k] : ''; }
function post_str(string $k): string { return (isset($_POST[$k]) && is_string($_POST[$k])) ? $_POST[$k] : ''; }

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check(): void {
    $ok = isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string)$_POST['csrf']);
    if (!$ok) { http_response_code(419); exit('Session expirée ou requête invalide (CSRF). Rechargez la page.'); }
}

function flash(?string $type = null, ?string $msg = null): ?array {
    if ($type !== null) { $_SESSION['flash'] = ['type' => $type, 'msg' => $msg]; return null; }
    $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f;
}

function money($n): string { return number_format((float)$n, 3, ',', ' ') . ' DT'; }

function valid_date(string $d): bool {
    $x = DateTime::createFromFormat('Y-m-d', $d);
    return $x && $x->format('Y-m-d') === $d;
}
function parse_amount($v): ?float {
    $v = str_replace([' ', ','], ['', '.'], trim((string)$v));
    if (!preg_match('/^\d{1,9}(\.\d{1,3})?$/', $v)) return null;
    $f = (float)$v;
    return $f > 0 ? $f : null;
}

const MONTHS_FR = ['', 'Janvier','Février','Mars','Avril','Mai','Juin','Juillet','Août','Septembre','Octobre','Novembre','Décembre'];
const MONTHS_SHORT = ['', 'Jan','Fév','Mar','Avr','Mai','Juin','Juil','Août','Sep','Oct','Nov','Déc'];

/** Catégories accessibles à l'utilisateur (prédéfinies + les siennes). */
function user_categories(int $uid): array {
    $s = db()->prepare('SELECT * FROM categories WHERE user_id IS NULL OR user_id = ? ORDER BY name');
    $s->execute([$uid]);
    return $s->fetchAll();
}
/** Retourne la catégorie si elle est prédéfinie ou appartient à l'utilisateur, sinon null. */
function get_category(int $uid, int $cid): ?array {
    $s = db()->prepare('SELECT * FROM categories WHERE id = ? AND (user_id IS NULL OR user_id = ?)');
    $s->execute([$cid, $uid]);
    return $s->fetch() ?: null;
}

/** Totaux revenus/dépenses entre deux dates. */
function totals(int $uid, string $from, string $to): array {
    $s = db()->prepare("SELECT
        COALESCE(SUM(CASE WHEN type='income' THEN amount END),0) AS income,
        COALESCE(SUM(CASE WHEN type='expense' THEN amount END),0) AS expense
        FROM transactions WHERE user_id=? AND transaction_date BETWEEN ? AND ?");
    $s->execute([$uid, $from, $to]);
    return array_map('floatval', $s->fetch());
}
/** Dépenses par catégorie entre deux dates. */
function expenses_by_category(int $uid, string $from, string $to): array {
    $s = db()->prepare("SELECT c.name, c.color, SUM(t.amount) AS total
        FROM transactions t JOIN categories c ON c.id=t.category_id
        WHERE t.user_id=? AND t.type='expense' AND t.transaction_date BETWEEN ? AND ?
        GROUP BY c.id, c.name, c.color ORDER BY total DESC");
    $s->execute([$uid, $from, $to]);
    return $s->fetchAll();
}
/** Série mensuelle (revenus/dépenses/net) entre deux dates, mois vides inclus. */
function monthly_series(int $uid, DateTime $from, DateTime $to): array {
    $s = db()->prepare("SELECT DATE_FORMAT(transaction_date,'%Y-%m') ym,
        SUM(CASE WHEN type='income' THEN amount ELSE 0 END) income,
        SUM(CASE WHEN type='expense' THEN amount ELSE 0 END) expense
        FROM transactions WHERE user_id=? AND transaction_date BETWEEN ? AND ? GROUP BY ym");
    $s->execute([$uid, $from->format('Y-m-d'), $to->format('Y-m-d')]);
    $rows = [];
    foreach ($s->fetchAll() as $r) $rows[$r['ym']] = $r;
    $out = ['labels' => [], 'income' => [], 'expense' => [], 'net' => []];
    $cur = new DateTime($from->format('Y-m-01')); $end = new DateTime($to->format('Y-m-01'));
    while ($cur <= $end) {
        $k = $cur->format('Y-m');
        $i = (float)($rows[$k]['income'] ?? 0); $x = (float)($rows[$k]['expense'] ?? 0);
        $out['labels'][] = MONTHS_SHORT[(int)$cur->format('n')] . ' ' . $cur->format('y');
        $out['income'][] = $i; $out['expense'][] = $x; $out['net'][] = round($i - $x, 3);
        $cur->modify('+1 month');
    }
    return $out;
}
