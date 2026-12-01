<?php
/** Statistiques agrégées de la plateforme (aucun montant ni transaction individuelle n'est exposé). */

function admin_month_keys(int $months): array {
    $out = []; $d = new DateTime('first day of this month'); $d->modify('-' . ($months - 1) . ' months');
    for ($i = 0; $i < $months; $i++) {
        $out[$d->format('Y-m')] = MONTHS_SHORT[(int)$d->format('n')] . ' ' . $d->format('y');
        $d->modify('+1 month');
    }
    return $out;
}
function pct_change(float $cur, float $prev): ?float { return $prev > 0 ? round(($cur - $prev) / $prev * 100, 1) : null; }

function admin_stats(): array {
    $pdo = db();
    $thisStart = date('Y-m-01'); $nextStart = date('Y-m-01', strtotime('first day of next month'));
    $prevStart = date('Y-m-01', strtotime('first day of last month'));
    $one = function (string $sql, array $p = []) use ($pdo) { $s = $pdo->prepare($sql); $s->execute($p); return (int)$s->fetchColumn(); };

    $total = $one('SELECT COUNT(*) FROM users');
    $totalPrev = $one('SELECT COUNT(*) FROM users WHERE created_at < ?', [$thisStart]);
    $newMonth = $one('SELECT COUNT(*) FROM users WHERE created_at >= ? AND created_at < ?', [$thisStart, $nextStart]);
    $newPrev = $one('SELECT COUNT(*) FROM users WHERE created_at >= ? AND created_at < ?', [$prevStart, $thisStart]);
    $active = $one("SELECT COUNT(*) FROM users WHERE status='active'");
    $disabled = $total - $active;
    $txTotal = $one('SELECT COUNT(*) FROM transactions');
    $txMonth = $one('SELECT COUNT(*) FROM transactions WHERE transaction_date >= ? AND transaction_date < ?', [$thisStart, $nextStart]);
    $txPrev = $one('SELECT COUNT(*) FROM transactions WHERE transaction_date >= ? AND transaction_date < ?', [$prevStart, $thisStart]);
    $newToday = $one('SELECT COUNT(*) FROM users WHERE DATE(created_at) = CURDATE()');

    $notifs = [];
    if ($newToday > 0) $notifs[] = ['type' => 'info', 'text' => $newToday . ' nouvelle' . ($newToday > 1 ? 's' : '') . ' inscription' . ($newToday > 1 ? 's' : '') . ' aujourd\'hui.'];
    if ($disabled > 0) $notifs[] = ['type' => 'warn', 'text' => $disabled . ' compte' . ($disabled > 1 ? 's' : '') . ' désactivé' . ($disabled > 1 ? 's' : '') . ' actuellement.'];
    if ($newMonth === 0 && $total > 0) $notifs[] = ['type' => 'warn', 'text' => 'Aucune inscription ce mois-ci pour le moment.'];

    return [
        'total_users' => $total, 'total_users_prev' => $totalPrev, 'total_users_change' => pct_change($total, $totalPrev),
        'active_users' => $active, 'disabled_users' => $disabled, 'active_pct' => $total ? round($active / $total * 100, 1) : 0,
        'new_month' => $newMonth, 'new_prev' => $newPrev, 'new_change' => pct_change($newMonth, $newPrev),
        'tx_total' => $txTotal, 'tx_month' => $txMonth, 'tx_prev' => $txPrev, 'tx_change' => pct_change($txMonth, $txPrev),
        'notifications' => $notifs,
    ];
}

function admin_charts(int $months = 6): array {
    $months = max(2, min(24, $months));
    $pdo = db(); $keys = admin_month_keys($months);
    $start = array_key_first($keys) . '-01'; $end = date('Y-m-t');

    // Utilisateurs
    $s = $pdo->prepare('SELECT COUNT(*) FROM users WHERE created_at < ?'); $s->execute([$start]); $running = (int)$s->fetchColumn();
    $s = $pdo->prepare("SELECT DATE_FORMAT(created_at,'%Y-%m') ym, COUNT(*) n FROM users WHERE created_at >= ? GROUP BY ym"); $s->execute([$start]);
    $newBy = array_column($s->fetchAll(), 'n', 'ym');
    $growth = ['labels' => array_values($keys), 'new' => [], 'total' => []];
    foreach ($keys as $k => $_) { $n = (int)($newBy[$k] ?? 0); $running += $n; $growth['new'][] = $n; $growth['total'][] = $running; }

    // Transactions (nombre) par mois et par type
    $s = $pdo->prepare("SELECT DATE_FORMAT(transaction_date,'%Y-%m') ym, type, COUNT(*) n FROM transactions WHERE transaction_date BETWEEN ? AND ? GROUP BY ym, type");
    $s->execute([$start, $end]); $txBy = [];
    foreach ($s->fetchAll() as $r) $txBy[$r['ym']][$r['type']] = (int)$r['n'];
    $tx = ['labels' => array_values($keys), 'income' => [], 'expense' => []];
    foreach ($keys as $k => $_) { $tx['income'][] = $txBy[$k]['income'] ?? 0; $tx['expense'][] = $txBy[$k]['expense'] ?? 0; }

    // Répartition des comptes
    $s = $pdo->query("SELECT status, COUNT(*) n FROM users GROUP BY status"); $st = array_column($s->fetchAll(), 'n', 'status');
    $dist = ['labels' => ['Actifs', 'Désactivés'], 'data' => [(int)($st['active'] ?? 0), (int)($st['disabled'] ?? 0)]];

    // Catégories de dépenses les plus utilisées
    $s = $pdo->prepare("SELECT c.name, c.color, COUNT(*) n FROM transactions t JOIN categories c ON c.id=t.category_id
        WHERE t.type='expense' AND t.transaction_date BETWEEN ? AND ? GROUP BY c.id, c.name, c.color ORDER BY n DESC, c.name LIMIT 8");
    $s->execute([$start, $end]); $cr = $s->fetchAll();
    $cats = ['labels' => array_column($cr, 'name'), 'data' => array_map('intval', array_column($cr, 'n')), 'colors' => array_column($cr, 'color')];

    // Activité mensuelle : utilisateurs distincts ayant enregistré des transactions + volume de transactions
    $s = $pdo->prepare("SELECT DATE_FORMAT(transaction_date,'%Y-%m') ym, COUNT(DISTINCT user_id) u, COUNT(*) n FROM transactions WHERE transaction_date BETWEEN ? AND ? GROUP BY ym");
    $s->execute([$start, $end]); $ab = [];
    foreach ($s->fetchAll() as $r) $ab[$r['ym']] = $r;
    $act = ['labels' => array_values($keys), 'users' => [], 'transactions' => []];
    foreach ($keys as $k => $_) { $act['users'][] = (int)($ab[$k]['u'] ?? 0); $act['transactions'][] = (int)($ab[$k]['n'] ?? 0); }

    $s = $pdo->prepare('SELECT COUNT(DISTINCT user_id) FROM transactions WHERE transaction_date BETWEEN ? AND ?'); $s->execute([$start, $end]);
    $activePeriod = (int)$s->fetchColumn();
    $incomeN = array_sum($tx['income']); $expenseN = array_sum($tx['expense']);
    $peak = $act['transactions'] ? array_search(max($act['transactions']), $act['transactions']) : null;

    return ['months' => $months, 'growth' => $growth, 'tx' => $tx, 'distribution' => $dist, 'categories' => $cats, 'activity' => $act,
        'kpis' => ['tx_period' => $incomeN + $expenseN, 'income_n' => $incomeN, 'expense_n' => $expenseN, 'active_period' => $activePeriod,
            'avg_per_user' => $activePeriod ? round(($incomeN + $expenseN) / $activePeriod, 1) : 0,
            'new_period' => array_sum($growth['new']), 'peak_month' => ($peak !== null && max($act['transactions']) > 0) ? $act['labels'][$peak] : null]];
}
