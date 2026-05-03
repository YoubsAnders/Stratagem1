/**
 * Dashboard Optimization JavaScript
 * Handles lazy loading, virtual scrolling, and chart management
 */

// Alpine.js component for dashboard optimization
function dashboardOptimizer() {
    return {
        chartsLoaded: false,
        charts: {
            trends: null,
            sentiment: null,
            sources: null,
            keywords: null,
            competitors: null
        },
        
        init() {
            // Initialize intersection observer for lazy loading
            this.setupIntersectionObserver();
            
            // Listen for Livewire events
            this.setupLivewireListeners();
            
            // Setup chart.js defaults
            this.setupChartDefaults();
        },

        setupIntersectionObserver() {
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const target = entry.target;
                        
                        // Load charts when they come into view
                        if (target.classList.contains('chart-container') && !this.chartsLoaded) {
                            this.loadChartsIfNeeded();
                        }
                        
                        // Load secondary data when sidebar comes into view
                        if (target.classList.contains('sidebar-content')) {
                            this.$wire.loadSecondaryData();
                        }
                    }
                });
            }, {
                threshold: 0.1,
                rootMargin: '50px'
            });

            // Observe chart containers
            document.querySelectorAll('.chart-container').forEach(el => {
                observer.observe(el);
            });

            // Observe sidebar
            document.querySelectorAll('.sidebar-content').forEach(el => {
                observer.observe(el);
            });
        },

        setupLivewireListeners() {
            // Listen for chart data updates
            Livewire.on('chartDataLoaded', (data) => {
                this.updateCharts(data[0]);
            });

            // Listen for data refresh events
            Livewire.on('dataRefreshed', () => {
                this.refreshCharts();
            });
        },

        setupChartDefaults() {
            if (typeof Chart !== 'undefined') {
                Chart.defaults.responsive = true;
                Chart.defaults.maintainAspectRatio = false;
                Chart.defaults.plugins.legend.display = false;
                Chart.defaults.animation.duration = 750;
                Chart.defaults.interaction.intersect = false;
                Chart.defaults.interaction.mode = 'index';
            }
        },

        loadChartsIfNeeded() {
            if (!this.chartsLoaded && this.$wire.enableLazyLoading) {
                this.$wire.loadChartData();
                this.chartsLoaded = true;
            } else if (!this.$wire.enableLazyLoading) {
                this.initializeCharts();
            }
        },

        initializeCharts() {
            // Destroy existing charts
            Object.values(this.charts).forEach(chart => {
                if (chart) chart.destroy();
            });

            // Initialize new charts
            this.initTrendsChart();
            this.initSentimentChart();
            this.initSourcesChart();
            this.initKeywordsChart();
            this.initCompetitorsChart();
        },

        initTrendsChart() {
            const ctx = document.getElementById('trendsChart');
            if (!ctx) return;

            this.charts.trends = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: this.$wire.captureTrends?.map(item => item.date) || [],
                    datasets: [{
                        label: 'Captures',
                        data: this.$wire.captureTrends?.map(item => item.count) || [],
                        borderColor: 'rgb(75, 192, 192)',
                        backgroundColor: 'rgba(75, 192, 192, 0.1)',
                        tension: 0.4,
                        fill: true,
                        pointRadius: 4,
                        pointHoverRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: 'rgba(0, 0, 0, 0.8)',
                            titleColor: 'white',
                            bodyColor: 'white',
                            borderColor: 'rgba(75, 192, 192, 1)',
                            borderWidth: 1
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: { color: 'rgba(0, 0, 0, 0.1)' },
                            ticks: { color: '#6b7280' }
                        },
                        x: {
                            grid: { display: false },
                            ticks: { color: '#6b7280' }
                        }
                    },
                    elements: {
                        point: {
                            hoverBackgroundColor: 'rgb(75, 192, 192)'
                        }
                    }
                }
            });
        },

        initSentimentChart() {
            const ctx = document.getElementById('sentimentChart');
            if (!ctx) return;

            const sentimentData = this.$wire.sentimentChart || { positive: 0, neutral: 0, negative: 0 };

            this.charts.sentiment = new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: ['Positive', 'Neutral', 'Negative'],
                    datasets: [{
                        data: [sentimentData.positive, sentimentData.neutral, sentimentData.negative],
                        backgroundColor: [
                            'rgba(34, 197, 94, 0.8)',
                            'rgba(156, 163, 175, 0.8)',
                            'rgba(239, 68, 68, 0.8)'
                        ],
                        borderWidth: 0,
                        hoverOffset: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                padding: 20,
                                usePointStyle: true,
                                color: '#6b7280'
                            }
                        },
                        tooltip: {
                            backgroundColor: 'rgba(0, 0, 0, 0.8)',
                            titleColor: 'white',
                            bodyColor: 'white'
                        }
                    },
                    cutout: '60%'
                }
            });
        },

        initSourcesChart() {
            const ctx = document.getElementById('sourcesChart');
            if (!ctx) return;

            this.charts.sources = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: this.$wire.topSources?.map(item => item.source) || [],
                    datasets: [{
                        label: 'Captures',
                        data: this.$wire.topSources?.map(item => item.count) || [],
                        backgroundColor: 'rgba(59, 130, 246, 0.8)',
                        borderColor: 'rgb(59, 130, 246)',
                        borderWidth: 1,
                        borderRadius: 4,
                        borderSkipped: false
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: 'rgba(0, 0, 0, 0.8)',
                            titleColor: 'white',
                            bodyColor: 'white'
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: { color: 'rgba(0, 0, 0, 0.1)' },
                            ticks: { color: '#6b7280' }
                        },
                        x: {
                            grid: { display: false },
                            ticks: { 
                                color: '#6b7280',
                                maxRotation: 45
                            }
                        }
                    }
                }
            });
        },

        initKeywordsChart() {
            const ctx = document.getElementById('keywordsChart');
            if (!ctx) return;

            this.charts.keywords = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: this.$wire.topKeywords?.map(item => item.name) || [],
                    datasets: [{
                        label: 'Mentions',
                        data: this.$wire.topKeywords?.map(item => item.count) || [],
                        backgroundColor: 'rgba(168, 85, 247, 0.8)',
                        borderColor: 'rgb(168, 85, 247)',
                        borderWidth: 1,
                        borderRadius: 4,
                        borderSkipped: false
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    indexAxis: 'y',
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: 'rgba(0, 0, 0, 0.8)',
                            titleColor: 'white',
                            bodyColor: 'white'
                        }
                    },
                    scales: {
                        x: {
                            beginAtZero: true,
                            grid: { color: 'rgba(0, 0, 0, 0.1)' },
                            ticks: { color: '#6b7280' }
                        },
                        y: {
                            grid: { display: false },
                            ticks: { color: '#6b7280' }
                        }
                    }
                }
            });
        },

        initCompetitorsChart() {
            const ctx = document.getElementById('competitorsChart');
            if (!ctx) return;

            this.charts.competitors = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: this.$wire.topCompetitors?.map(item => item.name) || [],
                    datasets: [{
                        label: 'Mentions',
                        data: this.$wire.topCompetitors?.map(item => item.count) || [],
                        borderColor: 'rgb(255, 99, 132)',
                        backgroundColor: 'rgba(255, 99, 132, 0.1)',
                        tension: 0.4,
                        fill: true,
                        pointRadius: 4,
                        pointHoverRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { 
                            position: 'top',
                            labels: { color: '#6b7280' }
                        },
                        tooltip: {
                            backgroundColor: 'rgba(0, 0, 0, 0.8)',
                            titleColor: 'white',
                            bodyColor: 'white'
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: { color: 'rgba(0, 0, 0, 0.1)' },
                            ticks: { color: '#6b7280' }
                        },
                        x: {
                            grid: { display: false },
                            ticks: { 
                                color: '#6b7280',
                                maxRotation: 45
                            }
                        }
                    }
                }
            });
        },

        updateCharts(data) {
            // Update trends chart
            if (this.charts.trends && data.captureTrends) {
                this.charts.trends.data.labels = data.captureTrends.map(item => item.date);
                this.charts.trends.data.datasets[0].data = data.captureTrends.map(item => item.count);
                this.charts.trends.update('none');
            }

            // Update sentiment chart
            if (this.charts.sentiment && data.sentimentChart) {
                this.charts.sentiment.data.datasets[0].data = [
                    data.sentimentChart.positive,
                    data.sentimentChart.neutral,
                    data.sentimentChart.negative
                ];
                this.charts.sentiment.update('none');
            }

            // Update sources chart
            if (this.charts.sources && data.topSources) {
                this.charts.sources.data.labels = data.topSources.map(item => item.source);
                this.charts.sources.data.datasets[0].data = data.topSources.map(item => item.count);
                this.charts.sources.update('none');
            }

            // Update keywords chart
            if (this.charts.keywords && data.topKeywords) {
                this.charts.keywords.data.labels = data.topKeywords.map(item => item.name);
                this.charts.keywords.data.datasets[0].data = data.topKeywords.map(item => item.count);
                this.charts.keywords.update('none');
            }

            // Update competitors chart
            if (this.charts.competitors && data.topCompetitors) {
                this.charts.competitors.data.labels = data.topCompetitors.map(item => item.name);
                this.charts.competitors.data.datasets[0].data = data.topCompetitors.map(item => item.count);
                this.charts.competitors.update('none');
            }
        },

        refreshCharts() {
            // Refresh all charts with animation
            Object.values(this.charts).forEach(chart => {
                if (chart) {
                    chart.update('active');
                }
            });
        },

        // Virtual scrolling for large datasets
        setupVirtualScrolling(container, itemHeight = 60) {
            const viewport = container.querySelector('.virtual-viewport');
            const content = container.querySelector('.virtual-content');
            
            if (!viewport || !content) return;

            let startIndex = 0;
            let endIndex = 0;
            const visibleCount = Math.ceil(viewport.clientHeight / itemHeight) + 2;

            const updateVisibleItems = () => {
                const scrollTop = viewport.scrollTop;
                startIndex = Math.floor(scrollTop / itemHeight);
                endIndex = Math.min(startIndex + visibleCount, this.totalItems);

                // Update content positioning
                content.style.transform = `translateY(${startIndex * itemHeight}px)`;
                
                // Trigger Livewire to load visible items
                this.$wire.loadVisibleItems(startIndex, endIndex);
            };

            viewport.addEventListener('scroll', this.debounce(updateVisibleItems, 16));
            updateVisibleItems();
        },

        // Debounce utility
        debounce(func, wait) {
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
    };
}

// Make it globally available
window.dashboardOptimizer = dashboardOptimizer;

// Auto-initialize when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    // Load Chart.js if not already loaded
    if (typeof Chart === 'undefined') {
        const script = document.createElement('script');
        script.src = 'https://cdn.jsdelivr.net/npm/chart.js';
        script.onload = () => {
            console.log('Chart.js loaded for dashboard optimization');
        };
        document.head.appendChild(script);
    }
});