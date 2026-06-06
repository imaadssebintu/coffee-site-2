<?php
// src/views/dashboard.php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';

// Guard: Must be logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: /login?redirect=/dashboard");
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch orders (both user-linked and guest session orders won't appear here, only logged-in)
try {
    $stmt = db()->prepare("SELECT o.*, s.name as store_name, s.logo as store_logo, a.city
                           FROM orders o 
                           JOIN stores s ON o.store_id = s.id
                           LEFT JOIN addresses a ON o.address_id = a.id
                           WHERE o.user_id = ? 
                           ORDER BY o.created_at DESC");
    $stmt->execute([$user_id]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $orders = [];
}

// Stats
$totalOrders    = count($orders);
$totalSpent     = array_sum(array_column($orders, 'total'));
$delivered      = count(array_filter($orders, fn($o) => $o['status'] === 'DELIVERED'));
$pending        = count(array_filter($orders, fn($o) => in_array($o['status'], ['ORDER_PLACED', 'PROCESSING'])));
$recentOrders   = array_slice($orders, 0, 5);

require_once __DIR__ . '/../includes/header.php';
?>

<style>
    .fade-in { animation: fadeInUp 0.4s ease-out both; }
    .fade-in-d1 { animation: fadeInUp 0.4s ease-out 0.06s both; }
    .fade-in-d2 { animation: fadeInUp 0.4s ease-out 0.12s both; }
    .fade-in-d3 { animation: fadeInUp 0.4s ease-out 0.18s both; }
    .fade-in-d4 { animation: fadeInUp 0.4s ease-out 0.24s both; }
    @keyframes fadeInUp { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
    .table-row { transition: all 0.2s ease; }
    .table-row:hover { background: rgba(99, 102, 241, 0.02); }
</style>

<!-- Hero -->
<section class="relative overflow-hidden bg-gradient-to-br from-stone-950 via-slate-900 to-stone-950">
    <div class="absolute inset-0 pointer-events-none">
        <div class="absolute -top-32 -left-32 size-[500px] bg-indigo-500/10 rounded-full blur-[180px] animate-pulse"></div>
        <div class="absolute top-1/3 -right-32 size-[400px] bg-emerald-500/8 rounded-full blur-[160px] animate-pulse" style="animation-delay: 2s"></div>
        <div class="absolute -bottom-32 left-1/3 size-[300px] bg-amber-500/8 rounded-full blur-[140px] animate-pulse" style="animation-delay: 4s"></div>
        <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 25% 25%, white 1px, transparent 1px); background-size: 40px 40px;"></div>
    </div>
    <div class="relative z-10 max-w-6xl mx-auto px-6 py-20 md:py-24">
        <div class="fade-in flex flex-col sm:flex-row sm:items-center justify-between gap-6">
            <div>
                <div class="inline-flex items-center gap-2 px-4 py-1.5 bg-white/5 border border-white/10 rounded-full backdrop-blur-md mb-5">
                    <span class="size-1.5 bg-indigo-400 rounded-full animate-ping"></span>
                    <span class="text-[9px] font-black text-white/50 uppercase tracking-[0.25em]">Welcome back</span>
                </div>
                <h1 class="text-3xl md:text-5xl font-black text-white tracking-tight leading-tight">
                    <?php echo htmlspecialchars(explode(' ', $_SESSION['user_name'])[0]); ?><br>
                    <span class="text-transparent bg-clip-text bg-gradient-to-r from-indigo-400 to-emerald-400">Your Coffee Journey</span>
                </h1>
            </div>
            <div class="flex items-center gap-3 shrink-0">
                <a href="/shop" class="flex items-center gap-2 px-5 py-3 bg-gradient-to-r from-emerald-500 to-emerald-600 text-white rounded-xl text-[10px] font-black uppercase tracking-widest transition-all hover:-translate-y-0.5 active:translate-y-0 shadow-lg shadow-emerald-900/30">
                    <i data-lucide="shopping-bag" class="size-4"></i>
                    Shop Now
                </a>
                <a href="/account" class="flex items-center gap-2 px-5 py-3 bg-white/10 border border-white/10 text-white/80 rounded-xl text-[10px] font-black uppercase tracking-widest transition-all hover:bg-white/20 hover:text-white">
                    <i data-lucide="settings" class="size-4"></i>
                    Settings
                </a>
            </div>
        </div>
    </div>
    <div class="relative z-10 -mb-1">
        <svg viewBox="0 0 1440 60" preserveAspectRatio="none" class="w-full h-auto">
            <path d="M0,30 C360,60 1080,0 1440,30 L1440,60 L0,60 Z" fill="#f8fafc"></path>
        </svg>
    </div>
</section>

<section class="bg-slate-50 pb-12">
    <div class="max-w-6xl mx-auto px-6 -mt-6 relative z-20">

        <!-- Stats Row -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
            <?php
            $stats = [
                ['label' => 'Total Orders',   'value' => $totalOrders,                          'icon' => 'package',      'color' => 'bg-indigo-50 text-indigo-600',  'delay' => ''],
                ['label' => 'Delivered',       'value' => $delivered,                             'icon' => 'check-circle', 'color' => 'bg-emerald-50 text-emerald-600','delay' => '-d1'],
                ['label' => 'Pending',         'value' => $pending,                               'icon' => 'clock',        'color' => 'bg-amber-50 text-amber-600',    'delay' => '-d2'],
                ['label' => 'Total Spent',     'value' => 'UGX ' . number_format($totalSpent, 0), 'icon' => 'wallet',       'color' => 'bg-rose-50 text-rose-600',      'delay' => '-d3'],
            ];
            foreach ($stats as $stat): ?>
            <div class="fade-in<?php echo $stat['delay']; ?> bg-white rounded-2xl border border-slate-200/60 p-5 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <div class="size-9 <?php echo $stat['color']; ?> rounded-xl flex items-center justify-center border border-white/50">
                        <i data-lucide="<?php echo $stat['icon']; ?>" class="size-4"></i>
                    </div>
                    <div class="size-2 <?php echo str_replace(['bg-', 'text-'], ['bg-', ''], explode(' ', $stat['color'])[0]); ?> rounded-full opacity-30"></div>
                </div>
                <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-1"><?php echo $stat['label']; ?></p>
                <p class="text-xl font-black text-slate-800 tracking-tighter leading-none"><?php echo $stat['value']; ?></p>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            <!-- Orders List (2/3 width) -->
            <div class="lg:col-span-2 space-y-4">
                <div class="fade-in flex items-center justify-between px-1">
                    <h2 class="text-[10px] font-black text-slate-400 uppercase tracking-widest flex items-center gap-2">
                        <i data-lucide="receipt" class="size-3.5"></i>
                        My Orders
                    </h2>
                    <span class="text-[8px] font-black bg-white px-2.5 py-1 rounded-lg text-indigo-500 border border-slate-200 uppercase tracking-widest shadow-sm"><?php echo $totalOrders; ?> total</span>
                </div>

                <?php if (empty($orders)): ?>
                    <div class="fade-in-d1 bg-white rounded-2xl border border-dashed border-slate-200 p-16 text-center shadow-sm">
                        <div class="size-14 bg-slate-50 rounded-2xl flex items-center justify-center mx-auto mb-4 border border-slate-100">
                            <i data-lucide="package-search" class="size-6 text-slate-300"></i>
                        </div>
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">No orders yet</p>
                        <p class="text-xs text-slate-400 mb-6">Your purchase history will appear here.</p>
                        <a href="/shop" class="inline-flex items-center gap-2 bg-gradient-to-r from-emerald-500 to-emerald-600 text-white px-6 py-2.5 rounded-xl font-black text-[10px] uppercase tracking-widest transition-all hover:-translate-y-0.5 active:translate-y-0 shadow-lg shadow-emerald-200/40">
                            <i data-lucide="shopping-bag" class="size-3.5"></i>
                            Start Shopping
                        </a>
                    </div>
                <?php else: ?>
                    <div class="space-y-4" id="orders-list">
                        <?php 
                        $currentTx = null;
                        $orderIdx = 0;
                        foreach ($orders as $o):
                            $statusMap = [
                                'ORDER_PLACED' => ['label' => 'Placed',     'color' => 'bg-amber-50 text-amber-600 border-amber-100',    'dot' => 'bg-amber-500'],
                                'PROCESSING'   => ['label' => 'Processing', 'color' => 'bg-indigo-50 text-indigo-600 border-indigo-100',  'dot' => 'bg-indigo-500'],
                                'SHIPPED'      => ['label' => 'Shipped',    'color' => 'bg-blue-50 text-blue-600 border-blue-100',       'dot' => 'bg-blue-500'],
                                'DELIVERED'    => ['label' => 'Delivered',  'color' => 'bg-emerald-50 text-emerald-600 border-emerald-100','dot' => 'bg-emerald-500'],
                            ];
                            $s = $statusMap[$o['status']] ?? ['label' => $o['status'], 'color' => 'bg-slate-50 text-slate-500 border-slate-100', 'dot' => 'bg-slate-500'];
                            $orderDelay = $orderIdx <= 4 ? ($orderIdx === 0 ? '' : '-d' . $orderIdx) : '';
                            $orderIdx++;
                            
                            // Transaction Header
                            if ($currentTx !== $o['transaction_id']):
                                $currentTx = $o['transaction_id'];
                        ?>
                            <div class="flex items-center gap-2 px-1 pt-1 fade-in<?php echo $orderDelay; ?>">
                                <div class="h-px flex-1 bg-slate-200/60"></div>
                                <span class="text-[8px] font-black text-slate-300 uppercase tracking-[0.2em]">Purchase #<?php echo substr($o['transaction_id'], 0, 8); ?></span>
                                <div class="h-px flex-1 bg-slate-200/60"></div>
                            </div>
                        <?php endif; ?>

                        <div class="fade-in<?php echo $orderDelay; ?> bg-white rounded-2xl border border-slate-200/60 shadow-sm table-row border-l-[3px] <?php 
                            $colorParts = explode(' ', $s['color']);
                            $borderColor = $colorParts[2] ?? 'border-slate-200';
                            echo $borderColor;
                        ?>" data-search="<?php echo strtolower($o['id'] . ' ' . ($o['store_name'] ?? '') . ' ' . $o['status']); ?>">
                            <!-- Top row: Logo + Info + Chevron -->
                            <div class="flex items-center justify-between gap-3 px-4 pt-4">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="size-10 bg-slate-50 rounded-xl border border-slate-100 flex items-center justify-center overflow-hidden shrink-0">
                                        <?php if ($o['store_logo']): ?>
                                            <img src="<?php echo htmlspecialchars($o['store_logo']); ?>" class="w-full h-full object-cover">
                                        <?php else: ?>
                                            <i data-lucide="store" class="size-4 text-slate-300"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-[7px] font-black text-indigo-500 uppercase tracking-widest leading-none mb-0.5"><?php echo htmlspecialchars($o['store_name']); ?></p>
                                        <h4 class="text-xs font-black text-slate-800 leading-tight">Order #<?php echo substr($o['id'], 0, 8); ?></h4>
                                        <p class="text-[8px] text-slate-400 mt-0.5"><?php echo date('M d, Y', strtotime($o['created_at'])); ?> · <?php echo htmlspecialchars($o['city'] ?? ''); ?></p>
                                    </div>
                                </div>
                                <a href="/order/<?php echo htmlspecialchars($o['id']); ?>" class="size-8 bg-white border border-slate-200 rounded-lg flex items-center justify-center text-slate-400 hover:text-indigo-500 hover:border-indigo-200 hover:bg-indigo-50 transition-all shadow-sm shrink-0">
                                    <i data-lucide="chevron-right" class="size-4"></i>
                                </a>
                            </div>
                            <!-- Bottom row: Status + Total -->
                            <div class="flex items-center justify-between px-4 pb-4 pt-3 mt-3 border-t border-slate-100">
                                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-[9px] font-black uppercase tracking-wider border <?php echo $s['color']; ?>">
                                    <span class="size-1.5 rounded-full <?php echo $s['dot']; ?> inline-block"></span>
                                    <?php echo $s['label']; ?>
                                </span>
                                <div class="text-right">
                                    <p class="text-[7px] font-black text-slate-300 uppercase tracking-widest leading-none mb-0.5">Total</p>
                                    <p class="text-sm font-black text-slate-800 tracking-tighter">UGX <?php echo number_format($o['total'], 0); ?></p>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Right Panel (1/3 width) -->
            <div class="space-y-4">

                <!-- Profile Card -->
                <div class="fade-in-d2 bg-white rounded-2xl border border-slate-200/60 p-5 shadow-sm">
                    <div class="flex items-center gap-3 mb-5">
                        <div class="size-12 bg-gradient-to-br from-indigo-500 to-indigo-700 rounded-xl flex items-center justify-center text-white text-lg font-black shadow-lg shadow-indigo-200/40 ring-2 ring-white/80">
                            <?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?>
                        </div>
                        <div class="min-w-0">
                            <p class="text-sm font-black text-slate-800 leading-tight truncate"><?php echo htmlspecialchars($_SESSION['user_name']); ?></p>
                            <p class="text-[8px] font-bold text-slate-400 truncate max-w-[160px]"><?php echo htmlspecialchars($_SESSION['user_email']); ?></p>
                        </div>
                    </div>
                    <a href="/account" class="flex items-center justify-between w-full bg-slate-50 hover:bg-indigo-50 border border-slate-100 hover:border-indigo-200 rounded-xl px-4 py-3 text-[10px] font-black text-slate-600 hover:text-indigo-600 transition-all group">
                        <span class="uppercase tracking-widest">Edit Profile</span>
                        <i data-lucide="arrow-right" class="size-3.5 group-hover:translate-x-1 transition-transform"></i>
                    </a>
                </div>

                <!-- Quick Links -->
                <div class="fade-in-d3 bg-white rounded-2xl border border-slate-200/60 p-5 shadow-sm">
                    <h3 class="text-[8px] font-black text-slate-400 uppercase tracking-widest mb-4">Quick Links</h3>
                    <div class="space-y-1">
                        <?php
                        $links = [
                            ['/shop',             'shopping-bag',     'Browse Coffee',    'text-emerald-600'],
                            ['/cart',             'shopping-cart',    'View Cart',        'text-indigo-600'],
                            ['/account',          'user',             'Account Settings', 'text-slate-600'],
                            ['/become-farmer',    'store',            'Sell Coffee',      'text-amber-600'],
                        ];
                        foreach ($links as [$href, $icon, $label, $color]):
                        ?>
                        <a href="<?php echo $href; ?>" class="flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-slate-50 transition-all group">
                            <div class="size-7 bg-slate-50 rounded-lg flex items-center justify-center <?php echo $color; ?> group-hover:bg-white transition-all">
                                <i data-lucide="<?php echo $icon; ?>" class="size-3.5"></i>
                            </div>
                            <span class="text-xs font-bold text-slate-600 group-hover:text-slate-900 transition-colors"><?php echo $label; ?></span>
                            <i data-lucide="chevron-right" class="size-3 text-slate-300 ml-auto group-hover:text-slate-500 group-hover:translate-x-0.5 transition-all"></i>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Order Progress Summary -->
                <?php if ($totalOrders > 0): ?>
                <div class="fade-in-d4 bg-gradient-to-br from-indigo-600 to-indigo-800 rounded-2xl p-6 text-white shadow-xl shadow-indigo-200/40 relative overflow-hidden">
                    <div class="absolute -top-6 -right-6 size-24 bg-white/5 rounded-full"></div>
                    <div class="absolute -bottom-4 -left-4 size-16 bg-white/5 rounded-full"></div>
                    <div class="relative">
                        <p class="text-[8px] font-black text-indigo-200 uppercase tracking-[0.25em] mb-3">Your Journey</p>
                        <p class="text-3xl font-black italic tracking-tighter leading-none mb-1"><?php echo $delivered; ?></p>
                        <p class="text-[9px] font-black text-indigo-200 uppercase tracking-widest">Orders Delivered</p>
                        <div class="mt-4 h-2 bg-white/20 rounded-full overflow-hidden">
                            <div class="h-full bg-gradient-to-r from-emerald-400 to-emerald-300 rounded-full transition-all" style="width: <?php echo $totalOrders > 0 ? round(($delivered / $totalOrders) * 100) : 0; ?>%"></div>
                        </div>
                        <p class="text-[7px] font-black text-white/40 mt-1.5 uppercase tracking-widest"><?php echo $totalOrders > 0 ? round(($delivered / $totalOrders) * 100) : 0; ?>% completion rate</p>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<script>
    if (typeof lucide !== 'undefined') lucide.createIcons();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
