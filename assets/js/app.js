/* SiDaMa - interaksi halaman (tanpa library eksternal) */
(function () {
  'use strict';

  var $ = function (sel, root) { return (root || document).querySelector(sel); };
  var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };

  /* ---------------- Tampilkan / sembunyikan password ---------------- */
  $$('[data-toggle-password]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var input = document.getElementById(btn.getAttribute('data-toggle-password'));
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.classList.toggle('on', show);
      btn.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
      input.focus();
    });
  });

  /* ---------------- Flash message ---------------- */
  $$('[data-dismiss]').forEach(function (btn) {
    btn.addEventListener('click', function () { btn.closest('.flash').remove(); });
  });

  /* ---------------- Select filter otomatis submit (GET) ---------------- */
  $$('[data-autosubmit]').forEach(function (sel) {
    sel.addEventListener('change', function () { sel.form.submit(); });
  });

  /* ---------------- Sidebar drawer (layar HP) ---------------- */
  $$('[data-open-sidebar]').forEach(function (b) {
    b.addEventListener('click', function () { document.body.classList.add('side-open'); });
  });
  $$('[data-close-sidebar]').forEach(function (b) {
    b.addEventListener('click', function () { document.body.classList.remove('side-open'); });
  });

  /* ---------------- Modal umum ---------------- */
  var lastFocus = null;

  function openModal(modal, focusEl) {
    lastFocus = document.activeElement;
    modal.hidden = false;
    document.body.classList.add('modal-open');
    setTimeout(function () { (focusEl || modal.querySelector('input:not([type=hidden]),select,button')).focus(); }, 30);
  }

  function closeModal(modal) {
    modal.hidden = true;
    if (!$$('[data-modal]').some(function (m) { return !m.hidden; })) {
      document.body.classList.remove('modal-open');
    }
    if (lastFocus && lastFocus.focus) { lastFocus.focus(); }
  }

  $$('[data-modal]').forEach(function (modal) {
    modal.addEventListener('mousedown', function (ev) {
      if (ev.target === modal) { closeModal(modal); }   // klik di luar kartu
    });
    $$('[data-close]', modal).forEach(function (b) {
      b.addEventListener('click', function () { closeModal(modal); });
    });
    if (!modal.hidden) {                                  // dibuka server (error validasi)
      document.body.classList.add('modal-open');
      var firstErr = modal.querySelector('.has-err .input');
      if (firstErr) { setTimeout(function () { firstErr.focus(); }, 30); }
    }
  });

  document.addEventListener('keydown', function (ev) {
    if (ev.key !== 'Escape') { return; }
    var open = $$('[data-modal]').filter(function (m) { return !m.hidden; });
    if (open.length) { closeModal(open[open.length - 1]); }
    document.body.classList.remove('side-open');
  });

  /* ---------------- Modal tambah / ubah ---------------- */
  var modalForm = $('#modalForm');
  var form = $('#formMhs');

  function clearErrors() {
    $$('.field', form).forEach(function (f) { f.classList.remove('has-err'); });
    $$('.err', form).forEach(function (el) { el.remove(); });
  }

  function fillForm(mode, data) {
    clearErrors();
    var tahun = String(new Date().getFullYear());
    form.action = mode === 'ubah' ? 'proses/ubah.php' : 'proses/tambah.php';
    $('#formTitle').textContent = mode === 'ubah' ? 'Ubah mahasiswa' : 'Tambah mahasiswa';
    $('#formSubmit').textContent = mode === 'ubah' ? 'Simpan Perubahan' : 'Simpan Data';
    form.elements.id.value = data.id || '';
    form.elements.nim.value = data.nim || '';
    form.elements.nama.value = data.nama || '';
    form.elements.email.value = data.email || '';
    form.elements.alamat.value = data.alamat || '';
    setSelect(form.elements.angkatan, data.angkatan || tahun);
    setSelect(form.elements.prodi, data.prodi || form.elements.prodi.options[0].value);
    setSelect(form.elements.status, data.status || 'Aktif');
  }

  function setSelect(sel, value) {
    var found = Array.prototype.some.call(sel.options, function (o) { return o.value === String(value); });
    if (!found) {                                      // mis. angkatan lama di luar rentang
      var opt = document.createElement('option');
      opt.value = opt.textContent = value;
      sel.appendChild(opt);
    }
    sel.value = String(value);
  }

  if (modalForm && form) {
    $$('[data-open-tambah]').forEach(function (b) {
      b.addEventListener('click', function () {
        fillForm('tambah', {});
        openModal(modalForm, form.elements.nim);
      });
    });

    $$('[data-edit]').forEach(function (b) {
      b.addEventListener('click', function () {
        fillForm('ubah', JSON.parse(b.getAttribute('data-edit')));
        openModal(modalForm, form.elements.nama);
      });
    });

    // Hanya angka untuk NIM.
    form.elements.nim.addEventListener('input', function () {
      var v = this.value.replace(/\D/g, '').slice(0, 10);
      if (v !== this.value) { this.value = v; }
    });

    // Cegah double submit.
    form.addEventListener('submit', function () {
      var btn = $('#formSubmit');
      setTimeout(function () { btn.disabled = true; }, 0);
    });
  }

  /* ---------------- Modal hapus ---------------- */
  var modalHapus = $('#modalHapus');
  if (modalHapus) {
    $$('[data-hapus]').forEach(function (b) {
      b.addEventListener('click', function () {
        var d = JSON.parse(b.getAttribute('data-hapus'));
        $('#h_id').value = d.id;
        $('#h_nim').value = d.nim;
        $('#h_nama').textContent = d.nama;
        $('#h_info').textContent = d.prodi + ' · ' + d.angkatan;
        $('#h_nimtxt').textContent = d.nim;
        openModal(modalHapus, modalHapus.querySelector('[data-close]'));
      });
    });
    modalHapus.querySelector('form').addEventListener('submit', function () {
      var btn = this.querySelector('.btn-danger');
      setTimeout(function () { btn.disabled = true; }, 0);
    });
  }

  /* ---------------- Pencarian tabel (client-side) ----------------
     Saat mengetik, baris yang terlihat langsung difilter.
     Tekan Enter untuk mencari di database lewat GET ?q= (terlihat di Wireshark). */
  var searchInput = $('[data-table-search]');
  var tabel = $('#tabelMhs');
  if (searchInput && tabel) {
    var rows = $$('tbody tr[data-search]', tabel);
    var emptyLive = $('#emptyLive');
    searchInput.addEventListener('input', function () {
      var q = searchInput.value.trim().toLowerCase();
      var visible = 0;
      rows.forEach(function (r) {
        var match = q === '' || r.getAttribute('data-search').indexOf(q) !== -1;
        r.hidden = !match;
        if (match) { visible++; }
      });
      if (emptyLive) { emptyLive.hidden = visible !== 0 || rows.length === 0; }
    });
  }
})();
