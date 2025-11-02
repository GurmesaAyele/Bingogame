<?php
// api_register_card.php
session_start();
require 'includes/db.php';
if (!isset($_SESSION['user_id'])) { echo json_encode(['error'=>'Unauthorized']); exit; }
$uid = $_SESSION['user_id'];
$role = $_SESSION['role'] ?? 'bingo_owner';

$game_id = intval($_POST['game_id'] ?? 0);
$card_code = trim($_POST['card_code'] ?? '');
$owner_name = trim($_POST['owner_name'] ?? null);
$ticket_price = floatval($_POST['ticket_price'] ?? 0);

if (!$game_id || $card_code==='') { echo json_encode(['error'=>'Missing inputs']); exit; }

// determine owner_id
if ($role === 'system_owner') {
    // if system_owner, game owner is used
    $stmt = $pdo->prepare("SELECT owner_id FROM games WHERE id = ?");
    $stmt->execute([$game_id]);
    $g = $stmt->fetch();
    $owner_id = $g ? $g['owner_id'] : null;
} else {
    $stmt = $pdo->prepare("SELECT bo.id AS owner_id FROM bingo_owners bo JOIN users u ON bo.user_id = u.id WHERE u.id = ?");
    $stmt->execute([$uid]);
    $owner = $stmt->fetch();
    $owner_id = $owner ? $owner['owner_id'] : null;
}
if (!$owner_id) { echo json_encode(['error'=>'Owner not found']); exit; }

// insert card
try {
    $ins = $pdo->prepare("INSERT INTO cards (game_id, card_code, owner_name) VALUES (?,?,?)");
    $ins->execute([$game_id, $card_code, $owner_name]);
    $card_id = $pdo->lastInsertId();

    // record transaction sale
    if ($ticket_price > 0) {
        $t = $pdo->prepare("INSERT INTO transactions (owner_id, game_id, type, amount, description) VALUES (?,?,?,?,?)");
        $t->execute([$owner_id, $game_id, 'sale', $ticket_price, "Card sale: $card_code"]);
    }

    echo json_encode(['card_id'=>$card_id]);
} catch (PDOException $e) {
    echo json_encode(['error'=>'Card code already exists for this game or DB error.']);
}
