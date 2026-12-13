// xx2 - pemilih kursi bioskop
(function () {
  var peta = document.getElementById('petaKursi');
  if (!peta) return;

  var MAKS = parseInt(peta.dataset.maks, 10) || 8;
  var harga = parseInt(peta.dataset.harga, 10) || 0;
  var input = document.getElementById('kursiTerpilih');
  var daftar = document.getElementById('daftarKursi');
  var total = document.getElementById('totalHarga');
  var tombol = document.getElementById('tombolPesan');
  var pesanMaks = document.getElementById('pesanMaks');
  var terpilih = [];

  function rupiah(n) {
    return 'Rp ' + n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  }

  function perbarui() {
    input.value = terpilih.join(',');
    daftar.textContent = terpilih.length ? terpilih.join(', ') : 'Belum ada kursi dipilih';
    total.textContent = rupiah(terpilih.length * harga);
    tombol.disabled = terpilih.length === 0;
    pesanMaks.hidden = terpilih.length < MAKS;
  }

  peta.addEventListener('click', function (ev) {
    var btn = ev.target.closest('button.kursi');
    if (!btn || btn.disabled) return;
    var kode = btn.dataset.kode;
    var idx = terpilih.indexOf(kode);
    if (idx > -1) {
      terpilih.splice(idx, 1);
      btn.classList.remove('dipilih');
      btn.setAttribute('aria-pressed', 'false');
    } else {
      if (terpilih.length >= MAKS) return;
      terpilih.push(kode);
      btn.classList.add('dipilih');
      btn.setAttribute('aria-pressed', 'true');
    }
    perbarui();
  });

  perbarui();
})();
