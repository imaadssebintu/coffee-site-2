<?php
// src/views/shop.php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/product-card.php';
require_once __DIR__ . '/../includes/db.php';

// Handle filtering parameters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$category_filter = isset($_GET['category']) ? trim($_GET['category']) : '';
$store_username = isset($_GET['store_username']) ? trim($_GET['store_username']) : '';
$min_price = isset($_GET['min_price']) ? (float)$_GET['min_price'] : 0;
$max_price = isset($_GET['max_price']) ? (float)$_GET['max_price'] : 0;
$min_rating = isset($_GET['min_rating']) ? (int)$_GET['min_rating'] : 0;
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';
$sort_label_map = [
    'newest' => 'Newest First',
    'price_low' => 'Price: Low to High',
    'price_high' => 'Price: High to Low',
    'top_rated' => 'Top Rated',
];
$active_sort_label = $sort_label_map[$sort] ?? 'Newest First';
$store = null;

try {
    if ($store_username !== '') {
        $stmt_store = db()->prepare("SELECT s.*, u.email as user_email, u.phone as user_phone 
                                    FROM stores s 
                                    JOIN users u ON s.user_id = u.id 
                                    WHERE s.username = ? OR s.name = ?");
        $stmt_store->execute([$store_username, $store_username]);
        $store = $stmt_store->fetch(PDO::FETCH_ASSOC);
    }
    
    // Core Products Query
    $query = "SELECT p.*, c.name as category_name, 
              AVG(r.rating) as avg_rating, 
              COUNT(r.rating) as rating_count
              FROM products p 
              LEFT JOIN categories c ON p.category_id = c.id 
              LEFT JOIN ratings r ON p.id = r.product_id
              WHERE p.in_stock = 1";
    $params = [];

    if ($store) {
        $query .= " AND p.store_id = ?";
        $params[] = $store['id'];
    }

    if ($search !== '') {
        $query .= " AND (p.name LIKE ? OR p.description LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }

    if ($category_filter !== '') {
        $query .= " AND c.name = ?";
        $params[] = $category_filter;
    }

    if ($min_price > 0) {
        $query .= " AND p.price >= ?";
        $params[] = $min_price;
    }
    
    if ($max_price > 0) {
        $query .= " AND p.price <= ?";
        $params[] = $max_price;
    }

    $query .= " GROUP BY p.id";

    if ($min_rating > 0) {
        $query .= " HAVING avg_rating >= ?";
        $params[] = $min_rating;
    }

    // Sort Mapping
    $sortOptions = [
        'newest' => 'p.created_at DESC',
        'price_low' => 'p.price ASC',
        'price_high' => 'p.price DESC',
        'top_rated' => 'avg_rating DESC'
    ];
    $orderBy = $sortOptions[$sort] ?? 'p.created_at DESC';
    $query .= " ORDER BY " . $orderBy;
    
    $stmt = db()->prepare($query);
    $stmt->execute($params);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch Store Categories if in store view
    $store_categories = [];
    if ($store) {
        $cat_stmt = db()->prepare("SELECT DISTINCT c.name FROM categories c JOIN products p ON c.id = p.category_id WHERE p.store_id = ? AND p.in_stock = 1 ORDER BY c.name ASC");
        $cat_stmt->execute([$store['id']]);
        $store_categories = $cat_stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $cat_stmt = db()->query("SELECT DISTINCT c.name FROM categories c JOIN products p ON c.id = p.category_id WHERE p.in_stock = 1 ORDER BY c.name ASC");
        $store_categories = $cat_stmt->fetchAll(PDO::FETCH_ASSOC);
    }

} catch (PDOException $e) {
    $products = [];
    $store_categories = [];
}

$productCount = count($products);
$hasActiveFilters = ($search !== '' || $category_filter !== '' || $min_price > 0 || $max_price > 0 || $min_rating > 0);

// Build base URL for filter links
$baseUrl = $store ? '/shop/' . htmlspecialchars($store['username']) : '/shop';
?>

<style>
    @keyframes fadeInUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
    .fade-up { animation: fadeInUp 0.6s ease-out both; }
    .fade-up-d1 { animation: fadeInUp 0.6s ease-out 0.1s both; }
    .fade-up-d2 { animation: fadeInUp 0.6s ease-out 0.2s both; }
    .fade-up-d3 { animation: fadeInUp 0.6s ease-out 0.3s both; }
    .fade-up-d4 { animation: fadeInUp 0.6s ease-out 0.4s both; }
</style>

<div class="page-fade-in min-h-screen">

    <?php if ($store): ?>
    <!-- ==================== STORE HEADER ==================== -->
    <section class="relative overflow-hidden bg-gradient-to-br from-stone-950 via-slate-900 to-stone-950">
        <div class="absolute inset-0 pointer-events-none">
            <div class="absolute -top-32 -left-32 size-[600px] bg-amber-500/10 rounded-full blur-[180px] animate-pulse"></div>
            <div class="absolute top-1/3 -right-32 size-[500px] bg-emerald-500/8 rounded-full blur-[160px] animate-pulse" style="animation-delay: 2s"></div>
            <div class="absolute -bottom-32 left-1/3 size-[400px] bg-indigo-500/8 rounded-full blur-[140px] animate-pulse" style="animation-delay: 4s"></div>
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 25% 25%, white 1px, transparent 1px); background-size: 40px 40px;"></div>
        </div>

        <!-- Back to Marketplace Link -->
        <div class="relative z-10 max-w-7xl mx-auto px-6 pt-6">
            <a href="/shop" class="fade-up inline-flex items-center gap-1.5 text-white/40 hover:text-white/80 text-[9px] font-black uppercase tracking-widest transition-colors">
                <i data-lucide="arrow-left" class="size-3.5"></i>
                Back to Marketplace
            </a>
        </div>

        <div class="relative z-10 max-w-7xl mx-auto px-6 pb-24 md:pb-32 pt-6">
            <div class="flex flex-col md:flex-row items-center md:items-end gap-6 md:gap-8">
                <!-- Store Logo -->
                <div class="fade-up-d1 shrink-0">
                    <div class="size-24 md:size-32 bg-gradient-to-br from-stone-800 to-stone-900 rounded-2xl p-1 shadow-2xl shadow-black/30 border border-white/10 overflow-hidden group">
                        <?php if (!empty($store['logo'])): ?>
                            <img src="<?php echo htmlspecialchars($store['logo']); ?>" class="w-full h-full object-contain rounded-xl group-hover:scale-110 transition-transform duration-500">
                        <?php else: ?>
                            <div class="w-full h-full flex items-center justify-center">
                                <span class="text-3xl md:text-4xl font-black text-white/80"><?php echo strtoupper(substr($store['name'], 0, 1)); ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Store Info -->
                <div class="fade-up-d2 flex-1 text-center md:text-left">
                    <div class="flex flex-col md:flex-row md:items-center gap-3">
                        <h1 class="text-3xl md:text-5xl font-black text-white tracking-tight leading-tight">
                            <?php echo htmlspecialchars($store['name']); ?>
                        </h1>
                        <span class="inline-flex items-center gap-1.5 self-center bg-emerald-500/10 text-emerald-400 text-[8px] font-black uppercase tracking-widest px-3 py-1 rounded-full border border-emerald-500/20 w-fit">
                            <i data-lucide="check" class="size-2.5 stroke-[4px]"></i>
                            Verified Store
                        </span>
                    </div>
                    <p class="text-sm md:text-base text-slate-400 leading-relaxed mt-3 max-w-2xl">
                        <?php echo htmlspecialchars($store['description'] ?? 'No description provided.'); ?>
                    </p>
                    <div class="flex flex-wrap items-center justify-center md:justify-start gap-4 md:gap-6 mt-4">
                        <span class="inline-flex items-center gap-1.5 text-[9px] font-black uppercase tracking-widest text-slate-500">
                            <i data-lucide="map-pin" class="size-3.5 text-emerald-400"></i>
                            <?php echo htmlspecialchars($store['address'] ?? 'Online Store'); ?>
                        </span>
                        <span class="inline-flex items-center gap-1.5 text-[9px] font-black uppercase tracking-widest text-slate-500">
                            <i data-lucide="package" class="size-3.5 text-amber-400"></i>
                            <?php echo $productCount; ?> Products
                        </span>
                        <?php if (!empty($store['user_email'])): ?>
                        <span class="inline-flex items-center gap-1.5 text-[9px] font-black uppercase tracking-widest text-slate-500">
                            <i data-lucide="mail" class="size-3.5 text-indigo-400"></i>
                            <?php echo htmlspecialchars($store['user_email']); ?>
                        </span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Wave divider -->
        <div class="relative z-10 -mb-1">
            <svg viewBox="0 0 1440 60" preserveAspectRatio="none" class="w-full h-auto">
                <path d="M0,30 C360,60 1080,0 1440,30 L1440,60 L0,60 Z" fill="#f8fafc"></path>
            </svg>
        </div>
    </section>
    <?php endif; ?>

    <!-- ==================== SHOP CONTROLS ==================== -->
    <div class="max-w-7xl mx-auto px-6">

        <?php if (!$store): ?>
        <!-- Shop Header (when not in a store) -->
        <div class="pt-10 pb-8 text-center md:text-left">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
                <div>
                    <span class="text-[9px] font-black text-amber-900/60 uppercase tracking-[0.3em]">Browse Our Collection</span>
                    <h1 class="text-4xl md:text-5xl font-black text-stone-900 tracking-tighter mt-1">
                        Market<span class="text-amber-900">place</span>
                    </h1>
                    <p class="text-stone-400 font-semibold text-xs uppercase tracking-[0.2em] mt-2">
                        <?php echo $productCount; ?> premium products available
                    </p>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Toolbar: Search, Sort, and Filters Toggle -->
        <div class="flex flex-col lg:flex-row gap-4 <?php echo $store ? 'mt-8' : 'mb-6'; ?>">
            <!-- Search Bar -->
            <form action="<?php echo $baseUrl; ?>" method="GET" class="flex-1 relative">
                <div class="relative group">
                    <i data-lucide="search" class="absolute left-4 top-1/2 -translate-y-1/2 size-4 text-stone-400 group-focus-within:text-amber-900 transition-colors pointer-events-none"></i>
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                           placeholder="Search coffee, beans, blends..." 
                           class="w-full pl-11 pr-4 py-3 bg-white border border-stone-200 rounded-xl text-xs font-medium text-stone-700 placeholder:text-stone-400 focus:outline-none focus:ring-2 focus:ring-amber-900/10 focus:border-amber-900/30 transition-all shadow-sm" />
                    <?php if ($search): ?>
                        <a href="<?php echo $baseUrl; ?>" class="absolute right-3 top-1/2 -translate-y-1/2 size-7 bg-stone-100 hover:bg-stone-200 rounded-lg flex items-center justify-center transition-colors">
                            <i data-lucide="x" class="size-3.5 text-stone-400"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </form>

            <!-- Sort Dropdown -->
            <div class="relative" id="sort-dropdown">
                <button onclick="document.getElementById('sort-menu').classList.toggle('hidden')" 
                        class="w-full lg:w-auto flex items-center gap-2 px-4 py-3 bg-white border border-stone-200 rounded-xl text-xs font-bold text-stone-600 hover:border-stone-300 transition-all shadow-sm whitespace-nowrap">
                    <i data-lucide="arrow-up-down" class="size-3.5 text-stone-400"></i>
                    <span><?php echo $active_sort_label; ?></span>
                    <i data-lucide="chevron-down" class="size-3.5 text-stone-400 ml-auto" id="sort-chevron"></i>
                </button>
                <div id="sort-menu" class="hidden absolute right-0 mt-1 w-56 bg-white rounded-2xl shadow-xl border border-stone-100 z-30 overflow-hidden animate-scale-in">
                    <div class="p-1.5">
                        <?php foreach ($sort_label_map as $key => $label): 
                            $cleanParams = array_filter($_GET, fn($v) => $v !== '');
                            $cleanParams['sort'] = $key;
                        ?>
                            <a href="<?php echo $baseUrl . '?' . http_build_query($cleanParams); ?>" 
                               class="flex items-center gap-2 px-3 py-2.5 rounded-xl text-xs font-bold <?php echo $sort === $key ? 'bg-amber-50 text-amber-900' : 'text-stone-600 hover:bg-stone-50'; ?> transition-colors">
                                <?php if ($sort === $key): ?>
                                    <i data-lucide="check" class="size-3.5 text-amber-900 shrink-0"></i>
                                <?php else: ?>
                                    <span class="size-3.5 shrink-0"></span>
                                <?php endif; ?>
                                <?php echo $label; ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Filter Toggle Button (Mobile) -->
            <button onclick="document.getElementById('filter-panel').classList.toggle('hidden')" 
                    class="lg:hidden flex items-center gap-2 px-4 py-3 bg-white border border-stone-200 rounded-xl text-xs font-bold text-stone-600 hover:border-stone-300 transition-all shadow-sm">
                <i data-lucide="sliders-horizontal" class="size-3.5"></i>
                Filters
                <?php if ($hasActiveFilters): ?>
                    <span class="size-2 bg-amber-900 rounded-full"></span>
                <?php endif; ?>
            </button>
        </div>

        <!-- Main Content: Filters + Grid -->
        <div class="flex flex-col lg:flex-row gap-8 mt-2 mb-20">

            <!-- Sidebar Filters (Hidden on mobile by default, toggled by button) -->
            <div id="filter-panel" class="hidden lg:block w-full lg:w-56 shrink-0 space-y-5">
                <!-- Categories -->
                <div class="bg-white rounded-2xl border border-stone-100 p-5 shadow-sm">
                    <h3 class="text-[9px] font-black text-stone-400 uppercase tracking-widest mb-3 flex items-center gap-2">
                        <i data-lucide="folder" class="size-3"></i>
                        Categories
                    </h3>
                    <div class="space-y-1">
                        <a href="<?php echo $baseUrl; ?>" 
                           class="flex items-center justify-between px-3 py-2 rounded-lg text-[11px] font-bold transition-all <?php echo !$category_filter ? 'bg-amber-50 text-amber-900' : 'text-stone-500 hover:bg-stone-50'; ?>">
                            <span>All Items</span>
                            <span class="text-[9px] opacity-60"><?php echo $productCount; ?></span>
                        </a>
                        <?php foreach ($store_categories as $cat): 
                            $isActive = ($category_filter === $cat['name']);
                            $link = $baseUrl . '?category=' . urlencode($cat['name']);
                            if ($search) $link .= '&search=' . urlencode($search);
                        ?>
                            <a href="<?php echo $link; ?>" 
                               class="flex items-center justify-between px-3 py-2 rounded-lg text-[11px] font-bold transition-all <?php echo $isActive ? 'bg-amber-50 text-amber-900' : 'text-stone-500 hover:bg-stone-50'; ?>">
                                <span><?php echo htmlspecialchars($cat['name']); ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Price Range -->
                <div class="bg-white rounded-2xl border border-stone-100 p-5 shadow-sm">
                    <h3 class="text-[9px] font-black text-stone-400 uppercase tracking-widest mb-3 flex items-center gap-2">
                        <i data-lucide="coins" class="size-3"></i>
                        Price Range
                    </h3>
                    <form action="<?php echo $baseUrl; ?>" method="GET" class="space-y-3">
                        <?php 
                        $filterParams = array_filter($_GET, fn($v) => $v !== '');
                        unset($filterParams['min_price'], $filterParams['max_price']);
                        foreach ($filterParams as $fk => $fv): 
                    ?>
                        <input type="hidden" name="<?php echo htmlspecialchars($fk); ?>" value="<?php echo htmlspecialchars($fv); ?>">
                    <?php endforeach; ?>
                        <div class="flex items-center gap-2">
                            <input type="number" name="min_price" placeholder="Min" value="<?php echo $min_price > 0 ? $min_price : ''; ?>" 
                                   class="w-full bg-stone-50 border border-stone-200 rounded-lg px-3 py-2 text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-amber-900/10" />
                            <span class="text-stone-400 text-xs font-bold">—</span>
                            <input type="number" name="max_price" placeholder="Max" value="<?php echo $max_price > 0 ? $max_price : ''; ?>" 
                                   class="w-full bg-stone-50 border border-stone-200 rounded-lg px-3 py-2 text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-amber-900/10" />
                        </div>
                        <button type="submit" class="w-full bg-stone-900 text-white text-[9px] font-black uppercase tracking-widest py-2.5 rounded-lg hover:bg-stone-800 transition-all shadow-sm">
                            Apply
                        </button>
                    </form>
                </div>

                <!-- Rating Filter -->
                <div class="bg-white rounded-2xl border border-stone-100 p-5 shadow-sm">
                    <h3 class="text-[9px] font-black text-stone-400 uppercase tracking-widest mb-3 flex items-center gap-2">
                        <i data-lucide="star" class="size-3"></i>
                        Minimum Rating
                    </h3>
                    <div class="space-y-1">
                        <?php foreach ([4, 3, 2] as $rating): 
                            $link = $baseUrl . '?min_rating=' . $rating;
                            if ($search) $link .= '&search=' . urlencode($search);
                            if ($category_filter) $link .= '&category=' . urlencode($category_filter);
                            if ($sort !== 'newest') $link .= '&sort=' . $sort;
                        ?>
                            <a href="<?php echo $link; ?>" 
                               class="flex items-center gap-2 px-3 py-2 rounded-lg text-[11px] font-bold transition-all <?php echo $min_rating === $rating ? 'bg-amber-50 text-amber-900' : 'text-stone-500 hover:bg-stone-50'; ?>">
                                <div class="flex">
                                    <?php for ($i = 0; $i < $rating; $i++): ?>
                                        <i data-lucide="star" class="size-3 <?php echo $min_rating === $rating ? 'fill-amber-400 text-amber-400' : 'fill-stone-300 text-stone-300'; ?>"></i>
                                    <?php endfor; ?>
                                </div>
                                <span class="text-stone-400">& up</span>
                            </a>
                        <?php endforeach; ?>
                        <?php if ($min_rating > 0): ?>
                            <a href="<?php echo $baseUrl; ?>" class="block text-center text-[9px] font-bold text-stone-400 hover:text-amber-900 uppercase tracking-widest mt-2 pt-2 border-t border-stone-50">
                                Clear Rating
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Clear All Filters -->
                <?php if ($hasActiveFilters): ?>
                    <a href="<?php echo $baseUrl; ?>" class="flex items-center justify-center gap-1.5 w-full py-2.5 bg-stone-50 hover:bg-red-50 border border-stone-200 hover:border-red-200 rounded-xl text-[9px] font-black text-stone-500 hover:text-red-600 uppercase tracking-widest transition-all">
                        <i data-lucide="x-circle" class="size-3.5"></i>
                        Clear All Filters
                    </a>
                <?php endif; ?>
            </div>

            <!-- Products Area -->
            <div class="flex-1 min-w-0">

                <!-- Active Filters Bar -->
                <?php if ($hasActiveFilters): ?>
                <div class="flex items-center gap-2 flex-wrap mb-5">
                    <span class="text-[9px] font-black text-stone-400 uppercase tracking-widest">Active Filters:</span>
                    
                            <?php 
                    $baseFilterUrl = $baseUrl . '?';
                    
                    if ($search): 
                        $clearSearchParams = array_filter($_GET, fn($v) => $v !== '');
                        unset($clearSearchParams['search']);
                        $clearSearchUrl = $baseUrl . (!empty($clearSearchParams) ? '?' . http_build_query($clearSearchParams) : '');
                    ?>
                        <span class="inline-flex items-center gap-1 px-3 py-1.5 bg-amber-50 border border-amber-200 rounded-lg text-[10px] font-bold text-amber-800">
                            <i data-lucide="search" class="size-3"></i>
                            "<?php echo htmlspecialchars($search); ?>"
                            <a href="<?php echo $clearSearchUrl; ?>" class="hover:text-red-500 ml-0.5">
                                <i data-lucide="x" class="size-3"></i>
                            </a>
                        </span>
                    <?php endif; ?>

                    <?php if ($category_filter): 
                        $clearCatParams = array_filter($_GET, fn($v) => $v !== '');
                        unset($clearCatParams['category']);
                        $clearCatUrl = $baseUrl . (!empty($clearCatParams) ? '?' . http_build_query($clearCatParams) : '');
                    ?>
                        <span class="inline-flex items-center gap-1 px-3 py-1.5 bg-emerald-50 border border-emerald-200 rounded-lg text-[10px] font-bold text-emerald-700">
                            <i data-lucide="folder" class="size-3"></i>
                            <?php echo htmlspecialchars($category_filter); ?>
                            <a href="<?php echo $clearCatUrl; ?>" class="hover:text-red-500 ml-0.5">
                                <i data-lucide="x" class="size-3"></i>
                            </a>
                        </span>
                    <?php endif; ?>

                    <?php if ($min_rating > 0): 
                        $clearRateParams = array_filter($_GET, fn($v) => $v !== '');
                        unset($clearRateParams['min_rating']);
                        $clearRateUrl = $baseUrl . (!empty($clearRateParams) ? '?' . http_build_query($clearRateParams) : '');
                    ?>
                        <span class="inline-flex items-center gap-1 px-3 py-1.5 bg-indigo-50 border border-indigo-200 rounded-lg text-[10px] font-bold text-indigo-700">
                            <i data-lucide="star" class="size-3 fill-indigo-400"></i>
                            <?php echo $min_rating; ?>+ Stars
                            <a href="<?php echo $clearRateUrl; ?>" class="hover:text-red-500 ml-0.5">
                                <i data-lucide="x" class="size-3"></i>
                            </a>
                        </span>
                    <?php endif; ?>

                    <?php if ($min_price > 0 || $max_price > 0): 
                        $clearPriceParams = array_filter($_GET, fn($v) => $v !== '');
                        unset($clearPriceParams['min_price'], $clearPriceParams['max_price']);
                        $clearPriceUrl = $baseUrl . (!empty($clearPriceParams) ? '?' . http_build_query($clearPriceParams) : '');
                    ?>
                        <span class="inline-flex items-center gap-1 px-3 py-1.5 bg-stone-100 border border-stone-200 rounded-lg text-[10px] font-bold text-stone-600">
                            <i data-lucide="coins" class="size-3"></i>
                            UGX <?php echo $min_price > 0 ? number_format($min_price) : '0'; ?> – <?php echo $max_price > 0 ? number_format($max_price) : '∞'; ?>
                            <a href="<?php echo $clearPriceUrl; ?>" class="hover:text-red-500 ml-0.5">
                                <i data-lucide="x" class="size-3"></i>
                            </a>
                        </span>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <!-- Results Count -->
                <div class="flex items-center justify-between mb-5">
                    <p class="text-xs font-semibold text-stone-500">
                        Showing <span class="text-stone-800 font-black"><?php echo $productCount; ?></span> <?php echo $productCount === 1 ? 'product' : 'products'; ?>
                    </p>
                    <?php if (!$hasActiveFilters && !$store): ?>
                    <!-- Category Pills (Quick Filter) -->
                    <div class="hidden md:flex items-center gap-2 overflow-x-auto pb-1">
                        <?php foreach ($store_categories as $cat): ?>
                            <a href="<?php echo $baseUrl . '?category=' . urlencode($cat['name']); ?>" 
                               class="px-4 py-1.5 bg-white border border-stone-200 hover:border-amber-200 hover:text-amber-900 rounded-full text-[9px] font-bold text-stone-500 uppercase tracking-widest transition-all whitespace-nowrap shadow-sm">
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Products Grid -->
                <?php if (empty($products)): ?>
                    <div class="bg-white rounded-3xl border border-dashed border-stone-200 py-24 px-8 text-center shadow-sm">
                        <div class="size-20 bg-stone-50 rounded-3xl flex items-center justify-center mx-auto mb-5">
                            <i data-lucide="package-search" class="size-10 text-stone-300"></i>
                        </div>
                        <h3 class="text-xl font-black text-stone-800 mb-2">No products found</h3>
                        <p class="text-sm text-stone-400 max-w-sm mx-auto mb-8">
                            <?php if ($hasActiveFilters): ?>
                                Try adjusting your filters or search terms to find what you're looking for.
                            <?php else: ?>
                                This store currently has no active listings. Check back soon for new arrivals!
                            <?php endif; ?>
                        </p>
                        <?php if ($hasActiveFilters): ?>
                            <a href="<?php echo $baseUrl; ?>" class="inline-flex items-center gap-2 bg-stone-900 text-white px-8 py-3 rounded-xl font-black text-[10px] uppercase tracking-widest hover:bg-stone-800 transition-all shadow-xl hover:scale-105 active:scale-95">
                                <i data-lucide="x-circle" class="size-4"></i>
                                Clear All Filters
                            </a>
                        <?php else: ?>
                            <a href="/" class="inline-flex items-center gap-2 bg-stone-900 text-white px-8 py-3 rounded-xl font-black text-[10px] uppercase tracking-widest hover:bg-stone-800 transition-all shadow-xl hover:scale-105 active:scale-95">
                                <i data-lucide="home" class="size-4"></i>
                                Back to Home
                            </a>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-3 gap-5">
                        <?php foreach ($products as $product): ?>
                            <?php renderProductCard($product); ?>
                        <?php endforeach; ?>
                    </div>

                    <!-- Pagination Placeholder (for future implementation) -->
                    <?php if ($productCount > 20): ?>
                    <div class="flex items-center justify-center gap-2 mt-12 pt-8 border-t border-stone-100">
                        <button class="size-10 bg-white border border-stone-200 rounded-xl flex items-center justify-center text-stone-500 hover:bg-stone-50 transition-all shadow-sm">
                            <i data-lucide="chevron-left" class="size-4"></i>
                        </button>
                        <button class="size-10 bg-stone-900 text-white rounded-xl flex items-center justify-center text-xs font-black shadow-lg shadow-stone-900/10">1</button>
                        <button class="size-10 bg-white border border-stone-200 rounded-xl flex items-center justify-center text-stone-500 hover:bg-stone-50 transition-all shadow-sm">2</button>
                        <button class="size-10 bg-white border border-stone-200 rounded-xl flex items-center justify-center text-stone-500 hover:bg-stone-50 transition-all shadow-sm">3</button>
                        <span class="text-stone-300 font-bold text-xs px-1">...</span>
                        <button class="size-10 bg-white border border-stone-200 rounded-xl flex items-center justify-center text-stone-500 hover:bg-stone-50 transition-all shadow-sm">
                            <i data-lucide="chevron-right" class="size-4"></i>
                        </button>
                    </div>
                    <?php endif; ?>
                <?php endif; ?>

            </div>
        </div>

    </div>
</div>

<script>
    if (typeof lucide !== 'undefined') lucide.createIcons();

    // Close sort dropdown on outside click
    document.addEventListener('click', function(e) {
        var sortMenu = document.getElementById('sort-menu');
        var sortDropdown = document.getElementById('sort-dropdown');
        if (sortMenu && sortDropdown && !sortDropdown.contains(e.target) && !sortMenu.classList.contains('hidden')) {
            sortMenu.classList.add('hidden');
        }
    });

    // Close filter panel and sort dropdown on escape
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            document.getElementById('filter-panel')?.classList.add('hidden');
            document.getElementById('sort-menu')?.classList.add('hidden');
        }
    });
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
