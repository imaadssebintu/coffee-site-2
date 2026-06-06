<?php
// src/includes/latest-products.php
require_once __DIR__ . '/product-card.php';
require_once __DIR__ . '/db.php';

try {
    $stmt = db()->prepare("SELECT p.*, c.name as category_name, 
                                 AVG(r.rating) as avg_rating, 
                                 COUNT(r.rating) as rating_count
                          FROM products p 
                          LEFT JOIN categories c ON p.category_id = c.id 
                          LEFT JOIN ratings r ON p.id = r.product_id
                          WHERE p.in_stock = 1 
                          GROUP BY p.id
                          ORDER BY p.created_at DESC 
                          LIMIT 8");
    $stmt->execute();
    $latestProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $totalCount = db()->query("SELECT COUNT(*) FROM products WHERE in_stock = 1")->fetchColumn();
} catch (PDOException $e) {
    $latestProducts = [];
    $totalCount = 0;
}
?>

<div class="mx-4 sm:mx-6 my-20 sm:my-28 max-w-7xl mx-auto">
    <!-- Section Header -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-12">
        <div>
            <span class="text-[9px] font-bold text-amber-700 uppercase tracking-[0.25em]">Fresh from the farm</span>
            <h2 class="text-3xl sm:text-4xl font-black text-stone-900 tracking-tighter uppercase mt-1">
                New Arrivals
            </h2>
            <p class="text-sm text-stone-400 mt-2 max-w-md">
                The freshest batches roasted this season — grab them before they're gone.
            </p>
        </div>
        <a href="/shop?sort=newest" class="inline-flex items-center gap-1.5 px-5 py-2.5 bg-stone-900 hover:bg-stone-800 text-white rounded-xl text-[10px] font-bold uppercase tracking-wider transition-all shadow-lg shrink-0">
            View All
            <i data-lucide="arrow-right" class="size-3.5"></i>
        </a>
    </div>

    <!-- Grid -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-5">
        <?php foreach ($latestProducts as $product): ?>
            <?php renderProductCard($product); ?>
        <?php endforeach; ?>
    </div>

    <?php if (empty($latestProducts)): ?>
        <div class="text-center py-20 bg-stone-50/50 rounded-3xl border border-dashed border-stone-200">
            <i data-lucide="package" class="size-12 text-stone-300 mx-auto mb-4"></i>
            <p class="text-sm font-bold text-stone-400">No products yet — check back soon!</p>
        </div>
    <?php endif; ?>
</div>

<script>
    if (typeof lucide !== 'undefined') lucide.createIcons();
</script>
