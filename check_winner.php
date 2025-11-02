<?php
// check_winner.php
require 'includes/db.php';
$game_id = intval($_GET['game_id'] ?? 0);
$card_code = trim($_GET['card_code'] ?? '');
if (!$game_id || $card_code === '') { echo json_encode(['is_winner'=>false]); exit; }

// get game
$stmt = $pdo->prepare("SELECT * FROM games WHERE id = ?");
$stmt->execute([$game_id]);
$game = $stmt->fetch();
if (!$game) { echo json_encode(['is_winner'=>false]); exit; }

// get draws
$stmt = $pdo->prepare("SELECT number_drawn FROM game_draws WHERE game_id = ?");
$stmt->execute([$game_id]);
$draws = $stmt->fetchAll(PDO::FETCH_COLUMN);

// get card
$stmt = $pdo->prepare("SELECT * FROM cards WHERE card_code = ? AND game_id = ?");
$stmt->execute([$card_code, $game_id]);
$card = $stmt->fetch();
if (!$card) { echo json_encode(['is_winner'=>false]); exit; }

// get card marks (numbers player physically marked)
$stmt = $pdo->prepare("SELECT number FROM card_marks WHERE card_id = ?");
$stmt->execute([$card['id']]);
$marks = $stmt->fetchAll(PDO::FETCH_COLUMN);

// For simple approach: check Full House (all marked numbers present in draws)
// i.e. if ALL drawn numbers that appear on this card are marked and all numbers on card have been drawn and marked
// BUT because we don't store the complete printed numbers of a physical card, we'll consider winner if all numbers that have been drawn and belong to this card are marked AND total distinct drawn numbers equals some threshold: 
// - For practical physical card check, the owner manually confirms; we will implement a check: if card_marks contains at least one full row or full house checked by pattern stored in 'pattern' column. Since we don't have printed card layout, we'll use FULL HOUSE: user must have all drawn numbers (1..75) marked - unrealistic.
// Simpler: we'll define winner as when the card has marked numbers that match the count of drawn numbers equal to 25 (for example, if they mark 25 numbers) -> but better: we will check if ALL drawn numbers are present in marks (i.e., player marked each drawn number).
// This means the owner is responsible to mark only correct numbers.

$drawn_set = array_unique($draws);
$marks_set = array_unique($marks);

// check if marks_set contains all drawn numbers (i.e., every drawn number is marked on this card)
$missing = array_diff($drawn_set, $marks_set);
$is_winner = count($drawn_set) > 0 && count($missing) === 0;

// prize calculation: compute total sales for the game
$stmt = $pdo->prepare("SELECT SUM(amount) as total_sales FROM transactions WHERE game_id = ? AND type = 'sale'");
$stmt->execute([$game_id]);
$row = $stmt->fetch();
$total_sales = floatval($row['total_sales'] ?? 0.0);

// gross prize: all sales (simple model). System cut:
$system_pct = floatval($game['system_cut_pct'] ?? 25.0);
$system_cut = round($total_sales * ($system_pct/100), 2);
$net_prize = round($total_sales - $system_cut, 2);

if ($is_winner) {
    // record winner if not already recorded
    $stmt = $pdo->prepare("SELECT id FROM winners WHERE game_id = ? AND card_id = ?");
    $stmt->execute([$game_id, $card['id']]);
    if (!$stmt->fetch()) {
        $ins = $pdo->prepare("INSERT INTO winners (game_id, card_id, winner_name, gross_prize, system_cut, net_prize, confirmed_by_owner, confirmed_by_system) VALUES (?,?,?,?,?,?,0,0)");
        $ins->execute([$game_id, $card['id'], $card['owner_name'], $total_sales, $system_cut, $net_prize]);
        // record transactions
        // system commission
        $pdo->prepare("INSERT INTO transactions (owner_id, game_id, type, amount, description) VALUES (?,?,?,?,?)")
            ->execute([null, $game_id, 'commission', $system_cut, 'System commission for game '.$game_id]);
        // payout
        // find owner_id
        $stmt2 = $pdo->prepare("SELECT owner_id FROM games WHERE id = ?");
        $stmt2->execute([$game_id]);
        $g2 = $stmt2->fetch();
        $owner_id = $g2 ? $g2['owner_id'] : null;
        $pdo->prepare("INSERT INTO transactions (owner_id, game_id, type, amount, description) VALUES (?,?,?,?,?)")
            ->execute([$owner_id, $game_id, 'payout', $net_prize, 'Payout to winner for game '.$game_id]);
    }
}

echo json_encode([
    'is_winner' => $is_winner ? true : false,
    'winner_name' => $card['owner_name'],
    'gross_prize' => $total_sales,
    'system_cut' => $system_cut,
    'net_prize' => $net_prize,
    'draw_count' => count($drawn_set),
    'marks_count' => count($marks_set)
]);
