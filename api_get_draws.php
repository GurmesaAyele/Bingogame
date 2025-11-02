<?php
// api_get_draws.php
require 'includes/db.php';
$game_id = intval($_GET['game_id'] ?? 0);
if (!$game_id) { echo json_encode(['draws'=>[]]); exit; }
$stmt = $pdo->prepare("SELECT number_drawn, drawn_at FROM game_draws WHERE game_id = ? ORDER BY drawn_at ASC");
$stmt->execute([$game_id]);
$draws = $stmt->fetchAll();
echo json_encode(['draws'=>$draws]);
