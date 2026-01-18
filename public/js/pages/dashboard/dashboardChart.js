document.addEventListener('DOMContentLoaded', () => {

    const canvas = document.getElementById('budgetChart');
    if (!canvas) return;

    const existingChart = Chart.getChart(canvas);
    if (existingChart) {
        existingChart.destroy();
    }

    const ctx = canvas.getContext('2d');

    const spent = 8200;
    const total = 12000;
    const remaining = total - spent;
    const percentage = Math.round((spent / total) * 100);

    const centerTextPlugin = {
        id: 'centerText',
        afterDraw(chart) {
            const { ctx, chartArea } = chart;
            if (!chartArea) return;

            const centerX = (chartArea.left + chartArea.right) / 2;
            const centerY = (chartArea.top + chartArea.bottom) / 2;

            ctx.save();
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';

            ctx.font = 'bold 32px Nunito';
            ctx.fillStyle = '#6a0dad';
            ctx.fillText(`${percentage}%`, centerX, centerY - 6);

            ctx.font = '14px Nunito';
            ctx.fillStyle = '#8472BA';
            ctx.fillText('Utilisé', centerX, centerY + 20);

            ctx.restore();
        }
    };

    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Dépenses', 'Budget restant'],
            datasets: [{
                data: [spent, remaining],
                backgroundColor: ['#6a0dad', '#D17BFF'],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '70%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        boxWidth: 12,
                        padding: 20,
                        color: '#2B2B2B',
                        font: {
                            size: 14,
                            family: "'Nunito', sans-serif"
                        }
                    }
                },
                tooltip: {
                    callbacks: {
                        label: context =>
                            `${context.label} : ${context.formattedValue} €`
                    }
                }
            }
        },
        plugins: [centerTextPlugin]
    });
});
