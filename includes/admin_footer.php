    </div>
  </div>
</div>
<script src="<?= e(url('assets/js/main.js') . '?v=' . (is_file(__DIR__ . '/../assets/js/main.js') ? filemtime(__DIR__ . '/../assets/js/main.js') : time())) ?>"></script>
<?php if (!empty($extra_js)): ?>
<script src="<?= e(url('assets/js/' . $extra_js) . '?v=' . (is_file(__DIR__ . '/../assets/js/' . $extra_js) ? filemtime(__DIR__ . '/../assets/js/' . $extra_js) : time())) ?>"></script>
<?php endif; ?>
</body>
</html>
