"use strict";

document.addEventListener('DOMContentLoaded', function () {
  var canvas = document.getElementById('budgetChart');
  if (!canvas) return;
  var existingChart = Chart.getChart(canvas);

  if (existingChart) {
    existingChart.destroy();
  }

  var ctx = canvas.getContext('2d');
  var spent = 8200;
  var total = 12000;
  var remaining = total - spent;
  var percentage = Math.round(spent / total * 100);
  var centerTextPlugin = {
    id: 'centerText',
    afterDraw: function afterDraw(chart) {
      var ctx = chart.ctx,
          chartArea = chart.chartArea;
      if (!chartArea) return;
      var centerX = (chartArea.left + chartArea.right) / 2;
      var centerY = (chartArea.top + chartArea.bottom) / 2;
      ctx.save();
      ctx.textAlign = 'center';
      ctx.textBaseline = 'middle';
      ctx.font = 'bold 32px Nunito';
      ctx.fillStyle = '#6a0dad';
      ctx.fillText("".concat(percentage, "%"), centerX, centerY - 6);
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
            label: function label(context) {
              return "".concat(context.label, " : ").concat(context.formattedValue, " \u20AC");
            }
          }
        }
      }
    },
    plugins: [centerTextPlugin]
  });
});