</div>
    </div>

    <!-- Include mobile navigation JavaScript -->
    <script src="assets/js/mobile-nav.js"></script>
    <link rel="stylesheet" href="assets/css/responsive.css">
    
    <!-- Performance monitoring for mobile -->
    <script>
    // Monitor performance on mobile devices
    if (window.innerWidth <= 768) {
        // Reduce animations on low-end devices
        const start = performance.now();
        window.addEventListener('load', function() {
            const loadTime = performance.now() - start;
            if (loadTime > 2000) {
                // Disable animations for better performance
                document.body.style.setProperty('--transition', 'none');
            }
        });
    }
    
    // Service Worker registration for offline support (optional)
    if ('serviceWorker' in navigator && window.innerWidth <= 768) {
        // Uncomment when service worker is available
        // navigator.serviceWorker.register('/sw.js');
    }
    </script>
</body>
</html>
