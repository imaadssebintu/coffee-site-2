<?php
// src/includes/product-card.php
/**
 * Render a premium product card.
 * @param array $product The product data array
 */
function renderProductCard($product) {
    $currency = 'UGX ';
    
    // Calculate average rating
    $avgRating = isset($product['avg_rating']) ? round($product['avg_rating']) : 0;
    
    // Handle images (JSON in DB)
    $images = is_string($product['images']) ? json_decode($product['images'], true) : $product['images'];
    $mainImage = !empty($images) ? $images[0] : '/assets/placeholder.png';
    
    // If the image path is relative to assets, adjust it
    if (strpos($mainImage, 'product_img') !== false && strpos($mainImage, '/assets/') === false) {
        $mainImage = '/assets/' . $mainImage;
    }

    // Discount calculation
    $mrp = (float)($product['mrp'] ?? 0);
    $price = (float)($product['price'] ?? 0);
    $discount = 0;
    if ($mrp > 0 && $mrp > $price) {
        $discount = round((($mrp - $price) / $mrp) * 100);
    }

    $isLowStock = isset($product['stock_count']) && $product['stock_count'] > 0 && $product['stock_count'] <= 5;
?>
    <a href="/product/<?php echo $product['id']; ?>" class='group block w-full'>
        <div class='bg-white rounded-2xl border border-stone-100 overflow-hidden shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300'>
            <!-- Image Container -->
            <div class='relative bg-gradient-to-b from-stone-50 to-white h-56 sm:h-64 lg:h-72 flex items-center justify-center overflow-hidden p-6 lg:p-8'>
                <img src="<?php echo htmlspecialchars($mainImage); ?>" 
                     alt="<?php echo htmlspecialchars($product['name']); ?>" 
                     class='max-h-40 lg:max-h-48 w-auto object-contain group-hover:scale-110 transition-transform duration-500' />

                <!-- Badges -->
                <?php if ($discount > 0): ?>
                    <div class='absolute top-3 left-3 bg-gradient-to-r from-red-500 to-red-600 text-white text-[8px] font-black uppercase tracking-widest px-2.5 py-1 rounded-lg shadow-lg shadow-red-500/20'>
                        -<?php echo $discount; ?>%
                    </div>
                <?php endif; ?>

                <?php if ($isLowStock): ?>
                    <div class='absolute top-3 right-3 bg-amber-50 border border-amber-200 text-amber-700 text-[7px] font-black uppercase tracking-widest px-2 py-1 rounded-lg'>
                        Low Stock
                    </div>
                <?php endif; ?>

                <!-- Quick view overlay -->
                <div class='absolute inset-0 bg-stone-900/0 group-hover:bg-stone-900/5 transition-all duration-300 flex items-center justify-center'>
                    <span class='bg-white/90 backdrop-blur-sm text-stone-800 text-[9px] font-black uppercase tracking-widest px-4 py-2 rounded-full opacity-0 group-hover:opacity-100 translate-y-2 group-hover:translate-y-0 transition-all duration-300 shadow-lg'>
                        <i data-lucide="eye" class='size-3 inline-block mr-1.5'></i> Quick View
                    </span>
                </div>
            </div>

            <!-- Product Info -->
            <div class='p-4 lg:p-5 pt-3 lg:pt-4'>
                <!-- Category Tag -->
                <?php if (isset($product['category_name']) && $product['category_name']): ?>
                    <span class='text-[8px] font-bold text-stone-400 uppercase tracking-widest'><?php echo htmlspecialchars($product['category_name']); ?></span>
                <?php endif; ?>
                
                <!-- Name -->
                <h3 class='text-sm lg:text-base font-bold text-stone-800 leading-tight mt-1 group-hover:text-amber-900 transition-colors line-clamp-2'><?php echo htmlspecialchars($product['name']); ?></h3>
                
                <!-- Rating -->
                <div class='flex items-center gap-1.5 mt-2'>
                    <div class='flex'>
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <i data-lucide="star" 
                               class="size-3 <?php echo ($avgRating >= $i) ? 'fill-amber-400 text-amber-400' : 'fill-stone-200 text-stone-200'; ?>">
                            </i>
                        <?php endfor; ?>
                    </div>
                    <?php if (isset($product['rating_count']) && $product['rating_count'] > 0): ?>
                        <span class='text-[10px] font-semibold text-stone-400'>(<?php echo $product['rating_count']; ?>)</span>
                    <?php endif; ?>
                </div>

                <!-- Price & CTA row -->
                <div class='flex items-center justify-between mt-3 pt-3 border-t border-stone-50'>
                    <div>
                        <p class='text-sm lg:text-lg font-black text-stone-900 tracking-tighter'><?php echo $currency . number_format($price, 0); ?></p>
                        <?php if ($mrp > $price): ?>
                            <p class='text-[10px] text-stone-400 line-through font-medium'><?php echo $currency . number_format($mrp, 0); ?></p>
                        <?php endif; ?>
                    </div>
                    <div class='size-9 lg:size-10 bg-stone-900 rounded-xl flex items-center justify-center text-white group-hover:bg-amber-900 transition-all shadow-md group-hover:shadow-lg group-hover:shadow-amber-900/20'>
                        <i data-lucide="plus" class='size-4 lg:size-5 stroke-[3]'></i>
                    </div>
                </div>
            </div>
        </div>
    </a>
<?php
}
?>
