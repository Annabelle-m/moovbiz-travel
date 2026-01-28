"use strict";

document.addEventListener('DOMContentLoaded', function () {
  var canvas = document.getElementById('budgetChart');
  if (!canvas) return;
  var approved = Number(canvas.dataset.approved || 0);
  var pending = Number(canvas.dataset.pending || 0);
  var total = Number(canvas.dataset.total || 0);
  var spent = approved + pending;
  var remaining = Math.max(total - spent, 0);
  var percentage = total > 0 ? Math.round(spent / total * 100) : 0;
  var ctx = canvas.getContext('2d');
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
      ctx.fillStyle = '#6C5BA8';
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