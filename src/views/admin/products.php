<?php
// src/views/admin/products.php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

// Guard: Admin only
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'ADMIN') {
    header("Location: /login");
    exit;
}

// Custom layout flags — suppress public header/footer
$hide_nav    = true;
$hide_footer = true;

$message = '';
$error   = '';

// Fetch current user's store
$user_id = $_SESSION['user_id'];
$stmt_my_store = db()->prepare("SELECT * FROM stores WHERE user_id = ?");
$stmt_my_store->execute([$user_id]);
$my_store = $stmt_my_store->fetch(PDO::FETCH_ASSOC);
$my_store_id = $my_store['id'] ?? null;

// --- Handle CRUD Actions ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    
    if ($_POST['action'] === 'add_product' || $_POST['action'] === 'edit_product') {
        $name        = $_POST['name'] ?? '';
        $description = $_POST['description'] ?? '';
        $mrp         = $_POST['mrp'] ?? 0;
        $price       = $_POST['price'] ?? 0;
        $stock_count = (int)($_POST['stock_count'] ?? 0);
        $category_id = $_POST['category_id'] ?? '';
        $store_id    = $my_store_id;
        $in_stock    = ($stock_count > 0) ? 1 : 0;
        $product_id  = !empty($_POST['product_id']) ? $_POST['product_id'] : uuidv4();

        if (!$my_store_id) {
            $error = "You must have an active store to manage products.";
        } elseif (empty($name) || empty($price)) {
            $error = "Name and Price are required.";
        } else {
            $image_paths = [];
            if (!empty($_FILES['images']['name'][0])) {
                foreach ($_FILES['images']['tmp_name'] as $key => $tmp_name) {
                    $file_name = time() . '_' . $_FILES['images']['name'][$key];
                    $target_path = __DIR__ . '/../../../assets/uploads/' . $file_name;
                    if (move_uploaded_file($tmp_name, $target_path)) {
                        $image_paths[] = '/assets/uploads/' . $file_name;
                    }
                }
            }

            try {
                if ($_POST['action'] === 'add_product') {
                    $stmt = db()->prepare("INSERT INTO products (id, name, description, mrp, price, stock_count, images, category_id, in_stock, store_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$product_id, $name, $description, $mrp, $price, $stock_count, json_encode($image_paths), $category_id, $in_stock, $store_id]);
                    $message = "Product added successfully!";
                } else {
                    if (empty($image_paths)) {
                        $stmt = db()->prepare("UPDATE products SET name=?, description=?, mrp=?, price=?, stock_count=?, category_id=?, in_stock=?, store_id=? WHERE id=?");
                        $stmt->execute([$name, $description, $mrp, $price, $stock_count, $category_id, $in_stock, $store_id, $product_id]);
                    } else {
                        $stmt = db()->prepare("UPDATE products SET name=?, description=?, mrp=?, price=?, stock_count=?, images=?, category_id=?, in_stock=?, store_id=? WHERE id=?");
                        $stmt->execute([$name, $description, $mrp, $price, $stock_count, json_encode($image_paths), $category_id, $in_stock, $store_id, $product_id]);
                    }
                    $message = "Product updated successfully!";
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
                $stmt = db()->prepare("DELETE FROM products WHERE id = ?");
                $stmt->execute([$id]);
                $message = "Product deleted successfully!";
            } catch (PDOException $e) {
                $error = "Error deleting product.";
            }
        }
    }
}

// Fetch stores, categories, and products
$stores = db()->query("SELECT id, name FROM stores ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
$categories = db()->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

$stmt = db()->prepare("SELECT p.*, s.name as store_name, c.name as category_name 
                       FROM products p 
                       LEFT JOIN stores s ON p.store_id = s.id 
                       LEFT JOIN categories c ON p.category_id = c.id 
                       ORDER BY p.created_at DESC");
$stmt->execute();
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Quick counts
$total_products = count($products);
$in_stock_count = count(array_filter($products, fn($p) => $p['stock_count'] > 0));
$low_stock_count = count(array_filter($products, fn($p) => $p['stock_count'] > 0 && $p['stock_count'] < 10));
$out_of_stock_count = count(array_filter($products, fn($p) => $p['stock_count'] <= 0));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Products — Coffee Connect</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { font-family: 'Inter', sans-serif; background: #f1f5f9; }
        .modal { display: none; position: fixed; inset: 0; z-index: 100; align-items: center; justify-content: center; background: rgba(15, 23, 42, 0.5); backdrop-filter: blur(8px); }
        .modal.active { display: flex; }
        .glass-header { backdrop-filter: blur(12px); background: rgba(255, 255, 255, 0.85); border-bottom: 1px solid rgba(226, 232, 240, 0.6); }
        @supports (background: -webkit-backdrop-filter) { .glass-header { background: rgba(255, 255, 255, 0.75); } }
        .fade-in { animation: fadeInUp 0.4s ease-out both; }
        .fade-in-d1 { animation: fadeInUp 0.4s ease-out 0.08s both; }
        .fade-in-d2 { animation: fadeInUp 0.4s ease-out 0.16s both; }
        .fade-in-d3 { animation: fadeInUp 0.4s ease-out 0.24s both; }
        @keyframes fadeInUp { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        .table-row { transition: all 0.2s ease; }
        .table-row:hover { background: rgba(99, 102, 241, 0.02); }
        .modal-content { animation: modalIn 0.25s ease-out both; }
        @keyframes modalIn { from { opacity: 0; transform: scale(0.95) translateY(10px); } to { opacity: 1; transform: scale(1) translateY(0); } }
    </style>
</head>
<body class="text-slate-900 min-h-screen antialiased">

<?php require_once __DIR__ . '/includes/admin-sidebar.php'; ?>

<!-- Main content area -->
<div id="admin-content" class="min-h-screen transition-all duration-300">

    <!-- Top bar -->
    <header class="glass-header sticky top-0 z-30 flex items-center justify-between px-4 lg:px-8 py-3.5 shadow-sm">
        <div>
            <nav class="flex items-center gap-1.5 mb-0.5">
                <a href="/admin" class="text-[9px] font-bold text-indigo-500 uppercase tracking-widest hover:text-indigo-600 transition-colors">Platform</a>
                <i data-lucide="chevron-right" class="size-2.5 text-slate-300"></i>
                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest">Products</span>
            </nav>
            <h1 class="text-lg font-black text-slate-800 tracking-tight leading-none">Products</h1>
        </div>
        <div class="flex items-center gap-3">
            <div class="hidden sm:flex items-center bg-slate-100/70 border border-slate-200/60 px-3.5 py-2 rounded-xl text-xs text-slate-400 w-52 gap-2 hover:border-slate-300 transition-colors cursor-text">
                <i data-lucide="search" class="size-3.5 text-slate-400"></i>
                <input type="text" placeholder="Search products..." id="table-search" oninput="filterTable()" class="bg-transparent border-none outline-none text-xs font-medium text-slate-700 placeholder:text-slate-400 w-full">
            </div>
            <button onclick="openAddModal()" class="flex items-center gap-1.5 bg-indigo-500 hover:bg-indigo-600 text-white px-3.5 py-2 rounded-xl text-[10px] font-bold transition-all shadow-lg shadow-indigo-100 hover:shadow-indigo-200 active:scale-[0.98]">
                <i data-lucide="plus" class="size-4"></i>
                <span>Add Product</span>
            </button>
            <div class="h-7 w-px bg-slate-200 mx-0.5"></div>
            <div class="size-9 bg-gradient-to-br from-indigo-500 to-indigo-700 rounded-xl flex items-center justify-center text-xs font-black text-white shadow-lg shadow-indigo-100 ring-2 ring-white">
                <?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?>
            </div>
        </div>
    </header>

    <!-- Page body -->
    <main class="px-4 lg:px-8 py-6 max-w-[1600px] mx-auto">

        <!-- Quick Stats -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-6">
            <div class="fade-in bg-white rounded-2xl border border-slate-200/60 p-4 shadow-sm">
                <div class="flex items-center gap-2 mb-2">
                    <div class="size-8 bg-indigo-50 rounded-xl flex items-center justify-center"><i data-lucide="package" class="size-4 text-indigo-600"></i></div>
                    <span class="text-[8px] font-bold text-indigo-500 uppercase tracking-widest">Total</span>
                </div>
                <p class="text-2xl font-black text-slate-800"><?php echo number_format($total_products); ?></p>
            </div>
            <div class="fade-in-d1 bg-white rounded-2xl border border-slate-200/60 p-4 shadow-sm">
                <div class="flex items-center gap-2 mb-2">
                    <div class="size-8 bg-emerald-50 rounded-xl flex items-center justify-center"><i data-lucide="check-circle" class="size-4 text-emerald-600"></i></div>
                    <span class="text-[8px] font-bold text-emerald-500 uppercase tracking-widest">In Stock</span>
                </div>
                <p class="text-2xl font-black text-slate-800"><?php echo number_format($in_stock_count); ?></p>
            </div>
            <div class="fade-in-d2 bg-white rounded-2xl border border-slate-200/60 p-4 shadow-sm">
                <div class="flex items-center gap-2 mb-2">
                    <div class="size-8 bg-amber-50 rounded-xl flex items-center justify-center"><i data-lucide="alert-triangle" class="size-4 text-amber-600"></i></div>
                    <span class="text-[8px] font-bold text-amber-500 uppercase tracking-widest">Low Stock</span>
                </div>
                <p class="text-2xl font-black text-slate-800"><?php echo number_format($low_stock_count); ?></p>
            </div>
            <div class="fade-in-d3 bg-white rounded-2xl border border-slate-200/60 p-4 shadow-sm">
                <div class="flex items-center gap-2 mb-2">
                    <div class="size-8 bg-red-50 rounded-xl flex items-center justify-center"><i data-lucide="x-circle" class="size-4 text-red-500"></i></div>
                    <span class="text-[8px] font-bold text-red-500 uppercase tracking-widest">Out of Stock</span>
                </div>
                <p class="text-2xl font-black text-slate-800"><?php echo number_format($out_of_stock_count); ?></p>
            </div>
        </div>

        <!-- Messages -->
        <?php if ($message): ?>
            <div class="fade-in mb-6 p-4 bg-emerald-50 border border-emerald-100 rounded-2xl flex items-center gap-3">
                <div class="size-8 bg-emerald-500 text-white rounded-xl flex items-center justify-center flex-shrink-0"><i data-lucide="check-circle" class="size-4"></i></div>
                <p class="text-xs font-bold text-emerald-700"><?php echo $message; ?></p>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="fade-in mb-6 p-4 bg-red-50 border border-red-100 rounded-2xl flex items-center gap-3">
                <div class="size-8 bg-red-500 text-white rounded-xl flex items-center justify-center flex-shrink-0"><i data-lucide="alert-circle" class="size-4"></i></div>
                <p class="text-xs font-bold text-red-700"><?php echo $error; ?></p>
            </div>
        <?php endif; ?>

        <!-- Products List -->
        <?php if (empty($products)): ?>
            <div class="fade-in bg-white rounded-2xl border border-slate-200/60 shadow-sm p-16 text-center">
                <div class="size-16 bg-slate-50 rounded-2xl flex items-center justify-center mx-auto mb-4 border border-slate-100">
                    <i data-lucide="package-search" class="size-7 text-slate-300"></i>
                </div>
                <h3 class="text-sm font-bold text-slate-400 mb-1">No products yet</h3>
                <p class="text-[10px] text-slate-300 font-medium">Add your first product to start selling.</p>
                <button onclick="openAddModal()" class="mt-4 inline-flex items-center gap-1.5 bg-indigo-500 hover:bg-indigo-600 text-white px-4 py-2 rounded-xl text-[10px] font-bold transition-all shadow-md">Add Product</button>
            </div>
        <?php else: ?>

            <!-- Mobile Cards -->
            <div class="md:hidden space-y-3 mb-6 fade-in">
                <?php foreach ($products as $i => $p):
                    $imgs = json_decode($p['images'], true);
                    $main_img = !empty($imgs) ? $imgs[0] : '';
                    $json_data = htmlspecialchars(json_encode($p), ENT_QUOTES, 'UTF-8');
                    $stock_status = $p['stock_count'] <= 0 ? 'out' : ($p['stock_count'] < 10 ? 'low' : 'ok');
                ?>
                <div class="bg-white border border-slate-200/60 rounded-2xl p-4 shadow-sm" style="animation: fadeInUp 0.3s ease-out <?php echo min($i * 0.05, 0.4); ?>s both;">
                    <div class="flex items-start gap-3">
                        <div class="size-14 bg-slate-100 rounded-xl flex items-center justify-center overflow-hidden shrink-0 border border-slate-100">
                            <?php if ($main_img): ?>
                                <img src="<?php echo $main_img; ?>" alt="" class="w-full h-full object-cover">
                            <?php else: ?>
                                <i data-lucide="image" class="size-6 text-slate-300"></i>
                            <?php endif; ?>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-black text-slate-800 leading-tight truncate"><?php echo htmlspecialchars($p['name']); ?></p>
                            <p class="text-[8px] text-slate-400 font-bold uppercase tracking-widest mt-0.5"><?php echo htmlspecialchars($p['store_name'] ?? 'N/A'); ?></p>
                            <div class="flex flex-wrap items-center gap-1.5 mt-2">
                                <span class="bg-slate-100 text-slate-600 px-2 py-0.5 rounded-md text-[8px] font-bold"><?php echo htmlspecialchars($p['category_name'] ?? 'Uncategorized'); ?></span>
                                <span class="text-xs font-black text-slate-700">UGX <?php echo number_format($p['price'], 0); ?></span>
                                <?php if ($stock_status === 'out'): ?>
                                    <span class="text-[8px] font-black text-red-500 uppercase">Out of Stock</span>
                                <?php elseif ($stock_status === 'low'): ?>
                                    <span class="text-[8px] font-black text-amber-500 uppercase">Low: <?php echo $p['stock_count']; ?></span>
                                <?php else: ?>
                                    <span class="text-[8px] font-black text-emerald-600 uppercase"><?php echo $p['stock_count']; ?> in stock</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="flex flex-col gap-1.5 ml-1">
                            <button onclick='editProduct(<?php echo $json_data; ?>)' class="size-8 bg-white border border-slate-200 rounded-lg flex items-center justify-center text-slate-400 hover:text-indigo-500 hover:border-indigo-200 transition-all shadow-sm">
                                <i data-lucide="edit-3" class="size-3.5"></i>
                            </button>
                            <form method="POST" onsubmit="return confirm('Delete this product?')">
                                <input type="hidden" name="action" value="delete_product">
                                <input type="hidden" name="product_id" value="<?php echo $p['id']; ?>">
                                <button type="submit" class="size-8 bg-white border border-slate-200 rounded-lg flex items-center justify-center text-slate-400 hover:text-red-500 hover:border-red-200 transition-all shadow-sm">
                                    <i data-lucide="trash-2" class="size-3.5"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Desktop Table -->
            <div class="hidden md:block bg-white rounded-2xl border border-slate-200/60 shadow-sm overflow-hidden fade-in">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse" id="products-table">
                        <thead>
                            <tr class="bg-slate-50/80">
                                <th class="px-6 py-3.5 text-[8px] font-black text-slate-400 uppercase tracking-widest">Product</th>
                                <th class="px-6 py-3.5 text-[8px] font-black text-slate-400 uppercase tracking-widest">Category</th>
                                <th class="px-6 py-3.5 text-[8px] font-black text-slate-400 uppercase tracking-widest">Price</th>
                                <th class="px-6 py-3.5 text-[8px] font-black text-slate-400 uppercase tracking-widest">Store</th>
                                <th class="px-6 py-3.5 text-[8px] font-black text-slate-400 uppercase tracking-widest">Stock</th>
                                <th class="px-6 py-3.5 text-[8px] font-black text-slate-400 uppercase tracking-widest text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100/50">
                            <?php foreach ($products as $p):
                                $imgs = json_decode($p['images'], true);
                                $main_img = !empty($imgs) ? $imgs[0] : '';
                                $json_data = htmlspecialchars(json_encode($p), ENT_QUOTES, 'UTF-8');
                                $stock_status = $p['stock_count'] <= 0 ? 'out' : ($p['stock_count'] < 10 ? 'low' : 'ok');
                            ?>
                            <tr class="table-row">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3" data-search="<?php echo strtolower(htmlspecialchars($p['name'])); ?>">
                                        <div class="size-10 bg-slate-100 rounded-xl flex items-center justify-center overflow-hidden flex-shrink-0 border border-slate-100">
                                            <?php if ($main_img): ?>
                                                <img src="<?php echo $main_img; ?>" alt="" class="w-full h-full object-cover">
                                            <?php else: ?>
                                                <i data-lucide="image" class="size-4 text-slate-300"></i>
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <p class="text-xs font-bold text-slate-700 leading-none mb-0.5 product-name"><?php echo htmlspecialchars($p['name']); ?></p>
                                            <p class="text-[9px] font-medium text-slate-400">ID: <?php echo substr($p['id'], 0, 8); ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center gap-1.5 bg-slate-100 text-slate-600 px-2.5 py-1 rounded-lg text-[9px] font-bold">
                                        <i data-lucide="tag" class="size-3 text-slate-400"></i>
                                        <?php echo htmlspecialchars($p['category_name'] ?? 'Uncategorized'); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <div>
                                        <span class="text-sm font-black text-slate-800">UGX <?php echo number_format($p['price'], 0); ?></span>
                                        <?php if ($p['mrp'] > $p['price']): ?>
                                            <span class="text-[9px] text-slate-400 line-through ml-1.5">UGX <?php echo number_format($p['mrp'], 0); ?></span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-1.5">
                                        <i data-lucide="store" class="size-3 text-slate-400"></i>
                                        <span class="text-xs font-semibold text-slate-600"><?php echo htmlspecialchars($p['store_name'] ?? 'N/A'); ?></span>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <?php if ($stock_status === 'out'): ?>
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[8px] font-black uppercase tracking-wider bg-red-50 text-red-600 border border-red-100">
                                            <span class="size-1.5 bg-red-500 rounded-full"></span> Out of Stock
                                        </span>
                                    <?php elseif ($stock_status === 'low'): ?>
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[8px] font-black uppercase tracking-wider bg-amber-50 text-amber-600 border border-amber-100">
                                            <span class="size-1.5 bg-amber-500 rounded-full"></span> <?php echo $p['stock_count']; ?> left
                                        </span>
                                    <?php else: ?>
                                        <span class="text-sm font-bold text-slate-700"><?php echo number_format($p['stock_count']); ?></span>
                                        <span class="text-[8px] font-medium text-slate-400 ml-1">units</span>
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
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

    </main>
</div>

<!-- Add/Edit Product Modal -->
<div id="product-modal" class="modal">
    <div class="modal-content bg-white w-full max-w-xl rounded-2xl shadow-2xl p-6 mx-4 relative border border-slate-200/60">
        <!-- Close button -->
        <button onclick="closeModal('product-modal')" class="absolute top-4 right-4 size-8 bg-slate-50 hover:bg-slate-100 rounded-full flex items-center justify-center text-slate-400 hover:text-slate-600 transition-all">
            <i data-lucide="x" class="size-4"></i>
        </button>

        <!-- Header -->
        <div class="flex items-center gap-3 mb-6">
            <div class="size-10 bg-indigo-50 rounded-xl flex items-center justify-center border border-indigo-100">
                <i data-lucide="package" class="size-5 text-indigo-600"></i>
            </div>
            <div>
                <h2 id="modal-title" class="text-sm font-black text-slate-800 tracking-tight">Add New Product</h2>
                <p class="text-[9px] text-slate-400 font-bold uppercase tracking-widest mt-0.5">Fill in product details</p>
            </div>
        </div>
        
        <form method="POST" enctype="multipart/form-data" class="space-y-4">
            <input type="hidden" name="action" id="form-action" value="add_product">
            <input type="hidden" name="product_id" id="form-id" value="">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Name -->
                <div class="space-y-1.5">
                    <label class="text-[8px] font-black text-slate-400 uppercase tracking-widest flex items-center gap-1"><i data-lucide="type" class="size-3"></i> Product Name</label>
                    <input type="text" name="name" id="form-name" required placeholder="e.g. Arabica Beans"
                           class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/10 focus:border-indigo-300 transition-all placeholder:text-slate-300">
                </div>
                <!-- Category -->
                <div class="space-y-1.5">
                    <label class="text-[8px] font-black text-slate-400 uppercase tracking-widest flex items-center gap-1"><i data-lucide="layers" class="size-3"></i> Category</label>
                    <select name="category_id" id="form-category" required
                            class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-bold text-slate-600 focus:outline-none focus:ring-2 focus:ring-indigo-500/10 focus:border-indigo-300 transition-all">
                        <option value="">Select Category</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <!-- Stock Count -->
                <div class="space-y-1.5">
                    <label class="text-[8px] font-black text-slate-400 uppercase tracking-widest flex items-center gap-1"><i data-lucide="archive" class="size-3"></i> Stock Count</label>
                    <input type="number" name="stock_count" id="form-stock-count" required min="0" value="0"
                           class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/10 focus:border-indigo-300 transition-all">
                </div>
                <!-- Prices side by side in full width on mobile -->
                <div class="grid grid-cols-2 gap-3">
                    <div class="space-y-1.5">
                        <label class="text-[8px] font-black text-slate-400 uppercase tracking-widest flex items-center gap-1"><i data-lucide="tag" class="size-3"></i> MRP (UGX)</label>
                        <input type="number" step="1" name="mrp" id="form-mrp" placeholder="0"
                               class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/10 focus:border-indigo-300 transition-all placeholder:text-slate-300">
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-[8px] font-black text-slate-400 uppercase tracking-widest flex items-center gap-1"><i data-lucide="shopping-bag" class="size-3"></i> Sale Price</label>
                        <input type="number" step="1" name="price" id="form-price" required placeholder="0"
                               class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/10 focus:border-indigo-300 transition-all placeholder:text-slate-300">
                    </div>
                </div>
                <!-- Store Info -->
                <div class="space-y-1.5">
                    <label class="text-[8px] font-black text-slate-400 uppercase tracking-widest flex items-center gap-1"><i data-lucide="store" class="size-3"></i> Store</label>
                    <div class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-bold text-slate-500 flex items-center gap-2">
                        <i data-lucide="store" class="size-3.5 text-slate-400"></i>
                        <?php echo htmlspecialchars($my_store['name'] ?? 'No Store Linked'); ?>
                    </div>
                </div>
                <!-- Image Upload -->
                <div class="space-y-1.5">
                    <label class="text-[8px] font-black text-slate-400 uppercase tracking-widest flex items-center gap-1"><i data-lucide="image" class="size-3"></i> Images</label>
                    <div class="relative">
                        <input type="file" name="images[]" multiple 
                               class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-[10px] font-bold text-slate-500 file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:text-indigo-600 file:text-[9px] file:font-bold hover:file:bg-indigo-100 transition-all">
                    </div>
                </div>
                <!-- Description -->
                <div class="space-y-1.5 md:col-span-2">
                    <label class="text-[8px] font-black text-slate-400 uppercase tracking-widest flex items-center gap-1"><i data-lucide="align-left" class="size-3"></i> Description</label>
                    <textarea name="description" id="form-desc" rows="2" placeholder="Brief product description..."
                              class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/10 focus:border-indigo-300 transition-all placeholder:text-slate-300 resize-none"></textarea>
                </div>
            </div>

            <div class="pt-3 flex gap-2">
                <button type="submit" class="flex-1 bg-indigo-500 hover:bg-indigo-600 text-white text-[10px] font-black py-3 rounded-xl transition-all shadow-lg shadow-indigo-100 active:scale-[0.98] flex items-center justify-center gap-2">
                    <i data-lucide="save" class="size-3.5"></i>
                    Save Product
                </button>
                <button type="button" onclick="closeModal('product-modal')" class="px-6 bg-slate-100 hover:bg-slate-200 text-slate-600 text-[10px] font-bold py-3 rounded-xl transition-all">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openAddModal() {
        document.getElementById('modal-title').innerHTML = 'Add New Product';
        document.getElementById('form-action').value = 'add_product';
        document.getElementById('form-id').value = '';
        document.getElementById('form-name').value = '';
        document.getElementById('form-category').value = '';
        document.getElementById('form-mrp').value = '';
        document.getElementById('form-price').value = '';
        document.getElementById('form-stock-count').value = '0';
        document.getElementById('form-desc').value = '';
        document.getElementById('product-modal').classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    function closeModal(id) {
        document.getElementById(id).classList.remove('active');
        document.body.style.overflow = '';
    }

    function editProduct(p) {
        document.getElementById('modal-title').innerHTML = 'Edit Product';
        document.getElementById('form-action').value = 'edit_product';
        document.getElementById('form-id').value = p.id;
        document.getElementById('form-name').value = p.name;
        document.getElementById('form-category').value = p.category_id;
        document.getElementById('form-mrp').value = p.mrp;
        document.getElementById('form-price').value = p.price;
        document.getElementById('form-stock-count').value = p.stock_count || 0;
        document.getElementById('form-desc').value = p.description;
        document.getElementById('product-modal').classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    function filterTable() {
        const query = document.getElementById('table-search').value.toLowerCase();
        const rows = document.querySelectorAll('#products-table tbody tr');
        rows.forEach(row => {
            const name = row.querySelector('.product-name')?.textContent.toLowerCase() || '';
            row.style.display = name.includes(query) ? '' : 'none';
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        if (typeof lucide !== 'undefined') lucide.createIcons();
        const isCollapsed = localStorage.getItem('adminSidebarCollapsed') === 'true';
        if (isCollapsed) {
            document.getElementById('admin-sidebar')?.classList.add('collapsed');
            document.getElementById('admin-content')?.classList.add('sidebar-collapsed');
        }
    });
</script>

</body>
</html>
