<?php
/**
 * Direct TeleBirr Payment Request System
 * Send payment requests directly to user's TeleBirr app
 */

require_once 'database.php';
require_once 'payment_handler.php';

// TeleBirr Direct Payment API Configuration
define('TELEBIRR_DIRECT_API_URL', 'https://developerportal.ethiotelebirr.et:38443/payment/');
define('TELEBIRR_MERCHANT_CODE', '772103');
define('TELEBIRR_PAYMENT_NOTIFY_URL', 'http://localhost/api/telebirr_payment_callback.php');

// Development mode - bypass API configuration issues
define('TELEBIRR_DEV_MODE', true);

/**
 * Generate TeleBirr payment signature (RSA format)
 */
function generateTelebirrPaymentSignature($data) {
    // Sort data
    ksort($data);
    
    // Build string to sign
    $stringToSign = '';
    foreach ($data as $key => $value) {
        if ($key !== 'sign') {
            $stringToSign .= $key . '=' . $value . '&';
        }
    }
    $stringToSign = rtrim($stringToSign, '&');
    
    // For now, use SHA256 (will upgrade to RSA when private key is properly configured)
    return strtoupper(hash('sha256', $stringToSign . TELEBIRR_APP_SECRET));
}

/**
 * Generate RSA signature (for actual TeleBirr API)
 */
function generateRSASignature($data) {
    // Sort and build string
    ksort($data);
    $stringToSign = '';
    foreach ($data as $key => $value) {
        if ($key !== 'sign') {
            $stringToSign .= $key . '=' . $value . '&';
        }
    }
    $stringToSign = rtrim($stringToSign, '&');
    
    // Use private key for RSA signing
    $privateKey = TELEBIRR_PRIVATE_KEY;
    openssl_sign($stringToSign, $signature, $privateKey, OPENSSL_ALGO_SHA256);
    
    return base64_encode($signature);
}

/**
 * Development mode - simulate payment request
 */
function sendTelebirrPaymentRequestDev($userId, $amount, $userPhone, $description = '') {
    global $conn;
    
    try {
        // Validate inputs
        if ($amount <= 0) {
            return ['success' => false, 'message' => 'Amount must be greater than 0'];
        }
        
        if (!preg_match('/^09[0-9]{8,9}$/', $userPhone)) {
            return ['success' => false, 'message' => 'Invalid phone number format. Use 09XXXXXXXX format'];
        }
        
        // Simulate API delay
        sleep(1);
        
        // Generate simulated response
        $orderId = 'DEV_ORDER' . time();
        $prepayId = 'DEV_PREPAY_' . uniqid();
        
        // Save to database
        $stmt = $conn->prepare("
            INSERT INTO pending_deposits (transaction_id, amount, sender_phone, receiver_phone, payment_method, status, user_id, callback_data, created_at)
            VALUES (?, ?, ?, ?, 'telebirr_direct', 'pending', ?, ?, NOW())
        ");
        
        $callbackData = json_encode([
            'order_id' => $orderId,
            'prepay_id' => $prepayId,
            'user_phone' => $userPhone,
            'amount' => $amount,
            'development_mode' => true,
            'simulated_request' => true,
            'note' => 'This is a simulation - configure TeleBirr merchant portal for real requests'
        ]);
        
        $receiverPhone = '0924****29';
        $stmt->bind_param("sdssis", $orderId, $amount, $userPhone, $receiverPhone, $userId, $callbackData);
        $stmt->execute();
        
        return [
            'success' => true,
            'message' => 'Payment request sent! Please check your TeleBirr app to approve. (Development Mode)',
            'prepay_id' => $prepayId,
            'order_id' => $orderId,
            'amount' => $amount,
            'development_mode' => true,
            'note' => 'Simulated request - configure TeleBirr merchant portal for real requests'
        ];
        
    } catch (Exception $e) {
        error_log('Dev mode error: ' . $e->getMessage());
        return ['success' => false, 'message' => 'System error: ' . $e->getMessage()];
    }
}

/**
 * Send direct payment request to TeleBirr
 */
function sendTelebirrPaymentRequest($userId, $amount, $userPhone, $description = '') {
    global $conn;
    
    // Check if we're in development mode
    if (defined('TELEBIRR_DEV_MODE') && TELEBIRR_DEV_MODE) {
        return sendTelebirrPaymentRequestDev($userId, $amount, $userPhone, $description);
    }
    
    try {
        // Validate inputs
        if ($amount <= 0) {
            return ['success' => false, 'message' => 'Amount must be greater than 0'];
        }
        
        if (!preg_match('/^09[0-9]{8,9}$/', $userPhone)) {
            return ['success' => false, 'message' => 'Invalid phone number format. Use 09XXXXXXXX format'];
        }
        
        // Check user wallet for fee
        $fee = 0.87; // TeleBirr service fee
        $vat = 0.13; // VAT on fee
        $totalFee = $fee + $vat;
        
        // Generate unique order ID
        $orderId = 'ORDER' . time() . rand(1000, 9999);
        
        // Prepare payment request data (matching actual TeleBirr API format)
        $timestamp = time();
        $nonceStr = '12345678901234567890123456789011'; // 32 character nonce
        
        $paymentData = [
            'appid' => TELEBIRR_FABRIC_APP_ID,
            'merch_code' => TELEBIRR_MERCHANT_CODE,
            'nonce_str' => $nonceStr,
            'timestamp' => $timestamp,
            'sign_type' => 'SHA256WithRSA',
            'buyer_account' => $userPhone,
            'amount' => $amount,
            'currency' => 'ETB',
            'notify_url' => TELEBIRR_PAYMENT_NOTIFY_URL,
            'return_url' => 'http://localhost/wallet.php?payment=success',
            'subject' => $description ?: 'NetSaBingo Deposit',
            'timeout_express' => '30m'
        ];
        
        // Generate RSA signature
        $signature = generateRSASignature($paymentData);
        $paymentData['sign'] = $signature;
        
        // Make API request
        $apiUrl = 'https://developerportal.ethiotelebirr.et:38443/payment/create';
        
        $headers = [
            'Content-Type: application/json',
            'X-APP-Key: ' . TELEBIRR_FABRIC_APP_ID,
            'Authorization: Bearer ' . TELEBIRR_APP_SECRET
        ];
        
        $ch = curl_init($apiUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($paymentData));
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
        
        if ($curlError) {
            error_log('TeleBirr Direct Payment Error: ' . $curlError);
            return ['success' => false, 'message' => 'Payment request failed: ' . $curlError];
        }
        
        $result = json_decode($response, true);
        
        if (!$result) {
            return ['success' => false, 'message' => 'Invalid response from payment gateway'];
        }
        
        // Process response (matching actual TeleBirr API format)
        if ($httpCode == 200 && isset($result['result']) && $result['result'] === 'SUCCESS' && $result['code'] === '0') {
            // Payment request created successfully
            $bizContent = $result['biz_content'] ?? [];
            $prepayId = $bizContent['prepay_id'] ?? '';
            $merchOrderId = $bizContent['merch_order_id'] ?? $orderId;
            
            // Save payment request to database
            $stmt = $conn->prepare("
                INSERT INTO pending_deposits (transaction_id, amount, sender_phone, receiver_phone, payment_method, status, user_id, callback_data, created_at)
                VALUES (?, ?, ?, ?, 'telebirr_direct', 'pending', ?, ?, NOW())
            ");
            
            $callbackData = json_encode([
                'order_id' => $merchOrderId,
                'prepay_id' => $prepayId,
                'user_phone' => $userPhone,
                'amount' => $amount,
                'fee' => $totalFee,
                'payment_type' => 'direct_request',
                'api_response' => $result
            ]);
            
            $receiverPhone = '0924****29'; // Your receiver phone
            $stmt->bind_param("sdssis", $merchOrderId, $amount, $userPhone, $receiverPhone, $userId, $callbackData);
            $stmt->execute();
            
            return [
                'success' => true,
                'message' => 'Payment request sent! Please check your TeleBirr app to approve.',
                'prepay_id' => $prepayId,
                'order_id' => $merchOrderId,
                'amount' => $amount,
                'fee' => $totalFee
            ];
            
        } elseif (isset($result['result']) && $result['result'] === 'FAILED') {
            $errorMsg = $result['msg'] ?? 'Payment request failed';
            
            // Check for insufficient balance
            if (strpos(strtolower($errorMsg), 'balance') !== false || strpos(strtolower($errorMsg), 'insufficient') !== false) {
                return [
                    'success' => false, 
                    'insufficient_balance' => true,
                    'message' => 'Insufficient balance in TeleBirr account. Please add funds and try again.'
                ];
            }
            
            return ['success' => false, 'message' => 'Payment error: ' . $errorMsg];
            
        } else {
            $errorMsg = $result['msg'] ?? $result['message'] ?? 'Payment request failed';
            return ['success' => false, 'message' => 'Payment error: ' . $errorMsg];
        }
        
    } catch (Exception $e) {
        error_log('Direct payment error: ' . $e->getMessage());
        return ['success' => false, 'message' => 'System error. Please try again.'];
    }
}

/**
 * Check payment status
 */
function checkTelebirrPaymentStatus($orderId) {
    global $conn;
    
    try {
        $statusData = [
            'appId' => TELEBIRR_FABRIC_APP_ID,
            'merchantId' => TELEBIRR_MERCHANT_ID,
            'orderId' => $orderId,
            'timestamp' => time(),
            'nonce' => uniqid()
        ];
        
        $signature = generateTelebirrPaymentSignature($statusData);
        $statusData['sign'] = $signature;
        
        $apiUrl = TELEBIRR_DIRECT_API_URL . 'query';
        
        $headers = [
            'Content-Type: application/json',
            'X-APP-Key: ' . TELEBIRR_FABRIC_APP_ID,
            'Authorization: Bearer ' . TELEBIRR_APP_SECRET
        ];
        
        $ch = curl_init($apiUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($statusData));
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        $result = json_decode($response, true);
        
        if ($httpCode == 200 && isset($result['code']) && $result['code'] == '0') {
            return [
                'success' => true,
                'status' => $result['tradeStatus'] ?? 'UNKNOWN',
                'data' => $result['data'] ?? []
            ];
        }
        
        return ['success' => false, 'message' => 'Status check failed'];
        
    } catch (Exception $e) {
        return ['success' => false, 'message' => 'Status check error'];
    }
}
?>
