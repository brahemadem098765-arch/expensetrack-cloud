<?php
require_once __DIR__ . '/../../includes/auth.php';

/** Page admin : session valide + compte actif + rôle admin vérifié côté serveur (base de données). */
function require_admin(): array {
    $u = require_login();
    if (!is_admin($u)) {
        http_response_code(403);
        echo '<!DOCTYPE html><meta charset="utf-8"><title>Accès refusé</title><body style="font-family:sans-serif;text-align:center;padding:12vh 20px;color:#0f172a">'
           . '<h1>403 — Accès refusé</h1><p>Cette zone est réservée aux administrateurs.</p><p><a href="' . e(app_url('dashboard.php')) . '">Retour au dashboard</a></p></body>';
        exit;
    }
    return $u;
}
/** Endpoint JSON admin : répond 401/403 en JSON. */
function require_admin_api(): array {
    $u = current_user();
    if (!$u) json_out(['error' => 'Non authentifié'], 401);
    if (!is_admin($u)) json_out(['error' => 'Accès refusé'], 403);
    return $u;
}
