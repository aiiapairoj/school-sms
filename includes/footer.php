  </div><!-- /.content -->
</div><!-- /.main -->

<script src="<?= APP_URL ?>/assets/js/app.js"></script>

<?php if (!empty($extraJs)): ?>
<script><?= $extraJs ?></script>
<?php endif; ?>

<script>
// Sidebar toggle
function toggleSidebar() {
  document.getElementById('sidebar').classList.toggle('collapsed');
  document.getElementById('main').classList.toggle('expanded');
}

// Auto-close flash
setTimeout(() => {
  const flash = document.getElementById('flash-alert');
  if (flash) flash.remove();
}, 5000);

// Topbar user dropdown
document.querySelector('.topbar-user')?.addEventListener('click', function(e) {
  this.classList.toggle('open');
  e.stopPropagation();
});
document.addEventListener('click', () => {
  document.querySelector('.topbar-user')?.classList.remove('open');
});
</script>

<div class="footer-credit">
  <i class="fas fa-code"></i> Developed by <strong>BUGpairoj / AI Pairoj</strong> &nbsp;|&nbsp;
  <?= APP_NAME ?> v<?= APP_VERSION ?>
</div>

</body>
</html>
