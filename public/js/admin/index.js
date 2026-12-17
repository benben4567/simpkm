"use strict";

// Daftar skema default agar rekap tetap tampil lengkap walau jumlahnya 0
var SKEMA_DEFAULT = ['PKM-R', 'PKM-K', 'PKM-PM', 'PKM-PI', 'PKM-KC', 'PKM-AI', 'PKM-GT'];

$(document).ready(function () {
  var $periode = $("select[name='periode']");

  $periode.on('change', function () {
    loadRecap($(this).val());
  });

  // Langsung tampilkan rekap periode yang terpilih (periode aktif)
  if ($periode.val()) {
    loadRecap($periode.val());
  }

  chart();
});

function escapeHtml(text) {
  return $('<div>').text(text == null ? '' : String(text)).html();
}

function renderRecap(data) {
  var counts = {};
  SKEMA_DEFAULT.forEach(function (s) { counts[s] = 0; });
  $.each(data || {}, function (key, value) { counts[key] = parseInt(value, 10) || 0; });

  var values = Object.keys(counts).map(function (k) { return counts[k]; });
  var max = Math.max.apply(null, values.concat([1]));
  var total = values.reduce(function (a, b) { return a + b; }, 0);

  var $list = $('#recap').empty();
  $.each(counts, function (skema, jumlah) {
    $list.append(
      '<li><div class="row-top"><b>' + escapeHtml(skema) + '</b><span>' + jumlah + '</span></div>' +
      '<div class="bar"><span data-w="' + (jumlah / max * 100) + '"></span></div></li>'
    );
  });
  $('#recap-total').text(total);

  // animasi bar
  requestAnimationFrame(function () {
    $list.find('.bar span').each(function () { this.style.width = this.getAttribute('data-w') + '%'; });
  });
}

function loadRecap(tahun) {
  $('#recap').css('opacity', .5);
  $.ajax({
    type: "get",
    url: "/admin/home/recap/" + encodeURIComponent(tahun),
    success: function (response) {
      renderRecap(response.success ? response.data : {});
    },
    error: function () {
      renderRecap({});
    },
    complete: function () {
      $('#recap').css('opacity', 1);
    }
  });
}

function chart() {
  var canvas = document.getElementById("myChart");
  var ctx = canvas.getContext('2d');

  $.ajax({
    type: "get",
    url: "/admin/chart",
    dataType: "json",
    success: function (response) {
      var label = [];
      var value = [];
      $.each(response.data || {}, function (key, val) {
        label.push(key);
        value.push(val);
      });

      // Warna tema SIMPKM: garis biru → cyan, area bergradient lembut
      var stroke = ctx.createLinearGradient(0, 0, canvas.width, 0);
      stroke.addColorStop(0, '#4f7cff');
      stroke.addColorStop(1, '#22d3ee');
      var myChart = new Chart(ctx, {
        type: 'line',
        data: {
          labels: label,
          datasets: [{
            label: 'Jumlah Proposal',
            data: value,
            borderWidth: 4,
            borderColor: stroke,
            backgroundColor: 'rgba(79, 124, 255, .12)',
            fill: true,
            lineTension: 0.35,
            pointBackgroundColor: '#fff',
            pointBorderColor: '#4f7cff',
            pointBorderWidth: 3,
            pointRadius: 5,
            pointHoverRadius: 7
          }]
        },
        options: {
          legend: { display: false },
          tooltips: {
            backgroundColor: '#0b1029',
            titleFontFamily: "'Plus Jakarta Sans', sans-serif",
            bodyFontFamily: "'Plus Jakarta Sans', sans-serif",
            xPadding: 12,
            yPadding: 10,
            cornerRadius: 10,
            displayColors: false,
            callbacks: {
              title: function (items) { return 'Tahun ' + items[0].label; },
              label: function (item) { return item.yLabel + ' usulan'; }
            }
          },
          scales: {
            yAxes: [{
              gridLines: { color: '#eef1f8', drawBorder: false, zeroLineColor: '#eef1f8' },
              ticks: { beginAtZero: true, precision: 0, fontColor: '#6b7394', fontFamily: "'Plus Jakarta Sans', sans-serif", padding: 8 }
            }],
            xAxes: [{
              gridLines: { display: false, drawBorder: false },
              ticks: { fontColor: '#6b7394', fontFamily: "'Plus Jakarta Sans', sans-serif", padding: 8 }
            }]
          }
        }
      });

      // Area gradient mengikuti tinggi area grafik yang sebenarnya (setelah canvas responsif diukur)
      var area = myChart.chartArea;
      var fill = ctx.createLinearGradient(0, area.top, 0, area.bottom);
      fill.addColorStop(0, 'rgba(79, 124, 255, .28)');
      fill.addColorStop(1, 'rgba(79, 124, 255, 0)');
      myChart.data.datasets[0].backgroundColor = fill;
      myChart.update(0);
    }
  });
}
