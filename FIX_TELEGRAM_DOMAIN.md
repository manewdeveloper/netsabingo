# Fix Telegram "Bot Domain Invalid" Error

## Problem
The Telegram Login Widget shows "Bot domain invalid" error because Telegram requires the domain to be configured in BotFather.

## Solution

### For Production (Live Domain)

1. **Open Telegram** and go to [@BotFather](https://t.me/botfather)

2. **Send the command**: `/setdomain`

3. **Select your bot**: Choose `netsabingobot` from the list

4. **Enter your domain**: 
   - For example: `yourdomain.com`
   - Or: `www.yourdomain.com`
   - **Important**: Do NOT include `http://` or `https://`
   - **Important**: Do NOT include paths like `/login.php`

5. **Example domains**:
   - ✅ `netsabingo.com`
   - ✅ `www.netsabingo.com`
   - ❌ `https://netsabingo.com` (wrong)
   - ❌ `netsabingo.com/login.php` (wrong)
   - ❌ `localhost` (won't work)

### For Localhost Development

**Telegram Login Widget does NOT work on localhost.** 

Options:
1. **Use regular registration** (OTP method) - This works on localhost
2. **Use a development domain** - Set up a local domain like `netsabingo.test` and configure it in BotFather
3. **Deploy to staging** - Use a staging server with a real domain

### Testing After Configuration

1. Visit your login page on the configured domain
2. The Telegram widget should load without errors
3. Click the button to test authentication

## Current Status

✅ **Referral Code Field Added** - Now visible in registration form  
⚠️ **Telegram Widget** - Requires domain configuration in BotFather  
✅ **Fallback Message** - Shows helpful instructions when domain is invalid  

## Quick Fix Commands

```bash
# In Telegram with @BotFather:
/setdomain
# Select: netsabingobot
# Enter: yourdomain.com
```

---

**Note**: The referral code input field has been added to the registration form and will work immediately!

