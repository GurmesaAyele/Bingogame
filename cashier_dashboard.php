<?php
session_start();
require 'includes/db.php';

// Check if user is logged in as cashier
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'cashier') {
    header('Location: login.php');
    exit;
}

// Fetch user data
$user_id = $_SESSION['user_id'];
$user_stmt = $pdo->prepare("SELECT username, phone, package_balance FROM users WHERE id = ?");
$user_stmt->execute([$user_id]);
$user = $user_stmt->fetch(PDO::FETCH_ASSOC);

// Handle game actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['start_game'])) {
        // Start game logic
        $bet_amount = $_POST['bet_amount'];
        $system_cut = $_POST['system_cut'];
        $selected_cards = $_POST['selected_cards'] ?? [];
        
        // Game start logic here
        $_SESSION['game_started'] = true;
        $_SESSION['current_bet'] = $bet_amount;
        $_SESSION['system_cut'] = $system_cut;
        $_SESSION['selected_cards'] = $selected_cards;
    }
    
    if (isset($_POST['reset_game'])) {
        // Reset game logic
        unset($_SESSION['game_started']);
        unset($_SESSION['current_bet']);
        unset($_SESSION['system_cut']);
        unset($_SESSION['selected_cards']);
    }
}

// Generate cards data (1-120)
$cards = [];
for ($i = 1; $i <= 120; $i++) {
    $cards[$i] = [
        'number' => $i,
        'registered' => rand(0, 1), // Random registration status for demo
        'playing' => in_array($i, $_SESSION['selected_cards'] ?? [])
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cashier Dashboard - Bingo System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="cashier_style.css">
</head>
<body>
    <div class="cashier-container">
        <!-- Sidebar -->
        <div class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <button class="sidebar-toggle" onclick="toggleSidebar()">
                    <i class="fas fa-bars"></i>
                </button>
                <h2>Bingo Cashier</h2>
            </div>
            <div class="sidebar-menu">
                <a href="#" class="menu-item active">
                    <i class="fas fa-gamepad"></i>
                    <span>Game Dashboard</span>
                </a>
                <a href="#" class="menu-item">
                    <i class="fas fa-history"></i>
                    <span>Game History</span>
                </a>
                <a href="#" class="menu-item">
                    <i class="fas fa-users"></i>
                    <span>Players</span>
                </a>
                <a href="#" class="menu-item">
                    <i class="fas fa-chart-bar"></i>
                    <span>Reports</span>
                </a>
                <a href="#" class="menu-item">
                    <i class="fas fa-cog"></i>
                    <span>Settings</span>
                </a>
                <a href="logout.php" class="menu-item">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Top Header -->
            <div class="top-header">
                <h1>Bingo Game Dashboard</h1>
                <div class="user-info">
                    <div class="user-avatar">
                        <?= strtoupper(substr($user['username'], 0, 2)) ?>
                    </div>
                    <span>Welcome, <?= htmlspecialchars($user['username']) ?></span>
                </div>
            </div>

            <!-- Game Area -->
            <div class="game-area">
                <!-- Cards Section -->
                <div class="cards-section">
                    <h2 class="section-title">Bingo Cards (1-120)</h2>
                    <div class="cards-grid" id="cardsGrid">
                        <?php foreach ($cards as $card): ?>
                            <div class="card-number <?= $card['playing'] ? 'playing' : ($card['registered'] ? 'registered' : 'not-registered') ?>"
                                 data-card="<?= $card['number'] ?>"
                                 onclick="selectCard(<?= $card['number'] ?>)">
                                <?= $card['number'] ?>
                                <div class="card-badge">
                                    <i class="fas <?= $card['registered'] ? 'fa-check' : 'fa-times' ?>"></i>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Control Panel -->
                <div class="control-panel">
                    <!-- Balance Section -->
                    <div class="balance-section">
                        <div class="control-label">
                            <i class="fas fa-wallet"></i>
                            Available Balance
                        </div>
                        <div class="balance-amount <?= $_SESSION['balance_hidden'] ?? true ? 'balance-hidden' : '' ?>" id="balanceAmount">
                            <?= number_format($user['package_balance'], 2) ?> Birr
                        </div>
                        <button class="toggle-balance" onclick="toggleBalance()">
                            <i class="fas fa-eye<?= $_SESSION['balance_hidden'] ?? true ? '' : '-slash' ?>"></i>
                            <?= $_SESSION['balance_hidden'] ?? true ? 'Show Balance' : 'Hide Balance' ?>
                        </button>
                    </div>

                    <!-- Control Grid -->
                    <div class="control-grid">
                        <!-- Bet Amount -->
                        <div class="control-group">
                            <label class="control-label">
                                <i class="fas fa-coins"></i>
                                Bet Amount
                            </label>
                            <select class="form-control" id="betAmount" onchange="updateCustomBet()">
                                <option value="10">10 Birr</option>
                                <option value="20">20 Birr</option>
                                <option value="30">30 Birr</option>
                                <option value="50">50 Birr</option>
                                <option value="100">100 Birr</option>
                                <option value="custom">Custom Amount</option>
                            </select>
                            <input type="number" class="form-control" id="customBet" placeholder="Enter custom amount" style="display: none;" min="1">
                        </div>

                        <!-- System Cut -->
                        <div class="control-group">
                            <label class="control-label">
                                <i class="fas fa-percentage"></i>
                                System Cut (%)
                            </label>
                            <select class="form-control" id="systemCut">
                                <option value="10">10%</option>
                                <option value="20">20%</option>
                                <option value="25" selected>25%</option>
                                <option value="30">30%</option>
                                <option value="custom">Custom %</option>
                            </select>
                            <input type="number" class="form-control" id="customCut" placeholder="Enter custom %" style="display: none;" min="1" max="100">
                        </div>

                        <!-- Selected Cards -->
                        <div class="control-group">
                            <label class="control-label">
                                <i class="fas fa-layer-group"></i>
                                Selected Cards
                            </label>
                            <div class="form-control" id="selectedCardsDisplay">
                                No cards selected
                            </div>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="action-buttons">
                        <button class="btn btn-primary" onclick="openStartModal()">
                            <i class="fas fa-play"></i>
                            Start Game
                        </button>
                        <button class="btn btn-warning" onclick="resetGame()">
                            <i class="fas fa-redo"></i>
                            Reset Game
                        </button>
                        <button class="btn btn-success" onclick="registerCards()">
                            <i class="fas fa-user-plus"></i>
                            Register Cards
                        </button>
                    </div>
                </div>

                <!-- Contact Section -->
                <div class="contact-section">
                    <a href="tel:+251916970942" class="contact-link">
                        <i class="fas fa-phone"></i>
                        Contact System Owner: +251 916 970 942
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Start Game Modal -->
    <div class="modal" id="startModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">Start Bingo Game</h2>
                <p class="modal-subtitle">Confirm game settings before starting</p>
            </div>
            <div class="modal-body">
                <div class="bingo-image">
                    BINGO
                </div>
                <div class="round-number">
                    Round #<?= rand(1000, 9999) ?>
                </div>
                <div class="good-luck">
                    Good Luck! 🍀
                </div>
                
                <div style="text-align: left; margin: 20px 0;">
                    <p><strong>Game Details:</strong></p>
                    <p>Bet Amount: <span id="modalBetAmount">0</span> Birr</p>
                    <p>System Cut: <span id="modalSystemCut">0</span>%</p>
                    <p>Selected Cards: <span id="modalSelectedCards">0</span></p>
                    <p>Potential Win: <span id="modalPotentialWin">0</span> Birr</p>
                </div>

                <div class="modal-actions">
                    <button class="btn btn-danger" onclick="closeStartModal()">
                        <i class="fas fa-times"></i>
                        Cancel
                    </button>
                    <button class="btn btn-warning" onclick="showReport()">
                        <i class="fas fa-chart-bar"></i>
                        Report
                    </button>
                    <button class="btn btn-primary" onclick="confirmStartGame()">
                        <i class="fas fa-play"></i>
                        Start Game
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Global variables
        let selectedCards = new Set();
        let balanceHidden = <?= ($_SESSION['balance_hidden'] ?? true) ? 'true' : 'false' ?>;
        let currentBet = 10;
        let systemCut = 25;

        // Sidebar toggle
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('expanded');
        }

        // Balance visibility toggle
        function toggleBalance() {
            const balanceElement = document.getElementById('balanceAmount');
            const toggleButton = document.querySelector('.toggle-balance');
            
            balanceHidden = !balanceHidden;
            balanceElement.classList.toggle('balance-hidden', balanceHidden);
            
            toggleButton.innerHTML = balanceHidden ? 
                '<i class="fas fa-eye"></i> Show Balance' : 
                '<i class="fas fa-eye-slash"></i> Hide Balance';
        }

        // Card selection
        function selectCard(cardNumber) {
            const cardElement = document.querySelector(`[data-card="${cardNumber}"]`);
            
            if (cardElement.classList.contains('not-registered')) {
                alert('This card is not registered! Please register the card first.');
                return;
            }

            if (selectedCards.has(cardNumber)) {
                selectedCards.delete(cardNumber);
                cardElement.classList.remove('playing');
            } else {
                selectedCards.add(cardNumber);
                cardElement.classList.add('playing');
            }

            updateSelectedCardsDisplay();
        }

        // Update selected cards display
        function updateSelectedCardsDisplay() {
            const display = document.getElementById('selectedCardsDisplay');
            if (selectedCards.size === 0) {
                display.textContent = 'No cards selected';
            } else {
                display.textContent = `Selected: ${Array.from(selectedCards).join(', ')}`;
            }
        }

        // Bet amount handling
        function updateCustomBet() {
            const betSelect = document.getElementById('betAmount');
            const customBet = document.getElementById('customBet');
            
            if (betSelect.value === 'custom') {
                customBet.style.display = 'block';
                customBet.focus();
            } else {
                customBet.style.display = 'none';
                currentBet = parseInt(betSelect.value);
            }
        }

        // System cut handling
        document.getElementById('systemCut').addEventListener('change', function() {
            const cutSelect = this;
            const customCut = document.getElementById('customCut');
            
            if (cutSelect.value === 'custom') {
                customCut.style.display = 'block';
                customCut.focus();
            } else {
                customCut.style.display = 'none';
                systemCut = parseInt(cutSelect.value);
            }
        });

        // Custom bet input
        document.getElementById('customBet').addEventListener('input', function() {
            currentBet = parseInt(this.value) || 0;
        });

        // Custom cut input
        document.getElementById('customCut').addEventListener('input', function() {
            systemCut = parseInt(this.value) || 25;
        });

        // Start game modal
        function openStartModal() {
            if (selectedCards.size === 0) {
                alert('Please select at least one card to start the game!');
                return;
            }

            if (currentBet <= 0) {
                alert('Please set a valid bet amount!');
                return;
            }

            // Update modal details
            document.getElementById('modalBetAmount').textContent = currentBet;
            document.getElementById('modalSystemCut').textContent = systemCut;
            document.getElementById('modalSelectedCards').textContent = selectedCards.size;
            
            const potentialWin = currentBet * selectedCards.size * (1 - systemCut/100);
            document.getElementById('modalPotentialWin').textContent = potentialWin.toFixed(2);

            document.getElementById('startModal').style.display = 'flex';
        }

        function closeStartModal() {
            document.getElementById('startModal').style.display = 'none';
        }

        function confirmStartGame() {
            // Here you would typically send an AJAX request to start the game
            alert(`Game started with ${selectedCards.size} cards, bet ${currentBet} Birr, system cut ${systemCut}%`);
            closeStartModal();
            
            // Show game started notification
            showNotification('Game started successfully!', 'success');
        }

        // Reset game
        function resetGame() {
            selectedCards.clear();
            document.querySelectorAll('.card-number.playing').forEach(card => {
                card.classList.remove('playing');
            });
            updateSelectedCardsDisplay();
            showNotification('Game reset successfully!', 'info');
        }

        // Register cards
        function registerCards() {
            // This would typically open a registration modal
            alert('Card registration feature would open here');
        }

        // Show report
        function showReport() {
            alert('Game report feature would open here');
        }

        // Notification system
        function showNotification(message, type = 'info') {
            // Create notification element
            const notification = document.createElement('div');
            notification.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                padding: 15px 20px;
                background: ${type === 'success' ? '#4ade80' : type === 'error' ? '#f87171' : '#fbbf24'};
                color: white;
                border-radius: 10px;
                box-shadow: 0 5px 15px rgba(0,0,0,0.2);
                z-index: 3000;
                animation: slideIn 0.3s ease;
            `;
            notification.textContent = message;
            
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.remove();
            }, 3000);
        }

        // Close modal when clicking outside
        document.getElementById('startModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeStartModal();
            }
        });

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            updateSelectedCardsDisplay();
        });
    </script>
</body>
</html>