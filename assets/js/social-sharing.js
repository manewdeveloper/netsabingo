/**
 * NetSa Bingo - Comprehensive Social Media Sharing Module
 * Handles all social media sharing functionality with SDK integrations
 */

class NetSaSocialSharing {
    constructor(options = {}) {
        this.options = {
            facebook: {
                appId: options.facebook?.appId || 'YOUR_FACEBOOK_APP_ID', // Replace with actual app ID
                version: 'v18.0'
            },
            telegram: {
                botToken: options.telegram?.botToken || null,
                channelId: options.telegram?.channelId || null
            },
            ...options
        };

        this.initialized = false;
        this.facebookSDKLoaded = false;
        this.shareData = this.getDefaultShareData();

        this.init();
    }

    /**
     * Initialize the social sharing module
     */
    init() {
        if (this.initialized) return;

        this.loadFacebookSDK();
        this.bindEvents();
        this.initialized = true;
    }

    /**
     * Get default share data for the current page
     */
    getDefaultShareData() {
        const url = encodeURIComponent(window.location.href);
        const title = document.title || 'NetSa Bingo - Ethiopian Online Bingo';
        const description = this.getMetaContent('description') || 'Play free bingo online in Ethiopia. Join thousands of players winning big prizes every day!';
        const image = this.getMetaContent('og:image') || 'https://netsabingo.com/assets/images/logo.png';

        return {
            url: decodeURIComponent(url),
            title: title,
            description: description,
            image: image,
            hashtags: ['NetSaBingo', 'Ethiopia', 'Bingo', 'OnlineGaming'],
            via: 'netsabingo'
        };
    }

    /**
     * Get meta tag content by name or property
     */
    getMetaContent(name) {
        const meta = document.querySelector(`meta[name="${name}"], meta[property="${name}"]`);
        return meta ? meta.getAttribute('content') : null;
    }

    /**
     * Load Facebook SDK
     */
    loadFacebookSDK() {
        if (this.facebookSDKLoaded || !this.options.facebook.appId || this.options.facebook.appId === 'YOUR_FACEBOOK_APP_ID') {
            return;
        }

        // Check if SDK is already loaded
        if (window.FB) {
            this.facebookSDKLoaded = true;
            this.initFacebook();
            return;
        }

        // Load Facebook SDK
        window.fbAsyncInit = () => {
            this.initFacebook();
        };

        // Load SDK script
        const script = document.createElement('script');
        script.src = `https://connect.facebook.net/en_US/sdk.js`;
        script.async = true;
        script.defer = true;
        document.head.appendChild(script);
    }

    /**
     * Initialize Facebook SDK
     */
    initFacebook() {
        FB.init({
            appId: this.options.facebook.appId,
            version: this.options.facebook.version,
            xfbml: true,
            cookie: true,
            status: true
        });

        this.facebookSDKLoaded = true;
        console.log('Facebook SDK initialized');
    }

    /**
     * Bind event listeners to sharing buttons
     */
    bindEvents() {
        document.addEventListener('click', (e) => {
            const button = e.target.closest('[data-share-platform]');
            if (button) {
                e.preventDefault();
                const platform = button.getAttribute('data-share-platform');
                this.share(platform, button);
            }
        });

        // Keyboard navigation
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                const button = e.target.closest('[data-share-platform]');
                if (button) {
                    e.preventDefault();
                    const platform = button.getAttribute('data-share-platform');
                    this.share(platform, button);
                }
            }
        });
    }

    /**
     * Main share method
     */
    async share(platform, button = null) {
        try {
            switch (platform.toLowerCase()) {
                case 'facebook':
                    await this.shareToFacebook();
                    break;
                case 'telegram':
                    this.shareToTelegram();
                    break;
                case 'instagram':
                    this.shareToInstagram();
                    break;
                case 'tiktok':
                    this.shareToTikTok();
                    break;
                case 'twitter':
                case 'x':
                    this.shareToTwitter();
                    break;
                case 'whatsapp':
                    this.shareToWhatsApp();
                    break;
                case 'copy-link':
                    this.copyLink();
                    break;
                default:
                    throw new Error(`Unsupported platform: ${platform}`);
            }

            // Track sharing event
            this.trackShare(platform);

        } catch (error) {
            console.error(`Error sharing to ${platform}:`, error);
            this.showError(`Failed to share to ${platform}. Please try again.`);
        }
    }

    /**
     * Share to Facebook using SDK
     */
    async shareToFacebook() {
        if (!this.facebookSDKLoaded) {
            // Fallback to Facebook Web Intent
            this.shareToFacebookIntent();
            return;
        }

        return new Promise((resolve, reject) => {
            FB.ui({
                method: 'share',
                href: this.shareData.url,
                quote: `${this.shareData.title}\n\n${this.shareData.description}`,
                hashtag: `#${this.shareData.hashtags[0]}`
            }, (response) => {
                if (response && !response.error_message) {
                    resolve(response);
                    this.showSuccess('Shared to Facebook successfully!');
                } else {
                    reject(new Error(response?.error_message || 'Share cancelled'));
                }
            });
        });
    }

    /**
     * Fallback Facebook sharing using Web Intent
     */
    shareToFacebookIntent() {
        const url = `https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(this.shareData.url)}&quote=${encodeURIComponent(`${this.shareData.title}\n\n${this.shareData.description}`)}`;
        this.openShareWindow(url, 'facebook');
    }

    /**
     * Share to Telegram
     */
    shareToTelegram() {
        const text = encodeURIComponent(`${this.shareData.title}\n\n${this.shareData.description}\n\n${this.shareData.url}`);
        let url;

        if (this.options.telegram.botToken && this.options.telegram.channelId) {
            // Use bot API for automated posting
            this.shareToTelegramBot(text);
            return;
        } else {
            // Use Telegram Web Intent
            url = `https://t.me/share/url?url=${encodeURIComponent(this.shareData.url)}&text=${text}`;
        }

        this.openShareWindow(url, 'telegram');
    }

    /**
     * Share to Telegram using Bot API
     */
    async shareToTelegramBot(text) {
        try {
            const response = await fetch(`https://api.telegram.org/bot${this.options.telegram.botToken}/sendMessage`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    chat_id: this.options.telegram.channelId,
                    text: text,
                    parse_mode: 'HTML',
                    disable_web_page_preview: false
                })
            });

            const data = await response.json();

            if (data.ok) {
                this.showSuccess('Shared to Telegram successfully!');
            } else {
                throw new Error(data.description || 'Failed to share to Telegram');
            }
        } catch (error) {
            console.error('Telegram bot sharing error:', error);
            // Fallback to web intent
            this.shareToTelegram();
        }
    }

    /**
     * Share to Instagram (link copying)
     */
    shareToInstagram() {
        this.copyLink();
        this.showSuccess('Link copied! You can now paste it in your Instagram Story or Post.');
    }

    /**
     * Share to TikTok (link copying)
     */
    shareToTikTok() {
        this.copyLink();
        this.showSuccess('Link copied! You can now share it in your TikTok video caption or comments.');
    }

    /**
     * Share to Twitter using Web Intent API
     */
    shareToTwitter() {
        const text = encodeURIComponent(`${this.shareData.title}\n\n${this.shareData.description}`);
        const hashtags = this.shareData.hashtags.join(',');
        const via = this.shareData.via;

        const url = `https://twitter.com/intent/tweet?url=${encodeURIComponent(this.shareData.url)}&text=${text}&hashtags=${hashtags}&via=${via}`;
        this.openShareWindow(url, 'twitter');
    }

    /**
     * Share to WhatsApp
     */
    shareToWhatsApp() {
        const text = encodeURIComponent(`${this.shareData.title}\n\n${this.shareData.description}\n\n${this.shareData.url}`);
        const url = `https://wa.me/?text=${text}`;
        this.openShareWindow(url, 'whatsapp');
    }

    /**
     * Copy link to clipboard
     */
    async copyLink() {
        try {
            if (navigator.clipboard && window.isSecureContext) {
                await navigator.clipboard.writeText(this.shareData.url);
                this.showSuccess('Link copied to clipboard!');
            } else {
                // Fallback for older browsers
                this.fallbackCopyTextToClipboard(this.shareData.url);
            }
        } catch (error) {
            console.error('Copy failed:', error);
            this.fallbackCopyTextToClipboard(this.shareData.url);
        }
    }

    /**
     * Fallback copy method for older browsers
     */
    fallbackCopyTextToClipboard(text) {
        const textArea = document.createElement('textarea');
        textArea.value = text;
        textArea.style.position = 'fixed';
        textArea.style.left = '-999999px';
        textArea.style.top = '-999999px';
        document.body.appendChild(textArea);
        textArea.focus();
        textArea.select();

        try {
            document.execCommand('copy');
            this.showSuccess('Link copied to clipboard!');
        } catch (err) {
            this.showError('Failed to copy link. Please copy manually: ' + text);
        }

        document.body.removeChild(textArea);
    }

    /**
     * Open share window
     */
    openShareWindow(url, platform) {
        const width = 600;
        const height = 400;
        const left = (window.innerWidth - width) / 2;
        const top = (window.innerHeight - height) / 2;

        const windowFeatures = `width=${width},height=${height},left=${left},top=${top},scrollbars=yes,resizable=yes`;

        try {
            const popup = window.open(url, `share-${platform}`, windowFeatures);

            if (!popup) {
                // Popup blocked, open in same window
                window.location.href = url;
            }
        } catch (error) {
            // Fallback
            window.location.href = url;
        }
    }

    /**
     * Show success message
     */
    showSuccess(message) {
        this.showToast(message, 'success');
    }

    /**
     * Show error message
     */
    showError(message) {
        this.showToast(message, 'error');
    }

    /**
     * Show toast notification
     */
    showToast(message, type = 'info') {
        // Remove existing toast
        const existingToast = document.getElementById('netsa-share-toast');
        if (existingToast) {
            existingToast.remove();
        }

        // Create toast
        const toast = document.createElement('div');
        toast.id = 'netsa-share-toast';
        toast.className = `netsa-share-toast netsa-share-toast-${type}`;
        toast.setAttribute('role', 'alert');
        toast.setAttribute('aria-live', 'assertive');

        toast.innerHTML = `
            <div class="netsa-share-toast-content">
                <i class="fas ${this.getToastIcon(type)}" aria-hidden="true"></i>
                <span>${this.sanitizeHTML(message)}</span>
                <button class="netsa-share-toast-close" onclick="this.parentElement.parentElement.remove()" aria-label="Close notification">
                    <i class="fas fa-times" aria-hidden="true"></i>
                </button>
            </div>
        `;

        document.body.appendChild(toast);

        // Auto-remove after 5 seconds
        setTimeout(() => {
            if (toast.parentNode) {
                toast.remove();
            }
        }, 5000);
    }

    /**
     * Get toast icon based on type
     */
    getToastIcon(type) {
        switch (type) {
            case 'success': return 'fa-check-circle';
            case 'error': return 'fa-exclamation-circle';
            case 'warning': return 'fa-exclamation-triangle';
            default: return 'fa-info-circle';
        }
    }

    /**
     * Sanitize HTML to prevent XSS
     */
    sanitizeHTML(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    /**
     * Track sharing events
     */
    trackShare(platform) {
        // Send analytics event
        if (window.gtag) {
            gtag('event', 'share', {
                method: platform,
                content_type: 'page',
                item_id: window.location.pathname
            });
        }

        // Log to console for debugging
        console.log(`Shared to ${platform}:`, this.shareData);
    }

    /**
     * Update share data
     */
    updateShareData(data) {
        this.shareData = { ...this.shareData, ...data };
    }

    /**
     * Get current share data
     */
    getShareData() {
        return { ...this.shareData };
    }
}

// Initialize social sharing when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    // Initialize with default options
    window.netsaSocialSharing = new NetSaSocialSharing({
        // Add your actual app IDs and tokens here
        facebook: {
            appId: 'YOUR_FACEBOOK_APP_ID' // Replace with actual Facebook App ID
        },
        telegram: {
            botToken: null, // Replace with actual bot token
            channelId: null // Replace with actual channel ID
        }
    });
});

// Add CSS styles for toast notifications
const style = document.createElement('style');
style.textContent = `
    .netsa-share-toast {
        position: fixed;
        top: 20px;
        right: 20px;
        background: rgba(34, 197, 94, 0.95);
        color: white;
        padding: 12px 20px;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
        z-index: 10000;
        font-size: 14px;
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255, 255, 255, 0.2);
        animation: netsaSlideInRight 0.3s ease-out;
        max-width: 400px;
        word-wrap: break-word;
    }

    .netsa-share-toast-error {
        background: rgba(239, 68, 68, 0.95);
    }

    .netsa-share-toast-warning {
        background: rgba(245, 158, 11, 0.95);
    }

    .netsa-share-toast-content {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .netsa-share-toast-content i {
        font-size: 16px;
        flex-shrink: 0;
    }

    .netsa-share-toast-close {
        background: none;
        border: none;
        color: white;
        cursor: pointer;
        font-size: 14px;
        margin-left: auto;
        padding: 0;
        opacity: 0.8;
        transition: opacity 0.2s;
    }

    .netsa-share-toast-close:hover {
        opacity: 1;
    }

    @keyframes netsaSlideInRight {
        from { transform: translateX(100%); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }

    @keyframes netsaSlideOutRight {
        from { transform: translateX(0); opacity: 1; }
        to { transform: translateX(100%); opacity: 0; }
    }

    /* Accessibility improvements */
    [data-share-platform] {
        cursor: pointer;
        transition: all 0.2s ease;
    }

    [data-share-platform]:focus {
        outline: 2px solid var(--accent-green);
        outline-offset: 2px;
    }

    [data-share-platform]:hover {
        transform: translateY(-1px);
    }

    /* High contrast mode support */
    @media (prefers-contrast: high) {
        .netsa-share-toast {
            border: 2px solid white;
        }
    }

    /* Reduced motion support */
    @media (prefers-reduced-motion: reduce) {
        .netsa-share-toast,
        [data-share-platform] {
            animation: none !important;
            transition: none !important;
        }
    }
`;
document.head.appendChild(style);

// Export for module usage
if (typeof module !== 'undefined' && module.exports) {
    module.exports = NetSaSocialSharing;
}