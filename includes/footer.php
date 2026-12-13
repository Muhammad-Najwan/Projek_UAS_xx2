</main>
<footer class="footer">
  <div class="container">
    <p><strong>xx<span style="color:var(--merah)">2</span> Cinema</strong></p>
    <p class="muted"><a href="<?= e(url('admin/login.php')) ?>">Masuk sebagai admin</a></p>
  </div>
</footer>
<script src="<?= e(url('assets/js/main.js') . '?v=' . (is_file(__DIR__ . '/../assets/js/main.js') ? filemtime(__DIR__ . '/../assets/js/main.js') : time())) ?>"></script>
<?php if (!empty($extra_js)): ?>
<script src="<?= e(url('assets/js/' . $extra_js) . '?v=' . (is_file(__DIR__ . '/../assets/js/' . $extra_js) ? filemtime(__DIR__ . '/../assets/js/' . $extra_js) : time())) ?>"></script>
<?php endif; ?>
</body>
</html>
