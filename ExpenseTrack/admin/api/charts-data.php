<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/stats.php';
require_admin_api();
json_out(admin_charts((int)($_GET['months'] ?? 6)));
