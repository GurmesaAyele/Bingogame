<?php
// draw_number.php
session_start();
require 'includes/db.php';
if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    echo json_encode(['error'=>'Unauthorized']);
    exit;
}
$uid = $_SESSION['user_id'];
$role = $_SESSION['role'] ?? 'bingo_owner';

$game_id = intval($_POST['game_id'] ?? $_GET['game_id'] ?? 0);
$action = $_POST['action'] ?? null;
if (!$game_id) { echo json_encode(['error'=>'Missing game_id']); exit; }

// Only system_owner or owner of game may draw
$canDraw = false;
if ($role === 'system_owner') $canDraw = true;
else {
    // check if user is owner of game
    $stmt = $pdo->prepare("SELECT g.* FROM games g JOIN bingo_owners bo ON g.owner_id=bo.id WHERE g.id=? AND bo.user_id=?");
    $stmt->execute([$game_id, $uid]);
    if ($stmt->fetch()) $canDraw = true;
}
if (!$canDraw) { echo json_encode(['error'=>'Not authorized to draw for this game']); exit; }

if ($action === 'restart') {
    // delete draws and winners for this game (BE CAREFUL: production should archive instead)
    $pdo->beginTransaction();
    $pdo->prepare("DELETE FROM game_draws WHERE game_id = ?")->execute([$game_id]);
    $pdo->prepare("DELETE FROM winners WHERE game_id = ?")->execute([$game_id]);
    $pdo->commit();
    echo json_encode(['ok'=>true]);
    exit;
}

// normal draw
$pdo->beginTransaction();
try {
    // get drawn numbers
    $stmt = $pdo->prepare("SELECT number_drawn FROM game_draws WHERE game_id = ?");
    $stmt->execute([$game_id]);
    $drawn = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $all = range(1,75);
    $remaining = array_values(array_diff($all, $drawn));
    if (empty($remaining)) {
        $pdo->rollBack();
        echo json_encode(['error'=>'All numbers already drawn']);
        exit;
    }
    $pick = $remaining[array_rand($remaining)];
    $ins = $pdo->prepare("INSERT INTO game_draws (game_id, number_drawn) VALUES (?,?)");
    $ins->execute([$game_id, $pick]);

    // Mark possible automatic winner checks could run here - but we will leave check to separate endpoint
    $pdo->commit();
    echo json_encode(['number'=>$pick]);
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['error'=>$e->getMessage()]);
}
