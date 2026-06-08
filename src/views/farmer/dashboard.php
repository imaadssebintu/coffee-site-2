<?php
// src/views/farmer/dashboard.php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

// Guard: Farmer only
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'FARMER') {
    redirect('/login');
}

$user_id = $_SESSION['user_id'];
$message = '';
$error   = '';

// --- Handle Store Creation (Onboarding) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'setup_store') {
    $name     = $_POST['name'] ?? '';
    $username = $_POST['username'] ?? '';
    $desc     = $_POST['description'] ?? '';
    $address  = $_POST['address'] ?? '';
    $email    = $_POST['email'] ?? $_SESSION['user_email'];
    $contact  = $_POST['contact'] ?? '';

    if (empty($name) || empty($username)) {
        $error = "Shop name and username are required.";
    } else {
        try {
            $stmt = db()->prepare("INSERT INTO stores (id, user_id, name, username, description, address, email, contact, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
            $stmt->execute([uuidv4(), $user_id, $name, $username, $desc, $address, $email, $contact]);
            $message = "Farmer store setup submitted! Please wait for admin approval.";
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                $error = "Shop username already exists.";
            } else {
                $error = "Error setting up store: " . $e->getMessage();
            }
        }
    }
}

// Fetch farmer's store info
try {
    $stmt = db()->prepare("SELECT * FROM stores WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $store = $stmt->fetch(PDO::FETCH_ASSOC);
    $store_id = $store['id'] ?? null;
    $status   = $store['status'] ?? 'none';
} catch (PDOException $e) {
    $store = null;
    $status = 'none';
}

// Helper for store-specific counts
function get_store_count($table, $store_id) {
    if (!$store_id) return 0;
    try {
        $stmt = db()->prepare("SELECT COUNT(*) FROM $table WHERE store_id = ?");
        $stmt->execute([$store_id]);
        return (int)$stmt->fetchColumn();
    } catch (PDOException $e) {
        return 0;
    }
}

// Fetch Review Count for Store
function get_store_reviews($store_id) {
    if (!$store_id) return 0;
    try {
        $stmt = db()->prepare("SELECT COUNT(r.id) FROM ratings r JOIN products p ON r.product_id = p.id WHERE p.store_id = ?");
        $stmt->execute([$store_id]);
        return (int)$stmt->fetchColumn();
    } catch (PDOException $e) {
        return 0;
    }
}

// Fetch Total Revenue for Store
function get_store_revenue($store_id) {
    if (!$store_id) return 0;
    try {
        $stmt = db()->prepare("SELECT SUM(total) FROM orders WHERE store_id = ? AND status != 'CANCELLED'");
        $stmt->execute([$store_id]);
        return (float)($stmt->fetchColumn() ?: 0);
    } catch (PDOException $e) {
        return 0;
    }
}

// Custom layout flags — suppress public header/footer
$hide_nav    = true;
$hide_footer = true;

$farmerInitial = strtoupper(substr($_SESSION['user_name'] ?? 'F', 0, 1));

$stats = [
    ['title' => 'My Products',   'value' => get_store_count('products', $store_id), 'icon' => 'package',       'color' => 'emerald'],
    ['title' => 'My Orders',     'value' => get_store_count('orders', $store_id),   'icon' => 'shopping-cart', 'color' => 'blue'],
    ['title' => 'My Reviews',    'value' => get_store_reviews($store_id),           'icon' => 'star',          'color' => 'amber'],
    ['title' => 'My Revenue',    'value' => 'UGX ' . number_format(get_store_revenue($store_id), 0), 'icon' => 'banknote',      'color' => 'purple'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Farmer Portal — Coffee Connect</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { font-family: 'Inter', sans-serif; background: #f8fafc; }
        @keyframes fadeInUp { from { opacity: 0; transform: translateY(16px); } to { opacity: 1; transform: translateY(0); } }
        .fade-up { animation: fadeInUp 0.5s ease-out both; }
        .fade-up-d1 { animation: fadeInUp 0.5s ease-out 0.08s both; }
        .fade-up-d2 { animation: fadeInUp 0.5s ease-out 0.16s both; }
        .fade-up-d3 { animation: fadeInUp 0.5s ease-out 0.24s both; }
        .fade-up-d4 { animation: fadeInUp 0.5s ease-out 0.32s both; }
    </style>
</head>
<body class="text-slate-900 min-h-screen flex">

<?php require_once __DIR__ . '/includes/farmer-sidebar.php'; ?>

<!-- Main content area -->
<div id="farmer-content" class="flex-1 min-h-screen transition-all duration-300 bg-slate-50">

    <!-- Case 1: No Store Found (Setup Onboarding) -->
    <?php if ($status === 'none'): ?>
        <div class="h-full min-h-screen flex items-center justify-center p-6 bg-gradient-to-br from-slate-900 via-slate-800 to-slate-900">
            <div class="w-full max-w-lg fade-up">
                <div class="bg-white/5 border border-white/10 backdrop-blur-2xl rounded-[1.5rem] p-8 shadow-2xl">
                    <div class="text-center mb-6">
                        <div class="size-14 bg-gradient-to-br from-emerald-400 to-emerald-600 rounded-2xl flex items-center justify-center mx-auto shadow-lg shadow-emerald-500/20 mb-4">
                            <i data-lucide="store" class="size-7 text-white"></i>
                        </div>
                        <h1 class="text-xl font-black text-white tracking-tight">Launch Your Farmer Store</h1>
                        <p class="text-slate-400 text-[11px] font-medium leading-relaxed max-w-[280px] mx-auto mt-1">To start selling, we need a few details about your farm store.</p>
                    </div>

                    <?php if ($error): ?>
                        <div class="mb-5 p-3 bg-red-500/10 border border-red-500/20 text-red-400 text-[10px] font-black uppercase tracking-widest rounded-xl flex items-center gap-2">
                            <i data-lucide="alert-circle" class="size-3.5 shrink-0"></i>
                            <span><?php echo $error; ?></span>
                        </div>
                    <?php endif; ?>

                    <form method="POST" class="space-y-3.5">
                        <input type="hidden" name="action" value="setup_store">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div class="space-y-1">
                                <label class="text-[8px] font-black text-slate-500 uppercase tracking-widest pl-1">Store Name</label>
                                <input type="text" name="name" required placeholder="e.g. Green Valley Farm"
                                       class="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-sm font-semibold text-white placeholder:text-slate-600 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500/50 transition-all">
                            </div>
                            <div class="space-y-1">
                                <label class="text-[8px] font-black text-slate-500 uppercase tracking-widest pl-1">Shop Username</label>
                                <input type="text" name="username" required placeholder="green-valley"
                                       class="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-sm font-semibold text-white placeholder:text-slate-600 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500/50 transition-all">
                            </div>
                        </div>
                        <div class="space-y-1">
                            <label class="text-[8px] font-black text-slate-500 uppercase tracking-widest pl-1">Shop Description</label>
                            <textarea name="description" rows="2" placeholder="Tell customers about your fresh products..."
                                      class="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-sm font-semibold text-white placeholder:text-slate-600 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500/50 transition-all resize-none"></textarea>
                        </div>
                        <div class="space-y-1">
                            <label class="text-[8px] font-black text-slate-500 uppercase tracking-widest pl-1">Business Address</label>
                            <input type="text" name="address" required placeholder="Street, village, District"
                                   class="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-sm font-semibold text-white placeholder:text-slate-600 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500/50 transition-all">
                        </div>
                        <div class="pt-3">
                            <button type="submit" class="w-full bg-gradient-to-r from-emerald-500 to-emerald-600 hover:from-emerald-400 hover:to-emerald-500 text-white text-[10px] font-black uppercase tracking-widest py-3.5 rounded-xl transition-all shadow-lg shadow-emerald-500/20 flex items-center justify-center gap-2">
                                <i data-lucide="arrow-right" class="size-3.5"></i>
                                Proceed to Verification
                            </button>
                            <p class="text-[8px] text-center text-slate-600 mt-3 font-bold uppercase tracking-widest">Our team will review your application within 24 hours.</p>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    <!-- Case 2: Pending Approval -->
    <?php elseif ($status === 'pending'): ?>
        <div class="h-full min-h-screen flex items-center justify-center p-6 bg-gradient-to-br from-slate-900 via-slate-800 to-slate-900">
            <div class="w-full max-w-md fade-up">
                <div class="bg-white/5 border border-white/10 backdrop-blur-2xl rounded-[1.5rem] p-10 text-center shadow-2xl">
                    <div class="size-16 bg-amber-500/10 rounded-2xl flex items-center justify-center mx-auto mb-6 border border-amber-500/20">
                        <i data-lucide="clock" class="size-8 text-amber-400"></i>
                    </div>
                    <h1 class="text-2xl font-black text-white tracking-tight leading-tight mb-3">Verification in Progress</h1>
                    <p class="text-slate-400 text-sm font-medium leading-relaxed px-4">
                        Your store setup for <span class="text-emerald-400 font-bold"><?php echo htmlspecialchars($store['name']); ?></span> is currently being reviewed by the Coffee Connect team.
                    </p>
                    <div class="mt-8 pt-8 border-t border-white/5">
                        <p class="text-[9px] font-black text-slate-500 uppercase tracking-[0.2em] mb-4">Status Update</p>
                        <div class="flex items-center gap-3 bg-white/5 p-4 rounded-xl border border-white/10">
                            <span class="size-2.5 rounded-full bg-amber-400 animate-pulse"></span>
                            <p class="text-xs font-bold text-slate-300">Waiting for Admin Approval</p>
                        </div>
                    </div>
                    <a href="<?php echo url('/logout'); ?>" class="block mt-10 text-[10px] font-black text-slate-600 hover:text-red-400 uppercase tracking-widest transition-colors">Logout Account</a>
                </div>
            </div>
        </div>

    <!-- Case 3: Rejected -->
    <?php elseif ($status === 'rejected'): ?>
        <div class="h-full min-h-screen flex items-center justify-center p-6 bg-gradient-to-br from-slate-900 via-slate-800 to-slate-900">
            <div class="w-full max-w-md fade-up">
                <div class="bg-white/5 border border-white/10 backdrop-blur-2xl rounded-[1.5rem] p-10 text-center shadow-2xl">
                    <div class="size-16 bg-red-500/10 rounded-2xl flex items-center justify-center mx-auto mb-6 border border-red-500/20">
                        <i data-lucide="shield-x" class="size-8 text-red-400"></i>
                    </div>
                    <h1 class="text-2xl font-black text-white tracking-tight leading-tight mb-3">Verification Failed</h1>
                    <p class="text-slate-400 text-sm font-medium leading-relaxed px-4">
                        Unfortunately, your store application was not approved at this time. This usually happens if information is missing or duplicative.
                    </p>
                    <div class="mt-8">
                        <button class="w-full bg-gradient-to-r from-indigo-500 to-indigo-600 text-white font-black py-3.5 rounded-xl text-[10px] uppercase tracking-widest transition-all hover:-translate-y-0.5 active:translate-y-0 shadow-lg shadow-indigo-500/20">
                            <span class="flex items-center justify-center gap-2">
                                <i data-lucide="headphones" class="size-3.5"></i>
                                Contact Support
                            </span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

    <!-- Case 4: Approved (Full Dashboard) -->
    <?php else: ?>
        <!-- Top bar -->
        <header class="bg-white/80 backdrop-blur-md border-b border-slate-200/60 sticky top-0 z-30 flex items-center justify-between px-4 lg:px-6 py-3 shadow-[0_1px_2px_rgba(0,0,0,0.03)]">
            <div class="flex items-center gap-4">
                <div>
                    <nav class="flex items-center gap-2 mb-0.5 hidden sm:flex">
                        <span class="text-[8px] font-black text-slate-400 uppercase tracking-widest">Portal</span>
                        <i data-lucide="chevron-right" class="size-2.5 text-slate-300"></i>
                        <span class="text-[8px] font-black text-emerald-500 uppercase tracking-widest">Overview</span>
                    </nav>
                    <h1 class="text-base font-black text-slate-800 tracking-tight leading-none">Dashboard</h1>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <div class="hidden md:flex items-center gap-1.5 bg-emerald-50 border border-emerald-100/50 px-3 py-1.5 rounded-xl text-[9px] font-black text-emerald-600 uppercase tracking-widest">
                    <i data-lucide="store" class="size-3"></i>
                    <span><?php echo htmlspecialchars($store['name']); ?></span>
                </div>
                <div class="size-9 bg-gradient-to-br from-emerald-500 to-emerald-700 rounded-xl flex items-center justify-center text-[11px] font-black text-white shadow-lg ring-2 ring-white">
                    <?php echo $farmerInitial; ?>
                </div>
            </div>
        </header>

        <!-- Page body -->
        <main class="px-6 py-6 max-w-[1600px] mx-auto">
            <!-- Dashboard Stats -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                <?php foreach ($stats as $i => $stat):
                    $colorClasses = [
                        'emerald' => 'bg-emerald-50 text-emerald-600 border-emerald-100',
                        'blue' => 'bg-blue-50 text-blue-600 border-blue-100',
                        'amber' => 'bg-amber-50 text-amber-600 border-amber-100',
                        'purple' => 'bg-purple-50 text-purple-600 border-purple-100',
                    ];
                    $delay = 'fade-up' . ($i > 0 ? '-d' . $i : '');
                ?>
                <div class="bg-white rounded-xl border border-slate-200/80 p-4 shadow-sm hover:shadow-md transition-all group <?php echo $delay; ?>">
                    <div class="size-9 <?php echo $colorClasses[$stat['color']]; ?> rounded-lg flex items-center justify-center mb-3">
                        <i data-lucide="<?php echo $stat['icon']; ?>" class="size-4"></i>
                    </div>
                    <p class="text-[8px] font-black text-slate-400 uppercase tracking-widest mb-0.5"><?php echo $stat['title']; ?></p>
                    <p class="text-xl font-black text-slate-800 tracking-tight"><?php echo $stat['value']; ?></p>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Main Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <!-- Analytics Area -->
                <div class="lg:col-span-8 space-y-6">
                    <div class="fade-up-d3 bg-white rounded-xl border border-slate-200/80 shadow-sm min-h-[280px] flex flex-col items-center justify-center text-center p-8">
                        <div class="size-14 bg-slate-50 rounded-2xl flex items-center justify-center mb-4">
                            <i data-lucide="bar-chart-3" class="size-7 text-slate-300"></i>
                        </div>
                        <p class="text-sm font-bold text-slate-400">Live analytics will load here</p>
                        <p class="text-[10px] text-slate-300 mt-1">Sales trends and performance metrics</p>
                    </div>
                </div>

                <!-- Quick Actions Sidebar -->
                <div class="lg:col-span-4 space-y-4">
                    <div class="fade-up-d4 bg-gradient-to-br from-emerald-600 to-emerald-700 rounded-2xl p-6 text-white shadow-xl shadow-emerald-200/40">
                        <div class="flex items-center gap-3 mb-5">
                            <div class="size-9 bg-white/10 rounded-xl flex items-center justify-center">
                                <i data-lucide="sparkles" class="size-5"></i>
                            </div>
                            <h3 class="text-sm font-black">Quick Actions</h3>
                        </div>
                        <div class="grid grid-cols-1 gap-2.5">
                            <a href="<?php echo url('/farmer/products'); ?>" class="flex items-center gap-3 bg-white/10 hover:bg-white/20 p-3 rounded-xl text-xs font-bold transition-all group">
                                <i data-lucide="plus-circle" class="size-4 shrink-0 group-hover:scale-110 transition-transform"></i>
                                <span>Add New Product</span>
                                <i data-lucide="arrow-right" class="size-3 ml-auto text-white/40"></i>
                            </a>
                            <a href="<?php echo url('/farmer/orders'); ?>" class="flex items-center gap-3 bg-white/10 hover:bg-white/20 p-3 rounded-xl text-xs font-bold transition-all group">
                                <i data-lucide="shopping-cart" class="size-4 shrink-0 group-hover:scale-110 transition-transform"></i>
                                <span>View Orders</span>
                                <i data-lucide="arrow-right" class="size-3 ml-auto text-white/40"></i>
                            </a>
                            <a href="<?php echo url('/farmer/store'); ?>" class="flex items-center gap-3 bg-white/10 hover:bg-white/20 p-3 rounded-xl text-xs font-bold transition-all group">
                                <i data-lucide="store" class="size-4 shrink-0 group-hover:scale-110 transition-transform"></i>
                                <span>Manage Store</span>
                                <i data-lucide="arrow-right" class="size-3 ml-auto text-white/40"></i>
                            </a>
                        </div>
                    </div>

                    <!-- Store Status Card -->
                    <div class="fade-up-d4 bg-white rounded-xl border border-slate-200/80 p-5 shadow-sm">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="size-8 bg-emerald-50 rounded-lg flex items-center justify-center">
                                <i data-lucide="check-circle" class="size-4 text-emerald-600"></i>
                            </div>
                            <div>
                                <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Store Status</p>
                                <p class="text-xs font-bold text-emerald-600">Active & Verified</p>
                            </div>
                        </div>
                        <div class="flex items-center justify-between text-[9px] font-bold text-slate-400 uppercase tracking-widest">
                            <span>Products</span>
                            <span class="text-slate-800"><?php echo get_store_count('products', $store_id); ?></span>
                        </div>
                        <div class="flex items-center justify-between text-[9px] font-bold text-slate-400 uppercase tracking-widest mt-2 pt-2 border-t border-slate-100">
                            <span>Orders</span>
                            <span class="text-slate-800"><?php echo get_store_count('orders', $store_id); ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    <?php endif; ?>

</div>

<script>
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
