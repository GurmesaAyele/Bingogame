<?php
// api_mark_card.php
session_start();
require 'includes/db.php';
if (!isset($_SESSION['user_id'])) { echo json_encode(['error'=>'Unauthorized']); exit; }

$card_code = trim($_POST['card_code'] ?? '');
$number = intval($_POST['number'] ?? 0);
if ($card_code==='' || $number < 1 || $number > 75) { echo json_encode(['error'=>'Invalid input']); exit; }

// find card
$stmt = $pdo->prepare("SELECT * FROM cards WHERE card_code = ?");
$stmt->execute([$card_code]);
$card = $stmt->fetch();
if (!$card) { echo json_encode(['error'=>'Card not found']); exit; }

// mark number
try {
    $ins = $pdo->prepare("INSERT INTO card_marks (card_id, number) VALUES (?,?)");
    $ins->execute([$card['id'], $number]);
    echo json_encode(['message'=>'Marked']);
} catch (PDOException $e) {
    echo json_encode(['error'=>'Number already marked on this card.']);
}
