<?php
// src/views/product.php
require_once __DIR__ . '/../includes/header.php';

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';

$productId = isset($_GET['id']) ? $_GET['id'] : '';

if (!$productId) {
    header("Location: /shop");
    exit;
}

try {
    // --- Handle Review Submission ---
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit_review') {
        if (!isset($_SESSION['user_id'])) {
            header("Location: /login");
            exit;
        }

        $rating = (int)($_POST['rating'] ?? 5);
        $review_text = trim($_POST['review'] ?? '');
        $user_id = $_SESSION['user_id'];

        $stmt_order = db()->prepare("SELECT o.id FROM orders o JOIN order_items oi ON o.id = oi.order_id WHERE o.user_id = ? AND oi.product_id = ? LIMIT 1");
        $stmt_order->execute([$user_id, $productId]);
        $order = $stmt_order->fetch(PDO::FETCH_ASSOC);
        $order_id = $order['id'] ?? null;

        if (!$order_id) {
            $error = "You must purchase this item before leaving a review.";
        } else {
            try {
                $rid = uuidv4();
                $stmt_rev = db()->prepare("INSERT INTO ratings (id, rating, review, user_id, product_id, order_id) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt_rev->execute([$rid, $rating, $review_text, $user_id, $productId, $order_id]);
                $message = "Review submitted successfully!";
            } catch (PDOException $e) {
                if ($e->getCode() == 23000) {
                    $error = "You have already reviewed this product.";
                } else {
                    $error = "Error submitting review.";
                }
            }
        }
    }

    // Fetch main product details
    $stmt = db()->prepare("SELECT p.*, c.name as category_name, s.name as store_name, s.username as store_username, s.logo
                           FROM products p 
                           LEFT JOIN categories c ON p.category_id = c.id 
                           JOIN stores s ON p.store_id = s.id
                           WHERE p.id = ?");
    $stmt->execute([$productId]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        http_response_code(404);
        echo "404 - Product Not Found";
        exit;
    }

    // Fetch ratings & reviews
    $stmt = db()->prepare("SELECT r.*, u.name as user_name, u.image as user_image 
                           FROM ratings r 
                           JOIN users u ON r.user_id = u.id 
                           WHERE r.product_id = ? 
                           ORDER BY r.created_at DESC");
    $stmt->execute([$productId]);
    $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Calculate aggregated rating
    $avgRating = 0;
    $has_reviewed = false;
    $current_user_id = $_SESSION['user_id'] ?? null;
    
    if (count($reviews) > 0) {
        $totalRating = array_reduce($reviews, fn($carry, $item) => $carry + $item['rating'], 0);
        $avgRating = $totalRating / count($reviews);
        
        if ($current_user_id) {
            foreach ($reviews as $rev) {
                if ($rev['user_id'] === $current_user_id) {
                    $has_reviewed = true;
                    break;
                }
            }
        }
    }

    // Fetch similar products (same category)
    $stmt = db()->prepare("SELECT * FROM products WHERE category_id = ? AND id != ? AND in_stock = 1 LIMIT 4");
    $stmt->execute([$product['category_id'], $productId]);
    $similarProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Prepare images and calculate discount
    $images = json_decode($product['images'], true);
    $mainImage = !empty($images) ? $images[0] : '/assets/placeholder.png';
    
    $raw_mrp = (float)$product['mrp'];
    $raw_price = (float)$product['price'];
    
    $display_mrp = max($raw_mrp, $raw_price);
    $display_price = min($raw_mrp, $raw_price);

    $discount = 0;
    if ($display_mrp > 0 && $display_mrp > $display_price) {
        $discount = round((($display_mrp - $display_price) / $display_mrp) * 100);
    }

    // Rating distribution
    $rating_dist = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
    foreach ($reviews as $r) {
        $rating_dist[(int)$r['rating']] = ($rating_dist[(int)$r['rating']] ?? 0) + 1;
    }

} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>

<style>
    .fade-up { animation: fadeUp 0.5s ease-out both; }
    .fade-up-d1 { animation: fadeUp 0.5s ease-out 0.1s both; }
    .fade-up-d2 { animation: fadeUp 0.5s ease-out 0.2s both; }
    .fade-up-d3 { animation: fadeUp 0.5s ease-out 0.3s both; }
    @keyframes fadeUp { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: translateY(0); } }
</style>

<div class="min-h-screen bg-gradient-to-b from-white via-stone-50/30 to-white">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pb-20">

        <!-- Breadcrumbs -->
        <div class="fade-up pt-6 pb-2">
            <nav class="flex items-center gap-1.5 text-[9px] font-bold uppercase tracking-widest">
                <a href="/" class="text-slate-400 hover:text-indigo-600 transition-colors">Home</a>
                <i data-lucide="chevron-right" class="size-2.5 text-slate-300"></i>
                <a href="/shop" class="text-slate-400 hover:text-indigo-600 transition-colors">Shop</a>
                <i data-lucide="chevron-right" class="size-2.5 text-slate-300"></i>
                <a href="/shop?category=<?php echo urlencode($product['category_name'] ?? ''); ?>" class="text-slate-400 hover:text-indigo-600 transition-colors"><?php echo htmlspecialchars($product['category_name'] ?? 'General'); ?></a>
                <i data-lucide="chevron-right" class="size-2.5 text-slate-300"></i>
                <span class="text-slate-800 font-black truncate max-w-[120px]"><?php echo htmlspecialchars($product['name']); ?></span>
            </nav>
        </div>

        <div class="flex flex-col lg:flex-row gap-8 lg:gap-12 mt-4">

            <!-- Product Images -->
            <div class="fade-up lg:w-[45%]">
                <div class="flex flex-col gap-3">
                    <!-- Main Image -->
                    <div class="relative bg-white rounded-2xl border border-slate-200/60 shadow-sm overflow-hidden group">
                        <?php if ($discount > 0): ?>
                            <div class="absolute top-4 left-4 z-10 bg-red-500 text-white text-[9px] font-black px-2.5 py-1 rounded-lg shadow-lg flex items-center gap-1">
                                <i data-lucide="tag" class="size-2.5"></i>
                                -<?php echo $discount; ?>%
                            </div>
                        <?php endif; ?>
                        <?php if ($product['stock_count'] <= 0): ?>
                            <div class="absolute top-4 right-4 z-10 bg-slate-800/80 text-white text-[8px] font-black px-2.5 py-1 rounded-lg uppercase tracking-widest backdrop-blur-sm">
                                Out of Stock
                            </div>
                        <?php endif; ?>
                        <div class="flex items-center justify-center h-[320px] sm:h-[400px] p-8">
                            <img id="main-img" src="<?php echo $mainImage; ?>" alt="Product"
                                 class="max-h-full w-auto object-contain transition-all duration-500 hover:scale-105" />
                        </div>
                    </div>

                    <!-- Thumbnails -->
                    <?php if (count($images) > 1): ?>
                        <div class="flex gap-2.5 overflow-x-auto pb-1">
                            <?php $first = true; foreach ($images as $img): ?>
                            <button onclick="document.getElementById('main-img').src='<?php echo $img; ?>'; document.querySelectorAll('.thumb-btn').forEach(b => b.classList.remove('ring-2','ring-indigo-400','border-indigo-300')); this.classList.add('ring-2','ring-indigo-400','border-indigo-300')"
                                    class="thumb-btn size-16 sm:size-18 bg-white border border-slate-200 rounded-xl p-2 flex items-center justify-center overflow-hidden flex-shrink-0 hover:border-slate-300 transition-all shadow-sm <?php echo $first ? 'ring-2 ring-indigo-400 border-indigo-300' : ''; ?>">
                                <img src="<?php echo $img; ?>" alt="" class="max-h-full w-auto object-contain" />
                            </button>
                            <?php $first = false; endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Product Info -->
            <div class="flex-1 fade-up-d1">
                <div class="space-y-5">
                    <!-- Category & Store Badge -->
                    <div class="flex flex-wrap items-center gap-2.5">
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-indigo-50 text-indigo-600 rounded-lg text-[8px] font-bold uppercase tracking-wider border border-indigo-100">
                            <i data-lucide="tag" class="size-2.5"></i>
                            <?php echo htmlspecialchars($product['category_name'] ?? 'General'); ?>
                        </span>
                        <span class="text-[8px] text-slate-300 font-bold">|</span>
                        <span class="inline-flex items-center gap-1 text-[8px] font-bold text-slate-400 uppercase tracking-wider">
                            <i data-lucide="store" class="size-2.5"></i>
                            <?php echo htmlspecialchars($product['store_name']); ?>
                        </span>
                    </div>

                    <!-- Title -->
                    <h1 class="text-2xl sm:text-3xl font-black text-slate-800 tracking-tight leading-tight"><?php echo htmlspecialchars($product['name']); ?></h1>

                    <!-- Rating -->
                    <div class="flex items-center gap-3">
                        <div class="flex items-center gap-0.5">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i data-lucide="star" class="size-4 <?php echo ($avgRating >= $i) ? 'fill-amber-400 text-amber-400' : 'fill-slate-200 text-slate-200'; ?>"></i>
                            <?php endfor; ?>
                        </div>
                        <span class="text-sm font-bold text-slate-700"><?php echo number_format($avgRating, 1); ?></span>
                        <span class="text-[10px] text-slate-400 font-medium">(<?php echo count($reviews); ?> review<?php echo count($reviews) !== 1 ? 's' : ''; ?>)</span>
                    </div>

                    <!-- Price -->
                    <div class="flex items-baseline gap-3">
                        <p class="text-3xl font-black text-slate-900 tracking-tight">UGX <?php echo number_format($display_price, 0); ?></p>
                        <?php if ($discount > 0): ?>
                            <p class="text-base text-slate-400 line-through font-bold">UGX <?php echo number_format($display_mrp, 0); ?></p>
                            <span class="text-[10px] font-black text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded-lg border border-emerald-100">Save <?php echo $discount; ?>%</span>
                        <?php endif; ?>
                    </div>

                    <!-- Description -->
                    <p class="text-sm text-slate-500 leading-relaxed max-w-xl"><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>

                    <!-- Divider -->
                    <div class="border-t border-slate-100"></div>

                    <!-- Add to Cart -->
                    <form action="/cart" method="POST" class="flex items-center gap-3">
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="product_id" value="<?php echo htmlspecialchars($product['id']); ?>">

                        <?php if ($product['stock_count'] > 0): ?>
                            <div class="flex items-center bg-slate-100 border border-slate-200 rounded-xl p-0.5">
                                <button type="button" onclick="const q=document.getElementById('qty_input'); if(parseInt(q.value)>1) q.value=parseInt(q.value)-1"
                                        class="size-9 flex items-center justify-center hover:bg-white rounded-lg transition-all text-slate-500 font-bold text-sm">−</button>
                                <input type="number" id="qty_input" name="quantity" value="1" min="1"
                                       class="w-10 bg-transparent text-center font-bold text-sm text-slate-700 outline-none [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none">
                                <button type="button" onclick="document.getElementById('qty_input').value=parseInt(document.getElementById('qty_input').value)+1"
                                        class="size-9 flex items-center justify-center hover:bg-white rounded-lg transition-all text-slate-500 font-bold text-sm">+</button>
                            </div>
                            <button type="submit" class="flex-1 bg-slate-900 hover:bg-slate-800 text-white py-3 px-6 rounded-xl text-[10px] font-black uppercase tracking-widest transition-all hover:-translate-y-0.5 active:translate-y-0 shadow-xl shadow-slate-200/50 flex items-center justify-center gap-2">
                                <i data-lucide="shopping-cart" class="size-3.5"></i>
                                Add to Cart
                            </button>
                        <?php else: ?>
                            <div class="flex-1 bg-slate-100 text-slate-400 py-3 px-6 rounded-xl text-[10px] font-black uppercase tracking-widest text-center cursor-not-allowed border border-slate-200">
                                Out of Stock
                            </div>
                        <?php endif; ?>
                    </form>

                    <!-- Features Grid -->
                    <div class="grid grid-cols-2 gap-2.5">
                        <div class="flex items-center gap-2.5 px-3 py-2.5 bg-slate-50 rounded-xl border border-slate-100">
                            <div class="size-7 bg-white rounded-lg flex items-center justify-center shadow-sm"><i data-lucide="globe" class="size-3.5 text-slate-500"></i></div>
                            <span class="text-[9px] font-bold text-slate-500 uppercase tracking-wider">Worldwide Ship</span>
                        </div>
                        <div class="flex items-center gap-2.5 px-3 py-2.5 bg-slate-50 rounded-xl border border-slate-100">
                            <div class="size-7 bg-white rounded-lg flex items-center justify-center shadow-sm"><i data-lucide="shield-check" class="size-3.5 text-slate-500"></i></div>
                            <span class="text-[9px] font-bold text-slate-500 uppercase tracking-wider">Secure Payment</span>
                        </div>
                        <div class="flex items-center gap-2.5 px-3 py-2.5 bg-slate-50 rounded-xl border border-slate-100">
                            <div class="size-7 bg-white rounded-lg flex items-center justify-center shadow-sm"><i data-lucide="award" class="size-3.5 text-slate-500"></i></div>
                            <span class="text-[9px] font-bold text-slate-500 uppercase tracking-wider">Quality Guarantee</span>
                        </div>
                        <div class="flex items-center gap-2.5 px-3 py-2.5 bg-slate-50 rounded-xl border border-slate-100">
                            <div class="size-7 bg-white rounded-lg flex items-center justify-center shadow-sm"><i data-lucide="refresh-cw" class="size-3.5 text-slate-500"></i></div>
                            <span class="text-[9px] font-bold text-slate-500 uppercase tracking-wider">30-Day Returns</span>
                        </div>
                    </div>

                    <!-- Store Card -->
                    <div class="p-4 bg-gradient-to-br from-white to-slate-50 border border-slate-200 rounded-2xl shadow-sm hover:shadow-md transition-all group">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div class="size-11 bg-gradient-to-br from-indigo-500 to-indigo-700 rounded-xl flex items-center justify-center text-white font-black text-lg shadow-md">
                                    <?php echo strtoupper(substr($product['store_name'], 0, 1)); ?>
                                </div>
                                <div>
                                    <p class="text-[7px] font-black text-slate-400 uppercase tracking-[0.2em]">Sold by</p>
                                    <p class="text-sm font-black text-slate-800 leading-tight group-hover:text-indigo-600 transition-colors"><?php echo htmlspecialchars($product['store_name']); ?></p>
                                </div>
                            </div>
                            <a href="/shop/<?php echo $product['store_username']; ?>" class="inline-flex items-center gap-1.5 bg-white border border-slate-200 hover:border-indigo-200 text-slate-600 hover:text-indigo-600 px-4 py-2 rounded-xl text-[9px] font-black uppercase tracking-widest transition-all shadow-sm hover:shadow">
                                Visit Store
                                <i data-lucide="arrow-right" class="size-3"></i>
                            </a>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <!-- Reviews Section -->
        <div class="mt-16 lg:mt-20 fade-up-d2">
            <div class="border-t border-slate-200 pt-10">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8">
                    <div class="flex items-center gap-4">
                        <div class="size-10 bg-amber-50 rounded-xl flex items-center justify-center border border-amber-100">
                            <i data-lucide="message-square" class="size-4 text-amber-600"></i>
                        </div>
                        <div>
                            <h3 class="text-sm font-black text-slate-800 uppercase tracking-tight">Customer Reviews</h3>
                            <div class="flex items-center gap-2 mt-0.5">
                                <div class="flex items-center gap-0.5">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i data-lucide="star" class="size-3 <?php echo ($avgRating >= $i) ? 'fill-amber-400 text-amber-400' : 'fill-slate-200 text-slate-200'; ?>"></i>
                                    <?php endfor; ?>
                                </div>
                                <span class="text-[10px] font-bold text-slate-500"><?php echo number_format($avgRating, 1); ?> out of 5</span>
                            </div>
                        </div>
                    </div>
                    <?php if ($current_user_id && !$has_reviewed): ?>
                        <button onclick="document.getElementById('review-form').classList.toggle('hidden')"
                                class="inline-flex items-center gap-1.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-600 px-4 py-2 rounded-xl text-[9px] font-black uppercase tracking-widest transition-all border border-indigo-100">
                            <i data-lucide="pen-line" class="size-3"></i>
                            Write Review
                        </button>
                    <?php endif; ?>
                </div>

                <!-- Rating Distribution -->
                <?php if (!empty($reviews)): ?>
                <div class="flex flex-col sm:flex-row gap-6 mb-8 p-5 bg-slate-50 rounded-2xl border border-slate-100">
                    <div class="text-center sm:text-left flex-shrink-0">
                        <p class="text-4xl font-black text-slate-800"><?php echo number_format($avgRating, 1); ?></p>
                        <div class="flex items-center gap-0.5 mt-1 justify-center sm:justify-start">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i data-lucide="star" class="size-3 <?php echo ($avgRating >= $i) ? 'fill-amber-400 text-amber-400' : 'fill-slate-200 text-slate-200'; ?>"></i>
                            <?php endfor; ?>
                        </div>
                        <p class="text-[9px] text-slate-400 font-bold mt-1 uppercase tracking-wider"><?php echo count($reviews); ?> total</p>
                    </div>
                    <div class="flex-1 space-y-1.5">
                        <?php for ($star = 5; $star >= 1; $star--): 
                            $count = $rating_dist[$star] ?? 0;
                            $pct = count($reviews) > 0 ? round(($count / count($reviews)) * 100) : 0;
                        ?>
                        <div class="flex items-center gap-2.5 text-[10px]">
                            <span class="w-8 font-bold text-slate-500 text-right"><?php echo $star; ?></span>
                            <i data-lucide="star" class="size-3 fill-amber-400 text-amber-400"></i>
                            <div class="flex-1 h-2 bg-slate-200 rounded-full overflow-hidden">
                                <div class="h-full bg-amber-400 rounded-full transition-all" style="width: <?php echo $pct; ?>%"></div>
                            </div>
                            <span class="w-8 text-slate-400 font-medium"><?php echo $count; ?></span>
                        </div>
                        <?php endfor; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Review Form -->
                <?php if ($current_user_id && !$has_reviewed): ?>
                <div id="review-form" class="hidden flex-col mb-8 bg-white border border-slate-200 p-6 rounded-2xl shadow-sm">
                    <h4 class="text-xs font-black text-slate-800 uppercase tracking-widest mb-4 flex items-center gap-2">
                        <i data-lucide="pen-line" class="size-3.5 text-indigo-500"></i>
                        Share Your Experience
                    </h4>
                    <form method="POST" class="space-y-4">
                        <input type="hidden" name="action" value="submit_review">
                        <div class="flex flex-wrap items-center gap-3">
                            <span class="text-[9px] font-black text-slate-400 uppercase tracking-widest">Rating:</span>
                            <div class="flex items-center gap-2">
                                <select name="rating" class="bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 text-[10px] font-bold text-slate-600 outline-none focus:ring-2 focus:ring-indigo-400/20">
                                    <option value="5">5 ★ — Excellent</option>
                                    <option value="4">4 ★ — Good</option>
                                    <option value="3">3 ★ — Average</option>
                                    <option value="2">2 ★ — Poor</option>
                                    <option value="1">1 ★ — Terrible</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <textarea name="review" rows="3" required placeholder="What did you think of this product? Share your experience..."
                                      class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3.5 text-xs font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-400/20 focus:border-indigo-300 transition-all placeholder:text-slate-300 resize-none"></textarea>
                        </div>
                        <button type="submit" class="inline-flex items-center gap-2 bg-indigo-500 hover:bg-indigo-600 text-white px-6 py-2.5 rounded-xl text-[9px] font-black uppercase tracking-widest transition-all shadow-lg shadow-indigo-100 active:scale-[0.98]">
                            <i data-lucide="send" class="size-3"></i>
                            Post Review
                        </button>
                    </form>
                </div>
                <?php endif; ?>

                <!-- Messages -->
                <?php if (isset($error) && !empty($error)): ?>
                    <div class="mb-6 p-4 bg-red-50 border border-red-100 rounded-2xl flex items-center gap-3 text-red-600 text-xs font-bold">
                        <div class="size-7 bg-red-500 text-white rounded-lg flex items-center justify-center flex-shrink-0"><i data-lucide="alert-circle" class="size-3.5"></i></div>
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                <?php if (isset($message) && !empty($message)): ?>
                    <div class="mb-6 p-4 bg-emerald-50 border border-emerald-100 rounded-2xl flex items-center gap-3 text-emerald-600 text-xs font-bold">
                        <div class="size-7 bg-emerald-500 text-white rounded-lg flex items-center justify-center flex-shrink-0"><i data-lucide="check-circle" class="size-3.5"></i></div>
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>

                <!-- Review Cards -->
                <?php if (empty($reviews)): ?>
                    <div class="text-center py-14 bg-slate-50/50 rounded-2xl border border-dashed border-slate-200">
                        <div class="size-12 bg-white rounded-2xl flex items-center justify-center mx-auto mb-3 border border-slate-100 shadow-sm">
                            <i data-lucide="message-square-dashed" class="size-5 text-slate-300"></i>
                        </div>
                        <p class="text-xs font-bold text-slate-400 uppercase tracking-widest">No reviews yet</p>
                        <p class="text-[9px] text-slate-300 font-medium mt-1">Be the first to share your experience.</p>
                    </div>
                <?php else: ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <?php foreach ($reviews as $review): ?>
                        <div class="bg-white border border-slate-200 p-5 rounded-2xl shadow-sm hover:shadow-md transition-all">
                            <div class="flex items-center gap-3 mb-3">
                                <div class="size-9 bg-gradient-to-br from-indigo-50 to-indigo-100 rounded-xl flex items-center justify-center text-xs font-black text-indigo-600 border border-indigo-100 shadow-sm">
                                    <?php echo strtoupper(substr($review['user_name'], 0, 1)); ?>
                                </div>
                                <div>
                                    <p class="text-[10px] font-black text-slate-800 uppercase tracking-wider leading-none mb-1"><?php echo htmlspecialchars($review['user_name']); ?></p>
                                    <div class="flex items-center gap-0.5">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i data-lucide="star" class="size-2.5 <?php echo ($review['rating'] >= $i) ? 'fill-amber-400 text-amber-400' : 'fill-slate-200 text-slate-200'; ?>"></i>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                                <span class="ml-auto text-[8px] font-bold text-slate-400 bg-slate-50 px-2 py-1 rounded-md border border-slate-100 uppercase tracking-wider"><?php echo date('M d, Y', strtotime($review['created_at'])); ?></span>
                            </div>
                            <p class="text-xs text-slate-500 leading-relaxed">"<?php echo htmlspecialchars($review['review']); ?>"</p>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Similar Products -->
        <?php if (!empty($similarProducts)): ?>
        <div class="mt-16 fade-up-d3">
            <div class="border-t border-slate-200 pt-10">
                <div class="flex items-center justify-between mb-8">
                    <div class="flex items-center gap-3">
                        <div class="size-9 bg-indigo-50 rounded-xl flex items-center justify-center border border-indigo-100">
                            <i data-lucide="package" class="size-4 text-indigo-600"></i>
                        </div>
                        <h3 class="text-sm font-black text-slate-800 uppercase tracking-tight">You May Also Like</h3>
                    </div>
                    <a href="/shop?category=<?php echo urlencode($product['category_name'] ?? ''); ?>" class="text-[8px] font-bold text-indigo-500 uppercase tracking-widest hover:text-indigo-600 transition-colors flex items-center gap-1">
                        View All
                        <i data-lucide="arrow-right" class="size-3"></i>
                    </a>
                </div>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <?php foreach ($similarProducts as $sp): ?>
                        <?php 
                        require_once __DIR__ . '/../includes/product-card.php';
                        renderProductCard($sp); 
                        ?>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof lucide !== 'undefined') lucide.createIcons();
    });
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
