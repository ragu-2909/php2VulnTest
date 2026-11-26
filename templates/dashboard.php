<?php $title = 'Inventory · Stockroom'; require __DIR__ . '/layout-top.php'; ?>
<section class="hero">
    <div><p class="eyebrow">Operations</p><h1>Inventory overview</h1><p>Track equipment held across the main stockroom.</p></div>
    <a class="button secondary" href="/import">Import CSV</a>
</section>

<?php if ($notice): ?>
    <div class="notice <?= e($notice['type']) ?>"><?= e($notice['message']) ?></div>
<?php endif; ?>

<section class="grid">
    <div class="card wide">
        <div class="card-heading"><h2>Current stock</h2><span><?= count($items) ?> records</span></div>
        <div class="table-wrap"><table>
            <thead><tr><th>SKU</th><th>Item</th><th>Location</th><th class="number">Quantity</th></tr></thead>
            <tbody>
            <?php foreach ($items as $item): ?>
                <tr><td><code><?= e($item['sku']) ?></code></td><td><?= e($item['name']) ?></td><td><?= e($item['location']) ?></td><td class="number"><?= e($item['quantity']) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </div>
    <div class="card">
        <h2>Add an item</h2>
        <form method="post" action="/items">
            <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
            <label>SKU<input name="sku" required maxlength="32" placeholder="MON-27-QHD"></label>
            <label>Description<input name="name" required maxlength="120" placeholder="27-inch monitor"></label>
            <div class="fields"><label>Quantity<input name="quantity" type="number" min="0" required value="1"></label><label>Location<input name="location" maxlength="20" placeholder="C-02"></label></div>
            <button type="submit">Add item</button>
        </form>
    </div>
</section>
<?php require __DIR__ . '/layout-bottom.php'; ?>

