/*
 * US51: initialise the administration analytics charts.
 *
 * The series are rendered by the server into #dp-analytics-data so this script
 * only builds the Chart.js configuration. Chart.js is served from public/js,
 * never from a CDN, and animations respect the reduced-motion preference.
 */
(function () {
    'use strict';

    var payload = document.getElementById('dp-analytics-data');

    if (!payload || typeof window.Chart === 'undefined') {
        return;
    }

    var series;

    try {
        series = JSON.parse(payload.textContent);
    } catch (error) {
        return;
    }

    var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var palette = ['#6f42c1', '#20c997', '#fd7e14', '#0d6efd', '#dc3545', '#6c757d', '#e83e8c'];

    window.Chart.defaults.color = '#5c636a';
    window.Chart.defaults.borderColor = 'rgba(33, 26, 51, 0.08)';
    window.Chart.defaults.font.family = '"Inter", "Segoe UI", system-ui, -apple-system, "Helvetica Neue", Arial, sans-serif';

    var baseOptions = {
        responsive: true,
        maintainAspectRatio: false,
        animation: reducedMotion ? false : { duration: 600 }
    };

    function euro(value) {
        return new Intl.NumberFormat('en-GB', {
            style: 'currency',
            currency: 'EUR',
            maximumFractionDigits: 2
        }).format(value);
    }

    function draw(id, config) {
        var canvas = document.getElementById(id);

        if (canvas && canvas.getContext) {
            new window.Chart(canvas.getContext('2d'), config);
        }
    }

    if (series.campaignStatus) {
        draw('chart-campaign-status', {
            type: 'doughnut',
            data: {
                labels: series.campaignStatus.labels,
                datasets: [{
                    data: series.campaignStatus.values,
                    backgroundColor: palette,
                    borderWidth: 0
                }]
            },
            options: Object.assign({}, baseOptions, {
                cutout: '55%',
                plugins: {
                    legend: { position: 'bottom' },
                    tooltip: {
                        callbacks: {
                            label: function (context) {
                                return context.label + ': ' + context.parsed + ' campaigns';
                            }
                        }
                    }
                }
            })
        });
    }

    if (series.topCategories) {
        draw('chart-top-categories', {
            type: 'bar',
            data: {
                labels: series.topCategories.labels,
                datasets: [{
                    label: 'Raised',
                    data: series.topCategories.values,
                    backgroundColor: '#6f42c1',
                    borderRadius: 6
                }]
            },
            options: Object.assign({}, baseOptions, {
                indexAxis: 'y',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function (context) {
                                return euro(context.parsed.x);
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        ticks: {
                            callback: function (value) {
                                return euro(value);
                            }
                        }
                    }
                }
            })
        });
    }

    if (series.monthlyContributions) {
        draw('chart-monthly-contributions', {
            type: 'bar',
            data: {
                labels: series.monthlyContributions.labels,
                datasets: [{
                    label: 'Raised',
                    data: series.monthlyContributions.values,
                    backgroundColor: '#20c997',
                    borderRadius: 6
                }]
            },
            options: Object.assign({}, baseOptions, {
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function (context) {
                                var count = series.monthlyContributions.counts[context.dataIndex] || 0;
                                return euro(context.parsed.y) + ' from ' + count + ' contributions';
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function (value) {
                                return euro(value);
                            }
                        }
                    }
                }
            })
        });
    }

    function drawMonthly(id, seriesData, label) {
        if (!seriesData) return;
        draw(id, {
            type: 'line',
            data: {
                labels: seriesData.labels,
                datasets: [{
                    label: label,
                    data: seriesData.values,
                    borderColor: '#4c2a85',
                    backgroundColor: 'rgba(111, 66, 193, 0.12)',
                    fill: true,
                    tension: 0.35,
                    pointRadius: 3
                }]
            },
            options: Object.assign({}, baseOptions, {
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0 }
                    }
                }
            })
        });
    }

    drawMonthly('chart-monthly-users', series.monthlyUsers, 'New users');
    drawMonthly('chart-monthly-campaigns', series.monthlyCampaigns, 'New campaigns');
})();
