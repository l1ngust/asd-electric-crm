<?php
/**
 * includes/footer.php
 * ─────────────────────────────────────────────────────────────
 * Closes the page layout opened in header.php and loads scripts.
 * ─────────────────────────────────────────────────────────────
 */
?>
    </main><!-- /page-content -->

  </div><!-- /main-content -->

</div><!-- /app-wrapper -->

<!-- ── Bootstrap 5 JS bundle (includes Popper) ────────────────── -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        crossorigin="anonymous"></script>

<!-- ── Application JS ──────────────────────────────────────────── -->
<script src="assets/js/main.js"></script>

<!-- ── Per-page inline scripts injected by pages ─────────────── -->
<?php if (!empty($inlineScript)): ?>
<script><?= $inlineScript ?></script>
<?php endif; ?>

</body>
</html>
