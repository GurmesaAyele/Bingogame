<?php
session_start();
require 'includes/db.php';

if(!isset($_SESSION['user_id'])){
    header('Location: login.php');
    exit;
}

// Fetch latest game
$game = $pdo->query("SELECT * FROM games ORDER BY created_at DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);

// Fetch called numbers
$calledNumbers = [];
if($game){
    $stmt = $pdo->prepare("SELECT number FROM game_numbers WHERE game_id=? ORDER BY called_at ASC");
    $stmt->execute([$game['id']]);
    $calledNumbers = $stmt->fetchAll(PDO::FETCH_COLUMN);
}

// Calculate earnings for admin/system_owner
$systemCutPercent = 25;
$systemEarnings = 0;
$winnerEarnings = 0;
if(isset($game['ticket_price']) && isset($game['tickets_sold'])){
    $total = $game['ticket_price'] * $game['tickets_sold'];
    $systemEarnings = ($systemCutPercent/100) * $total;
    $winnerEarnings = $total - $systemEarnings;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ግርም ቢንጎ - Girum Bingo</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>ግርም ቢንጎ</h1>
            <div class="subtitle">Girum Bingo - Amharic Caller</div>
        </header>

        <div class="game-container">
            <div class="bingo-section">
                <div class="bingo-board" id="bingoBoard">
                    <!-- B Column -->
                    <div class="column-header B">ቢ</div>
                    <div class="number-cell B">1</div>
                    <div class="number-cell B">2</div>
                    <div class="number-cell B">3</div>
                    <div class="number-cell B">4</div>
                    <div class="number-cell B">5</div>
                    <div class="number-cell B">6</div>
                    <div class="number-cell B">7</div>
                    <div class="number-cell B">8</div>
                    <div class="number-cell B">9</div>
                    <div class="number-cell B">10</div>
                    <div class="number-cell B">11</div>
                    <div class="number-cell B">12</div>
                    <div class="number-cell B">13</div>
                    <div class="number-cell B">14</div>
                    <div class="number-cell B">15</div>
                    
                    <!-- I Column -->
                    <div class="column-header I">አይ</div>
                    <div class="number-cell I">16</div>
                    <div class="number-cell I">17</div>
                    <div class="number-cell I">18</div>
                    <div class="number-cell I">19</div>
                    <div class="number-cell I">20</div>
                    <div class="number-cell I">21</div>
                    <div class="number-cell I">22</div>
                    <div class="number-cell I">23</div>
                    <div class="number-cell I">24</div>
                    <div class="number-cell I">25</div>
                    <div class="number-cell I">26</div>
                    <div class="number-cell I">27</div>
                    <div class="number-cell I">28</div>
                    <div class="number-cell I">29</div>
                    <div class="number-cell I">30</div>
                    
                    <!-- N Column -->
                    <div class="column-header N">ኤን</div>
                    <div class="number-cell N">31</div>
                    <div class="number-cell N">32</div>
                    <div class="number-cell N">33</div>
                    <div class="number-cell N">34</div>
                    <div class="number-cell N">35</div>
                    <div class="number-cell N">36</div>
                    <div class="number-cell N">37</div>
                    <div class="number-cell N">38</div>
                    <div class="number-cell N">39</div>
                    <div class="number-cell N">40</div>
                    <div class="number-cell N">41</div>
                    <div class="number-cell N">42</div>
                    <div class="number-cell N">43</div>
                    <div class="number-cell N">44</div>
                    <div class="number-cell N">45</div>
                    
                    <!-- G Column -->
                    <div class="column-header G">ጂ</div>
                    <div class="number-cell G">46</div>
                    <div class="number-cell G">47</div>
                    <div class="number-cell G">48</div>
                    <div class="number-cell G">49</div>
                    <div class="number-cell G">50</div>
                    <div class="number-cell G">51</div>
                    <div class="number-cell G">52</div>
                    <div class="number-cell G">53</div>
                    <div class="number-cell G">54</div>
                    <div class="number-cell G">55</div>
                    <div class="number-cell G">56</div>
                    <div class="number-cell G">57</div>
                    <div class="number-cell G">58</div>
                    <div class="number-cell G">59</div>
                    <div class="number-cell G">60</div>
                    
                    <!-- O Column -->
                    <div class="column-header O">ኦ</div>
                    <div class="number-cell O">61</div>
                    <div class="number-cell O">62</div>
                    <div class="number-cell O">63</div>
                    <div class="number-cell O">64</div>
                    <div class="number-cell O">65</div>
                    <div class="number-cell O">66</div>
                    <div class="number-cell O">67</div>
                    <div class="number-cell O">68</div>
                    <div class="number-cell O">69</div>
                    <div class="number-cell O">70</div>
                    <div class="number-cell O">71</div>
                    <div class="number-cell O">72</div>
                    <div class="number-cell O">73</div>
                    <div class="number-cell O">74</div>
                    <div class="number-cell O">75</div>
                </div>
            </div>

            <div class="info-section">
                <div class="info-panel">
                    <div class="bingo-title">BINGO</div>
                    
                    <div class="info-item">
                        <span class="info-label">DRAW:</span>
                        <span class="info-value"><?= $game['id'] ?? 101 ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">PAYOUT:</span>
                        <span class="info-value"><?= number_format($winnerEarnings, 2) ?> Birr</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Pattern:</span>
                        <span class="info-value">1 Line</span>
                    </div>
                    
                    <div class="counter">
                        <span id="totalDrawn"><?= count($calledNumbers) ?></span> / 75
                    </div>
                    
                    <div class="timer">
                        Next number in: <span class="timer-value" id="timerValue">5</span>s
                    </div>
                    
                    <div class="controls">
                        <button id="startBtn"><i class="fas fa-play"></i> ጀምር</button>
                        <button id="pauseBtn"><i class="fas fa-pause"></i> ቆም</button>
                        <button id="restartBtn"><i class="fas fa-redo"></i> እንደገና ጀምር</button>
                    </div>
                </div>
                
                <div class="caller-section">
                    <div class="drawing-container">
                        <div class="drawing-title">Currently Drawing</div>
                        <div class="ball-machine">
                            <div class="called-number" id="lastNumber"><?= end($calledNumbers) ?: 0 ?></div>
                        </div>
                        
                        <div class="amharic-caller" id="amharicCaller">
                            <span class="amharic-letter" id="amharicLetter">-</span>
                            <span class="amharic-number" id="amharicNumber">-</span>
                        </div>
                    </div>
                    
                    <div class="recent-numbers">
                        <div class="recent-title">Recent Numbers</div>
                        <div class="recent-container" id="recentNumbers">
                            <!-- Recent numbers will be added here -->
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Game data
        const letters = {
            'B': { range: [1, 15], amharic: 'ቢ' },
            'I': { range: [16, 30], amharic: 'አይ' },
            'N': { range: [31, 45], amharic: 'ኤን' },
            'G': { range: [46, 60], amharic: 'ጂ' },
            'O': { range: [61, 75], amharic: 'ኦ' }
        };
        
        let calledNumbers = <?= json_encode($calledNumbers) ?>;
        let gameInterval = null;
        let timerInterval = null;
        let isPaused = false;
        const CALL_INTERVAL = 5000; // 5 seconds
        let timeLeft = CALL_INTERVAL / 1000;

        // Update timer display
        function updateTimer() {
            document.getElementById('timerValue').textContent = timeLeft;
        }

        // Update total drawn count
        function updateTotalDrawn() {
            document.getElementById('totalDrawn').textContent = calledNumbers.length;
        }

        // Update recent numbers display
        function updateRecentNumbers() {
            const recentContainer = document.getElementById('recentNumbers');
            recentContainer.innerHTML = '';
            
            // Show last 5 numbers called (most recent first)
            const recent = calledNumbers.slice(-5).reverse();
            
            recent.forEach(num => {
                const recentNum = document.createElement('div');
                recentNum.className = 'recent-number';
                recentNum.textContent = num;
                recentContainer.appendChild(recentNum);
            });
        }

        // Call number with Amharic announcement
        function callNumber(number) {
            let letter = '';
            let amharicLetter = '';
            
            for (const [l, data] of Object.entries(letters)) {
                if (number >= data.range[0] && number <= data.range[1]) {
                    letter = l;
                    amharicLetter = data.amharic;
                    break;
                }
            }
            
            // Update the ball machine display
            document.getElementById('lastNumber').textContent = number;
            
            // Update Amharic caller display (Amharic letter first, then number)
            document.getElementById('amharicLetter').textContent = amharicLetter;
            document.getElementById('amharicNumber').textContent = number;
            
            // Animate the ball machine
            const ballMachine = document.querySelector('.ball-machine');
            ballMachine.style.animation = 'none';
            setTimeout(() => {
                ballMachine.style.animation = 'ballRotate 10s infinite linear';
            }, 10);
            
            // Update recent numbers
            updateRecentNumbers();
            
            // Speak the number in Amharic (optional - would need browser speech synthesis support)
            if ('speechSynthesis' in window) {
                const utterance = new SpeechSynthesisUtterance(`${amharicLetter} ${number}`);
                utterance.lang = 'am-ET';
                utterance.rate = 0.8;
                speechSynthesis.speak(utterance);
            }
        }

        // Draw a new number
        function drawNumber() {
            if (isPaused) return;
            
            let remaining = [];
            for (let i = 1; i <= 75; i++) {
                if (!calledNumbers.includes(i.toString())) {
                    remaining.push(i);
                }
            }
            
            if (remaining.length === 0) {
                clearInterval(gameInterval);
                clearInterval(timerInterval);
                alert("ሁሉም ቁጥሮች ተጫውተዋል!");
                return;
            }
            
            const next = remaining[Math.floor(Math.random() * remaining.length)];
            calledNumbers.push(next.toString());
            
            // Update the board
            document.querySelectorAll('.number-cell').forEach(cell => {
                if (parseInt(cell.textContent) === next) {
                    cell.classList.add('highlighted');
                }
            });
            
            updateTotalDrawn();
            callNumber(next);
            
            // Reset timer
            timeLeft = CALL_INTERVAL / 1000;
            updateTimer();
        }

        // Button event handlers
        document.getElementById('startBtn').onclick = () => {
            if (!gameInterval) {
                isPaused = false;
                gameInterval = setInterval(drawNumber, CALL_INTERVAL);
                
                // Start timer countdown
                timerInterval = setInterval(() => {
                    timeLeft--;
                    updateTimer();
                    if (timeLeft <= 0) {
                        timeLeft = CALL_INTERVAL / 1000;
                    }
                }, 1000);
                
                document.getElementById('startBtn').innerHTML = '<i class="fas fa-play"></i> ቀጥል';
                
                // If no numbers have been called yet, draw the first one immediately
                if (calledNumbers.length === 0) {
                    drawNumber();
                }
            }
        };

        document.getElementById('pauseBtn').onclick = () => {
            isPaused = true;
            if (gameInterval) {
                clearInterval(gameInterval);
                gameInterval = null;
            }
            if (timerInterval) {
                clearInterval(timerInterval);
                timerInterval = null;
            }
        };

        document.getElementById('restartBtn').onclick = () => {
            if (gameInterval) {
                clearInterval(gameInterval);
                gameInterval = null;
            }
            if (timerInterval) {
                clearInterval(timerInterval);
                timerInterval = null;
            }
            
            // Reset the game
            document.querySelectorAll('.number-cell.highlighted').forEach(c => {
                c.classList.remove('highlighted');
            });
            
            calledNumbers = [];
            document.getElementById('lastNumber').textContent = '0';
            document.getElementById('amharicLetter').textContent = '-';
            document.getElementById('amharicNumber').textContent = '-';
            
            timeLeft = CALL_INTERVAL / 1000;
            updateTimer();
            updateTotalDrawn();
            updateRecentNumbers();
            
            isPaused = false;
        };

        // Initialize the game when page loads
        window.onload = function() {
            updateTotalDrawn();
            updateRecentNumbers();
            updateTimer();
            
            // Prevent scrolling
            document.body.style.overflow = 'hidden';
            
            // If there are already called numbers, update the display
            if (calledNumbers.length > 0) {
                const lastNumber = calledNumbers[calledNumbers.length - 1];
                callNumber(parseInt(lastNumber));
            }
        };
    </script>
</body>
</html>