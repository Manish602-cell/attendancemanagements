<?php
// includes/footer.php - Shared App Footer
$baseUrl = getBaseUrl();
$settings = getSystemSettings();
?>
</main> <!-- End .content-body -->

<footer class="app-footer">
  <div>
    &copy; <?= date('Y') ?> <strong><?= htmlspecialchars($settings['institution_name'] ?? 'College Management') ?></strong>. All rights reserved.
    <span style="margin: 0 0.5rem; opacity: 0.5;">|</span> Powered by EduAttend Pro
  </div>
</footer>

</div> <!-- End .main-wrapper -->
</div> <!-- End .app-container -->

<!-- JS Scripts -->
<script src="<?= $baseUrl ?>assets/js/script.js"></script>
<script src="<?= $baseUrl ?>assets/js/chart.js"></script>

<?php if (isset($_SESSION['flash_message'])): ?>
<script>
  document.addEventListener('DOMContentLoaded', () => {
    showToast("<?= addslashes($_SESSION['flash_message']['text']) ?>", "<?= $_SESSION['flash_message']['type'] ?>");
  });
</script>
<?php 
  unset($_SESSION['flash_message']);
endif; 
?>

</body>
</html>
