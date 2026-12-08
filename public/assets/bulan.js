// Pilih bulan langsung menampilkan hasil; tombol hanya cadangan tanpa JavaScript.
(function () {
  var form = document.querySelector('.pilih-bulan');
  if (!form) return;
  form.querySelector('button').hidden = true;
  form.querySelector('select').addEventListener('change', function () { form.submit(); });
})();
