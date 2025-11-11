# Payment Integration Guide - TeleBirr & CBE Birr

## 🚀 Quick Start

Your payment system is now set up with the following structure:

### Files Created:
1. **`config/payment_handler.php`** - Payment processing logic
2. **`api/verify_payment.php`** - AJAX endpoint for verification
3. **`wallet-new.php`** - Updated with AJAX form handlers

---

## 📋 What You Need to Do

### Step 1: Get API Credentials

#### TeleBirr API
1. Contact **Ethio Telecom** merchant services
2. Register as a merchant
3. Get your credentials:
   - Merchant ID
   - API Key
   - Secret Key
   - API Documentation

**Contact:**
- Email: merchant@ethiotelecom.et
- Phone: +251-11-xxx-xxxx
- Website: https://www.ethiotelecom.et/

#### CBE Birr API
1. Contact **Commercial Bank of Ethiopia**
2. Open a merchant account
3. Get your credentials:
   - Merchant ID
   - API Key
   - Secret Key
   - API Documentation

**Contact:**
- Email: digital@cbe.com.et
- Phone: +251-11-xxx-xxxx
- Website: https://www.cbe.com.et/

---

### Step 2: Update API Credentials

Open `config/payment_handler.php` and update these lines:

```php
// TeleBirr API Configuration
define('TELEBIRR_API_URL', 'https://api.ethiotelecom.et/telebirr/v1/');
define('TELEBIRR_MERCHANT_ID', 'YOUR_MERCHANT_ID');  // ← Update this
define('TELEBIRR_API_KEY', 'YOUR_API_KEY');          // ← Update this
define('TELEBIRR_SECRET_KEY', 'YOUR_SECRET_KEY');    // ← Update this

// CBE Birr API Configuration
define('CBE_API_URL', 'https://api.cbe.com.et/cbebirr/v1/');
define('CBE_MERCHANT_ID', 'YOUR_MERCHANT_ID');       // ← Update this
define('CBE_API_KEY', 'YOUR_API_KEY');               // ← Update this
define('CBE_SECRET_KEY', 'YOUR_SECRET_KEY');         // ← Update this
```

---

### Step 3: Update API Endpoints

Once you receive the API documentation, update the endpoint URLs in `config/payment_handler.php`:

```php
// Example for TeleBirr
$apiUrl = TELEBIRR_API_URL . 'transaction/verify';  // Update endpoint path

// Example for CBE
$apiUrl = CBE_API_URL . 'transaction/verify';       // Update endpoint path
```

---

### Step 4: Test the Integration

#### Testing Checklist:
- [ ] TeleBirr Transfer verification
- [ ] TeleBirr Checker verification
- [ ] CBE Transfer verification
- [ ] CBE Checker verification
- [ ] Duplicate transaction prevention
- [ ] Wallet balance update
- [ ] Transaction recording

#### Test Mode:
Most payment providers offer a sandbox/test environment. Update the URLs for testing:

```php
// Test Mode
define('TELEBIRR_API_URL', 'https://sandbox.ethiotelecom.et/telebirr/v1/');
define('CBE_API_URL', 'https://sandbox.cbe.com.et/cbebirr/v1/');
```

---

## 🔧 How It Works

### User Flow:
1. User clicks "Deposit" button
2. Selects payment method (TeleBirr/CBE Transfer or Checker)
3. Enters transaction ID
4. Clicks "ቻክ ይደረግ" (Verify)
5. System verifies with payment provider API
6. If valid, adds money to user wallet
7. Records transaction in database
8. Page reloads with updated balance

### Backend Process:
```
User Input → AJAX Request → verify_payment.php → payment_handler.php
                                                         ↓
                                                   API Call to Provider
                                                         ↓
                                                   Verify Transaction
                                                         ↓
                                                   Update Wallet
                                                         ↓
                                                   Record Transaction
                                                         ↓
                                                   Return Success/Error
```

---

## 🛡️ Security Features

✅ **Duplicate Prevention**: Checks if transaction already processed
✅ **User Authentication**: Requires login
✅ **Input Sanitization**: Cleans transaction IDs
✅ **Database Transactions**: Atomic wallet updates
✅ **Error Logging**: Logs all errors for debugging
✅ **HTTPS Required**: Use SSL in production

---

## 📊 Database Requirements

Make sure your `transactions` table has these columns:

```sql
CREATE TABLE IF NOT EXISTS transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    type ENUM('deposit', 'withdrawal') NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    status ENUM('pending', 'completed', 'failed') NOT NULL,
    payment_method VARCHAR(50),
    transaction_reference VARCHAR(100) UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);
```

---

## 🔍 Troubleshooting

### Common Issues:

**1. "Failed to verify transaction"**
- Check API credentials
- Verify API endpoint URLs
- Check internet connection
- Review API documentation

**2. "Transaction already processed"**
- Transaction ID was already used
- This is normal duplicate prevention

**3. "System error"**
- Check error logs in server
- Verify database connection
- Check API response format

**4. Network errors**
- Check CURL is enabled in PHP
- Verify SSL certificates
- Check firewall settings

---

## 📝 Production Checklist

Before going live:

- [ ] Get production API credentials
- [ ] Update all API URLs to production
- [ ] Enable SSL certificate (HTTPS)
- [ ] Set `CURLOPT_SSL_VERIFYPEER` to `true`
- [ ] Test all payment methods
- [ ] Set up error monitoring
- [ ] Configure backup system
- [ ] Test duplicate prevention
- [ ] Review security settings
- [ ] Set up transaction logs

---

## 💡 Alternative: Manual Verification (Temporary)

If you can't get API access immediately, you can use manual verification:

1. User submits transaction ID
2. Admin receives notification
3. Admin manually checks payment provider
4. Admin approves/rejects in admin panel
5. System updates user wallet

This requires an admin approval system, which I can create if needed.

---

## 📞 Support

For API integration support:
- **TeleBirr**: Contact Ethio Telecom merchant support
- **CBE Birr**: Contact CBE digital banking team

For code issues:
- Check error logs in `error_log` file
- Review browser console for AJAX errors
- Test API endpoints with Postman

---

## ✅ Current Status

✅ Frontend modals created
✅ AJAX handlers implemented
✅ Backend API structure ready
✅ Payment verification logic ready
✅ Wallet update system ready
✅ Transaction recording ready

⏳ **Pending**: API credentials from payment providers

---

**Next Steps:**
1. Contact TeleBirr and CBE Birr for merchant accounts
2. Get API credentials and documentation
3. Update `config/payment_handler.php` with real credentials
4. Test in sandbox environment
5. Deploy to production
