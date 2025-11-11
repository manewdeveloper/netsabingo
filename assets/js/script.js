// Game data structure (would normally come from API)
const mockGames = [
    {
        id: 1,
        name: 'Daily Bingo',
        stake: 5.00,
        possibleWin: 58.00,
        status: 'active',
        countdown: 120, // seconds
        currency: 'ETB'
    },
    {
        id: 2,
        name: 'Weekend Special',
        stake: 10.00,
        possibleWin: 125.00,
        status: 'upcoming',
        countdown: 300,
        currency: 'ETB'
    },
    {
        id: 3,
        name: 'Jackpot Round',
        stake: 25.00,
        possibleWin: 350.00,
        status: 'active',
        countdown: 45,
        currency: 'ETB'
    },
    {
        id: 4,
        name: 'Quick Play',
        stake: 2.00,
        possibleWin: 22.00,
        status: 'none',
        countdown: 0,
        currency: 'ETB'
    },
    {
        id: 5,
        name: 'Premium Game',
        stake: 50.00,
        possibleWin: 750.00,
        status: 'upcoming',
        countdown: 600,
        currency: 'ETB'
    },
    {
        id: 6,
        name: 'Beginner Luck',
        stake: 1.00,
        possibleWin: 12.00,
        status: 'active',
        countdown: 180,
        currency: 'ETB'
    }
];

// Global variables
let countdownIntervals = {};
let currentGames = [];

// Initialize the page
document.addEventListener('DOMContentLoaded', function() {
    loadGames();
    initializeEventListeners();
    startRealTimeUpdates();
});

// Load games from API (mock for now)
async function loadGames() {
    showLoadingState();
    
    try {
        // Simulate API call
        await new Promise(resolve => setTimeout(resolve, 1000));
        
        currentGames = mockGames;
        renderGames(currentGames);
        hideLoadingState();
        
        // Start countdown timers for active games
        startCountdownTimers();
        
    } catch (error) {
        console.error('Error loading games:', error);
        showErrorState();
        hideLoadingState();
    }
}

// Render games in the grid
function renderGames(games) {
    const gamesGrid = document.getElementById('gamesGrid');
    const emptyState = document.getElementById('emptyState');
    
    if (games.length === 0) {
        gamesGrid.style.display = 'none';
        emptyState.style.display = 'block';
        return;
    }
    
    gamesGrid.style.display = 'grid';
    emptyState.style.display = 'none';
    
    gamesGrid.innerHTML = games.map(game => createGameCard(game)).join('');
}

// Create individual game card HTML
function createGameCard(game) {
    const statusClass = getStatusClass(game.status);
    const statusText = getStatusText(game.status);
    const countdownHtml = game.status !== 'none' ? 
        `<div class="countdown-timer" data-game-id="${game.id}" data-seconds="${game.countdown}">
            ${formatTime(game.countdown)}
        </div>` : '';
    
    return `
        <div class="game-card" data-game-id="${game.id}">
            <div class="stake-badge">Stake: ${game.currency} ${game.stake.toFixed(2)}</div>
            <h3 class="game-card-title">${game.name}</h3>
            <div class="game-status">
                <span class="status-badge ${statusClass}">${statusText}</span>
                ${countdownHtml}
            </div>
            <div class="possible-win">
                <div class="win-icon">💰</div>
                <span>Possible Win: ${game.currency} ${game.possibleWin.toFixed(2)}</span>
            </div>
            <button class="join-btn" onclick="joinGame(${game.id})" ${game.status === 'none' ? 'disabled' : ''}>
                Join →
            </button>
        </div>
    `;
}

// Get status class for styling
function getStatusClass(status) {
    switch(status) {
        case 'active': return 'active';
        case 'upcoming': return 'upcoming';
        case 'none': return 'none';
        default: return 'none';
    }
}

// Get status text
function getStatusText(status) {
    switch(status) {
        case 'active': return 'Active';
        case 'upcoming': return 'Upcoming';
        case 'none': return 'None';
        default: return 'None';
    }
}

// Format time as MM:SS
function formatTime(seconds) {
    if (seconds <= 0) return '0:00';
    
    const minutes = Math.floor(seconds / 60);
    const remainingSeconds = seconds % 60;
    return `${minutes}:${remainingSeconds.toString().padStart(2, '0')}`;
}

// Start countdown timers for all active games
function startCountdownTimers() {
    // Clear existing intervals
    Object.values(countdownIntervals).forEach(interval => clearInterval(interval));
    countdownIntervals = {};
    
    currentGames.forEach(game => {
        if (game.status !== 'none' && game.countdown > 0) {
            startCountdownTimer(game);
        }
    });
}

// Start countdown timer for a single game
function startCountdownTimer(game) {
    const timerElement = document.querySelector(`.countdown-timer[data-game-id="${game.id}"]`);
    if (!timerElement) return;
    
    let remainingTime = game.countdown;
    
    countdownIntervals[game.id] = setInterval(() => {
        remainingTime--;
        
        // Update the timer display
        timerElement.textContent = formatTime(remainingTime);
        timerElement.setAttribute('data-seconds', remainingTime);
        
        // Update timer styling based on urgency
        updateTimerStyling(timerElement, remainingTime);
        
        // Update game data
        const gameIndex = currentGames.findIndex(g => g.id === game.id);
        if (gameIndex !== -1) {
            currentGames[gameIndex].countdown = remainingTime;
        }
        
        // Handle timer completion
        if (remainingTime <= 0) {
            clearInterval(countdownIntervals[game.id]);
            delete countdownIntervals[game.id];
            
            // Update game status
            if (gameIndex !== -1) {
                currentGames[gameIndex].status = 'none';
                currentGames[gameIndex].countdown = 0;
            }
            
            // Show notification
            showToast(`Game "${game.name}" is starting now!`);
            
            // Re-render games to update status
            renderGames(currentGames);
            startCountdownTimers(); // Restart timers for remaining games
        }
    }, 1000);
}

// Update timer styling based on remaining time
function updateTimerStyling(timerElement, seconds) {
    timerElement.classList.remove('warning', 'urgent');
    
    if (seconds <= 60) {
        timerElement.classList.add('urgent');
    } else if (seconds <= 300) {
        timerElement.classList.add('warning');
    }
}

// Join a game
function joinGame(gameId) {
    const game = currentGames.find(g => g.id === gameId);
    if (!game) return;
    
    // Check if user has sufficient balance (mock check)
    const userBalance = getUserBalance();
    if (userBalance < game.stake) {
        showToast('Insufficient balance to join this game!', 'error');
        return;
    }
    
    // Simulate joining game
    showToast(`Successfully joined "${game.name}"!`, 'success');
    
    // In a real app, this would make an API call to join the game
    console.log(`Joining game ${gameId} with stake ${game.stake}`);
}

// Get user balance (mock function)
function getUserBalance() {
    const balanceElement = document.querySelector('.balance-amount');
    const balanceText = balanceElement.textContent;
    const amount = parseFloat(balanceText.replace('ETB ', ''));
    return amount || 0;
}

// Show loading state
function showLoadingState() {
    document.getElementById('gamesGrid').style.display = 'none';
    document.getElementById('emptyState').style.display = 'none';
    document.getElementById('loadingState').style.display = 'grid';
}

// Hide loading state
function hideLoadingState() {
    document.getElementById('loadingState').style.display = 'none';
}

// Show error state
function showErrorState() {
    const gamesGrid = document.getElementById('gamesGrid');
    const emptyState = document.getElementById('emptyState');
    
    gamesGrid.style.display = 'none';
    emptyState.style.display = 'block';
    emptyState.innerHTML = `
        <div class="empty-icon">
            <svg width="64" height="64" viewBox="0 0 64 64" fill="currentColor">
                <path d="M32 8C18.7 8 8 18.7 8 32s10.7 24 24 24 24-10.7 24-24S45.3 8 32 8zm0 42c-9.9 0-18-8.1-18-18s8.1-18 18-18 18 8.1 18 18-8.1 18-18 18z"/>
                <path d="M32 20c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2s2-.9 2-2V22c0-1.1-.9-2-2-2zm0 18c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2z"/>
            </svg>
        </div>
        <h3>Unable to load games</h3>
        <p>Please check your connection and try again.</p>
        <button class="refresh-btn" onclick="loadGames()">Try Again</button>
    `;
}

// Show toast notification
function showToast(message, type = 'info') {
    const toast = document.getElementById('toast');
    const toastMessage = document.getElementById('toastMessage');
    
    toastMessage.textContent = message;
    toast.classList.add('show');
    
    // Auto-hide after 3 seconds
    setTimeout(() => {
        hideToast();
    }, 3000);
}

// Hide toast notification
function hideToast() {
    const toast = document.getElementById('toast');
    toast.classList.remove('show');
}

// Initialize event listeners
function initializeEventListeners() {
    // Mobile menu toggle
    const mobileMenuToggle = document.querySelector('.mobile-menu-toggle');
    const navMenu = document.querySelector('.nav-menu');
    
    if (mobileMenuToggle) {
        mobileMenuToggle.addEventListener('click', function() {
            navMenu.classList.toggle('mobile-active');
            this.classList.toggle('active');
        });
    }
    
    // Theme toggle
    const themeToggle = document.querySelector('.theme-toggle input');
    if (themeToggle) {
        themeToggle.addEventListener('change', function() {
            document.body.classList.toggle('light-theme', this.checked);
            localStorage.setItem('theme', this.checked ? 'light' : 'dark');
        });
        
        // Load saved theme
        const savedTheme = localStorage.getItem('theme');
        if (savedTheme === 'light') {
            themeToggle.checked = true;
            document.body.classList.add('light-theme');
        }
    }
    
    // Language selector (mock)
    const langBtn = document.querySelector('.lang-btn');
    if (langBtn) {
        langBtn.addEventListener('click', function() {
            showToast('Language selector coming soon!');
        });
    }
    
    // User profile (mock)
    const profileBtn = document.querySelector('.profile-btn');
    if (profileBtn) {
        profileBtn.addEventListener('click', function() {
            showToast('User profile coming soon!');
        });
    }
    
    // Balance button (mock)
    const balanceBtn = document.querySelector('.balance-btn');
    if (balanceBtn) {
        balanceBtn.addEventListener('click', function() {
            showToast('Wallet management coming soon!');
        });
    }
    
    // Play button in hero
    const playBtn = document.querySelector('.play-btn');
    if (playBtn) {
        playBtn.addEventListener('click', function() {
            // Scroll to games section
            document.querySelector('.games-section').scrollIntoView({ 
                behavior: 'smooth' 
            });
        });
    }
    
    // Refresh button functionality
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('refresh-btn')) {
            loadGames();
        }
    });
}

// Start real-time updates (WebSocket simulation)
function startRealTimeUpdates() {
    // Simulate real-time updates every 30 seconds
    setInterval(() => {
        // Randomly update some game data
        if (Math.random() > 0.7) {
            updateRandomGame();
        }
        
        // Update user balance (mock)
        if (Math.random() > 0.8) {
            updateUserBalance();
        }
    }, 30000);
}

// Update random game data (simulate real-time changes)
function updateRandomGame() {
    if (currentGames.length === 0) return;
    
    const randomIndex = Math.floor(Math.random() * currentGames.length);
    const game = currentGames[randomIndex];
    
    // Randomly change status or countdown
    if (Math.random() > 0.5 && game.status === 'none') {
        game.status = 'upcoming';
        game.countdown = Math.floor(Math.random() * 600) + 60; // 1-10 minutes
        showToast(`New round starting for "${game.name}"!`);
        renderGames(currentGames);
        startCountdownTimers();
    }
}

// Update user balance (mock)
function updateUserBalance() {
    const balanceElement = document.querySelector('.balance-amount');
    const currentBalance = getUserBalance();
    
    // Simulate small balance changes
    const change = (Math.random() - 0.5) * 10; // -5 to +5
    const newBalance = Math.max(0, currentBalance + change);
    
    balanceElement.textContent = `ETB ${newBalance.toFixed(2)}`;
}

// Handle visibility change (pause/resume timers)
document.addEventListener('visibilitychange', function() {
    if (document.hidden) {
        // Pause all countdown timers
        Object.values(countdownIntervals).forEach(interval => clearInterval(interval));
    } else {
        // Resume countdown timers
        startCountdownTimers();
    }
});

// Handle window resize
let resizeTimeout;
window.addEventListener('resize', function() {
    clearTimeout(resizeTimeout);
    resizeTimeout = setTimeout(function() {
        // Adjust layout if needed
        adjustLayoutForScreenSize();
    }, 250);
});

// Adjust layout for screen size
function adjustLayoutForScreenSize() {
    const width = window.innerWidth;
    
    // Show/hide mobile navigation based on screen size
    const bottomNav = document.querySelector('.bottom-nav');
    const navMenu = document.querySelector('.nav-menu');
    
    if (width <= 768) {
        bottomNav.style.display = 'flex';
        navMenu.classList.remove('mobile-active');
    } else {
        bottomNav.style.display = 'none';
    }
}

// Keyboard navigation support
document.addEventListener('keydown', function(e) {
    // ESC key closes mobile menu
    if (e.key === 'Escape') {
        const navMenu = document.querySelector('.nav-menu');
        const mobileToggle = document.querySelector('.mobile-menu-toggle');
        
        navMenu.classList.remove('mobile-active');
        mobileToggle.classList.remove('active');
    }
    
    // Enter key on game cards joins the game
    if (e.key === 'Enter') {
        const focusedElement = document.activeElement;
        if (focusedElement.classList.contains('game-card')) {
            const gameId = parseInt(focusedElement.getAttribute('data-game-id'));
            joinGame(gameId);
        }
    }
});

// Error handling
window.addEventListener('error', function(e) {
    console.error('JavaScript error:', e.error);
    showToast('An unexpected error occurred. Please refresh the page.', 'error');
});

// Performance optimization - debounce function
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// Optimized scroll handler
const optimizedScroll = debounce(function() {
    // Handle scroll-based animations or effects
    const scrolled = window.pageYOffset;
    const hero = document.querySelector('.hero');
    
    if (hero) {
        hero.style.transform = `translateY(${scrolled * 0.5}px)`;
    }
}, 10);

window.addEventListener('scroll', optimizedScroll);
