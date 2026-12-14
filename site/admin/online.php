<?php
declare(strict_types=1);
require __DIR__ . '/../inc/admin.php';
header('Content-Type: application/json; charset=utf-8');
if (empty($_SESSION['uid'])) { http_response_code(401); echo '{}'; exit; }
$st = db()->prepare('SELECT COUNT(*) FROM presenca WHERE visto_em > ?');
$st->execute([time() - 90]);
echo json_encode(['online' => (int)$st->fetchColumn()]);
