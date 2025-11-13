<?php
/**
 * Deposit Form Component - Add this to your existing pages
 * Integrates with AI Agent for deposit processing
 */

require_once 'config/database.php';
require_once 'config/maintenance_check.php';
require_once 'config/game_functions.php';

// Check if user is logged in
$currentUser = getCurrentUser();
if (!$currentUser) {
    header('Location: login.php');
    exit;
}

// Get user wallet
$userWallet = getUserWallet($currentUser['id']);
$balance = $userWallet ? $userWallet['balance'] : 0.00;
?>

<style>
/* Deposit Form Styles - Consistent with your existing design */
.deposit-section {
    background: var(--bg-card);
    border: 1px solid var(--border-color);
    border-radius: 16px;
    padding: 30px;
    margin: 20px 0;
    max-width: 600px;
    margin-left: auto;
    margin-right: auto;
}

.deposit-title {
    font-family: 'Inter', sans-serif;
    font-size: 24px;
    font-weight: 600;
    color: var(--text-primary);
    margin-bottom: 20px;
    text-align: center;
}

.deposit-form {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.form-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.form-label {
    font-family: 'Inter', sans-serif;
    font-size: 14px;
    font-weight: 500;
    color: var(--text-secondary);
}

.form-input {
    background: var(--bg-secondary);
    border: 1px solid var(--border-color);
    border-radius: 8px;
    padding: 12px 16px;
    font-size: 16px;
    color: var(--text-primary);
    transition: all 0.3s ease;
}

.form-input:focus {
    outline: none;
    border-color: var(--accent-green);
    box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.1);
}

.form-input::placeholder {
    color: var(--text-muted);
}

.amount-presets {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 10px;
    margin-top: 10px;
}

.preset-btn {
    background: var(--bg-secondary);
    border: 1px solid var(--border-color);
    border-radius: 8px;
    padding: 10px;
    font-size: 14px;
    font-weight: 500;
    color: var(--text-primary);
    cursor: pointer;
    transition: all 0.3s ease;
}

.preset-btn:hover {
    background: var(--accent-green);
    color: white;
    border-color: var(--accent-green);
}

.deposit-btn {
    background: linear-gradient(135deg, var(--accent-green), #16a34a);
    color: white;
    border: none;
    padding: 14px 24px;
    border-radius: 8px;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 4px 16px rgba(34, 197, 94, 0.3);
}

.deposit-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(34, 197, 94, 0.4);
}

.deposit-btn:disabled {
    background: var(--text-muted);
    cursor: not-allowed;
    transform: none;
    box-shadow: none;
}

.deposit-info {
    background: rgba(34, 197, 94, 0.1);
    border: 1px solid rgba(34, 197, 94, 0.3);
    border-radius: 8px;
    padding: 15px;
    margin-top: 20px;
}

.info-title {
    font-weight: 600;
    color: var(--accent-green);
    margin-bottom: 10px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.info-text {
    font-size: 14px;
    color: var(--text-secondary);
    line-height: 1.5;
}

.loading-spinner {
    display: none;
    width: 20px;
    height: 20px;
    border: 2px solid rgba(255, 255, 255, 0.3);
    border-top: 2px solid white;
    border-radius: 50%;
    animation: spin 1s linear infinite;
    margin-right: 8px;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

.success-message {
    background: rgba(34, 197, 94, 0.1);
    border: 1px solid rgba(34, 197, 94, 0.3);
    color: var(--accent-green);
    padding: 12px 16px;
    border-radius: 8px;
    margin-top: 15px;
    display: none;
}

.error-message {
    background: rgba(239, 68, 68, 0.1);
    border: 1px solid rgba(239, 68, 68, 0.3);
    color: var(--accent-red);
    padding: 12px 16px;
    border-radius: 8px;
    margin-top: 15px;
    display: none;
}

/* Mobile Responsive */
@media (max-width: 768px) {
    .deposit-section {
        padding: 20px;
        margin: 10px;
    }
    
    .amount-presets {
        grid-template-columns: repeat(2, 1fr);
    }
}
</style>

<div class="deposit-section">
    <h2 class="deposit-title">💰 Add Funds to Your Account</h2>
    
    <form id="depositForm" class="deposit-form">
        <div class="form-group">
            <label class="form-label" for="amount">Amount (ETB)</label>
            <input 
                type="number" 
                id="amount" 
                name="amount" 
                class="form-input" 
                placeholder="Enter amount" 
                min="10" 
                max="10000" 
                step="0.01" 
                required
            >
            <div class="amount-presets">
                <button type="button" class="preset-btn" onclick="setAmount(50)">50 ETB</button>
                <button type="button" class="preset-btn" onclick="setAmount(100)">100 ETB</button>
                <button type="button" class="preset-btn" onclick="setAmount(500)">500 ETB</button>
                <button type="button" class="preset-btn" onclick="setAmount(1000)">1000 ETB</button>
            </div>
        </div>
        
        <div class="form-group">
            <label class="form-label" for="phone_number">Telebirr Phone Number</label>
            <input 
                type="tel" 
                id="phone_number" 
                name="phone_number" 
                class="form-input" 
                placeholder="09XXXXXXXX" 
                pattern="09\d{8}" 
                maxlength="10" 
                required
            >
        </div>
        
        <button type="submit" class="deposit-btn" id="depositBtn">
            <span class="loading-spinner" id="loadingSpinner"></span>
            <span id="btnText">Process Deposit</span>
        </button>
    </form>
    
    <div class="success-message" id="successMessage">
        ✅ Deposit request submitted successfully! Check Telegram for verification status.
    </div>
    
    <div class="error-message" id="errorMessage">
        ❌ <span id="errorText"></span>
    </div>
    
    <div class="deposit-info">
        <div class="info-title">
            <i class="fas fa-info-circle"></i>
            How It Works
        </div>
        <div class="info-text">
            1. Enter your deposit amount and Telebirr phone number<br>
            2. Click "Process Deposit" to submit your request<br>
            3. Our AI agent will notify administrators in Telegram<br>
            4. Once verified, funds will be added to your account automatically<br>
            5. You'll receive a confirmation when the deposit is complete
        </div>
    </div>
</div>

<script>
// Deposit form handling
document.getElementById('depositForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const amount = document.getElementById('amount').value;
    const phoneNumber = document.getElementById('phone_number').value;
    const depositBtn = document.getElementById('depositBtn');
    const loadingSpinner = document.getElementById('loadingSpinner');
    const btnText = document.getElementById('btnText');
    const successMessage = document.getElementById('successMessage');
    const errorMessage = document.getElementById('errorMessage');
    const errorText = document.getElementById('errorText');
    
    // Reset messages
    successMessage.style.display = 'none';
    errorMessage.style.display = 'none';
    
    // Validate phone number
    if (!/^09\d{8}$/.test(phoneNumber)) {
        errorText.textContent = 'Please enter a valid Ethiopian phone number (09XXXXXXXX)';
        errorMessage.style.display = 'block';
        return;
    }
    
    // Validate amount
    if (amount < 10 || amount > 10000) {
        errorText.textContent = 'Amount must be between 10 and 10,000 ETB';
        errorMessage.style.display = 'block';
        return;
    }
    
    // Show loading state
    depositBtn.disabled = true;
    loadingSpinner.style.display = 'inline-block';
    btnText.textContent = 'Processing...';
    
    try {
        const response = await fetch('deposit_handler.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams({
                amount: amount,
                phone_number: phoneNumber
            })
        });
        
        const result = await response.json();
        
        if (result.success) {
            // Show success message
            successMessage.style.display = 'block';
            
            // Reset form
            document.getElementById('depositForm').reset();
            
            // Update balance display (if you have one)
            updateBalanceDisplay();
            
        } else {
            // Show error message
            errorText.textContent = result.message || 'An error occurred while processing your deposit';
            errorMessage.style.display = 'block';
        }
        
    } catch (error) {
        console.error('Deposit error:', error);
        errorText.textContent = 'Network error. Please check your connection and try again.';
        errorMessage.style.display = 'block';
    } finally {
        // Reset button state
        depositBtn.disabled = false;
        loadingSpinner.style.display = 'none';
        btnText.textContent = 'Process Deposit';
    }
});

// Set amount from preset buttons
function setAmount(amount) {
    document.getElementById('amount').value = amount;
}

// Update balance display (if you have a balance element on the page)
function updateBalanceDisplay() {
    // This would typically fetch the new balance from the server
    // For now, we'll just reload the page after a delay
    setTimeout(() => {
        window.location.reload();
    }, 3000);
}

// Phone number formatting
document.getElementById('phone_number').addEventListener('input', function(e) {
    // Only allow numbers and limit to 10 characters
    this.value = this.value.replace(/[^0-9]/g, '').slice(0, 10);
    
    // Auto-add 09 if user starts with 9
    if (this.value.length === 1 && this.value === '9') {
        this.value = '09' + this.value;
    }
});

// Amount validation
document.getElementById('amount').addEventListener('input', function(e) {
    // Ensure minimum value
    if (this.value && parseFloat(this.value) < 10) {
        this.value = 10;
    }
    
    // Ensure maximum value
    if (this.value && parseFloat(this.value) > 10000) {
        this.value = 10000;
    }
});
</script>
?>
