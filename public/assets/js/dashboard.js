document.addEventListener('DOMContentLoaded', function () {
    const chartElement = document.querySelector('#product-performance-chart');

    if (!chartElement) {
        return;
    }

    const dataElement = document.querySelector('#product-performance-data');

    if (!dataElement) {
        console.error('Product performance chart data is missing.');
        return;
    }

    if (typeof window.ApexCharts === 'undefined') {
        console.error('ApexCharts is not available for the product performance chart.');
        return;
    }

    const chartData = JSON.parse(dataElement.textContent);
    const chart = new window.ApexCharts(chartElement, {
        series: chartData.items.map((item) => item.stock),
        labels: chartData.items.map((item) => item.label),
        colors: chartData.items.map((item) => item.color),
        chart: {
            type: 'donut',
            height: 250,
            fontFamily: 'Plus Jakarta Sans, sans-serif',
        },
        states: {
            hover: {
                filter: {
                    type: 'none',
                },
            },
        },
        legend: {
            show: false,
        },
        dataLabels: {
            enabled: false,
        },
        plotOptions: {
            pie: {
                donut: {
                    size: '72%',
                    background: 'transparent',
                    labels: {
                        show: true,
                        name: {
                            show: true,
                            fontSize: '12px',
                            fontWeight: 500,
                            color: '#6C7E75',
                            offsetY: -8,
                        },
                        value: {
                            show: true,
                            fontSize: '26px',
                            fontWeight: 800,
                            color: '#0B130F',
                            offsetY: 8,
                            formatter: (value) => value,
                        },
                        total: {
                            show: true,
                            label: 'Total Stok',
                            fontSize: '11px',
                            fontWeight: 500,
                            color: '#6C7E75',
                            formatter: () => chartData.total_stock,
                        },
                    },
                },
            },
        },
        tooltip: {
            theme: 'dark',
            y: {
                formatter: (value) => `${value} unit`,
            },
        },
    });

    chart.render();
});
