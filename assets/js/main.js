// xx2 - skrip umum: menu mobile, konfirmasi hapus, pratinjau poster
(function () {
  // Menu navbar (visitor)
  var toggle = document.querySelector('.navbar .nav-toggle');
  var menu = document.getElementById('navMenu');
  if (toggle && menu) {
    toggle.addEventListener('click', function () {
      var buka = menu.classList.toggle('buka');
      toggle.setAttribute('aria-expanded', buka ? 'true' : 'false');
    });
  }

  // Sidebar admin (mobile)
  var sbToggle = document.getElementById('sidebarToggle');
  var sidebar = document.getElementById('sidebar');
  if (sbToggle && sidebar) {
    sbToggle.addEventListener('click', function () {
      sidebar.classList.toggle('buka');
    });
  }

  // Konfirmasi sebelum aksi berbahaya: <form data-konfirmasi="pesan">
  document.querySelectorAll('form[data-konfirmasi]').forEach(function (form) {
    form.addEventListener('submit', function (ev) {
      if (!window.confirm(form.getAttribute('data-konfirmasi'))) {
        ev.preventDefault();
      }
    });
  });

  // Pratinjau poster saat memilih file
  var input = document.getElementById('poster');
  var preview = document.getElementById('posterPreview');
  if (input && preview) {
    input.addEventListener('change', function () {
      var file = input.files && input.files[0];
      if (!file) return;
      preview.src = URL.createObjectURL(file);
      preview.hidden = false;
    });
  }
})();
