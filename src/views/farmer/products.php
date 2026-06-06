<?php
// src/views/farmer/products.php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

// Guard: Farmer only
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'FARMER') {
    header("Location: /login");
    exit;
}

$user_id = $_SESSION['user_id'];
$message = '';
$error   = '';

// Fetch farmer's store info
try {
    $stmt = db()->prepare("SELECT * FROM stores WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $store = $stmt->fetch(PDO::FETCH_ASSOC);
    $store_id = $store['id'] ?? null;
    $status   = $store['status'] ?? 'none';
} catch (PDOException $e) {
    $store = null;
    $store_id = null;
    $status = 'none';
}

if ($status !== 'approved') {
    header("Location: /farmer");
    exit;
}

if (!$store_id) {
    $error = "No store linked to this account. Please contact an administrator.";
}

// --- Handle CRUD Actions ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $store_id) {
    
    if ($_POST['action'] === 'add_product' || $_POST['action'] === 'edit_product') {
        $name        = $_POST['name'] ?? '';
        $description = $_POST['description'] ?? '';
        $mrp         = $_POST['mrp'] ?? 0;
        $price       = $_POST['price'] ?? 0;
        $stock_count = (int)($_POST['stock_count'] ?? 0);
        $category_id = $_POST['category_id'] ?? '';
        $in_stock    = ($stock_count > 0) ? 1 : 0;
        $product_id  = !empty($_POST['product_id']) ? $_POST['product_id'] : uuidv4();

        if (empty($name) || empty($price)) {
            $error = "Name and Price are required.";
        } else {
            // 1. Handle Existing Images (for edit)
            $final_images = [];
            if ($_POST['action'] === 'edit_product') {
                $final_images = !empty($_POST['existing_images']) ? $_POST['existing_images'] : [];
            }

            // 2. Handle New Image Uploads
            if (!empty($_FILES['images']['name'][0])) {
                if (!is_dir(__DIR__ . '/../../../assets/uploads/')) {
                    mkdir(__DIR__ . '/../../../assets/uploads/', 0777, true);
                }
                foreach ($_FILES['images']['tmp_name'] as $key => $tmp_name) {
                    if ($_FILES['images']['error'][$key] === UPLOAD_ERR_OK) {
                        $file_name = time() . '_' . $_FILES['images']['name'][$key];
                        $target_path = __DIR__ . '/../../../assets/uploads/' . $file_name;
                        if (move_uploaded_file($tmp_name, $target_path)) {
                            $final_images[] = '/assets/uploads/' . $file_name;
                        }
                    }
                }
            }

            try {
                if ($_POST['action'] === 'add_product') {
                    $stmt = db()->prepare("INSERT INTO products (id, name, description, mrp, price, stock_count, images, category_id, in_stock, store_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$product_id, $name, $description, $mrp, $price, $stock_count, json_encode($final_images), $category_id, $in_stock, $store_id]);
                    $message = "Product added successfully!";
                } else {
                    // Update Product (Verify ownership)
                    $check = db()->prepare("SELECT id FROM products WHERE id = ? AND store_id = ?");
                    $check->execute([$product_id, $store_id]);
                    if ($check->fetch()) {
                        $stmt = db()->prepare("UPDATE products SET name=?, description=?, mrp=?, price=?, stock_count=?, images=?, category_id=?, in_stock=? WHERE id=? AND store_id=?");
                        $stmt->execute([$name, $description, $mrp, $price, $stock_count, json_encode($final_images), $category_id, $in_stock, $product_id, $store_id]);
                        $message = "Product updated successfully!";
                    } else {
                        $error = "Unauthorized action.";
                    }
                }
            } catch (PDOException $e) {
                $error = "Database error: " . $e->getMessage();
            }
        }
    }

    if ($_POST['action'] === 'delete_product') {
        $id = $_POST['product_id'] ?? '';
        if ($id) {
            try {
                $stmt = db()->prepare("DELETE FROM products WHERE id = ? AND store_id = ?");
                $stmt->execute([$id, $store_id]);
                $message = "Product deleted successfully!";
            } catch (PDOException $e) {
                $error = "Error deleting product.";
            }
        }
    }
}

// Fetch products for THIS store + Category Names
$products = [];
if ($store_id) {
    $stmt = db()->prepare("SELECT p.*, c.name as category_name FROM products p 
                           LEFT JOIN categories c ON p.category_id = c.id 
                           WHERE p.store_id = ? ORDER BY p.created_at DESC");
    $stmt->execute([$store_id]);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch all global categories
    $cat_stmt = db()->query("SELECT id, name FROM categories ORDER BY name ASC");
    $store_categories = $cat_stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Custom layout flags
$hide_nav    = true;
$hide_footer = true;

// Stats
$totalProducts = count($products);
$inStockCount = count(array_filter($products, fn($p) => $p['in_stock']));
$lowStockCount = count(array_filter($products, fn($p) => $p['stock_count'] > 0 && $p['stock_count'] <= 5));
$outOfStockCount = count(array_filter($products, fn($p) => !$p['in_stock'] || $p['stock_count'] <= 0));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Products — Coffee Connect</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { font-family: 'Inter', sans-serif; background: #f1f5f9; }
        .glass-header { backdrop-filter: blur(12px); background: rgba(255, 255, 255, 0.85); border-bottom: 1px solid rgba(226, 232, 240, 0.6); }
        @supports (background: -webkit-backdrop-filter) { .glass-header { background: rgba(255, 255, 255, 0.75); } }
        .fade-in { animation: fadeInUp 0.4s ease-out both; }
        .fade-in-d1 { animation: fadeInUp 0.4s ease-out 0.06s both; }
        .fade-in-d2 { animation: fadeInUp 0.4s ease-out 0.12s both; }
        .fade-in-d3 { animation: fadeInUp 0.4s ease-out 0.18s both; }
        .fade-in-d4 { animation: fadeInUp 0.4s ease-out 0.24s both; }
        @keyframes fadeInUp { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        .table-row { transition: all 0.2s ease; }
        .table-row:hover { background: rgba(99, 102, 241, 0.02); }
        .modal { display: none; position: fixed; inset: 0; z-index: 100; align-items: center; justify-content: center; background: rgba(15, 23, 42, 0.4); backdrop-filter: blur(4px); }
        .modal.active { display: flex; }
    </style>
</head>
<body class="text-slate-900 min-h-screen antialiased">

<?php require_once __DIR__ . '/includes/farmer-sidebar.php'; ?>

<!-- Main content area -->
<div id="farmer-content" class="min-h-screen transition-all duration-300">

    <!-- Top bar -->
    <header class="glass-header sticky top-0 z-30 flex items-center justify-between px-4 lg:px-8 py-3.5 shadow-sm">
        <div>
            <nav class="flex items-center gap-1.5 mb-0.5">
                <a href="/farmer" class="text-[9px] font-bold text-indigo-500 uppercase tracking-widest hover:text-indigo-600 transition-colors">Portal</a>
                <i data-lucide="chevron-right" class="size-2.5 text-slate-300"></i>
                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest">Products</span>
            </nav>
            <h1 class="text-lg font-black text-slate-800 tracking-tight leading-none">My Products</h1>
        </div>
        <div class="flex items-center gap-3">
            <button onclick="openModal('add-product-modal')" class="flex items-center gap-2 bg-gradient-to-r from-indigo-500 to-indigo-600 hover:from-indigo-400 hover:to-indigo-500 text-white px-4 py-2.5 rounded-xl text-[10px] font-black uppercase tracking-widest transition-all shadow-md shadow-indigo-200/50">
                <i data-lucide="plus" class="size-3.5"></i>
                Add Product
            </button>
            <div class="h-7 w-px bg-slate-200 mx-0.5"></div>
            <div class="size-9 bg-gradient-to-br from-indigo-500 to-indigo-700 rounded-xl flex items-center justify-center text-xs font-black text-white shadow-lg shadow-indigo-100 ring-2 ring-white">
                <?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?>
            </div>
        </div>
    </header>

    <!-- Page body -->
    <main class="px-4 lg:px-8 py-6 max-w-[1600px] mx-auto">

        <!-- Stats Bar -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-6">
            <div class="fade-in bg-white rounded-2xl border border-slate-200/60 p-4 shadow-sm">
                <div class="flex items-center gap-2 mb-2">
                    <div class="size-8 bg-indigo-50 rounded-xl flex items-center justify-center"><i data-lucide="package" class="size-4 text-indigo-600"></i></div>
                    <span class="text-[8px] font-bold text-indigo-500 uppercase tracking-widest">Total</span>
                </div>
                <p class="text-2xl font-black text-slate-800"><?php echo $totalProducts; ?></p>
            </div>
            <div class="fade-in-d1 bg-white rounded-2xl border border-slate-200/60 p-4 shadow-sm">
                <div class="flex items-center gap-2 mb-2">
                    <div class="size-8 bg-emerald-50 rounded-xl flex items-center justify-center"><i data-lucide="check-circle" class="size-4 text-emerald-600"></i></div>
                    <span class="text-[8px] font-bold text-emerald-500 uppercase tracking-widest">In Stock</span>
                </div>
                <p class="text-2xl font-black text-slate-800"><?php echo $inStockCount; ?></p>
            </div>
            <div class="fade-in-d2 bg-white rounded-2xl border border-slate-200/60 p-4 shadow-sm">
                <div class="flex items-center gap-2 mb-2">
                    <div class="size-8 bg-amber-50 rounded-xl flex items-center justify-center"><i data-lucide="alert-triangle" class="size-4 text-amber-600"></i></div>
                    <span class="text-[8px] font-bold text-amber-500 uppercase tracking-widest">Low Stock</span>
                </div>
                <p class="text-2xl font-black text-slate-800"><?php echo $lowStockCount; ?></p>
            </div>
            <div class="fade-in-d3 bg-white rounded-2xl border border-slate-200/60 p-4 shadow-sm">
                <div class="flex items-center gap-2 mb-2">
                    <div class="size-8 bg-red-50 rounded-xl flex items-center justify-center"><i data-lucide="x-circle" class="size-4 text-red-600"></i></div>
                    <span class="text-[8px] font-bold text-red-500 uppercase tracking-widest">Out of Stock</span>
                </div>
                <p class="text-2xl font-black text-slate-800"><?php echo $outOfStockCount; ?></p>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="fade-in mb-6 p-4 bg-emerald-50 border border-emerald-200 rounded-2xl flex items-center gap-3 text-emerald-700 text-xs font-bold shadow-sm">
                <div class="size-7 bg-emerald-100 rounded-lg flex items-center justify-center shrink-0"><i data-lucide="check-circle" class="size-4 text-emerald-600"></i></div>
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="fade-in mb-6 p-4 bg-red-50 border border-red-200 rounded-2xl flex items-center gap-3 text-red-700 text-xs font-bold shadow-sm">
                <div class="size-7 bg-red-100 rounded-lg flex items-center justify-center shrink-0"><i data-lucide="alert-circle" class="size-4 text-red-500"></i></div>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <!-- Search & Filter Bar -->
        <div class="fade-in-d4 bg-white rounded-2xl border border-slate-200/60 p-4 mb-6 shadow-sm flex flex-wrap items-center justify-between gap-4">
            <div class="relative w-full max-w-md">
                <i data-lucide="search" class="absolute left-3.5 top-1/2 -translate-y-1/2 size-4 text-slate-400"></i>
                <input type="text" id="search-input" placeholder="Search my inventory..."
                       class="w-full bg-slate-50 border border-slate-200 rounded-lg pl-10 pr-4 py-2.5 text-xs font-semibold text-slate-700 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/10 focus:border-indigo-400/30 transition-all"
                       onkeyup="filterTable()">
            </div>
            <p class="text-[9px] font-bold text-slate-400 uppercase tracking-widest">
                <span id="product-count"><?php echo $totalProducts; ?></span> <?php echo $totalProducts === 1 ? 'product' : 'products'; ?>
            </p>
        </div>

        <!-- Products List -->
        <div class="bg-white rounded-2xl border border-slate-200/60 shadow-sm overflow-hidden mb-6 fade-in">
            
            <!-- Mobile View (hidden md) -->
            <div class="md:hidden divide-y divide-slate-100" id="mobile-products">
                <?php if (empty($products)): ?>
                    <div class="px-6 py-16 text-center">
                        <div class="size-12 bg-slate-50 rounded-2xl flex items-center justify-center mx-auto mb-3 border border-slate-100">
                            <i data-lucide="package-search" class="size-5 text-slate-300"></i>
                        </div>
                        <p class="text-xs font-bold text-slate-400">Inventory is empty</p>
                        <p class="text-[10px] text-slate-300 mt-0.5">Start by adding your first product!</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($products as $p): 
                        $imgs = json_decode($p['images'], true);
                        $main_img = !empty($imgs) ? $imgs[0] : '';
                        $json_data = htmlspecialchars(json_encode($p), ENT_QUOTES, 'UTF-8');
                        $is_low_stock = $p['stock_count'] > 0 && $p['stock_count'] <= 5;
                    ?>
                    <div class="p-4 space-y-3 product-row" data-search="<?php echo strtolower($p['name'] . ' ' . ($p['category_name'] ?? '')); ?>">
                        <div class="flex justify-between items-start">
                            <div class="flex items-center gap-3 min-w-0 flex-1">
                                <div class="size-12 bg-slate-100 rounded-xl flex items-center justify-center overflow-hidden shrink-0 ring-1 ring-slate-100">
                                    <?php if ($main_img): ?>
                                        <img src="<?php echo $main_img; ?>" alt="" class="w-full h-full object-cover">
                                    <?php else: ?>
                                        <i data-lucide="image" class="size-5 text-slate-300"></i>
                                    <?php endif; ?>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-sm font-bold text-slate-700 leading-tight mb-0.5 truncate product-name"><?php echo htmlspecialchars($p['name']); ?></p>
                                    <p class="text-[8px] font-bold text-slate-400 uppercase tracking-widest"><?php echo htmlspecialchars($p['category_name'] ?? 'Uncategorized'); ?></p>
                                </div>
                            </div>
                            <div class="text-right shrink-0 ml-3">
                                <p class="text-xs font-black text-slate-800">UGX <?php echo number_format($p['price'], 0); ?></p>
                                <span class="text-[8px] font-black text-slate-400">Stock: <?php echo $p['stock_count']; ?></span>
                            </div>
                        </div>
                        <div class="flex justify-between items-center">
                            <div>
                                <?php if ($p['in_stock']): ?>
                                    <span class="inline-flex items-center gap-1.5 text-emerald-600 text-[7px] font-black uppercase tracking-widest bg-emerald-50 px-2 py-1 rounded-full border border-emerald-100">
                                        <span class="size-1 bg-emerald-500 rounded-full animate-pulse"></span>
                                        Visible
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex items-center gap-1.5 text-slate-400 text-[7px] font-black uppercase tracking-widest bg-slate-50 px-2 py-1 rounded-full border border-slate-100">
                                        <span class="size-1 bg-slate-300 rounded-full"></span>
                                        Hidden
                                    </span>
                                <?php endif; ?>
                            </div>
                            <div class="flex items-center gap-2">
                                <button onclick='editProduct(<?php echo $json_data; ?>)' class="size-7 bg-white border border-slate-200 rounded-lg flex items-center justify-center text-slate-400 hover:text-indigo-500 hover:border-indigo-200 transition-all shadow-sm">
                                    <i data-lucide="edit-3" class="size-3.5"></i>
                                </button>
                                <form method="POST" class="inline" onsubmit="return confirm('Delete this product?')">
                                    <input type="hidden" name="action" value="delete_product">
                                    <input type="hidden" name="product_id" value="<?php echo $p['id']; ?>">
                                    <button type="submit" class="size-7 bg-white border border-slate-200 rounded-lg flex items-center justify-center text-slate-400 hover:text-red-500 hover:border-red-200 transition-all shadow-sm">
                                        <i data-lucide="trash-2" class="size-3.5"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Desktop View (hidden md) -->
            <div class="hidden md:block">
                <table class="w-full text-left border-collapse" id="products-table">
                    <thead>
                        <tr class="bg-slate-50/80">
                            <th class="px-6 py-3.5 text-[8px] font-black text-slate-400 uppercase tracking-widest">Product</th>
                            <th class="px-6 py-3.5 text-[8px] font-black text-slate-400 uppercase tracking-widest text-center">Stock</th>
                            <th class="px-6 py-3.5 text-[8px] font-black text-slate-400 uppercase tracking-widest">MRP</th>
                            <th class="px-6 py-3.5 text-[8px] font-black text-slate-400 uppercase tracking-widest">Price</th>
                            <th class="px-6 py-3.5 text-[8px] font-black text-slate-400 uppercase tracking-widest">Status</th>
                            <th class="px-6 py-3.5 text-[8px] font-black text-slate-400 uppercase tracking-widest text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100/50">
                        <?php if (empty($products)): ?>
                            <tr>
                                <td colspan="6" class="px-6 py-16 text-center">
                                    <div class="flex flex-col items-center justify-center">
                                        <div class="size-14 bg-slate-50 rounded-2xl flex items-center justify-center mb-3 border border-slate-100">
                                            <i data-lucide="package-search" class="size-6 text-slate-300"></i>
                                        </div>
                                        <p class="text-sm font-bold text-slate-400">Inventory is empty</p>
                                        <p class="text-[10px] text-slate-300 font-medium mt-0.5">Start by adding your first product to the marketplace!</p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($products as $p): 
                                $imgs = json_decode($p['images'], true);
                                $main_img = !empty($imgs) ? $imgs[0] : '';
                                $json_data = htmlspecialchars(json_encode($p), ENT_QUOTES, 'UTF-8');
                                $is_low_stock = $p['stock_count'] > 0 && $p['stock_count'] <= 5;
                            ?>
                            <tr class="table-row" data-search="<?php echo strtolower($p['name'] . ' ' . ($p['category_name'] ?? '')); ?>">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="size-10 bg-slate-100 rounded-lg flex items-center justify-center overflow-hidden shrink-0">
                                            <?php if ($main_img): ?>
                                                <img src="<?php echo $main_img; ?>" alt="" class="w-full h-full object-cover">
                                            <?php else: ?>
                                                <i data-lucide="image" class="size-5 text-slate-300"></i>
                                            <?php endif; ?>
                                        </div>
                                        <div class="min-w-0">
                                            <p class="text-xs font-bold text-slate-700 leading-none mb-0.5 truncate max-w-[180px] product-name"><?php echo htmlspecialchars($p['name']); ?></p>
                                            <p class="text-[8px] font-bold text-slate-400 uppercase tracking-widest"><?php echo htmlspecialchars($p['category_name'] ?? 'Uncategorized'); ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <div class="inline-flex flex-col items-center">
                                        <span class="text-sm font-black <?php echo $is_low_stock ? 'text-amber-600' : ($p['stock_count'] <= 0 ? 'text-red-500' : 'text-slate-700'); ?>">
                                            <?php echo number_format($p['stock_count']); ?>
                                        </span>
                                        <?php if ($is_low_stock): ?>
                                            <span class="text-[7px] font-black text-amber-600 uppercase tracking-widest">Low</span>
                                        <?php elseif ($p['stock_count'] <= 0): ?>
                                            <span class="text-[7px] font-black text-red-500 uppercase tracking-widest">Empty</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-xs font-semibold text-slate-400">UGX <?php echo number_format($p['mrp'], 0); ?></td>
                                <td class="px-6 py-4 font-black text-slate-800">UGX <?php echo number_format($p['price'], 0); ?></td>
                                <td class="px-6 py-4">
                                    <?php if ($p['in_stock']): ?>
                                        <span class="inline-flex items-center gap-1.5 text-emerald-600 text-[8px] font-black uppercase tracking-widest bg-emerald-50 px-2.5 py-1 rounded-lg border border-emerald-100">
                                            <span class="size-1.5 bg-emerald-500 rounded-full animate-pulse"></span>
                                            Active
                                        </span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center gap-1.5 text-slate-400 text-[8px] font-black uppercase tracking-widest bg-slate-50 px-2.5 py-1 rounded-lg border border-slate-100">
                                            <span class="size-1.5 bg-slate-300 rounded-full"></span>
                                            Hidden
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <button onclick='editProduct(<?php echo $json_data; ?>)' class="size-8 bg-white border border-slate-200 rounded-lg flex items-center justify-center text-slate-400 hover:text-indigo-500 hover:border-indigo-200 hover:bg-indigo-50 transition-all shadow-sm" title="Edit">
                                            <i data-lucide="edit-3" class="size-3.5"></i>
                                        </button>
                                        <form method="POST" class="inline" onsubmit="return confirm('Delete this product?')">
                                            <input type="hidden" name="action" value="delete_product">
                                            <input type="hidden" name="product_id" value="<?php echo $p['id']; ?>">
                                            <button type="submit" class="size-8 bg-white border border-slate-200 rounded-lg flex items-center justify-center text-slate-400 hover:text-red-500 hover:border-red-200 hover:bg-red-50 transition-all shadow-sm" title="Delete">
                                                <i data-lucide="trash-2" class="size-3.5"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </main>
</div>

<!-- Product Modal (Universal for Add/Edit) -->
<div id="product-modal" class="modal">
    <div class="bg-white w-full max-w-2xl rounded-2xl shadow-2xl p-6 md:p-8 mx-4 relative overflow-y-auto max-h-[90vh]">
        <div class="flex items-center gap-3 mb-6 pb-4 border-b border-slate-100">
            <div class="size-10 bg-indigo-50 rounded-xl flex items-center justify-center border border-indigo-100">
                <i data-lucide="package" class="size-5 text-indigo-600"></i>
            </div>
            <div>
                <h2 id="modal-title" class="text-base font-black text-slate-800 tracking-tight">Add New Product</h2>
                <p id="modal-subtitle" class="text-[9px] text-slate-400">Fill in the details below</p>
            </div>
        </div>
        <button onclick="closeModal('product-modal')" class="absolute top-4 right-4 size-8 bg-slate-50 hover:bg-white border border-slate-200 rounded-xl flex items-center justify-center text-slate-400 hover:text-slate-600 transition-colors">
            <i data-lucide="x" class="size-4"></i>
        </button>
        
        <form method="POST" enctype="multipart/form-data" class="space-y-5">
            <input type="hidden" name="action" id="form-action" value="add_product">
            <input type="hidden" name="product_id" id="form-id" value="">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <!-- Product Name -->
                <div class="md:col-span-2 relative group">
                    <label class="block text-[8px] font-black text-slate-400 uppercase tracking-widest mb-1.5 ml-1">Product Name</label>
                    <div class="relative">
                        <i data-lucide="tag" class="size-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-300 group-focus-within:text-indigo-400 transition-colors pointer-events-none"></i>
                        <input type="text" name="name" id="form-name" required
                               class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-4 py-3 text-sm font-semibold text-slate-700 placeholder:text-slate-300 focus:outline-none focus:ring-2 focus:ring-indigo-500/10 focus:border-indigo-400/30 transition-all"
                               placeholder="e.g. Arabica Premium Beans">
                    </div>
                </div>

                <!-- Category -->
                <div class="relative group">
                    <label class="block text-[8px] font-black text-slate-400 uppercase tracking-widest mb-1.5 ml-1">Category</label>
                    <div class="relative">
                        <i data-lucide="folder" class="size-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-300 group-focus-within:text-indigo-400 transition-colors pointer-events-none"></i>
                        <select name="category_id" id="form-category" required
                                class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-4 py-3 text-sm font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/10 focus:border-indigo-400/30 appearance-none transition-all">
                            <option value="" class="text-slate-400">Choose Category</option>
                            <?php foreach ($store_categories as $sc): ?>
                                <option value="<?php echo $sc['id']; ?>"><?php echo htmlspecialchars($sc['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <i data-lucide="chevron-down" class="size-3.5 absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-300 pointer-events-none"></i>
                    </div>
                </div>

                <!-- Stock Control -->
                <div class="space-y-1.5">
                    <label class="block text-[8px] font-black text-slate-400 uppercase tracking-widest pl-1 mb-2">Stock Count</label>
                    <div class="flex items-center justify-center gap-4 bg-slate-50 border border-slate-200 rounded-xl px-4 py-2">
                        <button type="button" onclick="adjustStock(-1)" class="size-9 bg-white border border-slate-200 rounded-lg flex items-center justify-center hover:bg-slate-100 hover:border-slate-300 transition-all shadow-sm">
                            <i data-lucide="minus" class="size-3.5"></i>
                        </button>
                        <input type="number" name="stock_count" id="form-stock-count" value="10" required
                               class="w-16 text-center bg-transparent border-none text-lg font-black text-slate-700 focus:outline-none [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none">
                        <button type="button" onclick="adjustStock(1)" class="size-9 bg-white border border-slate-200 rounded-lg flex items-center justify-center hover:bg-slate-100 hover:border-slate-300 transition-all shadow-sm">
                            <i data-lucide="plus" class="size-3.5"></i>
                        </button>
                    </div>
                </div>

                <!-- Prices -->
                <div class="relative group">
                    <label class="block text-[8px] font-black text-slate-400 uppercase tracking-widest mb-1.5 ml-1">MRP (UGX)</label>
                    <div class="relative">
                        <i data-lucide="tag" class="size-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-300 group-focus-within:text-indigo-400 transition-colors pointer-events-none"></i>
                        <input type="number" step="1" name="mrp" id="form-mrp" required
                               class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-4 py-3 text-sm font-semibold text-slate-700 placeholder:text-slate-300 focus:outline-none focus:ring-2 focus:ring-indigo-500/10 focus:border-indigo-400/30 transition-all"
                               placeholder="50000">
                    </div>
                </div>
                <div class="relative group">
                    <label class="block text-[8px] font-black text-slate-400 uppercase tracking-widest mb-1.5 ml-1">Sale Price (UGX)</label>
                    <div class="relative">
                        <i data-lucide="banknote" class="size-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-300 group-focus-within:text-indigo-400 transition-colors pointer-events-none"></i>
                        <input type="number" step="1" name="price" id="form-price" required
                               class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-4 py-3 text-sm font-semibold text-slate-700 placeholder:text-slate-300 focus:outline-none focus:ring-2 focus:ring-indigo-500/10 focus:border-indigo-400/30 transition-all"
                               placeholder="45000">
                    </div>
                </div>

                <!-- Description -->
                <div class="md:col-span-2 relative group">
                    <label class="block text-[8px] font-black text-slate-400 uppercase tracking-widest mb-1.5 ml-1">Description</label>
                    <div class="relative">
                        <i data-lucide="align-left" class="size-4 absolute left-3.5 top-3 text-slate-300 group-focus-within:text-indigo-400 transition-colors pointer-events-none"></i>
                        <textarea name="description" id="form-desc" rows="3"
                                  class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-4 py-3 text-sm font-semibold text-slate-700 placeholder:text-slate-300 focus:outline-none focus:ring-2 focus:ring-indigo-500/10 focus:border-indigo-400/30 transition-all resize-none"
                                  placeholder="Describe your product..."></textarea>
                    </div>
                </div>

                <!-- Images -->
                <div class="md:col-span-2 space-y-3">
                    <label class="block text-[8px] font-black text-slate-400 uppercase tracking-widest pl-1">Product Gallery</label>
                    
                    <div id="current-images-container" class="grid grid-cols-4 sm:grid-cols-6 gap-3 mb-4 hidden">
                        <!-- JS injects images here -->
                    </div>

                    <label for="image-upload" class="flex flex-col items-center justify-center w-full h-28 bg-slate-50 border-2 border-dashed border-slate-200 rounded-xl hover:border-indigo-300 hover:bg-indigo-50/20 transition-all cursor-pointer group">
                        <i data-lucide="image-plus" class="size-7 text-slate-300 group-hover:text-indigo-400 mb-2 transition-colors"></i>
                        <span class="text-[9px] font-black text-slate-400 uppercase tracking-widest group-hover:text-indigo-500">Upload Images</span>
                        <input type="file" id="image-upload" name="images[]" multiple class="hidden">
                    </label>
                </div>
            </div>

            <div class="pt-5 flex gap-4 border-t border-slate-100">
                <button type="submit" class="flex-1 bg-gradient-to-r from-indigo-500 to-indigo-600 text-white text-[10px] font-black uppercase tracking-widest py-3.5 rounded-xl transition-all hover:-translate-y-0.5 active:translate-y-0 shadow-lg shadow-indigo-200/40 flex items-center justify-center gap-2">
                    <i data-lucide="check" class="size-3.5"></i>
                    Save Product
                </button>
                <button type="button" onclick="closeModal('product-modal')" class="px-8 bg-slate-100 text-slate-500 text-[10px] font-black uppercase tracking-widest rounded-xl hover:bg-slate-200 transition-all">
                    Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    let currentExistingImages = [];

    function adjustStock(amount) {
        const input = document.getElementById('form-stock-count');
        let val = parseInt(input.value) || 0;
        val = Math.max(0, val + amount);
        input.value = val;
    }

    function filterTable() {
        const query = document.getElementById('search-input').value.toLowerCase();
        const rows = document.querySelectorAll('.product-row');
        let visible = 0;
        rows.forEach(row => {
            const searchData = row.getAttribute('data-search') || '';
            if (searchData.includes(query)) {
                row.style.display = '';
                visible++;
            } else {
                row.style.display = 'none';
            }
        });
        const countEl = document.getElementById('product-count');
        if (countEl) countEl.textContent = visible;
    }

    function openModal(id) {
        if (id === 'add-product-modal') {
            document.getElementById('modal-title').innerText = 'Add New Product';
            document.getElementById('modal-subtitle').innerText = 'Fill in the details below';
            document.getElementById('form-action').value = 'add_product';
            document.getElementById('form-id').value = '';
            document.getElementById('form-name').value = '';
            document.getElementById('form-category').value = '';
            document.getElementById('form-mrp').value = '';
            document.getElementById('form-price').value = '';
            document.getElementById('form-stock-count').value = '10';
            document.getElementById('form-desc').value = '';
            document.getElementById('current-images-container').innerHTML = '';
            document.getElementById('current-images-container').classList.add('hidden');
            document.getElementById('product-modal').classList.add('active');
            document.body.style.overflow = 'hidden';
        }
    }

    function closeModal(id) {
        document.getElementById(id).classList.remove('active');
        document.body.style.overflow = '';
    }

    function editProduct(p) {
        document.getElementById('modal-title').innerText = 'Edit Product';
        document.getElementById('modal-subtitle').innerText = 'Update the details below';
        document.getElementById('form-action').value = 'edit_product';
        document.getElementById('form-id').value = p.id;
        document.getElementById('form-name').value = p.name;
        document.getElementById('form-category').value = p.category_id;
        document.getElementById('form-mrp').value = p.mrp;
        document.getElementById('form-price').value = p.price;
        document.getElementById('form-stock-count').value = p.stock_count || 0;
        document.getElementById('form-desc').value = p.description;
        
        currentExistingImages = JSON.parse(p.images || '[]');
        renderGalleryPreview();

        document.getElementById('product-modal').classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    function renderGalleryPreview() {
        const container = document.getElementById('current-images-container');
        container.innerHTML = '';
        
        if (currentExistingImages.length > 0) {
            container.classList.remove('hidden');
            currentExistingImages.forEach((img, index) => {
                const div = document.createElement('div');
                div.className = 'relative size-20 bg-slate-50 rounded-xl border border-slate-200 overflow-hidden group';
                div.innerHTML = `
                    <img src="${img}" class="w-full h-full object-cover">
                    <button type="button" onclick="removeExistingImage(${index})" class="absolute top-1 right-1 size-5 bg-red-500 text-white rounded-md flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
                        <i data-lucide="trash-2" class="size-3"></i>
                    </button>
                    <input type="hidden" name="existing_images[]" value="${img}">
                `;
                container.appendChild(div);
            });
            if (typeof lucide !== 'undefined') lucide.createIcons();
        } else {
            container.classList.add('hidden');
        }
    }

    function removeExistingImage(index) {
        currentExistingImages.splice(index, 1);
        renderGalleryPreview();
    }

    document.addEventListener('DOMContentLoaded', () => {
        if (typeof lucide !== 'undefined') lucide.createIcons();
        const isCollapsed = localStorage.getItem('farmerSidebarCollapsed') === 'true';
        if (isCollapsed) {
            document.getElementById('farmer-sidebar')?.classList.add('collapsed');
            document.getElementById('farmer-content')?.classList.add('sidebar-collapsed');
        }
    });
</script>
</body>
</html>
