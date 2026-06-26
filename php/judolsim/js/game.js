// Game JavaScript for Casino Simulator

class CasinoGame {
    constructor() {
        this.audio = {
            spin: new Audio('assets/sounds/spin.mp3'),
            win: new Audio('assets/sounds/win.mp3'),
            jackpot: new Audio('assets/sounds/jackpot.mp3'),
            click: new Audio('assets/sounds/click.mp3')
        };
        
        this.symbols = ['🍒', '⭐', '🔔', '7️⃣', '💎'];
        this.isSpinning = false;
        
        this.init();
    }
    
    init() {
        // Set volume
        Object.values(this.audio).forEach(sound => {
            sound.volume = 0.5;
        });
        
        // Initialize event listeners
        this.bindEvents();
    }
    
    bindEvents() {
        // Bet buttons
        document.querySelectorAll('.bet-button').forEach(button => {
            button.addEventListener('click', (e) => this.handleBetClick(e));
        });
        
        // Spin button
        const spinBtn = document.getElementById('spinButton');
        if (spinBtn) {
            spinBtn.addEventListener('click', (e) => this.handleSpin(e));
        }
        
        // Buy chip buttons
        document.querySelectorAll('.buy-chip').forEach(button => {
            button.addEventListener('click', (e) => this.handleBuyChip(e));
        });
    }
    
    handleBetClick(e) {
        this.playSound('click');
        const bet = e.target.dataset.bet;
        document.getElementById('customBet').value = bet;
    }
    
    handleSpin(e) {
        if (this.isSpinning) return;
        
        const betInput = document.getElementById('customBet');
        const bet = parseInt(betInput.value);
        const maxBet = parseInt(betInput.max);
        const minBet = parseInt(betInput.min);
        
        if (bet < minBet || bet > maxBet) {
            this.showAlert(`Taruhan harus antara ${minBet.toLocaleString('id-ID')} dan ${maxBet.toLocaleString('id-ID')}`, 'danger');
            return;
        }
        
        this.isSpinning = true;
        this.startSpinAnimation();
        this.playSound('spin');
        
        // Disable spin button during animation
        e.target.disabled = true;
        e.target.innerHTML = '<i class="fas fa-spinner fa-spin"></i> SPINNING...';
        
        // Simulate spin delay
        setTimeout(() => {
            this.stopSpinAnimation();
            this.processSpinResult(bet);
            
            // Re-enable spin button
            e.target.disabled = false;
            e.target.innerHTML = '<i class="fas fa-redo"></i> SPIN!';
            this.isSpinning = false;
        }, 2000);
    }
    
    startSpinAnimation() {
        const reels = document.querySelectorAll('.reel');
        reels.forEach((reel, index) => {
            reel.classList.add('spinning');
            
            // Change symbols rapidly during spin
            let spinCount = 0;
            const spinInterval = setInterval(() => {
                reel.textContent = this.getRandomSymbol();
                spinCount++;
                
                if (spinCount > 20) {
                    clearInterval(spinInterval);
                }
            }, 50);
            
            // Store interval ID for cleanup
            reel.dataset.spinInterval = spinInterval;
        });
    }
    
    stopSpinAnimation() {
        const reels = document.querySelectorAll('.reel');
        reels.forEach(reel => {
            reel.classList.remove('spinning');
            
            // Clear spin interval
            if (reel.dataset.spinInterval) {
                clearInterval(parseInt(reel.dataset.spinInterval));
                delete reel.dataset.spinInterval;
            }
            
            // Set final symbol
            reel.textContent = this.getRandomSymbol();
        });
    }
    
    getRandomSymbol() {
        return this.symbols[Math.floor(Math.random() * this.symbols.length)];
    }
    
    processSpinResult(bet) {
        const reels = document.querySelectorAll('.reel');
        const symbols = Array.from(reels).map(reel => reel.textContent);
        
        let winMultiplier = 0;
        let resultType = 'loss';
        let message = '❌ KALAH ❌';
        
        // Check for win conditions
        if (symbols[0] === symbols[1] && symbols[1] === symbols[2]) {
            winMultiplier = 10;
            resultType = 'jackpot';
            message = '🎉 JACKPOT! 🎉';
            this.playSound('jackpot');
            this.showJackpotAnimation(bet * winMultiplier);
        } else if (symbols[0] === symbols[1] || symbols[1] === symbols[2]) {
            winMultiplier = 3;
            resultType = 'win';
            message = '🎉 MENANG! 🎉';
            this.playSound('win');
        }
        
        const winAmount = bet * winMultiplier;
        
        // Update display
        this.updateResultDisplay(message, winAmount, bet, symbols);
        
        // Submit form if it's a real game
        if (window.location.pathname.includes('slot.php')) {
            this.submitSpinResult(bet, winAmount, symbols);
        }
    }
    
    updateResultDisplay(message, winAmount, bet, symbols) {
        // Create result display
        const resultDiv = document.createElement('div');
        resultDiv.className = `alert alert-${winAmount > 0 ? 'success' : 'danger'}`;
        resultDiv.innerHTML = `
            <h4>${message}</h4>
            <p>Hasil: ${symbols.join(' ')}</p>
            ${winAmount > 0 ? `
                <p>Anda memenangkan <strong>${winAmount.toLocaleString('id-ID')} chips</strong>!</p>
                <p>Multiplier: <strong>${winAmount / bet}x</strong></p>
            ` : `
                <p>Anda kehilangan <strong>${bet.toLocaleString('id-ID')} chips</strong></p>
            `}
            <p>Taruhan: ${bet.toLocaleString('id-ID')} chips</p>
        `;
        
        // Add close button
        const closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = 'btn-close';
        closeBtn.onclick = () => resultDiv.remove();
        resultDiv.appendChild(closeBtn);
        
        // Insert at the top of results
        const resultsContainer = document.querySelector('.slot-machine');
        if (resultsContainer) {
            resultsContainer.insertBefore(resultDiv, resultsContainer.firstChild);
        }
        
        // Auto-remove after 10 seconds
        setTimeout(() => {
            if (resultDiv.parentNode) {
                resultDiv.remove();
            }
        }, 10000);
    }
    
    showJackpotAnimation(amount) {
        const animationDiv = document.createElement('div');
        animationDiv.className = 'win-animation';
        animationDiv.style.display = 'flex';
        animationDiv.innerHTML = `
            <div class="win-content">
                <h1>🎉 JACKPOT! 🎉</h1>
                <h2>ANDA MEMENANGKAN</h2>
                <h1 class="display-1 text-warning">${amount.toLocaleString('id-ID')} CHIPS!</h1>
                <p>Multiplier: 10x</p>
                <button class="btn btn-warning btn-lg mt-3 close-jackpot">
                    LANJUTKAN BERMAIN
                </button>
            </div>
        `;
        
        document.body.appendChild(animationDiv);
        
        // Add confetti
        this.createConfetti();
        
        // Close button
        animationDiv.querySelector('.close-jackpot').addEventListener('click', () => {
            animationDiv.remove();
        });
    }
    
    createConfetti() {
        const colors = ['#e94560', '#ffd700', '#28a745', '#17a2b8', '#9c27b0'];
        const confettiCount = 150;
        
        for (let i = 0; i < confettiCount; i++) {
            const confetti = document.createElement('div');
            confetti.className = 'confetti';
            confetti.style.cssText = `
                position: fixed;
                width: ${Math.random() * 10 + 5}px;
                height: ${Math.random() * 10 + 5}px;
                background: ${colors[Math.floor(Math.random() * colors.length)]};
                top: -20px;
                left: ${Math.random() * 100}%;
                border-radius: ${Math.random() > 0.5 ? '50%' : '0'};
                opacity: ${Math.random() * 0.5 + 0.5};
                z-index: 9998;
            `;
            
            document.body.appendChild(confetti);
            
            // Animation
            const animation = confetti.animate([
                { transform: 'translateY(0) rotate(0deg)', opacity: 1 },
                { transform: `translateY(${window.innerHeight + 20}px) rotate(${Math.random() * 360}deg)`, opacity: 0 }
            ], {
                duration: Math.random() * 3000 + 2000,
                easing: 'cubic-bezier(0.215, 0.610, 0.355, 1)'
            });
            
            animation.onfinish = () => confetti.remove();
        }
    }
    
    submitSpinResult(bet, winAmount, symbols) {
        // This would normally submit to the server
        console.log('Spin result submitted:', { bet, winAmount, symbols });
    }
    
    showAlert(message, type = 'info') {
        const alertDiv = document.createElement('div');
        alertDiv.className = `alert alert-${type} alert-dismissible fade show`;
        alertDiv.innerHTML = `
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        
        const container = document.querySelector('.container');
        if (container) {
            container.insertBefore(alertDiv, container.firstChild);
        }
        
        // Auto-dismiss after 5 seconds
        setTimeout(() => {
            if (alertDiv.parentNode) {
                alertDiv.remove();
            }
        }, 5000);
    }
    
    playSound(soundName) {
        if (this.audio[soundName]) {
            this.audio[soundName].currentTime = 0;
            this.audio[soundName].play().catch(e => console.log('Audio play failed:', e));
        }
    }
    
    handleBuyChip(e) {
        const packageName = e.target.dataset.package;
        const price = parseInt(e.target.dataset.price);
        
        if (confirm(`Konfirmasi pembelian ${packageName} seharga Rp ${price.toLocaleString('id-ID')}?`)) {
            this.showAlert('Memproses pembelian...', 'info');
            this.playSound('click');
        }
    }
}

// Initialize game when document is ready
document.addEventListener('DOMContentLoaded', () => {
    if (window.location.pathname.includes('slot.php') || 
        window.location.pathname.includes('shop.php')) {
        window.casinoGame = new CasinoGame();
    }
});

// Utility functions
function formatCurrency(amount) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0
    }).format(amount);
}

function updateBalanceDisplay(balance, elementId = 'balanceDisplay') {
    const element = document.getElementById(elementId);
    if (element) {
        element.textContent = formatCurrency(balance);
        element.classList.add('pulse');
        setTimeout(() => element.classList.remove('pulse'), 1000);
    }
}

// Socket connection for real-time updates (if needed)
function initWebSocket() {
    if (typeof WebSocket !== 'undefined') {
        const protocol = window.location.protocol === 'https:' ? 'wss:' : 'ws:';
        const wsUrl = `${protocol}//${window.location.host}/ws`;
        
        try {
            const socket = new WebSocket(wsUrl);
            
            socket.onopen = () => {
                console.log('WebSocket connected');
            };
            
            socket.onmessage = (event) => {
                const data = JSON.parse(event.data);
                handleWebSocketMessage(data);
            };
            
            socket.onclose = () => {
                console.log('WebSocket disconnected');
                setTimeout(initWebSocket, 5000); // Reconnect after 5 seconds
            };
            
            window.gameSocket = socket;
        } catch (error) {
            console.error('WebSocket error:', error);
        }
    }
}

function handleWebSocketMessage(data) {
    switch (data.type) {
        case 'balance_update':
            updateBalanceDisplay(data.balance);
            break;
        case 'new_message':
            showNotification(data.message, data.sender);
            break;
        case 'game_result':
            if (window.casinoGame) {
                window.casinoGame.processRemoteResult(data.result);
            }
            break;
    }
}

function showNotification(message, title = 'Notification') {
    if ('Notification' in window && Notification.permission === 'granted') {
        new Notification(title, { body: message });
    }
    
    // Also show in-app notification
    const notification = document.createElement('div');
    notification.className = 'toast notification-toast';
    notification.innerHTML = `
        <div class="toast-header">
            <strong class="me-auto">${title}</strong>
            <button type="button" class="btn-close" data-bs-dismiss="toast"></button>
        </div>
        <div class="toast-body">${message}</div>
    `;
    
    document.body.appendChild(notification);
    const bsToast = new bootstrap.Toast(notification);
    bsToast.show();
    
    notification.addEventListener('hidden.bs.toast', () => {
        notification.remove();
    });
}

// Request notification permission
if ('Notification' in window && Notification.permission === 'default') {
    Notification.requestPermission();
}

// Initialize WebSocket if on game pages
if (window.location.pathname.includes('slot.php')) {
    // initWebSocket(); // Uncomment if WebSocket server is available
}