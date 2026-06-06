<?php
// src/views/admin/categories.php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

// Guard: Admin only
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'ADMIN') {
    header("Location: /login");
    exit;
}

$user_id = $_SESSION['user_id'];
$message = '';
$error   = '';

// --- Handle Global Category CRUD ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add_category') {
        $name = trim($_POST['name'] ?? '');
        if (empty($name)) {
            $error = "Category name is required.";
        } else {
            try {
                $id = uuidv4();
                $stmt = db()->prepare("INSERT INTO categories (id, name) VALUES (?, ?)");
                $stmt->execute([$id, $name]);
                $message = "Global category created successfully!";
            } catch (PDOException $e) {
                $error = "Failed to create category. It might already exist.";
            }
        }
    }

    if ($_POST['action'] === 'delete_category') {
        $id = $_POST['category_id'] ?? '';
        if ($id) {
            try {
                $check = db()->prepare("SELECT COUNT(*) FROM products WHERE category_id = ?");
                $check->execute([$id]);
                if ($check->fetchColumn() > 0) {
                    $error = "Cannot delete category: It is currently assigned to products.";
                } else {
                    $stmt = db()->prepare("DELETE FROM categories WHERE id = ?");
                    $stmt->execute([$id]);
                    $message = "Category removed successfully!";
                }
            } catch (PDOException $e) {
                $error = "Error deleting category.";
            }
        }
    }
}

// Fetch all global categories
try {
    $stmt = db()->query("SELECT *, (SELECT COUNT(*) FROM products WHERE category_id = categories.id) as product_count FROM categories ORDER BY name ASC");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $categories = [];
}

// Custom layout flags
$hide_nav    = true;
$hide_footer = true;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Global Categories — Coffee Connect</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { font-family: 'Inter', sans-serif; background: #f1f5f9; }
        .glass-header { backdrop-filter: blur(12px); background: rgba(255, 255, 255, 0.85); border-bottom: 1px solid rgba(226, 232, 240, 0.6); }
        @supports (background: -webkit-backdrop-filter) { .glass-header { background: rgba(255, 255, 255, 0.75); } }
        .fade-in { animation: fadeInUp 0.4s ease-out both; }
        .fade-in-d1 { animation: fadeInUp 0.4s ease-out 0.08s both; }
        .fade-in-d2 { animation: fadeInUp 0.4s ease-out 0.16s both; }
        @keyframes fadeInUp { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        .cat-item { transition: all 0.2s ease; }
        .cat-item:hover { background: rgba(99, 102, 241, 0.02); }
    </style>
</head>
<body class="text-slate-900 min-h-screen antialiased">

<?php require_once __DIR__ . '/includes/admin-sidebar.php'; ?>

<div id="admin-content" class="min-h-screen transition-all duration-300">

    <!-- Top bar -->
    <header class="glass-header sticky top-0 z-30 flex items-center justify-between px-4 lg:px-8 py-3.5 shadow-sm">
        <div>
            <nav class="flex items-center gap-1.5 mb-0.5">
                <a href="/admin" class="text-[9px] font-bold text-indigo-500 uppercase tracking-widest hover:text-indigo-600 transition-colors">Platform</a>
                <i data-lucide="chevron-right" class="size-2.5 text-slate-300"></i>
                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest">Categories</span>
            </nav>
            <h1 class="text-lg font-black text-slate-800 tracking-tight leading-none">Categories</h1>
        </div>
        <div class="flex items-center gap-3">
            <div class="size-9 bg-gradient-to-br from-indigo-500 to-indigo-700 rounded-xl flex items-center justify-center text-xs font-black text-white shadow-lg shadow-indigo-100 ring-2 ring-white">
                <?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?>
            </div>
        </div>
    </header>

    <main class="px-4 lg:px-8 py-6 max-w-5xl mx-auto">

        <!-- Quick Stats -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-6">
            <div class="fade-in bg-white rounded-2xl border border-slate-200/60 p-4 shadow-sm">
                <div class="flex items-center gap-2 mb-2">
                    <div class="size-8 bg-indigo-50 rounded-xl flex items-center justify-center"><i data-lucide="layers" class="size-4 text-indigo-600"></i></div>
                    <span class="text-[8px] font-bold text-indigo-500 uppercase tracking-widest">Total</span>
                </div>
                <p class="text-2xl font-black text-slate-800"><?php echo number_format(count($categories)); ?></p>
            </div>
            <div class="fade-in-d1 bg-white rounded-2xl border border-slate-200/60 p-4 shadow-sm">
                <div class="flex items-center gap-2 mb-2">
                    <div class="size-8 bg-emerald-50 rounded-xl flex items-center justify-center"><i data-lucide="package" class="size-4 text-emerald-600"></i></div>
                    <span class="text-[8px] font-bold text-emerald-500 uppercase tracking-widest">With Products</span>
                </div>
                <p class="text-2xl font-black text-slate-800"><?php echo number_format(count(array_filter($categories, fn($c) => ($c['product_count'] ?? 0) > 0))); ?></p>
            </div>
            <div class="fade-in-d2 bg-white rounded-2xl border border-slate-200/60 p-4 shadow-sm">
                <div class="flex items-center gap-2 mb-2">
                    <div class="size-8 bg-amber-50 rounded-xl flex items-center justify-center"><i data-lucide="inbox" class="size-4 text-amber-600"></i></div>
                    <span class="text-[8px] font-bold text-amber-500 uppercase tracking-widest">Empty</span>
                </div>
                <p class="text-2xl font-black text-slate-800"><?php echo number_format(count(array_filter($categories, fn($c) => ($c['product_count'] ?? 0) == 0))); ?></p>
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

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            <!-- Add Category Form -->
            <div class="lg:col-span-4 fade-in">
                <div class="bg-white rounded-2xl border border-slate-200/60 shadow-sm p-5 lg:sticky lg:top-24">
                    <div class="flex items-center gap-2.5 mb-5 pb-4 border-b border-slate-100">
                        <div class="size-9 bg-indigo-50 rounded-xl flex items-center justify-center border border-indigo-100">
                            <i data-lucide="plus-circle" class="size-4 text-indigo-600"></i>
                        </div>
                        <div>
                            <h2 class="text-xs font-black text-slate-800 tracking-tight">New Category</h2>
                            <p class="text-[8px] text-slate-400 font-bold uppercase tracking-widest mt-0.5">Add to platform</p>
                        </div>
                    </div>
                    <form method="POST" class="space-y-4">
                        <input type="hidden" name="action" value="add_category">
                        <div class="space-y-1.5">
                            <label class="text-[8px] font-black text-slate-400 uppercase tracking-widest ml-1 flex items-center gap-1">
                                <i data-lucide="tag" class="size-2.5"></i> Name
                            </label>
                            <input type="text" name="name" required placeholder="e.g. Arabica Beans"
                                   class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/10 focus:border-indigo-300 transition-all placeholder:text-slate-300">
                        </div>
                        <button type="submit" class="w-full bg-indigo-500 hover:bg-indigo-600 text-white py-3 rounded-xl text-[9px] font-black uppercase tracking-widest transition-all shadow-lg shadow-indigo-100 active:scale-[0.98] flex items-center justify-center gap-2">
                            <i data-lucide="plus" class="size-3.5"></i> Create
                        </button>
                    </form>
                </div>
            </div>

            <!-- Category List -->
            <div class="lg:col-span-8 fade-in-d1">
                <div class="bg-white rounded-2xl border border-slate-200/60 shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <div class="size-8 bg-indigo-50 rounded-xl flex items-center justify-center">
                                <i data-lucide="layers" class="size-4 text-indigo-600"></i>
                            </div>
                            <h3 class="text-[10px] font-black text-slate-700 uppercase tracking-widest">All Categories</h3>
                        </div>
                        <span class="text-[9px] font-bold text-slate-400 bg-slate-50 px-2.5 py-1 rounded-lg border border-slate-100"><?php echo count($categories); ?> total</span>
                    </div>

                    <div class="divide-y divide-slate-100/50">
                        <?php if (empty($categories)): ?>
                            <div class="py-16 text-center">
                                <div class="size-12 bg-slate-50 rounded-2xl flex items-center justify-center mx-auto mb-3 border border-slate-100">
                                    <i data-lucide="tag" class="size-5 text-slate-300"></i>
                                </div>
                                <p class="text-xs font-bold text-slate-400">No categories yet</p>
                                <p class="text-[9px] text-slate-300 font-medium mt-0.5">Create your first category to organize products.</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($categories as $cat): ?>
                            <div class="cat-item px-5 py-3.5 flex items-center justify-between group">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="size-9 bg-indigo-50 rounded-xl flex items-center justify-center text-indigo-500 border border-indigo-100 flex-shrink-0">
                                        <i data-lucide="tag" class="size-4"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-sm font-bold text-slate-700 leading-tight truncate"><?php echo htmlspecialchars($cat['name']); ?></p>
                                        <p class="text-[9px] text-slate-400 font-medium"><?php echo number_format($cat['product_count'] ?? 0); ?> product<?php echo ($cat['product_count'] ?? 0) !== 1 ? 's' : ''; ?></p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-1.5 opacity-0 group-hover:opacity-100 transition-all duration-200">
                                    <span class="text-[8px] font-bold text-slate-300 bg-slate-50 px-2 py-1 rounded-lg border border-slate-100 hidden sm:inline">
                                        #<?php echo substr($cat['id'], 0, 6); ?>
                                    </span>
                                    <form method="POST" onsubmit="return confirm('Delete <?php echo str_replace("'", "\\'", $cat['name']); ?>? This cannot be undone.')">
                                        <input type="hidden" name="action" value="delete_category">
                                        <input type="hidden" name="category_id" value="<?php echo $cat['id']; ?>">
                                        <button type="submit" class="size-8 bg-white border border-slate-200 rounded-lg flex items-center justify-center text-slate-400 hover:text-red-500 hover:border-red-200 hover:bg-red-50 transition-all shadow-sm" title="Delete">
                                            <i data-lucide="trash-2" class="size-3.5"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        </div>
    </main>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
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
