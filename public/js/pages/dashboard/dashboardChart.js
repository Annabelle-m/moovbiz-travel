document.addEventListener('DOMContentLoaded', () => {

    const canvas = document.getElementById('budgetChart');
    if (!canvas) return;

    const approved = Number(canvas.dataset.approved || 0);
    const pending  = Number(canvas.dataset.pending || 0);
    const total    = Number(canvas.dataset.total || 0);

    const spent = approved + pending;
    const remaining = Math.max(total - spent, 0);
    const percentage = total > 0 ? Math.round((spent / total) * 100) : 0;

    const ctx = canvas.getContext('2d');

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
            ctx.fillStyle = '#6C5BA8';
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
            labels: ['Dépensé', 'Restant'],
            datasets: [{
                data: [spent, remaining],
                backgroundColor: ['#6C5BA8', '#D17BFF'],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '70%',
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        },
        plugins: [centerTextPlugin]
    });
});
