<?php
// src/views/order.php
require_once __DIR__ . '/../includes/db.php';

$order_id = $_GET['id'] ?? '';

if (!$order_id) {
    header("Location: /account");
    exit;
}

// Access Control Logic
$user_id = $_SESSION['user_id'] ?? null;
$isGuestSessionOrder = isset($_SESSION['last_orders']) && in_array($order_id, $_SESSION['last_orders']);

if (!$user_id && !$isGuestSessionOrder) {
    header("Location: /login?redirect=/order/" . urlencode($order_id));
    exit;
}

try {
    // Fetch Order + Address + Store
    $stmt = db()->prepare("SELECT o.*, s.name as store_name, s.logo as store_logo, 
                                  a.name as addr_name, a.street, a.city, a.phone
                           FROM orders o 
                           JOIN stores s ON o.store_id = s.id
                           LEFT JOIN addresses a ON o.address_id = a.id
                           WHERE o.id = ?");
    $stmt->execute([$order_id]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        header("Location: /account");
        exit;
    }

    // Ownership Control: Owner OR Admin OR Store Owner OR Guest who just bought
    $isOwner = ($user_id && $order['user_id'] === $user_id) || (!$order['user_id'] && $isGuestSessionOrder);
    $isAdmin = ($_SESSION['user_role'] ?? '') === 'ADMIN';
    
    // Check if current user is the owner of the store that belongs to this order
    $isStoreOwner = false;
    if (($_SESSION['user_role'] ?? '') === 'FARMER') {
        $stmt_store = db()->prepare("SELECT id FROM stores WHERE user_id = ? AND id = ?");
        $stmt_store->execute([$user_id, $order['store_id']]);
        if ($stmt_store->fetch()) {
            $isStoreOwner = true;
        }
    }

    if (!$isOwner && !$isAdmin && !$isStoreOwner) {
        header("Location: /account");
        exit;
    }

    // Handle Status Update
    $updateMessage = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
        if ($isAdmin || $isStoreOwner) {
            $newStatus = $_POST['status'] ?? '';
            $validStatuses = ['ORDER_PLACED', 'PROCESSING', 'SHIPPED', 'DELIVERED', 'CANCELLED'];
            
            if (in_array($newStatus, $validStatuses)) {
                $stmt_update = db()->prepare("UPDATE orders SET status = ? WHERE id = ?");
                if ($stmt_update->execute([$newStatus, $order_id])) {
                    $order['status'] = $newStatus; // update local variable
                    $updateMessage = "Status updated successfully!";
                }
            }
        }
    }

    // Fetch Items
    $stmt_items = db()->prepare("SELECT oi.*, p.name as product_name, p.images 
                                 FROM order_items oi 
                                 JOIN products p ON oi.product_id = p.id 
                                 WHERE oi.order_id = ?");
    $stmt_items->execute([$order_id]);
    $items = $stmt_items->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}

$statusMap = [
    'ORDER_PLACED' => ['label' => 'PLACED', 'color' => 'bg-amber-50 text-amber-600 border-amber-100', 'dot' => 'bg-amber-500'],
    'PROCESSING'   => ['label' => 'PROCESSING',  'color' => 'bg-indigo-50 text-indigo-600 border-indigo-100', 'dot' => 'bg-indigo-500'],
    'SHIPPED'      => ['label' => 'SHIPPED',   'color' => 'bg-blue-50 text-blue-600 border-blue-100', 'dot' => 'bg-blue-500'],
    'DELIVERED'    => ['label' => 'DELIVERED', 'color' => 'bg-emerald-50 text-emerald-600 border-emerald-100', 'dot' => 'bg-emerald-500'],
    'CANCELLED'    => ['label' => 'CANCELLED', 'color' => 'bg-red-50 text-red-600 border-red-100', 'dot' => 'bg-red-500'],
];
$statusInfo = $statusMap[$order['status']] ?? ['label' => $order['status'], 'color' => 'bg-slate-50 text-slate-500 border-slate-100', 'dot' => 'bg-slate-500'];

$isModal = isset($_GET['modal']) && $_GET['modal'] === 'true';

if (!$isModal) {
    require_once __DIR__ . '/../includes/header.php';
}
?>

<?php if ($isModal): ?>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&display=swap" rel="stylesheet">
<?php endif; ?>

<style>
    .fade-in { animation: fadeInUp 0.4s ease-out both; }
    .fade-in-d1 { animation: fadeInUp 0.4s ease-out 0.06s both; }
    .fade-in-d2 { animation: fadeInUp 0.4s ease-out 0.12s both; }
    .fade-in-d3 { animation: fadeInUp 0.4s ease-out 0.18s both; }
    .fade-in-d4 { animation: fadeInUp 0.4s ease-out 0.24s both; }
    @keyframes fadeInUp { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
</style>

<?php if ($isModal): ?>
    <!-- Modal Version -->
    <div class="p-6 w-full">
        <div class="flex items-center gap-3 mb-5 pb-4 border-b border-slate-100">
            <div class="size-9 bg-indigo-50 rounded-xl flex items-center justify-center border border-indigo-100">
                <i data-lucide="shopping-bag" class="size-4 text-indigo-600"></i>
            </div>
            <div class="min-w-0">
                <p class="text-[8px] font-black text-indigo-500 uppercase tracking-widest leading-none mb-0.5">Order Details</p>
                <h3 class="text-sm font-black text-slate-800 tracking-tight truncate">#<?php echo substr($order['id'], 0, 8); ?></h3>
            </div>
            <span class="ml-auto inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[8px] font-black uppercase tracking-wider border <?php echo $statusInfo['color']; ?>">
                <span class="size-1.5 rounded-full <?php echo $statusInfo['dot']; ?>"></span>
                <?php echo $statusInfo['label']; ?>
            </span>
        </div>

        <?php if ($isAdmin || $isStoreOwner): ?>
        <form method="POST" action="/order/<?php echo htmlspecialchars($order['id']); ?>?modal=true" data-order-id="<?php echo htmlspecialchars($order['id']); ?>" class="status-update-form mb-5 bg-slate-50 border border-slate-100 p-3 rounded-xl flex gap-2">
            <input type="hidden" name="action" value="update_status">
            <select name="status" class="w-full bg-white border border-slate-200 rounded-lg px-3 py-2 text-[9px] font-bold text-slate-700 uppercase tracking-widest focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                <?php foreach ($statusMap as $key => $val): ?>
                    <option value="<?php echo htmlspecialchars($key); ?>" <?php echo $order['status'] === $key ? 'selected' : ''; ?>><?php echo htmlspecialchars($val['label']); ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="bg-gradient-to-r from-indigo-500 to-indigo-600 hover:from-indigo-600 hover:to-indigo-700 text-white px-4 rounded-lg text-[9px] font-black uppercase tracking-widest shadow-sm transition-all">
                Update
            </button>
        </form>
        <?php endif; ?>

        <div class="space-y-4">
            <!-- Items -->
            <div>
                <h2 class="text-[8px] font-black text-slate-400 uppercase tracking-widest mb-2 flex items-center gap-1.5 ml-1">
                    <i data-lucide="package" class="size-3"></i> Items
                </h2>
                <div class="space-y-2">
                    <?php foreach ($items as $item): 
                        $imgs = json_decode($item['images'], true);
                        $img = !empty($imgs) ? $imgs[0] : '/assets/placeholder-product.png';
                    ?>
                    <div class="flex items-center gap-3 p-3 bg-slate-50 border border-slate-100 rounded-xl">
                        <div class="size-10 bg-white rounded-lg flex items-center justify-center p-1 shrink-0 border border-slate-100 shadow-sm">
                            <img src="<?php echo htmlspecialchars($img); ?>" class="size-full object-contain">
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-[7px] font-black text-indigo-500 uppercase tracking-widest leading-none mb-0.5"><?php echo htmlspecialchars($order['store_name']); ?></p>
                            <h4 class="text-[11px] font-bold text-slate-800 leading-tight truncate"><?php echo htmlspecialchars($item['product_name']); ?></h4>
                            <p class="text-[8px] text-slate-500 font-medium mt-0.5">Qty: <?php echo $item['quantity']; ?></p>
                        </div>
                        <div class="text-right">
                            <p class="text-[11px] font-black text-slate-900 tracking-tighter">UGX <?php echo number_format($item['price'] * $item['quantity'], 0); ?></p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Summary -->
            <div class="bg-slate-50 rounded-xl p-3 border border-slate-100 space-y-1">
                <div class="flex justify-between text-[8px] font-bold text-slate-500">
                    <span class="uppercase tracking-widest">Subtotal</span>
                    <span>UGX <?php echo number_format($order['total'], 0); ?></span>
                </div>
                <div class="flex justify-between text-xs font-black text-slate-800 border-t border-slate-200 pt-2 mt-2">
                    <span class="uppercase tracking-widest">Total</span>
                    <span>UGX <?php echo number_format($order['total'], 0); ?></span>
                </div>
            </div>

            <!-- Details -->
            <div>
                <h2 class="text-[8px] font-black text-slate-400 uppercase tracking-widest mb-2 flex items-center gap-1.5 ml-1">
                    <i data-lucide="map-pin" class="size-3"></i> Details
                </h2>
                <div class="bg-slate-50 border border-slate-100 rounded-xl p-3 space-y-3">
                    <div>
                        <p class="text-[7px] font-black text-slate-400 uppercase tracking-widest mb-0.5">Recipient</p>
                        <p class="text-[11px] font-bold text-slate-800"><?php echo htmlspecialchars($order['addr_name'] ?? 'N/A'); ?></p>
                        <p class="text-[10px] text-slate-500"><?php echo htmlspecialchars($order['phone'] ?? 'N/A'); ?></p>
                    </div>
                    <div>
                        <p class="text-[7px] font-black text-slate-400 uppercase tracking-widest mb-0.5">Address</p>
                        <p class="text-[11px] font-medium text-slate-700"><?php echo htmlspecialchars($order['street'] ?? 'N/A'); ?>, <?php echo htmlspecialchars($order['city'] ?? 'N/A'); ?></p>
                    </div>
                    <div class="pt-2 border-t border-slate-200 flex items-center justify-between">
                        <span class="text-[7px] font-black text-slate-400 uppercase tracking-widest">Payment</span>
                        <span class="text-[10px] font-black text-slate-800 uppercase italic tracking-widest"><?php echo htmlspecialchars($order['payment_method']); ?></span>
                    </div>
                </div>
            </div>

            <div class="pt-2">
                <button class="close-modal-footer w-full bg-gradient-to-r from-indigo-500 to-indigo-600 text-white py-3 rounded-xl font-black text-[10px] uppercase tracking-widest transition-all hover:-translate-y-0.5 active:translate-y-0 shadow-lg shadow-indigo-200/40">
                    Close Details
                </button>
            </div>
            <script>
                (function() {
                    // Standalone mode fallback (not inside admin/farmer page via innerHTML)
                    if (typeof openModal !== 'function') {
                        var closeBtn = document.querySelector('.close-modal-footer');
                        if (closeBtn) closeBtn.onclick = function() { window.history.back(); };
                    }
                })();
            </script>
        </div>
    </div>
<?php else: ?>
    <!-- Full Page Version -->
    <section class="relative overflow-hidden bg-gradient-to-br from-stone-950 via-slate-900 to-stone-950">
        <div class="absolute inset-0 pointer-events-none">
            <div class="absolute -top-32 -left-32 size-[500px] bg-indigo-500/10 rounded-full blur-[180px] animate-pulse"></div>
            <div class="absolute top-1/3 -right-32 size-[400px] bg-emerald-500/8 rounded-full blur-[160px] animate-pulse" style="animation-delay: 2s"></div>
            <div class="absolute -bottom-32 left-1/3 size-[300px] bg-amber-500/8 rounded-full blur-[140px] animate-pulse" style="animation-delay: 4s"></div>
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 25% 25%, white 1px, transparent 1px); background-size: 40px 40px;"></div>
        </div>
        <div class="relative z-10 max-w-3xl mx-auto px-6 py-16 md:py-20">
            <div class="fade-in text-center">
                <a href="/dashboard" class="inline-flex items-center gap-1.5 text-[9px] font-black text-white/40 hover:text-white/70 uppercase tracking-widest transition-colors mb-6">
                    <i data-lucide="arrow-left" class="size-3"></i>
                    Back to Orders
                </a>
                <div class="inline-flex items-center gap-2 px-4 py-1.5 bg-white/5 border border-white/10 rounded-full backdrop-blur-md mb-5">
                    <span class="size-1.5 bg-indigo-400 rounded-full animate-ping"></span>
                    <span class="text-[9px] font-black text-white/50 uppercase tracking-[0.25em]">Order Details</span>
                </div>
                <h1 class="text-2xl md:text-4xl font-black text-white tracking-tight leading-tight">
                    Order #<?php echo substr($order['id'], 0, 8); ?>
                </h1>
                <p class="text-sm text-slate-400 mt-2 font-medium"><?php echo date('M d, Y', strtotime($order['created_at'])); ?></p>
                <div class="mt-4">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-[9px] font-black uppercase tracking-wider border <?php echo $statusInfo['color']; ?>">
                        <span class="size-1.5 rounded-full <?php echo $statusInfo['dot']; ?> animate-pulse"></span>
                        <?php echo $statusInfo['label']; ?>
                    </span>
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
        <div class="max-w-3xl mx-auto px-6 -mt-6 relative z-20">

            <?php if ($updateMessage): ?>
                <div class="fade-in mb-5 p-3.5 bg-emerald-50 border border-emerald-200 rounded-xl text-emerald-700 text-[10px] font-black uppercase tracking-widest shadow-sm flex items-center gap-2.5">
                    <div class="size-6 bg-emerald-100 rounded-lg flex items-center justify-center shrink-0"><i data-lucide="check" class="size-3 text-emerald-600"></i></div>
                    <?php echo htmlspecialchars($updateMessage); ?>
                </div>
            <?php endif; ?>

            <div class="fade-in bg-white rounded-2xl border border-slate-200/60 p-6 shadow-sm">
                <!-- Store Header -->
                <div class="flex items-center gap-3 mb-6 pb-4 border-b border-slate-100">
                    <div class="size-11 bg-slate-50 rounded-xl overflow-hidden flex items-center justify-center border border-slate-100 shrink-0">
                        <?php if ($order['store_logo']): ?>
                            <img src="<?php echo htmlspecialchars($order['store_logo']); ?>" class="w-full h-full object-cover">
                        <?php else: ?>
                            <i data-lucide="store" class="size-5 text-slate-300"></i>
                        <?php endif; ?>
                    </div>
                    <div>
                        <p class="text-[8px] font-black text-indigo-500 uppercase tracking-widest leading-none mb-0.5">Store</p>
                        <h3 class="text-sm font-black text-slate-800 tracking-tight"><?php echo htmlspecialchars($order['store_name']); ?></h3>
                    </div>
                    <div class="ml-auto text-right">
                        <p class="text-[7px] font-black text-slate-300 uppercase tracking-widest">Transaction</p>
                        <p class="text-[10px] font-bold text-indigo-500 tracking-tight">#<?php echo substr($order['transaction_id'], 0, 8); ?></p>
                    </div>
                </div>

                <!-- Status Update (Admin/Store Owner) -->
                <?php if ($isAdmin || $isStoreOwner): ?>
                <form method="POST" action="/order/<?php echo htmlspecialchars($order['id']); ?>" class="mb-6 bg-slate-50 border border-slate-100 p-3 rounded-xl flex gap-2">
                    <input type="hidden" name="action" value="update_status">
                    <select name="status" class="w-full bg-white border border-slate-200 rounded-lg px-3 py-2.5 text-[9px] font-bold text-slate-700 uppercase tracking-widest focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                        <?php foreach ($statusMap as $key => $val): ?>
                            <option value="<?php echo htmlspecialchars($key); ?>" <?php echo $order['status'] === $key ? 'selected' : ''; ?>><?php echo htmlspecialchars($val['label']); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="bg-gradient-to-r from-indigo-500 to-indigo-600 hover:from-indigo-600 hover:to-indigo-700 text-white px-5 rounded-lg text-[9px] font-black uppercase tracking-widest shadow-sm transition-all hover:-translate-y-0.5 active:translate-y-0">
                        Update
                    </button>
                </form>
                <?php endif; ?>

                <!-- Items -->
                <div class="mb-6">
                    <h2 class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-3 flex items-center gap-1.5 ml-1">
                        <i data-lucide="package" class="size-3"></i> Items (<?php echo count($items); ?>)
                    </h2>
                    <div class="space-y-3">
                        <?php foreach ($items as $i => $item): 
                            $imgs = json_decode($item['images'], true);
                            $img = !empty($imgs) ? $imgs[0] : '/assets/placeholder-product.png';
                            $itemDelay = $i === 0 ? '' : ($i <= 3 ? '-d' . $i : '');
                        ?>
                        <div class="fade-in<?php echo $itemDelay; ?> flex items-center gap-4 p-3.5 bg-slate-50 border border-slate-100 rounded-xl hover:bg-white hover:border-slate-200 transition-all">
                            <div class="size-12 bg-white rounded-xl flex items-center justify-center p-1 shrink-0 border border-slate-100 shadow-sm">
                                <img src="<?php echo htmlspecialchars($img); ?>" class="size-full object-contain">
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-[7px] font-black text-indigo-500 uppercase tracking-widest leading-none mb-0.5"><?php echo htmlspecialchars($order['store_name']); ?></p>
                                <h4 class="text-sm font-bold text-slate-800 leading-tight truncate"><?php echo htmlspecialchars($item['product_name']); ?></h4>
                                <p class="text-[9px] text-slate-500 font-medium mt-0.5">Qty: <?php echo $item['quantity']; ?> × UGX <?php echo number_format($item['price'], 0); ?></p>
                            </div>
                            <div class="text-right shrink-0">
                                <p class="text-sm font-black text-slate-900 tracking-tighter">UGX <?php echo number_format($item['price'] * $item['quantity'], 0); ?></p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Summary & Details Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Summary -->
                    <div class="bg-slate-50 rounded-xl p-4 border border-slate-100">
                        <h2 class="text-[8px] font-black text-slate-400 uppercase tracking-widest mb-3 flex items-center gap-1.5">
                            <i data-lucide="receipt" class="size-3"></i> Payment Summary
                        </h2>
                        <div class="space-y-2">
                            <div class="flex justify-between text-[9px] font-bold text-slate-500">
                                <span class="uppercase tracking-widest">Subtotal</span>
                                <span>UGX <?php echo number_format($order['total'], 0); ?></span>
                            </div>
                            <div class="flex justify-between text-[9px] font-bold text-emerald-600">
                                <span class="uppercase tracking-widest">Delivery</span>
                                <span>Free</span>
                            </div>
                            <div class="flex justify-between text-sm font-black text-slate-800 border-t border-slate-200 pt-2 mt-2">
                                <span class="uppercase tracking-widest">Total</span>
                                <span>UGX <?php echo number_format($order['total'], 0); ?></span>
                            </div>
                            <div class="flex justify-between text-[8px] font-bold text-indigo-500 pt-1">
                                <span class="uppercase tracking-widest">Payment</span>
                                <span><?php echo htmlspecialchars($order['payment_method']); ?></span>
                            </div>
                        </div>
                    </div>

                    <!-- Delivery Details -->
                    <div class="bg-slate-50 rounded-xl p-4 border border-slate-100">
                        <h2 class="text-[8px] font-black text-slate-400 uppercase tracking-widest mb-3 flex items-center gap-1.5">
                            <i data-lucide="map-pin" class="size-3"></i> Delivery Details
                        </h2>
                        <div class="space-y-3">
                            <div>
                                <p class="text-[7px] font-black text-slate-400 uppercase tracking-widest mb-0.5">Recipient</p>
                                <p class="text-[11px] font-bold text-slate-800"><?php echo htmlspecialchars($order['addr_name'] ?? 'N/A'); ?></p>
                                <p class="text-[10px] text-slate-500"><?php echo htmlspecialchars($order['phone'] ?? 'N/A'); ?></p>
                            </div>
                            <div>
                                <p class="text-[7px] font-black text-slate-400 uppercase tracking-widest mb-0.5">Address</p>
                                <p class="text-[11px] font-medium text-slate-700"><?php echo htmlspecialchars($order['street'] ?? 'N/A'); ?>, <?php echo htmlspecialchars($order['city'] ?? 'N/A'); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-6 text-center fade-in-d3">
                <a href="/dashboard" class="inline-flex items-center gap-2 text-[10px] font-black text-slate-400 hover:text-indigo-500 uppercase tracking-widest transition-colors">
                    <i data-lucide="arrow-left" class="size-3.5"></i>
                    Back to All Orders
                </a>
            </div>
        </div>
    </section>
<?php endif; ?>

<script>
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
</script>

<?php 
if (!$isModal) {
    require_once __DIR__ . '/../includes/footer.php'; 
}
?>
