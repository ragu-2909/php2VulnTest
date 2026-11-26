<?php $title = 'Import · Stockroom'; require __DIR__ . '/layout-top.php'; ?>
<section class="hero"><div><p class="eyebrow">Bulk tools</p><h1>Import inventory</h1><p>Upload a CSV export from a supplier or warehouse count.</p></div></section>
<?php if ($notice): ?><div class="notice <?= e($notice['type']) ?>"><?= e($notice['message']) ?></div><?php endif; ?>
<section class="card upload-card">
    <h2>CSV file</h2>
    <p class="muted">Expected columns: <code>sku,name,quantity,location</code>. Up to 500 rows and 2 MB.</p>
    <form method="post" action="/import" enctype="multipart/form-data">
        <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
        <label class="file-field"><span>Select inventory export</span><input type="file" name="inventory_file" accept=".csv,text/csv" required></label>
        <button type="submit">Import records</button>
    </form>
</section>
<?php require __DIR__ . '/layout-bottom.php'; ?>

