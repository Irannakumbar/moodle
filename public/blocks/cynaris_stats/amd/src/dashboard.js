// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Chart.js visualisation controller for the block_cynaris_stats Progress Dashboard.
 *
 * @module     block_cynaris_stats/dashboard
 * @copyright  2026 Iranna Kumbar (Cynaris Solutions Internship)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define(['core/chartjs'], function(Chart) {
    /** @type {Object<string, Object>} Active Chart.js instances keyed by canvas ID. */
    const chartInstances = {};

    /**
     * Destroy any existing Chart.js instance bound to the given canvas ID.
     *
     * @param {string} canvasId
     */
    const destroyExistingChart = function(canvasId) {
        if (chartInstances[canvasId]) {
            chartInstances[canvasId].destroy();
            delete chartInstances[canvasId];
        }
    };

    /**
     * Hide loading indicator and clear aria-busy once a chart wrapper settles.
     *
     * @param {HTMLElement} canvas
     */
    const markWrapperReady = function(canvas) {
        const wrapper = canvas.closest('.cynaris-chart-canvas-wrap');
        if (!wrapper) {
            return;
        }
        wrapper.setAttribute('aria-busy', 'false');
        const loader = wrapper.querySelector('.cynaris-chart-loading');
        if (loader) {
            loader.classList.add('is-hidden');
        }
    };

    /**
     * Safely create a Chart.js chart when canvas and data exist.
     *
     * @param {HTMLElement} container
     * @param {string} canvasId
     * @param {Object} dataset
     * @param {Function} configBuilder
     */
    const renderChart = function(container, canvasId, dataset, configBuilder) {
        const canvas = container.querySelector('#' + canvasId);
        if (!canvas || !dataset || !dataset.hasData || !Array.isArray(dataset.values) || dataset.values.length === 0) {
            destroyExistingChart(canvasId);
            if (canvas) {
                markWrapperReady(canvas);
            }
            return;
        }
        destroyExistingChart(canvasId);
        const ctx = canvas.getContext('2d');
        if (!ctx) {
            markWrapperReady(canvas);
            return;
        }
        chartInstances[canvasId] = new Chart(ctx, configBuilder(dataset));
        markWrapperReady(canvas);
    };

    return {
        /**
         * Initialize all four Chart.js charts inside the Progress Dashboard container.
         *
         * @param {string} selector CSS selector for the dashboard root element.
         */
        init: function(selector) {
            const container = document.querySelector(selector);
            if (!container) {
                return;
            }
            const scriptNode = container.querySelector('[data-cynaris-chart-data]');
            if (!scriptNode) {
                return;
            }

            let payload;
            try {
                payload = JSON.parse(scriptNode.textContent || '{}');
            } catch (err) {
                return;
            }

            const labels = payload.labels || {};
            const avgAxisLabel = labels.avgGradeAxis || 'Average Grade (%)';
            const pctAxisLabel = labels.gradePercentAxis || 'Score (%)';

            // 1. Performance by Course (Plum Bar chart).
            renderChart(container, 'cynaris-chart-course-performance', payload.coursePerformance, function(data) {
                return {
                    type: 'bar',
                    data: {
                        labels: data.labels,
                        datasets: [{
                            label: avgAxisLabel,
                            data: data.values,
                            backgroundColor: 'rgba(91, 44, 111, 0.82)',
                            borderColor: '#4A235A',
                            borderWidth: 1,
                            borderRadius: 6
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: {
                                beginAtZero: true,
                                max: 100,
                                title: {display: true, text: avgAxisLabel}
                            }
                        },
                        plugins: {
                            legend: {display: false}
                        }
                    }
                };
            });

            // 2. Grade Distribution (Plum & Mauve Doughnut chart).
            renderChart(container, 'cynaris-chart-grade-distribution', payload.gradeDistribution, function(data) {
                return {
                    type: 'doughnut',
                    data: {
                        labels: data.labels,
                        datasets: [{
                            data: data.values,
                            backgroundColor: [
                                '#5B2C6F',
                                '#8E44AD',
                                '#B388EB',
                                '#D2B4DE'
                            ],
                            borderColor: '#ffffff',
                            borderWidth: 2
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom'
                            }
                        }
                    }
                };
            });

            // 3. Progress Over Time (Mauve Line chart).
            renderChart(container, 'cynaris-chart-progress-time', payload.progressOverTime, function(data) {
                return {
                    type: 'line',
                    data: {
                        labels: data.labels,
                        datasets: [{
                            label: pctAxisLabel,
                            data: data.values,
                            borderColor: '#7D3C98',
                            backgroundColor: 'rgba(179, 136, 235, 0.24)',
                            fill: true,
                            tension: 0.25,
                            pointRadius: 4,
                            pointBackgroundColor: '#5B2C6F'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: {
                                beginAtZero: true,
                                max: 100,
                                title: {display: true, text: pctAxisLabel}
                            }
                        },
                        plugins: {
                            legend: {display: false}
                        }
                    }
                };
            });

            // 4. Assignment Performance (Mauve Bar chart).
            renderChart(container, 'cynaris-chart-assignment-performance', payload.assignmentPerformance, function(data) {
                return {
                    type: 'bar',
                    data: {
                        labels: data.labels,
                        datasets: [{
                            label: pctAxisLabel,
                            data: data.values,
                            backgroundColor: 'rgba(142, 68, 173, 0.78)',
                            borderColor: '#6C3483',
                            borderWidth: 1,
                            borderRadius: 6
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: {
                                beginAtZero: true,
                                max: 100,
                                title: {display: true, text: pctAxisLabel}
                            }
                        },
                        plugins: {
                            legend: {display: false}
                        }
                    }
                };
            });
        }
    };
});
