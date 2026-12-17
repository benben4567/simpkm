/* SIMPKM — perilaku UI bersama untuk dashboard (dimuat di layouts/master). */
(function () {
  "use strict";

  // Dropzone untuk input file: <div class="dropzone"> <input type="file"> ... <span class="dz-name"></span> </div>
  function formatSize(bytes) {
    if (bytes < 1024 * 1024) return Math.round(bytes / 1024) + ' KB';
    return (bytes / 1024 / 1024).toFixed(1) + ' MB';
  }

  function updateDropzone(zone) {
    var input = zone.querySelector('input[type=file]');
    var name = zone.querySelector('.dz-name');
    var file = input && input.files && input.files[0];
    zone.classList.toggle('has-file', !!file);
    if (name) name.textContent = file ? file.name + ' (' + formatSize(file.size) + ')' : '';

    var max = parseFloat(zone.getAttribute('data-max-mb') || '0');
    var warn = zone.querySelector('.dz-warn');
    if (warn) {
      var tooBig = file && max && file.size > max * 1024 * 1024;
      warn.textContent = tooBig ? 'Ukuran file melebihi ' + max + ' MB.' : '';
      zone.classList.toggle('is-invalid', !!tooBig);
    }
  }

  document.addEventListener('change', function (e) {
    var zone = e.target.closest && e.target.closest('.dropzone');
    if (zone) updateDropzone(zone);
  });
  ['dragenter', 'dragover'].forEach(function (ev) {
    document.addEventListener(ev, function (e) {
      var zone = e.target.closest && e.target.closest('.dropzone');
      if (zone) zone.classList.add('drag');
    });
  });
  ['dragleave', 'drop'].forEach(function (ev) {
    document.addEventListener(ev, function (e) {
      var zone = e.target.closest && e.target.closest('.dropzone');
      if (zone) zone.classList.remove('drag');
    });
  });
  // Reset tampilan dropzone saat form di-reset (mis. modal ditutup)
  document.addEventListener('reset', function (e) {
    setTimeout(function () {
      e.target.querySelectorAll && e.target.querySelectorAll('.dropzone').forEach(updateDropzone);
    });
  }, true);

  // Tombol submit: cegah klik ganda + tampilkan status memproses
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form.matches || !form.matches('form[data-loading]')) return;
    var btn = form.querySelector('button[type=submit]');
    if (btn && !btn.disabled) {
      btn.disabled = true;
      btn.dataset.original = btn.innerHTML;
      btn.innerHTML = '<span class="spinner-border spinner-border-sm mr-2" role="status"></span>' + (form.getAttribute('data-loading') || 'Menyimpan...');
    }
  });
})();
