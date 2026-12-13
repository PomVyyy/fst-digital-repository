<?php
/**
 * Shared HTML Footer
 */
?>
</main>
<footer class="footer">
    <div class="container footer-inner">
        <div>
            <strong><?= e(t('app_title')) ?></strong> — <?= e(t('footer_text')) ?>
        </div>
        <div class="footer-meta">
            <span>&copy; <?= date('Y') ?> <?= e(t('faculty')) ?></span>
            <span>&bull;</span>
            <span>PHP <?= e(PHP_VERSION) ?> (<?= e(strtoupper(getDbDriverName())) ?>)</span>
        </div>
    </div>
</footer>
<script src="assets/js/app.js?v=1.0"></script>
</body>
</html>
