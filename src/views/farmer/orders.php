<?php
// src/views/farmer/orders.php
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
} catch (PDOException $e) {
    $store = null;
    $store_id = null;
}

if (!$store_id || ($store['status'] ?? '') !== 'approved') {
    header("Location: /farmer");
    exit;
}

// --- Handle Status Update ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $order_id = $_POST['order_id'] ?? '';
    $new_status = $_POST['status'] ?? '';
    if ($order_id && $new_status) {
        try {
            $stmt = db()->prepare("UPDATE orders SET status = ? WHERE id = ? AND store_id = ?");
            $stmt->execute([$new_status, $order_id, $store_id]);
            $message = "Order status updated successfully!";
        } catch (PDOException $e) {
            $error = "Failed to update status.";
        }
    }
}

// Fetch orders for THIS store
$orders = [];
if ($store_id) {
    $stmt = db()->prepare("SELECT o.*, a.name as customer_name, a.phone as customer_phone, a.city as customer_city
                           FROM orders o 
                           JOIN addresses a ON o.address_id = a.id
                           WHERE o.store_id = ? 
                           ORDER BY o.created_at DESC");
    $stmt->execute([$store_id]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Status counts
$status_counts = [];
foreach ($orders as $o) {
    $s = $o['status'] ?? 'ORDER_PLACED';
    $status_counts[$s] = ($status_counts[$s] ?? 0) + 1;
}
$total_orders = count($orders);

$statusColors = [
    'ORDER_PLACED' => ['bg' => 'bg-amber-50', 'text' => 'text-amber-600', 'dot' => 'bg-amber-500', 'border' => 'border-amber-100', 'badge' => 'bg-amber-50 text-amber-600 border-amber-100'],
    'PROCESSING'   => ['bg' => 'bg-indigo-50',  'text' => 'text-indigo-600',  'dot' => 'bg-indigo-500',  'border' => 'border-indigo-100',  'badge' => 'bg-indigo-50 text-indigo-600 border-indigo-100'],
    'SHIPPED'      => ['bg' => 'bg-blue-50',    'text' => 'text-blue-600',    'dot' => 'bg-blue-500',    'border' => 'border-blue-100',    'badge' => 'bg-blue-50 text-blue-600 border-blue-100'],
    'DELIVERED'    => ['bg' => 'bg-emerald-50', 'text' => 'text-emerald-600', 'dot' => 'bg-emerald-500', 'border' => 'border-emerald-100',  'badge' => 'bg-emerald-50 text-emerald-600 border-emerald-100'],
];

// Custom layout flags
$hide_nav    = true;
$hide_footer = true;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Orders — Coffee Connect</title>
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

        /* Modal animations */
        #order-modal { transition: opacity 0.25s ease; }
        #order-modal-container { transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1); }
        #order-modal.hidden { display: none; }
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
                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest">Orders</span>
            </nav>
            <h1 class="text-lg font-black text-slate-800 tracking-tight leading-none">Customer Orders</h1>
        </div>
        <div class="flex items-center gap-3">
            <div class="hidden sm:flex items-center bg-slate-100/70 border border-slate-200/60 px-3.5 py-2 rounded-xl text-xs text-slate-400 w-52 gap-2 hover:border-slate-300 transition-colors cursor-text">
                <i data-lucide="search" class="size-3.5 text-slate-400"></i>
                <input type="text" placeholder="Search orders..." id="table-search" oninput="filterTable()" class="bg-transparent border-none outline-none text-xs font-medium text-slate-700 placeholder:text-slate-400 w-full">
            </div>
            <div class="h-7 w-px bg-slate-200 mx-0.5"></div>
            <div class="size-9 bg-gradient-to-br from-indigo-500 to-indigo-700 rounded-xl flex items-center justify-center text-xs font-black text-white shadow-lg shadow-indigo-100 ring-2 ring-white">
                <?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?>
            </div>
        </div>
    </header>

    <!-- Page body -->
    <main class="px-4 lg:px-8 py-6 max-w-[1600px] mx-auto">

        <?php if ($message): ?>
            <div class="mb-6 p-4 bg-emerald-50 border border-emerald-200 rounded-2xl flex items-center gap-3 text-emerald-700 text-xs font-bold shadow-sm fade-in">
                <div class="size-7 bg-emerald-100 rounded-lg flex items-center justify-center shrink-0"><i data-lucide="check-circle" class="size-4 text-emerald-600"></i></div>
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-2xl flex items-center gap-3 text-red-700 text-xs font-bold shadow-sm fade-in">
                <div class="size-7 bg-red-100 rounded-lg flex items-center justify-center shrink-0"><i data-lucide="alert-circle" class="size-4 text-red-500"></i></div>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <!-- Quick Stats -->
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 mb-6">
            <div class="fade-in bg-white rounded-2xl border border-slate-200/60 p-4 shadow-sm">
                <div class="flex items-center gap-2 mb-2">
                    <div class="size-8 bg-indigo-50 rounded-xl flex items-center justify-center"><i data-lucide="shopping-cart" class="size-4 text-indigo-600"></i></div>
                    <span class="text-[8px] font-bold text-indigo-500 uppercase tracking-widest">Total</span>
                </div>
                <p class="text-2xl font-black text-slate-800"><?php echo number_format($total_orders); ?></p>
            </div>
            <div class="fade-in-d1 bg-white rounded-2xl border border-slate-200/60 p-4 shadow-sm">
                <div class="flex items-center gap-2 mb-2">
                    <div class="size-8 bg-amber-50 rounded-xl flex items-center justify-center"><i data-lucide="clock" class="size-4 text-amber-600"></i></div>
                    <span class="text-[8px] font-bold text-amber-500 uppercase tracking-widest">Pending</span>
                </div>
                <p class="text-2xl font-black text-slate-800"><?php echo number_format($status_counts['ORDER_PLACED'] ?? 0); ?></p>
            </div>
            <div class="fade-in-d2 bg-white rounded-2xl border border-slate-200/60 p-4 shadow-sm">
                <div class="flex items-center gap-2 mb-2">
                    <div class="size-8 bg-indigo-50 rounded-xl flex items-center justify-center"><i data-lucide="refresh-cw" class="size-4 text-indigo-600"></i></div>
                    <span class="text-[8px] font-bold text-indigo-500 uppercase tracking-widest">Processing</span>
                </div>
                <p class="text-2xl font-black text-slate-800"><?php echo number_format($status_counts['PROCESSING'] ?? 0); ?></p>
            </div>
            <div class="fade-in-d3 bg-white rounded-2xl border border-slate-200/60 p-4 shadow-sm">
                <div class="flex items-center gap-2 mb-2">
                    <div class="size-8 bg-blue-50 rounded-xl flex items-center justify-center"><i data-lucide="truck" class="size-4 text-blue-600"></i></div>
                    <span class="text-[8px] font-bold text-blue-500 uppercase tracking-widest">Shipped</span>
                </div>
                <p class="text-2xl font-black text-slate-800"><?php echo number_format($status_counts['SHIPPED'] ?? 0); ?></p>
            </div>
            <div class="fade-in-d4 bg-white rounded-2xl border border-slate-200/60 p-4 shadow-sm">
                <div class="flex items-center gap-2 mb-2">
                    <div class="size-8 bg-emerald-50 rounded-xl flex items-center justify-center"><i data-lucide="check-circle" class="size-4 text-emerald-600"></i></div>
                    <span class="text-[8px] font-bold text-emerald-500 uppercase tracking-widest">Delivered</span>
                </div>
                <p class="text-2xl font-black text-slate-800"><?php echo number_format($status_counts['DELIVERED'] ?? 0); ?></p>
            </div>
        </div>

        <!-- Orders List -->
        <div class="bg-white rounded-2xl border border-slate-200/60 shadow-sm overflow-hidden fade-in">

            <!-- Mobile View -->
            <div class="md:hidden divide-y divide-slate-100">
                <?php if (empty($orders)): ?>
                    <div class="px-6 py-16 text-center">
                        <div class="size-12 bg-slate-50 rounded-2xl flex items-center justify-center mx-auto mb-3 border border-slate-100">
                            <i data-lucide="shopping-bag" class="size-5 text-slate-300"></i>
                        </div>
                        <p class="text-xs font-bold text-slate-400">No orders found</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($orders as $order):
                        $status = $order['status'] ?? 'ORDER_PLACED';
                        $sc = $statusColors[$status] ?? ['badge' => 'bg-slate-50 text-slate-600 border-slate-100', 'dot' => 'bg-slate-500'];
                    ?>
                    <div class="p-4 space-y-2.5 hover:bg-slate-50/50 transition-colors">
                        <div class="flex justify-between items-start">
                            <div class="flex items-center gap-3">
                                <div class="size-9 bg-slate-100 rounded-xl flex items-center justify-center text-slate-500 font-bold text-xs border border-slate-100">
                                    <?php echo strtoupper(substr($order['customer_name'] ?? 'U', 0, 1)); ?>
                                </div>
                                <div>
                                    <p class="text-[11px] font-black text-slate-800 leading-tight">#<?php echo substr($order['id'], 0, 8); ?></p>
                                    <p class="text-[8px] text-slate-400 font-bold mt-0.5"><?php echo date('M d, Y', strtotime($order['created_at'])); ?></p>
                                </div>
                            </div>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[7px] font-black uppercase tracking-wider border <?php echo $sc['badge']; ?>">
                                <span class="size-1 rounded-full <?php echo $sc['dot']; ?>"></span>
                                <?php echo str_replace('_', ' ', $status); ?>
                            </span>
                        </div>
                        <div class="flex justify-between items-end pl-12">
                            <div>
                                <p class="text-[10px] font-bold text-slate-700"><?php echo htmlspecialchars($order['customer_name'] ?? 'Unknown'); ?></p>
                                <p class="text-[8px] text-slate-400 font-medium"><?php echo htmlspecialchars($order['customer_city'] ?? ''); ?></p>
                            </div>
                            <div class="text-right">
                                <p class="text-xs font-black text-slate-800">UGX <?php echo number_format($order['total'] ?? 0, 0); ?></p>
                                <button data-order-view="<?php echo $order['id']; ?>" class="text-[8px] font-bold text-indigo-500 uppercase tracking-widest hover:text-indigo-600 transition-colors mt-0.5 order-view-btn">View</button>
                            </div>
                        </div>
                        <div class="flex justify-end pt-1 border-t border-slate-50">
                            <form method="POST" class="inline-flex">
                                <input type="hidden" name="action" value="update_status">
                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                <select name="status" onchange="this.form.submit()" class="bg-slate-50 border border-slate-200 rounded-lg px-3 py-1.5 text-[8px] font-black text-slate-500 uppercase tracking-widest outline-none focus:ring-2 focus:ring-indigo-500/10">
                                    <option value="">Update</option>
                                    <option value="PROCESSING">Processing</option>
                                    <option value="SHIPPED">Shipped</option>
                                    <option value="DELIVERED">Delivered</option>
                                </select>
                            </form>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Desktop View -->
            <div class="hidden md:block">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse" id="orders-table">
                        <thead>
                            <tr class="bg-slate-50/80">
                                <th class="px-6 py-3.5 text-[8px] font-black text-slate-400 uppercase tracking-widest">Order</th>
                                <th class="px-6 py-3.5 text-[8px] font-black text-slate-400 uppercase tracking-widest">Customer</th>
                                <th class="px-6 py-3.5 text-[8px] font-black text-slate-400 uppercase tracking-widest">Location</th>
                                <th class="px-6 py-3.5 text-[8px] font-black text-slate-400 uppercase tracking-widest">Total</th>
                                <th class="px-6 py-3.5 text-[8px] font-black text-slate-400 uppercase tracking-widest">Date</th>
                                <th class="px-6 py-3.5 text-[8px] font-black text-slate-400 uppercase tracking-widest">Status</th>
                                <th class="px-6 py-3.5 text-[8px] font-black text-slate-400 uppercase tracking-widest text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100/50">
                            <?php if (empty($orders)): ?>
                                <tr>
                                    <td colspan="7" class="px-6 py-16 text-center">
                                        <div class="flex flex-col items-center justify-center">
                                            <div class="size-14 bg-slate-50 rounded-2xl flex items-center justify-center mb-3 border border-slate-100">
                                                <i data-lucide="shopping-bag" class="size-6 text-slate-300"></i>
                                            </div>
                                            <p class="text-sm font-bold text-slate-400">No orders found</p>
                                            <p class="text-[10px] text-slate-300 font-medium mt-0.5">Orders will appear here once customers start purchasing.</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($orders as $order):
                                    $status = $order['status'] ?? 'ORDER_PLACED';
                                    $sc = $statusColors[$status] ?? ['badge' => 'bg-slate-50 text-slate-600 border-slate-100', 'dot' => 'bg-slate-500'];
                                ?>
                                <tr class="table-row" data-search="<?php echo strtolower(($order['customer_name'] ?? '') . ' ' . $order['id']); ?>">
                                    <td class="px-6 py-4">
                                        <div>
                                            <span class="product-name text-xs font-bold text-slate-700">#<?php echo htmlspecialchars(substr($order['id'], 0, 8)); ?></span>
                                            <div class="flex items-center gap-1 mt-0.5">
                                                <i data-lucide="hash" class="size-2.5 text-indigo-400"></i>
                                                <span class="text-[8px] font-bold text-indigo-500 uppercase tracking-widest">TX: <?php echo substr($order['transaction_id'], 0, 8); ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3">
                                            <div class="size-9 bg-slate-100 rounded-xl flex items-center justify-center text-slate-500 font-bold text-xs border border-slate-100 flex-shrink-0">
                                                <?php echo strtoupper(substr($order['customer_name'] ?? 'U', 0, 1)); ?>
                                            </div>
                                            <div class="min-w-0">
                                                <p class="text-xs font-bold text-slate-700 leading-none mb-0.5 truncate"><?php echo htmlspecialchars($order['customer_name'] ?? 'Unknown'); ?></p>
                                                <p class="text-[9px] text-slate-400 font-medium truncate"><?php echo htmlspecialchars($order['customer_phone'] ?? ''); ?></p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-1.5">
                                            <i data-lucide="map-pin" class="size-3 text-slate-400"></i>
                                            <span class="text-xs font-semibold text-slate-600"><?php echo htmlspecialchars($order['customer_city'] ?? 'N/A'); ?></span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="text-sm font-black text-slate-800">UGX <?php echo number_format($order['total'] ?? 0, 0); ?></span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="text-xs font-medium text-slate-500"><?php echo date('M d, Y', strtotime($order['created_at'])); ?></span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[9px] font-bold uppercase tracking-wider border <?php echo $sc['badge']; ?>">
                                            <span class="size-1.5 rounded-full <?php echo $sc['dot']; ?>"></span>
                                            <?php echo str_replace('_', ' ', $status); ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <div class="flex items-center justify-end gap-1.5">
                                            <button data-order-view="<?php echo $order['id']; ?>" class="size-8 bg-white border border-slate-200 rounded-lg flex items-center justify-center text-slate-400 hover:text-indigo-500 hover:border-indigo-200 hover:bg-indigo-50 transition-all shadow-sm order-view-btn" title="View Details">
                                                <i data-lucide="eye" class="size-3.5"></i>
                                            </button>
                                            <form method="POST" class="inline-flex">
                                                <input type="hidden" name="action" value="update_status">
                                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                                <select name="status" onchange="this.form.submit()" class="bg-slate-50 border border-slate-200 rounded-lg px-3 py-1.5 text-[8px] font-black text-slate-500 uppercase tracking-widest outline-none focus:ring-2 focus:ring-indigo-500/10 transition-all">
                                                    <option value="">Status</option>
                                                    <option value="PROCESSING">Processing</option>
                                                    <option value="SHIPPED">Shipped</option>
                                                    <option value="DELIVERED">Delivered</option>
                                                </select>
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
        </div>

    </main>
</div>

<!-- Order Detail Modal -->
<div id="order-modal" class="fixed inset-0 z-[100] hidden" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
        <div id="order-modal-overlay" class="fixed inset-0 transition-opacity bg-slate-900/60 backdrop-blur-sm"></div>
        <div id="order-modal-container" class="inline-block w-full max-w-sm my-8 overflow-hidden text-left align-middle transition-all transform bg-white shadow-2xl rounded-[2rem] border border-slate-200/60 opacity-0 translate-y-4 scale-95 duration-300">
            <div class="absolute top-4 right-4 z-10">
                <button id="close-modal" class="size-8 bg-slate-50 hover:bg-white border border-slate-200 rounded-full flex items-center justify-center text-slate-400 hover:text-slate-600 transition-all">
                    <i data-lucide="x" class="size-4"></i>
                </button>
            </div>
            <div id="modal-body" class="p-0">
                <div class="flex flex-col items-center justify-center py-20">
                    <div class="size-10 border-[3px] border-indigo-500/20 border-t-indigo-500 rounded-full animate-spin"></div>
                    <p class="mt-3 text-[9px] font-black text-slate-400 uppercase tracking-[0.2em]">Fetching Order Details...</p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof lucide !== 'undefined') lucide.createIcons();

        // Modal Logic
        const modal = document.getElementById('order-modal');
        const modalContainer = document.getElementById('order-modal-container');
        const modalBody = document.getElementById('modal-body');
        const overlay = document.getElementById('order-modal-overlay');
        const closeBtn = document.getElementById('close-modal');

        function openModal(orderId) {
            modal.classList.remove('hidden');
            setTimeout(() => {
                modalContainer.classList.remove('opacity-0', 'translate-y-4', 'scale-95');
                modalContainer.classList.add('opacity-100', 'translate-y-0', 'scale-100');
            }, 10);

            modalBody.innerHTML = `
                <div class="flex flex-col items-center justify-center py-24">
                    <div class="size-10 border-[3px] border-indigo-500/20 border-t-indigo-500 rounded-full animate-spin"></div>
                    <p class="mt-3 text-[9px] font-black text-slate-400 uppercase tracking-[0.2em]">Loading #${orderId.substring(0, 8)}...</p>
                </div>
            `;

            fetch(`/order/${orderId}?modal=true`)
                .then(response => response.text())
                .then(html => {
                    modalBody.innerHTML = html;
                    if (typeof lucide !== 'undefined') lucide.createIcons();
                    // Re-bind status update form via delegation
                    bindModalEvents();
                })
                .catch(err => {
                    modalBody.innerHTML = `<div class="p-16 text-center"><div class="size-12 bg-red-50 rounded-2xl flex items-center justify-center mx-auto mb-3 border border-red-100"><i data-lucide="alert-circle" class="size-5 text-red-500"></i></div><p class="text-[10px] font-black text-red-500 uppercase tracking-widest">Failed to load order.</p></div>`;
                });
        }

        function closeModal() {
            modalContainer.classList.add('opacity-0', 'translate-y-4', 'scale-95');
            modalContainer.classList.remove('opacity-100', 'translate-y-0', 'scale-100');
            setTimeout(() => modal.classList.add('hidden'), 300);
        }

        document.querySelectorAll('.order-view-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const orderId = btn.getAttribute('data-order-view');
                if (orderId) openModal(orderId);
            });
        });

        closeBtn.addEventListener('click', closeModal);
        overlay.addEventListener('click', closeModal);

        // Event delegation for modal content (scripts don't run via innerHTML)
        function bindModalEvents() {
            // Status update form submission
            const statusForm = modalBody.querySelector('.status-update-form');
            if (statusForm && !statusForm.hasAttribute('data-bound')) {
                statusForm.setAttribute('data-bound', 'true');
                statusForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    const fd = new FormData(this);
                    const orderId = this.getAttribute('data-order-id');
                    fetch(this.action, { method: 'POST', body: fd })
                        .then(() => {
                            openModal(orderId);
                            setTimeout(() => window.location.reload(), 500);
                        });
                });
            }
            // Close details button
            const closeFooterBtn = modalBody.querySelector('.close-modal-footer');
            if (closeFooterBtn && !closeFooterBtn.hasAttribute('data-bound')) {
                closeFooterBtn.setAttribute('data-bound', 'true');
                closeFooterBtn.addEventListener('click', closeModal);
            }
        }
        bindModalEvents(); // Initial bind

        // Sidebar state (farmer)
        const isCollapsed = localStorage.getItem('farmerSidebarCollapsed') === 'true';
        if (isCollapsed) {
            document.getElementById('farmer-sidebar')?.classList.add('collapsed');
            document.getElementById('farmer-content')?.classList.add('sidebar-collapsed');
        }
    });

    // Table search filter
    function filterTable() {
        const query = document.getElementById('table-search')?.value.toLowerCase() || '';
        const rows = document.querySelectorAll('#orders-table tbody tr');
        rows.forEach(row => {
            const searchData = row.getAttribute('data-search') || '';
            const customer = row.querySelector('.product-name')?.textContent.toLowerCase() || '';
            row.style.display = customer.includes(query) || searchData.includes(query) ? '' : 'none';
        });
    }
</script>

</body>
</html>
