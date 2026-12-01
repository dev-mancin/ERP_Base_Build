    </main>

    <footer class="app-footer">
        <span><i class="bi bi-hexagon-fill"></i> Sistema de Inventario - Base &amp; Build</span>
        <span class="footer-muted">PHP + MySQL &middot; Proyecto Final Ciclo IV</span>
    </footer>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php foreach (($scriptsPagina ?? []) as $srcScript): ?>
<script src="<?= e($srcScript) ?>"></script>
<?php endforeach; ?>
<script src="<?= e(url('assets/js/app.js')) ?>?v=2"></script>
</body>
</html>
