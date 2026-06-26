/**
 * Casino Dashboard Charts
 * Using Chart.js for data visualization
 */

class CasinoCharts {
    constructor() {
        this.charts = {};
        this.colors = {
            primary: '#e94560',
            secondary: '#0f3460',
            success: '#28a745',
            warning: '#ffc107',
            danger: '#dc3545',
            info: '#17a2b8',
            dark: '#1a1a2e',
            light: '#f8f9fa',
            casinoGold: '#ffd700',
            casinoRed: '#ff4444',
            casinoGreen: '#00c851',
            casinoPurple: '#9c27b0'
        };
        
        // Gradient backgrounds
        this.gradients = {
            primary: this.createGradient('#e94560', '#ff6b8b'),
            success: this.createGradient('#28a745', '#20c997'),
            warning: this.createGradient('#ffc107', '#ff9800'),
            danger: this.createGradient('#dc3545', '#ff7676'),
            info: this.createGradient('#17a2b8', '#29d6e0')
        };
    }
    
    createGradient(color1, color2) {
        const ctx = document.createElement('canvas').getContext('2d');
        const gradient = ctx.createLinearGradient(0, 0, 0, 400);
        gradient.addColorStop(0, color1);
        gradient.addColorStop(1, color2);
        return gradient;
    }
    
    initAllCharts() {
        this.initBalanceChart();
        this.initActivityChart();
        this.initWinLossChart();
        this.initAddictionChart();
        this.initPackageSalesChart();
    }
    
    initBalanceChart() {
        const canvas = document.getElementById('balanceChart');
        if (!canvas) return;
        
        const ctx = canvas.getContext('2d');
        
        // Sample data - in real app, fetch from API
        const data = {
            labels: ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'],
            datasets: [{
                label: 'Saldo Cash',
                data: [1000000, 1500000, 1200000, 1800000, 2200000, 1900000, 2500000],
                backgroundColor: this.gradients.primary,
                borderColor: this.colors.primary,
                borderWidth: 2,
                fill: true,
                tension: 0.4
            }, {
                label: 'Saldo Chip',
                data: [500000, 800000, 600000, 900000, 1200000, 1100000, 1500000],
                backgroundColor: this.gradients.warning,
                borderColor: this.colors.warning,
                borderWidth: 2,
                fill: true,
                tension: 0.4
            }]
        };
        
        this.charts.balance = new Chart(ctx, {
            type: 'line',
            data: data,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            color: this.colors.light,
                            font: {
                                size: 12
                            }
                        }
                    },
                    tooltip: {
                        backgroundColor: this.colors.dark,
                        titleColor: this.colors.light,
                        bodyColor: this.colors.light,
                        borderColor: this.colors.primary,
                        borderWidth: 1,
                        callbacks: {
                            label: function(context) {
                                let label = context.dataset.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                if (context.parsed.y !== null) {
                                    if (context.dataset.label.includes('Cash')) {
                                        label += 'Rp ' + context.parsed.y.toLocaleString('id-ID');
                                    } else {
                                        label += context.parsed.y.toLocaleString('id-ID') + ' chips';
                                    }
                                }
                                return label;
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: {
                            color: 'rgba(255, 255, 255, 0.1)'
                        },
                        ticks: {
                            color: this.colors.light
                        }
                    },
                    y: {
                        grid: {
                            color: 'rgba(255, 255, 255, 0.1)'
                        },
                        ticks: {
                            color: this.colors.light,
                            callback: function(value) {
                                return value.toLocaleString('id-ID');
                            }
                        }
                    }
                },
                interaction: {
                    intersect: false,
                    mode: 'index'
                }
            }
        });
    }
    
    initActivityChart() {
        const canvas = document.getElementById('activityChart');
        if (!canvas) return;
        
        const ctx = canvas.getContext('2d');
        
        const data = {
            labels: ['00-04', '04-08', '08-12', '12-16', '16-20', '20-24'],
            datasets: [{
                label: 'Jumlah Spin',
                data: [15, 30, 45, 60, 45, 30],
                backgroundColor: this.gradients.info,
                borderColor: this.colors.info,
                borderWidth: 2,
                barPercentage: 0.6
            }, {
                label: 'Jumlah Deposit',
                data: [2, 5, 8, 12, 8, 4],
                backgroundColor: this.gradients.success,
                borderColor: this.colors.success,
                borderWidth: 2,
                barPercentage: 0.6
            }]
        };
        
        this.charts.activity = new Chart(ctx, {
            type: 'bar',
            data: data,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            color: this.colors.light
                        }
                    },
                    tooltip: {
                        backgroundColor: this.colors.dark,
                        titleColor: this.colors.light,
                        bodyColor: this.colors.light
                    }
                },
                scales: {
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            color: this.colors.light
                        }
                    },
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(255, 255, 255, 0.1)'
                        },
                        ticks: {
                            color: this.colors.light,
                            callback: function(value) {
                                return value;
                            }
                        }
                    }
                }
            }
        });
    }
    
    initWinLossChart() {
        const canvas = document.getElementById('winLossChart');
        if (!canvas) return;
        
        const ctx = canvas.getContext('2d');
        
        const data = {
            labels: ['Menang', 'Kalah'],
            datasets: [{
                data: [65, 35],
                backgroundColor: [
                    this.gradients.success,
                    this.gradients.danger
                ],
                borderColor: [
                    this.colors.success,
                    this.colors.danger
                ],
                borderWidth: 2,
                hoverOffset: 15
            }]
        };
        
        this.charts.winLoss = new Chart(ctx, {
            type: 'doughnut',
            data: data,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            color: this.colors.light,
                            padding: 20,
                            font: {
                                size: 12
                            }
                        }
                    },
                    tooltip: {
                        backgroundColor: this.colors.dark,
                        titleColor: this.colors.light,
                        bodyColor: this.colors.light,
                        callbacks: {
                            label: function(context) {
                                const label = context.label || '';
                                const value = context.parsed || 0;
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = Math.round((value / total) * 100);
                                return `${label}: ${percentage}% (${value} kali)`;
                            }
                        }
                    }
                },
                cutout: '70%'
            }
        });
    }
    
    initAddictionChart() {
        const canvas = document.getElementById('addictionChart');
        if (!canvas) return;
        
        const ctx = canvas.getContext('2d');
        
        const data = {
            labels: ['Minggu 1', 'Minggu 2', 'Minggu 3', 'Minggu 4'],
            datasets: [{
                label: 'Rating Kecanduan',
                data: [25, 45, 65, 80],
                backgroundColor: this.gradients.danger,
                borderColor: this.colors.danger,
                borderWidth: 2,
                fill: true,
                tension: 0.4
            }]
        };
        
        this.charts.addiction = new Chart(ctx, {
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
                        backgroundColor: this.colors.dark,
                        titleColor: this.colors.light,
                        bodyColor: this.colors.light,
                        callbacks: {
                            label: function(context) {
                                return `Rating: ${context.parsed.y}/100`;
                            }
                        }
                    },
                    annotation: {
                        annotations: {
                            line1: {
                                type: 'line',
                                yMin: 30,
                                yMax: 30,
                                borderColor: this.colors.success,
                                borderWidth: 2,
                                borderDash: [5, 5],
                                label: {
                                    content: 'Aman',
                                    enabled: true,
                                    position: 'end',
                                    backgroundColor: this.colors.success,
                                    color: 'white'
                                }
                            },
                            line2: {
                                type: 'line',
                                yMin: 70,
                                yMax: 70,
                                borderColor: this.colors.warning,
                                borderWidth: 2,
                                borderDash: [5, 5],
                                label: {
                                    content: 'Waspada',
                                    enabled: true,
                                    position: 'end',
                                    backgroundColor: this.colors.warning,
                                    color: 'black'
                                }
                            },
                            line3: {
                                type: 'line',
                                yMin: 90,
                                yMax: 90,
                                borderColor: this.colors.danger,
                                borderWidth: 2,
                                borderDash: [5, 5],
                                label: {
                                    content: 'Bahaya',
                                    enabled: true,
                                    position: 'end',
                                    backgroundColor: this.colors.danger,
                                    color: 'white'
                                }
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: {
                            color: 'rgba(255, 255, 255, 0.1)'
                        },
                        ticks: {
                            color: this.colors.light
                        }
                    },
                    y: {
                        min: 0,
                        max: 100,
                        grid: {
                            color: 'rgba(255, 255, 255, 0.1)'
                        },
                        ticks: {
                            color: this.colors.light,
                            callback: function(value) {
                                return value + '/100';
                            }
                        }
                    }
                }
            }
        });
    }
    
    initPackageSalesChart() {
        const canvas = document.getElementById('packageSalesChart');
        if (!canvas) return;
        
        const ctx = canvas.getContext('2d');
        
        const data = {
            labels: ['Bronze', 'Silver', 'Gold', 'Platinum', 'Diamond'],
            datasets: [{
                label: 'Jumlah Penjualan',
                data: [120, 85, 60, 35, 15],
                backgroundColor: [
                    'rgba(205, 127, 50, 0.7)',
                    'rgba(192, 192, 192, 0.7)',
                    'rgba(255, 215, 0, 0.7)',
                    'rgba(229, 228, 226, 0.7)',
                    'rgba(185, 242, 255, 0.7)'
                ],
                borderColor: [
                    '#CD7F32',
                    '#C0C0C0',
                    '#FFD700',
                    '#E5E4E2',
                    '#B9F2FF'
                ],
                borderWidth: 2
            }]
        };
        
        this.charts.packageSales = new Chart(ctx, {
            type: 'polarArea',
            data: data,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right',
                        labels: {
                            color: this.colors.light,
                            padding: 20
                        }
                    },
                    tooltip: {
                        backgroundColor: this.colors.dark,
                        titleColor: this.colors.light,
                        bodyColor: this.colors.light,
                        callbacks: {
                            label: function(context) {
                                const label = context.label || '';
                                const value = context.parsed || 0;
                                return `${label}: ${value} penjualan`;
                            }
                        }
                    }
                },
                scales: {
                    r: {
                        ticks: {
                            display: false
                        },
                        grid: {
                            color: 'rgba(255, 255, 255, 0.1)'
                        }
                    }
                }
            }
        });
    }
    
    updateChart(chartName, newData) {
        if (this.charts[chartName]) {
            this.charts[chartName].data = newData;
            this.charts[chartName].update();
        }
    }
    
    destroyChart(chartName) {
        if (this.charts[chartName]) {
            this.charts[chartName].destroy();
            delete this.charts[chartName];
        }
    }
    
    destroyAllCharts() {
        Object.keys(this.charts).forEach(chartName => {
            this.destroyChart(chartName);
        });
    }
    
    // Real-time data updates
    async fetchChartData(chartType, period = 'week') {
        try {
            const response = await fetch(`api.php?path=user/stats&chart=${chartType}&period=${period}`);
            const data = await response.json();
            return data;
        } catch (error) {
            console.error('Error fetching chart data:', error);
            return null;
        }
    }
    
    // Animation effects
    animateValue(element, start, end, duration, suffix = '') {
        if (!element) return;
        
        const startTime = performance.now();
        const formatNumber = (num) => {
            if (num >= 1000000) {
                return (num / 1000000).toFixed(1) + 'M';
            } else if (num >= 1000) {
                return (num / 1000).toFixed(1) + 'K';
            }
            return num.toString();
        };
        
        const animate = (currentTime) => {
            const elapsed = currentTime - startTime;
            const progress = Math.min(elapsed / duration, 1);
            
            const currentValue = start + (end - start) * progress;
            element.textContent = formatNumber(Math.floor(currentValue)) + suffix;
            
            if (progress < 1) {
                requestAnimationFrame(animate);
            }
        };
        
        requestAnimationFrame(animate);
    }
    
    // Initialize animated counters
    initAnimatedCounters() {
        document.querySelectorAll('.animated-counter').forEach(counter => {
            const target = parseInt(counter.dataset.target) || 0;
            const suffix = counter.dataset.suffix || '';
            const duration = parseInt(counter.dataset.duration) || 2000;
            
            this.animateValue(counter, 0, target, duration, suffix);
        });
    }
    
    // Create sparkline chart
    createSparkline(container, data, color = this.colors.primary) {
        if (!container) return;
        
        const canvas = document.createElement('canvas');
        canvas.width = container.clientWidth;
        canvas.height = container.clientHeight;
        container.appendChild(canvas);
        
        const ctx = canvas.getContext('2d');
        const width = canvas.width;
        const height = canvas.height;
        const max = Math.max(...data);
        const min = Math.min(...data);
        const range = max - min || 1;
        
        // Clear canvas
        ctx.clearRect(0, 0, width, height);
        
        // Draw line
        ctx.beginPath();
        ctx.strokeStyle = color;
        ctx.lineWidth = 2;
        ctx.lineJoin = 'round';
        ctx.lineCap = 'round';
        
        data.forEach((value, index) => {
            const x = (index / (data.length - 1)) * width;
            const y = height - ((value - min) / range) * height;
            
            if (index === 0) {
                ctx.moveTo(x, y);
            } else {
                ctx.lineTo(x, y);
            }
        });
        
        ctx.stroke();
        
        // Add gradient fill
        const gradient = ctx.createLinearGradient(0, 0, 0, height);
        gradient.addColorStop(0, color + '40');
        gradient.addColorStop(1, color + '00');
        
        ctx.lineTo(width, height);
        ctx.lineTo(0, height);
        ctx.closePath();
        ctx.fillStyle = gradient;
        ctx.fill();
        
        return canvas;
    }
}

// Initialize charts when document is ready
document.addEventListener('DOMContentLoaded', function() {
    // Register Chart.js plugins
    Chart.register(ChartAnnotation);
    
    // Initialize casino charts
    window.casinoCharts = new CasinoCharts();
    
    // Initialize charts if on dashboard or admin page
    if (document.querySelector('#balanceChart') || 
        document.querySelector('.chart-container')) {
        casinoCharts.initAllCharts();
        casinoCharts.initAnimatedCounters();
    }
    
    // Initialize sparklines
    document.querySelectorAll('.sparkline-container').forEach(container => {
        const dataStr = container.dataset.values;
        if (dataStr) {
            const data = dataStr.split(',').map(Number);
            const color = container.dataset.color || casinoCharts.colors.primary;
            casinoCharts.createSparkline(container, data, color);
        }
    });
    
    // Auto-refresh charts every 30 seconds
    setInterval(() => {
        if (casinoCharts && casinoCharts.charts.balance) {
            // In real app, fetch new data and update charts
            // For now, just trigger a refresh
            Object.values(casinoCharts.charts).forEach(chart => {
                chart.update('none');
            });
        }
    }, 30000);
});

// Export for use in other modules
if (typeof module !== 'undefined' && module.exports) {
    module.exports = CasinoCharts;
}