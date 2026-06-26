// Format angka ke Rupiah
function formatRupiah(amount) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0
    }).format(amount);
}

// Format angka ke chips
function formatChips(amount) {
    return new Intl.NumberFormat('id-ID').format(amount) + ' chips';
}

// Animasi slot machine
function animateSlot(reelElement, symbols, finalSymbol) {
    let currentIndex = 0;
    const interval = 100;
    const duration = 1000;
    const steps = duration / interval;
    
    let step = 0;
    const animation = setInterval(() => {
        reelElement.textContent = symbols[Math.floor(Math.random() * symbols.length)];
        step++;
        
        if (step >= steps) {
            clearInterval(animation);
            reelElement.textContent = finalSymbol;
        }
    }, interval);
}

// Main slot game function
async function playSlot(betAmount) {
    const spinBtn = document.getElementById('spinBtn');
    const resultDiv = document.getElementById('slotResult');
    
    // Disable button selama spin
    spinBtn.disabled = true;
    spinBtn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Spinning...';
    
    try {
        // Kirim request ke server
        const response = await fetch('/play_slot', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `bet_amount=${betAmount}`
        });
        
        const result = await response.json();
        
        if (result.success) {
            // Animasi reel
            const reelElements = document.querySelectorAll('.slot-reel');
            const symbols = ['🍒', '⭐', '🔔', '7️⃣', '💎'];
            
            reelElements.forEach((reel, index) => {
                setTimeout(() => {
                    animateSlot(reel, symbols, result.result[index]);
                }, index * 200);
            });
            
            // Tampilkan hasil setelah animasi
            setTimeout(() => {
                resultDiv.className = 'slot-result';
                resultDiv.classList.add(`slot-${result.win_type.toLowerCase()}`);
                
                let resultText = '';
                if (result.win_type === 'JACKPOT') {
                    resultText = `🎉 JACKPOT! You won ${formatChips(result.win_amount)}!`;
                    playSound('jackpot');
                } else if (result.win_type === 'MENANG') {
                    resultText = `🎉 You won ${formatChips(result.win_amount)}!`;
                    playSound('win');
                } else {
                    resultText = `😢 You lost ${formatChips(result.bet_amount)}`;
                    playSound('lose');
                }
                
                resultDiv.innerHTML = `
                    <div class="fs-4">${resultText}</div>
                    <div class="fs-6 mt-2">Chip balance: ${formatChips(result.new_chips)}</div>
                `;
                
                // Update UI
                document.getElementById('chipBalance').textContent = formatChips(result.new_chips);
                
                // Enable button kembali
                spinBtn.disabled = false;
                spinBtn.textContent = 'SPIN';
                
                // Auto scroll ke result
                resultDiv.scrollIntoView({ behavior: 'smooth' });
                
            }, 3500);
            
        } else {
            alert(result.message);
            spinBtn.disabled = false;
            spinBtn.textContent = 'SPIN';
        }
        
    } catch (error) {
        console.error('Error:', error);
        alert('Error playing slot!');
        spinBtn.disabled = false;
        spinBtn.textContent = 'SPIN';
    }
}

// Sound effects
function playSound(type) {
    const sounds = {
        'win': 'https://assets.mixkit.co/sfx/preview/mixkit-winning-chimes-2015.mp3',
        'jackpot': 'https://assets.mixkit.co/sfx/preview/mixkit-winning-chimes-2015.mp3',
        'lose': 'https://assets.mixkit.co/sfx/preview/mixkit-retro-game-emergency-alarm-1000.mp3'
    };
    
    if (sounds[type]) {
        const audio = new Audio(sounds[type]);
        audio.volume = 0.3;
        audio.play();
    }
}

// Update balance real-time
async function updateBalance() {
    try {
        const response = await fetch('/api/user_data');
        const data = await response.json();
        
        if (!data.error) {
            document.getElementById('chipBalance')?.textContent = formatChips(data.chips);
            document.getElementById('cashBalance')?.textContent = formatRupiah(data.cash);
            
            // Update rating bar
            const ratingBar = document.getElementById('ratingBar');
            if (ratingBar) {
                ratingBar.style.width = `${data.rating}%`;
                ratingBar.textContent = `${data.rating.toFixed(1)}%`;
            }
        }
    } catch (error) {
        console.error('Error updating balance:', error);
    }
}

// Auto update balance setiap 30 detik
setInterval(updateBalance, 30000);

// Package purchase confirmation
function confirmPurchase(packageName, packagePrice) {
    return confirm(`Are you sure you want to buy ${packageName} for ${formatRupiah(packagePrice)}?`);
}

// Bet amount selector
function selectBetAmount(amount) {
    document.querySelectorAll('.bet-button').forEach(btn => {
        btn.classList.remove('btn-primary');
        btn.classList.add('btn-outline-primary');
    });
    
    const selectedBtn = document.querySelector(`[data-bet="${amount}"]`);
    selectedBtn.classList.remove('btn-outline-primary');
    selectedBtn.classList.add('btn-primary');
    
    document.getElementById('betAmount').value = amount;
}

// Initialize tooltips
document.addEventListener('DOMContentLoaded', function() {
    const tooltips = document.querySelectorAll('[data-bs-toggle="tooltip"]');
    tooltips.forEach(tooltip => {
        new bootstrap.Tooltip(tooltip);
    });
    
    // Auto select bet amount
    selectBetAmount(100);
});