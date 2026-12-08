(function () {
  var baris = document.querySelector('.pilih');
  var terpilih = baris && baris.querySelector('[aria-current]');
  if (terpilih) baris.scrollLeft = terpilih.offsetLeft - (baris.clientWidth - terpilih.offsetWidth) / 2;
})();
