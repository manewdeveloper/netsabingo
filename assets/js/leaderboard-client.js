/**
 * Leaderboard Client JavaScript Module
 * Handles real-time updates, sorting, searching, and interactions
 */

class LeaderboardClient {
    constructor(options = {}) {
        this.options = {
            apiEndpoint: options.apiEndpoint || '/api/leaderboard_client_api.php',
            autoRefresh: options.autoRefresh !== false,
            refreshInterval: options.refreshInterval || 30000,
            enableAnimations: options.enableAnimations !== false,
            ...options
        };
        
        this.currentData = [];
        this.currentFilters = {
            period: 'all_time',
            sort_by: 'rank',
            search: '',
            limit: 50,
            offset: 0
        };
        
        this.isLoading = false;
        this.refreshTimer = null;
        this.init();
    }
    
    /**
     * Initialize the leaderboard client
     */
    init() {
        this.bindEvents();
        this.setupKeyboardShortcuts();
        this.startAutoRefresh();
        this.loadInitialData();
    }
    
    /**
     * Bind event listeners
     */
    bindEvents() {
        // Search input
        const searchInput = document.getElementById('searchInput');
        if (searchInput) {
            let searchTimeout;
            searchInput.addEventListener('input', (e) => {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    this.search(e.target.value);
                }, 300);
            });
        }
        
        // Sort dropdown
        const sortDropdown = document.getElementById('sortBy');
        if (sortDropdown) {
            sortDropdown.addEventListener('change', (e) => {
                this.sortBy(e.target.value);
            });
        }
        
        // Period buttons
        document.querySelectorAll('.period-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const period = e.currentTarget.dataset.period || 
                             e.currentTarget.textContent.toLowerCase().trim();
                this.changePeriod(period);
            });
        });
        
        // Refresh button
        const refreshBtn = document.querySelector('[onclick*="refreshLeaderboard"]');
        if (refreshBtn) {
            refreshBtn.addEventListener('click', (e) => {
                e.preventDefault();
                this.refresh();
            });
        }
        
        // Export button
        const exportBtn = document.querySelector('[onclick*="exportData"]');
        if (exportBtn) {
            exportBtn.addEventListener('click', (e) => {
                e.preventDefault();
                this.exportData();
            });
        }
        
        // Sortable table headers
        document.querySelectorAll('.leaderboard-table th[onclick]').forEach(th => {
            th.addEventListener('click', (e) => {
                const column = e.currentTarget.textContent.toLowerCase().trim();
                this.sortBy(column);
            });
        });
        
        // Visibility change to pause/resume auto-refresh
        document.addEventListener('visibilitychange', () => {
            if (document.hidden) {
                this.stopAutoRefresh();
            } else {
                this.startAutoRefresh();
            }
        });
    }
    
    /**
     * Setup keyboard shortcuts
     */
    setupKeyboardShortcuts() {
        document.addEventListener('keydown', (e) => {
            // Ctrl/Cmd + K for search
            if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
                e.preventDefault();
                const searchInput = document.getElementById('searchInput');
                if (searchInput) searchInput.focus();
            }
            
            // Escape to clear search
            if (e.key === 'Escape') {
                const searchInput = document.getElementById('searchInput');
                if (searchInput) {
                    searchInput.value = '';
                    this.search('');
                }
            }
            
            // Ctrl/Cmd + R to refresh
            if ((e.ctrlKey || e.metaKey) && e.key === 'r') {
                e.preventDefault();
                this.refresh();
            }
            
            // Arrow keys for navigation (when search is focused)
            const searchInput = document.getElementById('searchInput');
            if (searchInput === document.activeElement) {
                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    this.navigateResults(1);
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    this.navigateResults(-1);
                }
            }
        });
    }
    
    /**
     * Load initial data
     */
    async loadInitialData() {
        const urlParams = new URLSearchParams(window.location.search);
        this.currentFilters = {
            period: urlParams.get('period') || 'all_time',
            sort_by: urlParams.get('sort_by') || 'rank',
            search: urlParams.get('search') || '',
            limit: parseInt(urlParams.get('limit')) || 50,
            offset: parseInt(urlParams.get('offset')) || 0
        };
        
        await this.loadData();
    }
    
    /**
     * Load data from API
     */
    async loadData() {
        if (this.isLoading) return;
        
        this.setLoading(true);
        
        try {
            const params = new URLSearchParams(this.currentFilters);
            const response = await fetch(`${this.options.apiEndpoint}?${params}`);
            const result = await response.json();
            
            if (result.success) {
                this.currentData = result.data;
                this.renderLeaderboard(result);
                this.updateStats(result.stats);
                this.updatePagination(result.pagination);
            } else {
                this.showError(result.error || 'Failed to load data');
            }
        } catch (error) {
            this.showError('Network error: ' + error.message);
        } finally {
            this.setLoading(false);
        }
    }
    
    /**
     * Render leaderboard data
     */
    renderLeaderboard(data) {
        const tbody = document.getElementById('leaderboardBody');
        if (!tbody) return;
        
        if (data.data.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="7" class="text-center py-5">
                        <i class="fas fa-search fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">No players found</h5>
                        <p class="text-muted">Try adjusting your search or filters</p>
                    </td>
                </tr>
            `;
            return;
        }
        
        tbody.innerHTML = data.data.map((player, index) => this.createPlayerRow(player, index)).join('');
        
        // Add animations if enabled
        if (this.options.enableAnimations) {
            this.animateRows();
        }
    }
    
    /**
     * Create player row HTML
     */
    createPlayerRow(player, index) {
        const isCurrentUser = player.is_current_user || false;
        const rankBadge = this.getRankBadge(player.rank);
        const bonusBadge = this.getBonusBadge(player);
        
        return `
            <tr class="${isCurrentUser ? 'current-user' : ''}" data-rank="${player.rank}">
                <td>${rankBadge}</td>
                <td>
                    <div class="player-info">
                        ${player.avatar_url ? 
                            `<img src="${player.avatar_url}" class="player-avatar" alt="Avatar">` :
                            `<div class="player-avatar-placeholder">${player.username.substring(0, 2).toUpperCase()}</div>`
                        }
                        <div>
                            <div class="player-name">
                                ${this.highlightSearch(player.username)}
                                ${isCurrentUser ? '<span class="badge bg-primary ms-2">YOU</span>' : ''}
                            </div>
                            <div class="player-email">${player.email}</div>
                        </div>
                    </div>
                </td>
                <td>
                    <div class="score-display">${this.formatNumber(player.score)}</div>
                </td>
                <td>${this.formatNumber(player.games_played)}</td>
                <td>
                    <div class="progress mb-1" style="width: 100px;">
                        <div class="progress-bar" style="width: ${Math.min(player.win_percentage, 100)}%"></div>
                    </div>
                    <small>${player.win_percentage}%</small>
                </td>
                <td>${this.formatCurrency(player.total_winnings)}</td>
                <td>${bonusBadge}</td>
            </tr>
        `;
    }
    
    /**
     * Get rank badge HTML
     */
    getRankBadge(rank) {
        if (rank <= 3) {
            const classes = ['gold', 'silver', 'bronze'];
            return `<div class="rank-badge ${classes[rank - 1]}">${rank}</div>`;
        }
        return `<div class="rank-badge standard">${rank}</div>`;
    }
    
    /**
     * Get bonus badge HTML
     */
    getBonusBadge(player) {
        if (player.has_bonus && player.bonus_multiplier > 0) {
            return `<span class="bonus-badge">
                <i class="fas fa-star me-1"></i>${player.bonus_multiplier}x Bonus
            </span>`;
        }
        return '<span class="text-muted">-</span>';
    }
    
    /**
     * Highlight search term in text
     */
    highlightSearch(text) {
        if (!this.currentFilters.search) return text;
        
        const regex = new RegExp(`(${this.currentFilters.search})`, 'gi');
        return text.replace(regex, '<mark>$1</mark>');
    }
    
    /**
     * Animate table rows
     */
    animateRows() {
        const rows = document.querySelectorAll('#leaderboardBody tr');
        rows.forEach((row, index) => {
            row.style.opacity = '0';
            row.style.transform = 'translateY(20px)';
            
            setTimeout(() => {
                row.style.transition = 'all 0.3s ease';
                row.style.opacity = '1';
                row.style.transform = 'translateY(0)';
            }, index * 50);
        });
    }
    
    /**
     * Update statistics
     */
    updateStats(stats) {
        const statElements = {
            'total_players': stats.total_players || 0,
            'total_games': stats.total_games || 0,
            'total_wins': stats.total_wins || 0,
            'total_winnings': stats.total_winnings || 0
        };
        
        Object.entries(statElements).forEach(([key, value]) => {
            const element = document.querySelector(`[data-stat="${key}"]`);
            if (element) {
                this.animateNumber(element, value);
            }
        });
    }
    
    /**
     * Animate number counting
     */
    animateNumber(element, target) {
        const start = parseInt(element.textContent.replace(/[^0-9]/g, '')) || 0;
        const duration = 1000;
        const startTime = performance.now();
        
        const updateNumber = (currentTime) => {
            const elapsed = currentTime - startTime;
            const progress = Math.min(elapsed / duration, 1);
            const current = Math.floor(start + (target - start) * progress);
            
            element.textContent = this.formatNumber(current);
            
            if (progress < 1) {
                requestAnimationFrame(updateNumber);
            }
        };
        
        requestAnimationFrame(updateNumber);
    }
    
    /**
     * Update pagination
     */
    updatePagination(pagination) {
        const resultsInfo = document.querySelector('.leaderboard-container h4');
        if (resultsInfo && pagination) {
            const showing = Math.min(pagination.limit, pagination.total);
            resultsInfo.innerHTML = `
                <i class="fas fa-trophy me-2"></i>Player Rankings - 
                ${this.currentFilters.period.charAt(0).toUpperCase() + this.currentFilters.period.slice(1)}
                ${this.currentFilters.search ? 
                    `<small class="text-muted">(Search: "${this.currentFilters.search}")</small>` : ''}
                <small class="text-muted">- Showing ${showing} of ${pagination.total}</small>
            `;
        }
    }
    
    /**
     * Search players
     */
    async search(searchTerm) {
        this.currentFilters.search = searchTerm;
        this.currentFilters.offset = 0; // Reset pagination
        await this.loadData();
        this.updateURL();
    }
    
    /**
     * Sort by column
     */
    async sortBy(sortBy) {
        this.currentFilters.sort_by = sortBy;
        this.currentFilters.offset = 0; // Reset pagination
        await this.loadData();
        this.updateURL();
        this.updateSortIndicators(sortBy);
    }
    
    /**
     * Change period
     */
    async changePeriod(period) {
        this.currentFilters.period = period;
        this.currentFilters.offset = 0; // Reset pagination
        await this.loadData();
        this.updateURL();
        this.updatePeriodButtons(period);
    }
    
    /**
     * Refresh data
     */
    async refresh() {
        await this.loadData();
        this.showNotification('Leaderboard refreshed', 'success');
    }
    
    /**
     * Export data
     */
    async exportData() {
        try {
            const formData = new FormData();
            formData.append('action', 'export');
            formData.append('period', this.currentFilters.period);
            
            const response = await fetch(this.options.apiEndpoint, {
                method: 'POST',
                body: formData
            });
            
            if (response.ok) {
                const blob = await response.blob();
                const url = window.URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = `leaderboard-${this.currentFilters.period}-${new Date().toISOString().split('T')[0]}.csv`;
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
                window.URL.revokeObjectURL(url);
                
                this.showNotification('Data exported successfully', 'success');
            } else {
                throw new Error('Export failed');
            }
        } catch (error) {
            this.showNotification('Export failed: ' + error.message, 'error');
        }
    }
    
    /**
     * Update URL parameters
     */
    updateURL() {
        const url = new URL(window.location);
        Object.entries(this.currentFilters).forEach(([key, value]) => {
            if (value) {
                url.searchParams.set(key, value);
            } else {
                url.searchParams.delete(key);
            }
        });
        window.history.replaceState({}, '', url);
    }
    
    /**
     * Update sort indicators
     */
    updateSortIndicators(sortBy) {
        document.querySelectorAll('.leaderboard-table th i').forEach(icon => {
            icon.className = 'fas fa-sort';
        });
        
        const activeHeader = Array.from(document.querySelectorAll('.leaderboard-table th'))
            .find(th => th.textContent.toLowerCase().includes(sortBy));
        
        if (activeHeader) {
            const icon = activeHeader.querySelector('i');
            if (icon) {
                icon.className = 'fas fa-sort-up';
            }
        }
    }
    
    /**
     * Update period buttons
     */
    updatePeriodButtons(period) {
        document.querySelectorAll('.period-btn').forEach(btn => {
            btn.classList.remove('active');
        });
        
        const activeBtn = Array.from(document.querySelectorAll('.period-btn'))
            .find(btn => btn.textContent.toLowerCase().includes(period));
        
        if (activeBtn) {
            activeBtn.classList.add('active');
        }
    }
    
    /**
     * Start auto-refresh
     */
    startAutoRefresh() {
        if (this.options.autoRefresh && !this.refreshTimer) {
            this.refreshTimer = setInterval(() => {
                if (!this.isLoading && document.visibilityState === 'visible') {
                    this.refresh();
                }
            }, this.options.refreshInterval);
        }
    }
    
    /**
     * Stop auto-refresh
     */
    stopAutoRefresh() {
        if (this.refreshTimer) {
            clearInterval(this.refreshTimer);
            this.refreshTimer = null;
        }
    }
    
    /**
     * Set loading state
     */
    setLoading(loading) {
        this.isLoading = loading;
        const spinner = document.getElementById('loadingSpinner');
        const container = document.getElementById('resultsContainer');
        
        if (spinner) {
            spinner.classList.toggle('active', loading);
        }
        if (container) {
            container.style.opacity = loading ? '0.5' : '1';
        }
    }
    
    /**
     * Show error message
     */
    showError(message) {
        this.showNotification(message, 'error');
    }
    
    /**
     * Show notification
     */
    showNotification(message, type = 'info') {
        // Create notification element
        const notification = document.createElement('div');
        notification.className = `alert alert-${type === 'error' ? 'danger' : type} alert-dismissible fade show position-fixed`;
        notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
        notification.innerHTML = `
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        
        document.body.appendChild(notification);
        
        // Auto-remove after 5 seconds
        setTimeout(() => {
            if (notification.parentNode) {
                notification.remove();
            }
        }, 5000);
    }
    
    /**
     * Format number with thousands separator
     */
    formatNumber(num) {
        return new Intl.NumberFormat().format(num);
    }
    
    /**
     * Format currency
     */
    formatCurrency(amount) {
        return new Intl.NumberFormat('en-US', {
            style: 'currency',
            currency: 'ETB'
        }).format(amount);
    }
    
    /**
     * Navigate through search results with arrow keys
     */
    navigateResults(direction) {
        const rows = document.querySelectorAll('#leaderboardBody tr:not([style*="display: none"])');
        const currentIndex = Array.from(rows).findIndex(row => row.classList.contains('highlight'));
        
        let newIndex = currentIndex + direction;
        if (newIndex < 0) newIndex = rows.length - 1;
        if (newIndex >= rows.length) newIndex = 0;
        
        rows.forEach(row => row.classList.remove('highlight'));
        rows[newIndex].classList.add('highlight');
        rows[newIndex].scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
    
    /**
     * Destroy the leaderboard client
     */
    destroy() {
        this.stopAutoRefresh();
        // Remove event listeners and clean up
    }
}

// Auto-initialize when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    // Check if leaderboard container exists
    if (document.querySelector('.leaderboard-container')) {
        window.leaderboardClient = new LeaderboardClient({
            apiEndpoint: '/api/leaderboard_client_api.php',
            autoRefresh: true,
            refreshInterval: 30000,
            enableAnimations: true
        });
    }
});

// Export for module systems
if (typeof module !== 'undefined' && module.exports) {
    module.exports = LeaderboardClient;
}
