<?php
// src/views/admin/dashboard.php
require_once __DIR__ . '/../../includes/db.php';

// Guard: Admin only
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'ADMIN') {
    header("Location: /login");
    exit;
}

// Custom layout flags — suppress public header/footer
$hide_nav    = true;
$hide_footer = true;

// Helper to fetch counts safely
function get_count($table) {
    try {
        $stmt = db()->prepare("SELECT COUNT(*) FROM $table");
        $stmt->execute();
        return $stmt->fetchColumn();
    } catch (PDOException $e) {
        return 0;
    }
}

$stats = [
    ['title' => 'Total Orders',   'value' => get_count('orders'),  'icon' => 'shopping-cart', 'color' => 'indigo'],
    ['title' => 'Total Stores',   'value' => get_count('stores'),  'icon' => 'store',         'color' => 'emerald'],
    ['title' => 'Total Products', 'value' => get_count('products'),'icon' => 'package',       'color' => 'amber'],
    ['title' => 'Total Users',    'value' => get_count('users'),   'icon' => 'users',         'color' => 'purple'],
];

// Fetch Recent Orders for the table
try {
    $stmt_recent = db()->query("SELECT o.*, s.name as store_name, a.name as customer_name 
                                FROM orders o 
                                JOIN stores s ON o.store_id = s.id 
                                JOIN addresses a ON o.address_id = a.id 
                                ORDER BY o.created_at DESC LIMIT 5");
    $recentOrders = $stmt_recent->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $recentOrders = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard — Coffee Connect</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { font-family: 'Inter', sans-serif; background: #f1f5f9; }
        .stat-card { transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); }
        .stat-card:hover { transform: translateY(-3px); box-shadow: 0 12px 30px -8px rgba(0,0,0,0.08); }
        .glass-header { 
            backdrop-filter: blur(12px); 
            background: rgba(255, 255, 255, 0.85);
            border-bottom: 1px solid rgba(226, 232, 240, 0.6);
        }
        @supports (background: -webkit-backdrop-filter) {
            .glass-header { background: rgba(255, 255, 255, 0.75); }
        }
        .fade-in-up { animation: fadeInUp 0.5s ease-out both; }
        .fade-in-up-d1 { animation: fadeInUp 0.5s ease-out 0.1s both; }
        .fade-in-up-d2 { animation: fadeInUp 0.5s ease-out 0.2s both; }
        .fade-in-up-d3 { animation: fadeInUp 0.5s ease-out 0.3s both; }
        @keyframes fadeInUp { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: translateY(0); } }
    </style>
</head>
<body class="text-slate-900 min-h-screen antialiased">

<?php require_once __DIR__ . '/includes/admin-sidebar.php'; ?>

<!-- Main content area -->
<div id="admin-content" class="min-h-screen transition-all duration-300">

    <!-- Top bar -->
    <header class="glass-header sticky top-0 z-30 flex items-center justify-between px-6 lg:px-8 py-3.5 shadow-sm">
        <div class="flex items-center gap-4">
            <div>
                <nav class="flex items-center gap-1.5 mb-0.5">
                    <a href="/admin" class="text-[9px] font-bold text-indigo-500 uppercase tracking-widest hover:text-indigo-600 transition-colors">Platform</a>
                    <i data-lucide="chevron-right" class="size-2.5 text-slate-300"></i>
                    <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest">Overview</span>
                </nav>
                <h1 class="text-lg font-black text-slate-800 tracking-tight leading-none">Dashboard</h1>
            </div>
        </div>
        
        <div class="flex items-center gap-3">
            <!-- Search -->
            <div class="hidden md:flex items-center bg-slate-100/70 border border-slate-200/60 px-3.5 py-2 rounded-xl text-xs text-slate-400 w-56 gap-2 hover:border-slate-300 transition-colors cursor-text">
                <i data-lucide="search" class="size-3.5 text-slate-400"></i>
                <span>Search...</span>
                <kbd class="ml-auto text-[9px] font-bold text-slate-300 bg-slate-200/50 px-1.5 py-0.5 rounded-md border border-slate-200">⌘K</kbd>
            </div>

            <!-- Notification bell -->
            <button class="relative size-9 bg-white hover:bg-slate-50 border border-slate-200 rounded-xl flex items-center justify-center transition-all shadow-sm hover:shadow-md">
                <i data-lucide="bell" class="size-4 text-slate-500"></i>
                <span class="absolute top-2 right-2 size-1.5 rounded-full bg-indigo-500 ring-2 ring-white"></span>
            </button>
            
            <div class="h-7 w-px bg-slate-200 mx-0.5"></div>

            <!-- Profile Info -->
            <div class="flex items-center gap-3 pl-0.5">
                <div class="text-right hidden sm:block">
                    <p class="text-xs font-bold text-slate-800 leading-none mb-0.5"><?php echo htmlspecialchars(explode(' ', $_SESSION['user_name'])[0]); ?></p>
                    <p class="text-[9px] font-bold text-slate-400 uppercase tracking-tight"><?php echo htmlspecialchars($_SESSION['user_role']); ?></p>
                </div>
                <div class="size-9 bg-gradient-to-br from-indigo-500 to-indigo-700 rounded-xl flex items-center justify-center text-xs font-black text-white shadow-lg shadow-indigo-100 ring-2 ring-white ring-offset-0">
                    <?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?>
                </div>
            </div>
        </div>
    </header>

    <!-- Page body -->
    <main class="px-4 lg:px-8 py-6 lg:py-8 max-w-[1600px] mx-auto">

        <!-- Quick Stats Grid (compact) -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-6 lg:mb-8">
            <?php
            $colorMap = [
                'indigo' => ['bg' => 'from-indigo-500 to-indigo-600',  'light' => 'bg-indigo-50',  'text' => 'text-indigo-600',  'dot' => 'bg-indigo-500'],
                'emerald' => ['bg' => 'from-emerald-500 to-emerald-600', 'light' => 'bg-emerald-50', 'text' => 'text-emerald-600', 'dot' => 'bg-emerald-500'],
                'amber' => ['bg' => 'from-amber-500 to-amber-600',   'light' => 'bg-amber-50',   'text' => 'text-amber-600',   'dot' => 'bg-amber-500'],
                'purple' => ['bg' => 'from-purple-500 to-purple-600', 'light' => 'bg-purple-50',  'text' => 'text-purple-600',  'dot' => 'bg-purple-500'],
            ];
            $d = 0;
            foreach ($stats as $stat):
                $c = $colorMap[$stat['color']];
                $delay = $d++;
            ?>
            <div class="stat-card bg-white rounded-xl border border-slate-200/70 p-3.5 shadow-sm" style="animation: fadeInUp 0.5s ease-out <?php echo $delay * 0.08; ?>s both;">
                <div class="flex items-center justify-between mb-2">
                    <div class="size-8 <?php echo $c['light']; ?> rounded-lg flex items-center justify-center border border-white/50 shadow-inner">
                        <i data-lucide="<?php echo $stat['icon']; ?>" class="size-3.5 <?php echo $c['text']; ?>"></i>
                    </div>
                    <div class="flex items-center gap-1">
                        <span class="size-1 <?php echo $c['dot']; ?> rounded-full animate-pulse"></span>
                        <span class="text-[7px] font-bold <?php echo $c['text']; ?> uppercase tracking-wider">Live</span>
                    </div>
                </div>
                <p class="text-[8px] font-bold text-slate-400 uppercase tracking-wider mb-0.5"><?php echo $stat['title']; ?></p>
                <p class="text-xl font-black text-slate-800 tracking-tight"><?php echo number_format($stat['value']); ?></p>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Main Workspace Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

            <!-- Data Insights Area (Left) -->
            <div class="lg:col-span-7 xl:col-span-8 space-y-6">

                <!-- Revenue Overview -->
                <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <div class="size-8 bg-indigo-50 rounded-xl flex items-center justify-center">
                                <i data-lucide="trending-up" class="size-4 text-indigo-600"></i>
                            </div>
                            <h3 class="text-[10px] font-black text-slate-700 uppercase tracking-widest">Revenue Overview</h3>
                        </div>
                        <div class="flex gap-1.5">
                            <button class="px-3 py-1.5 bg-indigo-50 text-indigo-600 rounded-lg text-[9px] font-bold hover:bg-indigo-100 transition-colors">Monthly</button>
                            <button class="px-3 py-1.5 text-slate-400 rounded-lg text-[9px] font-bold hover:bg-slate-50 transition-colors">Yearly</button>
                        </div>
                    </div>
                    <div class="flex-1 flex flex-col items-center justify-center py-12 px-6 text-center">
                        <div class="size-16 bg-slate-50 rounded-2xl flex items-center justify-center mb-4 border border-slate-100">
                            <i data-lucide="bar-chart-3" class="size-7 text-slate-300"></i>
                        </div>
                        <h4 class="text-sm font-bold text-slate-400 mb-1 tracking-tight">No Revenue Data Yet</h4>
                        <p class="text-[10px] text-slate-300 max-w-xs mx-auto font-medium">Analytics will populate once orders start coming in.</p>
                    </div>
                </div>

                <!-- Recent Transactions -->
                <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <div class="size-8 bg-amber-50 rounded-xl flex items-center justify-center">
                                <i data-lucide="receipt" class="size-4 text-amber-600"></i>
                            </div>
                            <h3 class="text-[10px] font-black text-slate-700 uppercase tracking-widest">Recent Transactions</h3>
                        </div>
                        <a href="/admin/orders" class="text-[8px] font-bold text-indigo-500 uppercase tracking-widest hover:text-indigo-600 transition-colors flex items-center gap-1">
                            View All
                            <i data-lucide="arrow-right" class="size-3"></i>
                        </a>
                    </div>
                    <?php if (empty($recentOrders)): ?>
                        <div class="flex flex-col items-center justify-center py-12 text-center">
                            <div class="size-12 bg-slate-50 rounded-2xl flex items-center justify-center mb-3 border border-slate-100">
                                <i data-lucide="inbox" class="size-5 text-slate-300"></i>
                            </div>
                            <p class="text-xs font-bold text-slate-400">No transactions yet</p>
                            <p class="text-[9px] text-slate-300 font-medium mt-0.5">Orders will appear here once placed.</p>
                        </div>
                    <?php else: ?>
                        <!-- Mobile Cards -->
                        <div class="md:hidden divide-y divide-slate-50">
                            <?php foreach ($recentOrders as $o): ?>
                            <div class="p-4 space-y-2.5 hover:bg-slate-50/50 transition-colors">
                                <div class="flex justify-between items-start">
                                    <div>
                                        <p class="text-[10px] font-black text-slate-800 tracking-tight">#<?php echo substr($o['id'], 0, 8); ?></p>
                                        <p class="text-[8px] font-bold text-slate-400"><?php echo date('M d, Y', strtotime($o['created_at'])); ?></p>
                                    </div>
                                    <span class="px-2.5 py-1 rounded-full text-[7px] font-black uppercase tracking-widest border border-slate-100 text-slate-500 bg-slate-50">
                                        <?php echo str_replace('_', ' ', $o['status']); ?>
                                    </span>
                                </div>
                                <div class="flex justify-between items-end">
                                    <div>
                                        <p class="text-[9px] font-black text-indigo-500 uppercase tracking-widest mb-0.5"><?php echo htmlspecialchars($o['store_name']); ?></p>
                                        <p class="text-[9px] text-slate-400 font-bold"><?php echo htmlspecialchars($o['customer_name']); ?></p>
                                    </div>
                                    <p class="text-xs font-black text-slate-800 tracking-tight">UGX <?php echo number_format($o['total'], 0); ?></p>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Desktop Table -->
                        <div class="hidden md:block overflow-x-auto">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="bg-slate-50/50">
                                        <th class="px-5 py-3 text-[8px] font-black text-slate-400 uppercase tracking-widest">Order</th>
                                        <th class="px-5 py-3 text-[8px] font-black text-slate-400 uppercase tracking-widest">Store / Customer</th>
                                        <th class="px-5 py-3 text-[8px] font-black text-slate-400 uppercase tracking-widest text-right">Amount</th>
                                        <th class="px-5 py-3 text-[8px] font-black text-slate-400 uppercase tracking-widest text-right">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-50">
                                    <?php foreach ($recentOrders as $o): ?>
                                    <tr class="hover:bg-slate-50 transition-all group">
                                        <td class="px-5 py-4">
                                            <p class="text-[10px] font-black text-slate-800 tracking-tight">#<?php echo substr($o['id'], 0, 8); ?></p>
                                            <p class="text-[8px] font-bold text-slate-400"><?php echo date('M d', strtotime($o['created_at'])); ?></p>
                                        </td>
                                        <td class="px-5 py-4">
                                            <p class="text-[9px] font-black text-indigo-500 uppercase tracking-widest mb-0.5 line-clamp-1"><?php echo htmlspecialchars($o['store_name']); ?></p>
                                            <p class="text-[9px] text-slate-400 font-bold"><?php echo htmlspecialchars($o['customer_name']); ?></p>
                                        </td>
                                        <td class="px-5 py-4 text-right">
                                            <p class="text-xs font-black text-slate-800 tracking-tight">UGX <?php echo number_format($o['total'], 0); ?></p>
                                        </td>
                                        <td class="px-5 py-4 text-right">
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[7px] font-black uppercase tracking-widest border border-slate-100 text-slate-500 bg-slate-50">
                                                <span class="size-1 rounded-full bg-slate-400"></span>
                                                <?php echo str_replace('_', ' ', $o['status']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- System Tools Area (Right) -->
            <div class="lg:col-span-5 xl:col-span-4 space-y-6">

                <!-- Quick Admin Controls -->
                <div class="rounded-2xl p-6 text-white shadow-xl relative overflow-hidden"
                     style="background: linear-gradient(135deg, #4f46e5 0%, #4338ca 40%, #3730a3 100%);">
                    <div class="absolute inset-0 pointer-events-none">
                        <div class="absolute -top-20 -right-20 size-60 bg-white/5 rounded-full blur-3xl"></div>
                        <div class="absolute -bottom-20 -left-20 size-40 bg-indigo-300/10 rounded-full blur-3xl"></div>
                        <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 25% 25%, white 1px, transparent 1px); background-size: 20px 20px;"></div>
                    </div>
                    <div class="relative z-10">
                        <div class="flex items-center gap-2 mb-4">
                            <div class="size-8 bg-white/10 rounded-xl flex items-center justify-center backdrop-blur-sm">
                                <i data-lucide="zap" class="size-4 text-white"></i>
                            </div>
                            <h3 class="text-[9px] font-black uppercase tracking-widest opacity-80">Quick Actions</h3>
                        </div>
                        <div class="grid grid-cols-3 gap-2">
                            <a href="/admin/products" class="bg-white/10 hover:bg-white/20 p-3 rounded-xl transition-all group text-center backdrop-blur-sm border border-white/5">
                                <i data-lucide="plus-circle" class="size-4.5 mx-auto mb-1.5 group-hover:scale-110 transition-transform"></i>
                                <span class="text-[9px] font-bold block leading-tight">Add Product</span>
                            </a>
                            <a href="/admin/users" class="bg-white/10 hover:bg-white/20 p-3 rounded-xl transition-all group text-center backdrop-blur-sm border border-white/5">
                                <i data-lucide="user-plus" class="size-4.5 mx-auto mb-1.5 group-hover:scale-110 transition-transform"></i>
                                <span class="text-[9px] font-bold block leading-tight">New User</span>
                            </a>
                            <a href="/admin/settings" class="bg-white/10 hover:bg-white/20 p-3 rounded-xl transition-all group text-center backdrop-blur-sm border border-white/5">
                                <i data-lucide="settings" class="size-4.5 mx-auto mb-1.5 group-hover:scale-110 transition-transform"></i>
                                <span class="text-[9px] font-bold block leading-tight">Settings</span>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Platform Status Feed -->
                <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 flex items-center gap-2.5">
                        <div class="size-8 bg-emerald-50 rounded-xl flex items-center justify-center">
                            <i data-lucide="activity" class="size-4 text-emerald-600"></i>
                        </div>
                        <h3 class="text-[10px] font-black text-slate-700 uppercase tracking-widest">Platform Health</h3>
                    </div>
                    <div class="p-5 space-y-5">
                        <div class="flex items-center gap-3">
                            <div class="size-2.5 rounded-full bg-emerald-500 shadow-sm shadow-emerald-200"></div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between mb-1.5">
                                    <p class="text-[10px] font-bold text-slate-700">Database</p>
                                    <span class="text-[8px] font-black text-emerald-500 uppercase tracking-tight flex items-center gap-1">
                                        <span class="size-1 bg-emerald-500 rounded-full animate-pulse"></span>
                                        Active
                                    </span>
                                </div>
                                <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
                                    <div class="h-full bg-gradient-to-r from-emerald-500 to-emerald-400 w-full rounded-full"></div>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center gap-3">
                            <div class="size-2.5 rounded-full bg-emerald-500 shadow-sm shadow-emerald-200"></div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between mb-1.5">
                                    <p class="text-[10px] font-bold text-slate-700">Storage</p>
                                    <span class="text-[8px] font-black text-emerald-500 uppercase tracking-tight flex items-center gap-1">
                                        <span class="size-1 bg-emerald-500 rounded-full animate-pulse"></span>
                                        94%
                                    </span>
                                </div>
                                <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
                                    <div class="h-full bg-gradient-to-r from-emerald-500 to-emerald-400 w-[94%] rounded-full"></div>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center gap-3">
                            <div class="size-2.5 rounded-full bg-amber-500 shadow-sm shadow-amber-200"></div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between mb-1.5">
                                    <p class="text-[10px] font-bold text-slate-700">Cache</p>
                                    <span class="text-[8px] font-black text-amber-500 uppercase tracking-tight flex items-center gap-1">
                                        <span class="size-1 bg-amber-500 rounded-full animate-pulse"></span>
                                        Warming
                                    </span>
                                </div>
                                <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
                                    <div class="h-full bg-gradient-to-r from-amber-500 to-amber-400 w-[60%] rounded-full"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Architecture Note -->
                <div class="rounded-2xl p-5 text-white shadow-lg relative overflow-hidden border border-white/5"
                     style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);">
                    <div class="absolute -bottom-10 -right-10 size-32 bg-indigo-500/10 rounded-full blur-3xl"></div>
                    <div class="relative z-10 flex gap-3">
                        <div class="size-10 bg-indigo-500/20 rounded-xl flex items-center justify-center flex-shrink-0 backdrop-blur-sm border border-indigo-500/10">
                            <i data-lucide="shield-check" class="size-5 text-indigo-400"></i>
                        </div>
                        <div class="min-w-0">
                            <p class="text-[9px] font-black text-indigo-300 uppercase tracking-widest mb-1">System Status</p>
                            <p class="text-[10px] text-slate-400 font-medium leading-relaxed">Multi-vendor marketplace running on MariaDB 10.4 with PDO connections.</p>
                            <div class="flex items-center gap-3 mt-3">
                                <span class="flex items-center gap-1 text-[8px] font-bold text-emerald-400/70">
                                    <span class="size-1.5 bg-emerald-500 rounded-full animate-pulse"></span>
                                    All Systems Operational
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </main>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof lucide !== 'undefined') lucide.createIcons();

        // Re-apply saved sidebar state
        const isCollapsed = localStorage.getItem('adminSidebarCollapsed') === 'true';
        if (isCollapsed) {
            document.getElementById('admin-sidebar')?.classList.add('collapsed');
            document.getElementById('admin-content')?.classList.add('sidebar-collapsed');
        }
    });
</script>

</body>
</html>
