<?php
// src/includes/best-selling.php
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
                          HAVING COUNT(r.rating) > 0
                          ORDER BY AVG(r.rating) DESC, p.price DESC 
                          LIMIT 8");
    $stmt->execute();
    $bestSelling = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $bestSelling = [];
}
?>

<div class="bg-gradient-to-b from-stone-50 to-white py-20 sm:py-28">
    <div class="mx-4 sm:mx-6 max-w-7xl mx-auto">
        <!-- Section Header -->
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-12">
            <div>
                <span class="text-[9px] font-bold text-emerald-700 uppercase tracking-[0.25em]">Customer favorites</span>
                <h2 class="text-3xl sm:text-4xl font-black text-stone-900 tracking-tighter uppercase mt-1">
                    Popular Picks
                </h2>
                <p class="text-sm text-stone-400 mt-2 max-w-md">
                    Top-rated by our community of coffee lovers.
                </p>
            </div>
            <a href="/shop?sort=top_rated" class="inline-flex items-center gap-1.5 px-5 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-[10px] font-bold uppercase tracking-wider transition-all shadow-lg shrink-0">
                View All
                <i data-lucide="arrow-right" class="size-3.5"></i>
            </a>
        </div>

        <!-- Grid -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-5">
            <?php 
            $rank = 1;
            foreach ($bestSelling as $product): 
                $product['_rank'] = $rank;
                $rank++;
            ?>
                <div class="relative">
                    <?php if ($product['_rank'] <= 3): ?>
                        <div class="absolute -top-2 -left-2 z-10 size-7 bg-gradient-to-br from-amber-400 to-orange-500 rounded-full flex items-center justify-center text-white text-[9px] font-black shadow-lg ring-2 ring-white">
                            <?php echo $product['_rank']; ?>
                        </div>
                    <?php endif; ?>
                    <?php renderProductCard($product); ?>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if (empty($bestSelling)): ?>
            <div class="text-center py-20 bg-white/50 rounded-3xl border border-dashed border-stone-200">
                <i data-lucide="star" class="size-12 text-stone-300 mx-auto mb-4"></i>
                <p class="text-sm font-bold text-stone-400">No ratings yet — be the first to review!</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
    if (typeof lucide !== 'undefined') lucide.createIcons();
</script>
