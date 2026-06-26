/**
 * Admin Panel JavaScript
 * For admin-specific functionality
 */

class AdminPanel {
    constructor() {
        this.currentPage = 1;
        this.itemsPerPage = 20;
        this.currentFilter = {};
        
        this.init();
    }
    
    init() {
        this.setupDataTables();
        this.setupCharts();
        this.setupFilters();
        this.setupUserActions();
        this.setupRealTimeUpdates();
    }
    
    setupDataTables() {
        // Initialize user table
        const userTable = document.getElementById('userTable');
        if (userTable) {
            this.userTable = new simpleDatatables.DataTable(userTable, {
                perPage: 20,
                perPageSelect: [10, 20, 50, 100],
                searchable: true,
                sortable: true,
                fixedHeight: true,
                labels: {
                    placeholder: "Cari...",
                    perPage: "{select} data per halaman",
                    noRows: "Tidak ada data",
                    info: "Menampilkan {start} sampai {end} dari {rows} data",
                    noResults: "Tidak ditemukan data yang cocok"
                }
            });
            
            // Add custom search
            const searchInput = document.querySelector('.dataTable-input');
            if (searchInput) {
                searchInput.placeholder = 'Cari user ID, nama, atau no HP...';
            }
        }
        
        // Initialize transaction table
        const transactionTable = document.getElementById('transactionTable');
        if (transactionTable) {
            this.transactionTable = new simpleDatatables.DataTable(transactionTable, {
                perPage: 20,
                perPageSelect: [10, 20, 50, 100],
                searchable: true,
                sortable: true,
                fixedHeight: true,
                columns: [
                    { select: 0, sort: "desc" }, // Date column
                    { select: 4, sort: "desc" }, // Amount column
                    { select: 5, type: "date", format: "YYYY-MM-DD HH:mm:ss" } // Created at
                ]
            });
        }
    }
    
    setupCharts() {
        // Initialize admin charts if Chart.js is available
        if (typeof Chart !== 'undefined' && window.casinoCharts) {
            this.initRevenueChart();
            this.initUserGrowthChart();
            this.initPackageDistributionChart();
        }
    }
    
    initRevenueChart() {
        const canvas = document.getElementById('revenueChart');
        if (!canvas) return;
        
        const ctx = canvas.getContext('2d');
        
        const data = {
            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
            datasets: [{
                label: 'Pendapatan (Juta Rp)',
                data: [12, 19, 8, 15, 22, 18, 25, 30, 28, 35, 40, 45],
                backgroundColor: window.casinoCharts.gradients.success,
                borderColor: window.casinoCharts.colors.success,
                borderWidth: 2,
                fill: true,
                tension: 0.4
            }]
        };
        
        this.revenueChart = new Chart(ctx, {
            type: 'line',
            data: data,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return `Rp ${(context.parsed.y * 1000000).toLocaleString('id-ID')}`;
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return value + ' JT';
                            }
                        }
                    }
                }
            }
        });
    }
    
    initUserGrowthChart() {
        const canvas = document.getElementById('userGrowthChart');
        if (!canvas) return;
        
        const ctx = canvas.getContext('2d');
        
        const data = {
            labels: ['Minggu 1', 'Minggu 2', 'Minggu 3', 'Minggu 4'],
            datasets: [{
                label: 'User Baru',
                data: [45, 60, 75, 90],
                backgroundColor: window.casinoCharts.gradients.primary,
                borderColor: window.casinoCharts.colors.primary,
                borderWidth: 2
            }, {
                label: 'User Aktif',
                data: [120, 150, 180, 210],
                backgroundColor: window.casinoCharts.gradients.info,
                borderColor: window.casinoCharts.colors.info,
                borderWidth: 2
            }]
        };
        
        this.userGrowthChart = new Chart(ctx, {
            type: 'bar',
            data: data,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top'
                    }
                },
                scales: {
                    x: {
                        stacked: false
                    },
                    y: {
                        stacked: false,
                        beginAtZero: true
                    }
                }
            }
        });
    }
    
    initPackageDistributionChart() {
        const canvas = document.getElementById('packageDistributionChart');
        if (!canvas) return;
        
        const ctx = canvas.getContext('2d');
        
        const data = {
            labels: ['Bronze', 'Silver', 'Gold', 'Platinum', 'Diamond'],
            datasets: [{
                data: [40, 25, 20, 10, 5],
                backgroundColor: [
                    '#CD7F32',
                    '#C0C0C0',
                    '#FFD700',
                    '#E5E4E2',
                    '#B9F2FF'
                ]
            }]
        };
        
        this.packageDistributionChart = new Chart(ctx, {
            type: 'pie',
            data: data,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right'
                    }
                }
            }
        });
    }
    
    setupFilters() {
        // Date range filter
        const dateRangePicker = document.getElementById('dateRangePicker');
        if (dateRangePicker) {
            flatpickr(dateRangePicker, {
                mode: "range",
                dateFormat: "Y-m-d",
                locale: "id",
                onChange: (selectedDates) => {
                    if (selectedDates.length === 2) {
                        this.currentFilter.startDate = selectedDates[0].toISOString().split('T')[0];
                        this.currentFilter.endDate = selectedDates[1].toISOString().split('T')[0];
                        this.applyFilters();
                    }
                }
            });
        }
        
        // User status filter
        const statusFilter = document.getElementById('statusFilter');
        if (statusFilter) {
            statusFilter.addEventListener('change', () => {
                this.currentFilter.status = statusFilter.value;
                this.applyFilters();
            });
        }
        
        // Transaction type filter
        const typeFilter = document.getElementById('typeFilter');
        if (typeFilter) {
            typeFilter.addEventListener('change', () => {
                this.currentFilter.type = typeFilter.value;
                this.applyFilters();
            });
        }
        
        // Clear filters button
        const clearFiltersBtn = document.getElementById('clearFilters');
        if (clearFiltersBtn) {
            clearFiltersBtn.addEventListener('click', () => {
                this.clearFilters();
            });
        }
    }
    
    async applyFilters() {
        try {
            const queryParams = new URLSearchParams(this.currentFilter).toString();
            const response = await fetch(`api.php?path=admin/stats&${queryParams}`);
            const data = await response.json();
            
            if (data.success) {
                this.updateDashboard(data.data);
            }
        } catch (error) {
            console.error('Error applying filters:', error);
            window.casinoApp.showNotification('Gagal menerapkan filter', 'danger');
        }
    }
    
    clearFilters() {
        this.currentFilter = {};
        
        // Reset form elements
        document.querySelectorAll('select').forEach(select => {
            select.value = '';
        });
        
        document.querySelectorAll('input[type="date"]').forEach(input => {
            input.value = '';
        });
        
        // Clear date range picker
        const dateRangePicker = document.getElementById('dateRangePicker');
        if (dateRangePicker) {
            dateRangePicker._flatpickr.clear();
        }
        
        // Reload data
        this.applyFilters();
    }
    
    setupUserActions() {
        // User action buttons
        document.addEventListener('click', async (e) => {
            const userId = e.target.closest('[data-user-id]')?.dataset.userId;
            if (!userId) return;
            
            const action = e.target.closest('[data-action]')?.dataset.action;
            
            switch (action) {
                case 'view':
                    this.viewUserDetails(userId);
                    break;
                case 'edit':
                    this.editUser(userId);
                    break;
                case 'suspend':
                    await this.suspendUser(userId);
                    break;
                case 'activate':
                    await this.activateUser(userId);
                    break;
                case 'reset-password':
                    await this.resetPassword(userId);
                    break;
                case 'adjust-balance':
                    this.showBalanceAdjustmentModal(userId);
                    break;
            }
        });
    }
    
    async viewUserDetails(userId) {
        try {
            const response = await fetch(`api.php?path=admin/user&id=${userId}`);
            const data = await response.json();
            
            if (data.success) {
                this.showUserModal(data.data);
            }
        } catch (error) {
            console.error('Error fetching user details:', error);
            window.casinoApp.showNotification('Gagal mengambil data user', 'danger');
        }
    }
    
    showUserModal(userData) {
        const modal = new bootstrap.Modal(document.getElementById('userModal'));
        const modalBody = document.querySelector('#userModal .modal-body');
        
        modalBody.innerHTML = `
            <div class="row">
                <div class="col-md-6">
                    <h6>Informasi User</h6>
                    <table class="table table-sm">
                        <tr><td>User ID:</td><td><strong>${userData.user.user_id}</strong></td></tr>
                        <tr><td>Nama:</td><td>${userData.user.nama}</td></tr>
                        <tr><td>No HP:</td><td>${userData.user.no_hp}</td></tr>
                        <tr><td>Status:</td><td>
                            <span class="badge bg-${userData.user.status === 'active' ? 'success' : 'danger'}">
                                ${userData.user.status}
                            </span>
                        </td></tr>
                        <tr><td>Tanggal Daftar:</td><td>${new Date(userData.user.tanggal_daftar).toLocaleString('id-ID')}</td></tr>
                        <tr><td>Login Terakhir:</td><td>${new Date(userData.user.last_login).toLocaleString('id-ID')}</td></tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <h6>Saldo & Statistik</h6>
                    <table class="table table-sm">
                        <tr><td>Saldo Cash:</td><td class="text-success">Rp ${window.formatNumber(userData.user.saldo_cash)}</td></tr>
                        <tr><td>Saldo Chip:</td><td class="text-warning">${window.formatNumber(userData.user.saldo_chip)}</td></tr>
                        <tr><td>Total Deposit:</td><td>Rp ${window.formatNumber(userData.user.total_deposit)}</td></tr>
                        <tr><td>Total Spin:</td><td>${window.formatNumber(userData.user.jumlah_spin)}</td></tr>
                        <tr><td>Rating Kecanduan:</td><td>${userData.user.rating_kecanduan}/100</td></tr>
                    </table>
                </div>
            </div>
            
            <h6 class="mt-4">Riwayat Game Terakhir</h6>
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Game</th>
                            <th>Taruhan</th>
                            <th>Hasil</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${userData.history.slice(0, 5).map(game => `
                            <tr>
                                <td>${new Date(game.created_at).toLocaleTimeString('id-ID')}</td>
                                <td>${game.game_type}</td>
                                <td>${window.formatNumber(game.bet_amount)}</td>
                                <td class="${game.win_amount > 0 ? 'text-success' : 'text-danger'}">
                                    ${game.win_amount > 0 ? '+' + window.formatNumber(game.win_amount) : '-' + window.formatNumber(game.bet_amount)}
                                </td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            </div>
        `;
        
        modal.show();
    }
    
    async suspendUser(userId) {
        if (!confirm('Anda yakin ingin menangguhkan user ini?')) return;
        
        try {
            const response = await fetch('api.php?path=admin/suspend_user', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ user_id: userId })
            });
            
            const data = await response.json();
            
            if (data.success) {
                window.casinoApp.showNotification('User berhasil ditangguhkan', 'success');
                this.refreshUserTable();
            } else {
                window.casinoApp.showNotification(data.error || 'Gagal menangguhkan user', 'danger');
            }
        } catch (error) {
            console.error('Error suspending user:', error);
            window.casinoApp.showNotification('Gagal menangguhkan user', 'danger');
        }
    }
    
    async activateUser(userId) {
        try {
            const response = await fetch('api.php?path=admin/activate_user', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ user_id: userId })
            });
            
            const data = await response.json();
            
            if (data.success) {
                window.casinoApp.showNotification('User berhasil diaktifkan', 'success');
                this.refreshUserTable();
            } else {
                window.casinoApp.showNotification(data.error || 'Gagal mengaktifkan user', 'danger');
            }
        } catch (error) {
            console.error('Error activating user:', error);
            window.casinoApp.showNotification('Gagal mengaktifkan user', 'danger');
        }
    }
    
    async resetPassword(userId) {
        const newPassword = prompt('Masukkan password baru (minimal 4 karakter):');
        
        if (!newPassword || newPassword.length < 4) {
            window.casinoApp.showNotification('Password minimal 4 karakter', 'warning');
            return;
        }
        
        if (!confirm('Reset password user ini?')) return;
        
        try {
            const response = await fetch('api.php?path=admin/reset_password', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ 
                    user_id: userId,
                    new_password: newPassword 
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                window.casinoApp.showNotification('Password berhasil direset', 'success');
            } else {
                window.casinoApp.showNotification(data.error || 'Gagal reset password', 'danger');
            }
        } catch (error) {
            console.error('Error resetting password:', error);
            window.casinoApp.showNotification('Gagal reset password', 'danger');
        }
    }
    
    showBalanceAdjustmentModal(userId) {
        const modal = new bootstrap.Modal(document.getElementById('balanceModal'));
        const form = document.getElementById('balanceAdjustmentForm');
        
        form.reset();
        form.dataset.userId = userId;
        
        modal.show();
    }
    
    async adjustBalance(e) {
        e.preventDefault();
        
        const form = e.target;
        const userId = form.dataset.userId;
        const cash = parseInt(form.cash.value) || 0;
        const chips = parseInt(form.chips.value) || 0;
        const reason = form.reason.value;
        
        if (cash === 0 && chips === 0) {
            window.casinoApp.showNotification('Masukkan jumlah yang valid', 'warning');
            return;
        }
        
        try {
            const response = await fetch('api.php?path=admin/adjust_balance', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ 
                    user_id: userId,
                    cash: cash,
                    chips: chips,
                    reason: reason
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                window.casinoApp.showNotification('Saldo berhasil disesuaikan', 'success');
                bootstrap.Modal.getInstance(document.getElementById('balanceModal')).hide();
                this.refreshUserTable();
            } else {
                window.casinoApp.showNotification(data.error || 'Gagal menyesuaikan saldo', 'danger');
            }
        } catch (error) {
            console.error('Error adjusting balance:', error);
            window.casinoApp.showNotification('Gagal menyesuaikan saldo', 'danger');
        }
    }
    
    refreshUserTable() {
        if (this.userTable) {
            this.userTable.refresh();
        }
    }
    
    setupRealTimeUpdates() {
        // Update stats every 30 seconds
        setInterval(() => this.updateDashboardStats(), 30000);
        
        // Listen for new notifications
        this.setupWebSocket();
    }
    
    async updateDashboardStats() {
        try {
            const response = await fetch('api.php?path=admin/stats');
            const data = await response.json();
            
            if (data.success) {
                this.updateStatsDisplay(data.data.system);
            }
        } catch (error) {
            console.error('Error updating stats:', error);
        }
    }
    
    updateStatsDisplay(stats) {
        // Update stat cards
        document.querySelectorAll('[data-stat]').forEach(card => {
            const stat = card.dataset.stat;
            if (stats[stat] !== undefined) {
                const valueElement = card.querySelector('.stat-value');
                if (valueElement) {
                    window.casinoCharts.animateValue(
                        valueElement,
                        parseInt(valueElement.textContent.replace(/\D/g, '') || 0),
                        stats[stat],
                        1000,
                        stat.includes('cash') ? '' : ''
                    );
                }
            }
        });
    }
    
    setupWebSocket() {
        // In a real app, you would connect to a WebSocket server
        // For now, simulate with periodic updates
        setInterval(() => {
            this.checkForAlerts();
        }, 60000);
    }
    
    async checkForAlerts() {
        try {
            const response = await fetch('api.php?path=admin/alerts');
            const data = await response.json();
            
            if (data.success && data.data.length > 0) {
                data.data.forEach(alert => {
                    this.showAlert(alert);
                });
            }
        } catch (error) {
            console.error('Error checking alerts:', error);
        }
    }
    
    showAlert(alert) {
        const alertDiv = document.createElement('div');
        alertDiv.className = `alert alert-${alert.type} alert-dismissible fade show`;
        alertDiv.innerHTML = `
            <i class="fas fa-${this.getAlertIcon(alert.type)} me-2"></i>
            <strong>${alert.title}</strong> ${alert.message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        
        const alertContainer = document.getElementById('alertContainer');
        if (alertContainer) {
            alertContainer.appendChild(alertDiv);
            
            // Auto remove after 10 seconds
            setTimeout(() => {
                if (alertDiv.parentNode) {
                    alertDiv.remove();
                }
            }, 10000);
        }
    }
    
    getAlertIcon(type) {
        const icons = {
            'warning': 'exclamation-triangle',
            'danger': 'exclamation-circle',
            'info': 'info-circle',
            'success': 'check-circle'
        };
        return icons[type] || 'info-circle';
    }
    
    updateDashboard(data) {
        // Update charts with filtered data
        if (this.revenueChart && data.revenue) {
            this.revenueChart.data.datasets[0].data = data.revenue;
            this.revenueChart.update();
        }
        
        if (this.userGrowthChart && data.userGrowth) {
            this.userGrowthChart.data.datasets[0].data = data.userGrowth.new;
            this.userGrowthChart.data.datasets[1].data = data.userGrowth.active;
            this.userGrowthChart.update();
        }
        
        // Update statistics display
        this.updateStatsDisplay(data.stats);
    }
}

// Initialize admin panel
document.addEventListener('DOMContentLoaded', function() {
    if (document.body.classList.contains('admin-page')) {
        window.adminPanel = new AdminPanel();
        
        // Attach form submit handler
        const balanceForm = document.getElementById('balanceAdjustmentForm');
        if (balanceForm) {
            balanceForm.addEventListener('submit', (e) => window.adminPanel.adjustBalance(e));
        }
    }
});