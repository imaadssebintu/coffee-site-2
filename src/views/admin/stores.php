<?php
// src/views/admin/stores.php
require_once __DIR__ . '/../../includes/db.php';

// Guard: Admin only
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'ADMIN') {
    header("Location: /login");
    exit;
}

$message = '';
$error   = '';

// --- Handle Store Actions ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $store_id = $_POST['store_id'] ?? '';
    $new_status = '';

    if ($_POST['action'] === 'approve_store')   $new_status = 'approved';
    if ($_POST['action'] === 'reject_store')    $new_status = 'rejected';
    if ($_POST['action'] === 'suspend_store')   $new_status = 'rejected';

    if ($store_id && $new_status) {
        try {
            db()->beginTransaction();
            
            $stmt = db()->prepare("UPDATE stores SET status = ? WHERE id = ?");
            $stmt->execute([$new_status, $store_id]);

            if ($new_status === 'approved') {
                $stmt_user = db()->prepare("SELECT user_id FROM stores WHERE id = ?");
                $stmt_user->execute([$store_id]);
                $store = $stmt_user->fetch();
                if ($store) {
                    $stmt_role = db()->prepare("SELECT role FROM users WHERE id = ?");
                    $stmt_role->execute([$store['user_id']]);
                    $current_role = $stmt_role->fetchColumn();

                    if ($current_role === 'USER') {
                        $update_role = db()->prepare("UPDATE users SET role = 'FARMER' WHERE id = ?");
                        $update_role->execute([$store['user_id']]);
                    }
                }
            }

            db()->commit();
            $message = "Store " . ucfirst($new_status) . " successfully.";
        } catch (PDOException $e) {
            db()->rollBack();
            $error = "Failed to update store status.";
        }
    }
}

// Custom layout flags — suppress public header/footer
$hide_nav    = true;
$hide_footer = true;

// Fetch stores
try {
    $stmt = db()->prepare("SELECT s.*, u.name as owner_name, u.email as owner_email
                           FROM stores s
                           LEFT JOIN users u ON s.user_id = u.id
                           ORDER BY s.created_at DESC LIMIT 50");
    $stmt->execute();
    $stores = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $stores = [];
}

// Status counts
$total_stores = count($stores);
$pending_count = count(array_filter($stores, fn($s) => strtolower($s['status'] ?? '') === 'pending'));
$approved_count = count(array_filter($stores, fn($s) => strtolower($s['status'] ?? '') === 'approved'));
$rejected_count = count(array_filter($stores, fn($s) => strtolower($s['status'] ?? '') === 'rejected'));

$statusClasses = [
    'approved' => ['badge' => 'bg-emerald-50 text-emerald-600 border-emerald-100', 'dot' => 'bg-emerald-500', 'bg' => 'bg-emerald-50'],
    'pending'  => ['badge' => 'bg-amber-50 text-amber-600 border-amber-100',       'dot' => 'bg-amber-500',  'bg' => 'bg-amber-50'],
    'rejected' => ['badge' => 'bg-red-50 text-red-600 border-red-100',             'dot' => 'bg-red-500',    'bg' => 'bg-red-50'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Stores — Coffee Connect</title>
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
        @keyframes fadeInUp { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        .table-row { transition: all 0.2s ease; }
        .table-row:hover { background: rgba(99, 102, 241, 0.02); }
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
                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest">Stores</span>
            </nav>
            <h1 class="text-lg font-black text-slate-800 tracking-tight leading-none">Stores</h1>
        </div>
        <div class="flex items-center gap-3">
            <div class="hidden sm:flex items-center bg-slate-100/70 border border-slate-200/60 px-3.5 py-2 rounded-xl text-xs text-slate-400 w-52 gap-2 hover:border-slate-300 transition-colors cursor-text">
                <i data-lucide="search" class="size-3.5 text-slate-400"></i>
                <input type="text" placeholder="Search stores..." id="table-search" oninput="filterTable()" class="bg-transparent border-none outline-none text-xs font-medium text-slate-700 placeholder:text-slate-400 w-full">
            </div>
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
                    <div class="size-8 bg-indigo-50 rounded-xl flex items-center justify-center"><i data-lucide="building-2" class="size-4 text-indigo-600"></i></div>
                    <span class="text-[8px] font-bold text-indigo-500 uppercase tracking-widest">Total</span>
                </div>
                <p class="text-2xl font-black text-slate-800"><?php echo number_format($total_stores); ?></p>
            </div>
            <div class="fade-in-d1 bg-white rounded-2xl border border-slate-200/60 p-4 shadow-sm">
                <div class="flex items-center gap-2 mb-2">
                    <div class="size-8 bg-amber-50 rounded-xl flex items-center justify-center"><i data-lucide="clock" class="size-4 text-amber-600"></i></div>
                    <span class="text-[8px] font-bold text-amber-500 uppercase tracking-widest">Pending</span>
                </div>
                <p class="text-2xl font-black text-slate-800"><?php echo number_format($pending_count); ?></p>
            </div>
            <div class="fade-in-d2 bg-white rounded-2xl border border-slate-200/60 p-4 shadow-sm">
                <div class="flex items-center gap-2 mb-2">
                    <div class="size-8 bg-emerald-50 rounded-xl flex items-center justify-center"><i data-lucide="check-circle" class="size-4 text-emerald-600"></i></div>
                    <span class="text-[8px] font-bold text-emerald-500 uppercase tracking-widest">Approved</span>
                </div>
                <p class="text-2xl font-black text-slate-800"><?php echo number_format($approved_count); ?></p>
            </div>
            <div class="fade-in-d3 bg-white rounded-2xl border border-slate-200/60 p-4 shadow-sm">
                <div class="flex items-center gap-2 mb-2">
                    <div class="size-8 bg-red-50 rounded-xl flex items-center justify-center"><i data-lucide="x-circle" class="size-4 text-red-500"></i></div>
                    <span class="text-[8px] font-bold text-red-500 uppercase tracking-widest">Rejected</span>
                </div>
                <p class="text-2xl font-black text-slate-800"><?php echo number_format($rejected_count); ?></p>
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

        <!-- Stores List -->
        <div class="bg-white rounded-2xl border border-slate-200/60 shadow-sm overflow-hidden fade-in">

            <!-- Mobile View -->
            <div class="md:hidden divide-y divide-slate-100">
                <?php if (empty($stores)): ?>
                    <div class="px-6 py-16 text-center">
                        <div class="size-12 bg-slate-50 rounded-2xl flex items-center justify-center mx-auto mb-3 border border-slate-100">
                            <i data-lucide="store" class="size-5 text-slate-300"></i>
                        </div>
                        <p class="text-xs font-bold text-slate-400">No stores found</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($stores as $s):
                        $st = strtolower($s['status'] ?? 'pending');
                        $sc = $statusClasses[$st] ?? ['badge' => 'bg-slate-100 text-slate-600 border-slate-100', 'dot' => 'bg-slate-400', 'bg' => 'bg-slate-50'];
                    ?>
                    <div class="p-4 space-y-2.5 hover:bg-slate-50/50 transition-colors">
                        <div class="flex justify-between items-start">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="size-10 bg-slate-100 rounded-xl flex items-center justify-center overflow-hidden border border-slate-100 flex-shrink-0">
                                    <?php if ($s['logo']): ?>
                                        <img src="<?php echo htmlspecialchars($s['logo']); ?>" alt="" class="w-full h-full object-cover">
                                    <?php else: ?>
                                        <span class="text-xs font-black text-slate-400"><?php echo strtoupper(substr($s['name'], 0, 1)); ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-sm font-bold text-slate-800 leading-none truncate"><?php echo htmlspecialchars($s['name']); ?></p>
                                    <p class="text-[8px] text-slate-400 font-bold uppercase mt-0.5">@<?php echo htmlspecialchars($s['username']); ?></p>
                                </div>
                            </div>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[7px] font-black uppercase tracking-wider border <?php echo $sc['badge']; ?> flex-shrink-0">
                                <span class="size-1 rounded-full <?php echo $sc['dot']; ?>"></span>
                                <?php echo htmlspecialchars($s['status']); ?>
                            </span>
                        </div>
                        <div class="flex justify-between items-center pl-[52px]">
                            <span class="text-[8px] text-slate-400 font-medium"><?php echo date('M d, Y', strtotime($s['created_at'])); ?></span>
                            <div class="flex items-center gap-1.5">
                                <?php if ($st === 'pending'): ?>
                                    <form method="POST" class="inline">
                                        <input type="hidden" name="action" value="approve_store">
                                        <input type="hidden" name="store_id" value="<?php echo $s['id']; ?>">
                                        <button type="submit" class="h-7 px-2.5 bg-emerald-500 hover:bg-emerald-600 text-white rounded-lg text-[8px] font-black uppercase tracking-wider transition-all shadow-sm">Approve</button>
                                    </form>
                                    <form method="POST" class="inline">
                                        <input type="hidden" name="action" value="reject_store">
                                        <input type="hidden" name="store_id" value="<?php echo $s['id']; ?>">
                                        <button type="submit" class="h-7 px-2.5 bg-white border border-slate-200 hover:bg-red-50 hover:text-red-500 text-slate-500 rounded-lg text-[8px] font-black uppercase tracking-wider transition-all">Reject</button>
                                    </form>
                                <?php else: ?>
                                    <form method="POST" class="inline">
                                        <input type="hidden" name="action" value="reject_store">
                                        <input type="hidden" name="store_id" value="<?php echo $s['id']; ?>">
                                        <button type="submit" class="size-7 bg-white border border-slate-200 hover:bg-red-50 hover:text-red-500 hover:border-red-100 text-slate-400 rounded-lg flex items-center justify-center transition-all" title="Suspend">
                                            <i data-lucide="slash" class="size-3"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Desktop View -->
            <div class="hidden md:block">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse" id="stores-table">
                        <thead>
                            <tr class="bg-slate-50/80">
                                <th class="px-6 py-3.5 text-[8px] font-black text-slate-400 uppercase tracking-widest">Store</th>
                                <th class="px-6 py-3.5 text-[8px] font-black text-slate-400 uppercase tracking-widest">Username</th>
                                <th class="px-6 py-3.5 text-[8px] font-black text-slate-400 uppercase tracking-widest">Owner</th>
                                <th class="px-6 py-3.5 text-[8px] font-black text-slate-400 uppercase tracking-widest">Status</th>
                                <th class="px-6 py-3.5 text-[8px] font-black text-slate-400 uppercase tracking-widest">Joined</th>
                                <th class="px-6 py-3.5 text-[8px] font-black text-slate-400 uppercase tracking-widest text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100/50">
                            <?php if (empty($stores)): ?>
                                <tr>
                                    <td colspan="6" class="px-6 py-16 text-center">
                                        <div class="flex flex-col items-center justify-center">
                                            <div class="size-14 bg-slate-50 rounded-2xl flex items-center justify-center mb-3 border border-slate-100">
                                                <i data-lucide="store" class="size-6 text-slate-300"></i>
                                            </div>
                                            <p class="text-sm font-bold text-slate-400">No stores found</p>
                                            <p class="text-[10px] text-slate-300 font-medium mt-0.5">Stores will appear once farmers register and create their shopfronts.</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($stores as $s):
                                    $st = strtolower($s['status'] ?? 'pending');
                                    $sc = $statusClasses[$st] ?? ['badge' => 'bg-slate-100 text-slate-600 border-slate-100', 'dot' => 'bg-slate-400', 'bg' => 'bg-slate-50'];
                                ?>
                                <tr class="table-row">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3">
                                            <div class="size-10 bg-slate-100 rounded-xl flex items-center justify-center overflow-hidden border border-slate-100 flex-shrink-0">
                                                <?php if ($s['logo']): ?>
                                                    <img src="<?php echo htmlspecialchars($s['logo']); ?>" alt="" class="w-full h-full object-cover">
                                                <?php else: ?>
                                                    <span class="text-xs font-black text-slate-400"><?php echo strtoupper(substr($s['name'], 0, 1)); ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="min-w-0">
                                                <p class="product-name text-xs font-bold text-slate-700 leading-none mb-0.5 truncate"><?php echo htmlspecialchars($s['name']); ?></p>
                                                <p class="text-[9px] text-slate-400 font-medium truncate"><?php echo htmlspecialchars($s['email'] ?: 'No email'); ?></p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="inline-flex items-center gap-1 bg-slate-100 text-slate-600 px-2.5 py-1 rounded-lg text-[9px] font-bold">
                                            <i data-lucide="at-sign" class="size-3 text-slate-400"></i>
                                            <?php echo htmlspecialchars($s['username']); ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-1.5">
                                            <div class="size-7 bg-indigo-50 rounded-lg flex items-center justify-center text-[8px] font-black text-indigo-500 border border-indigo-100">
                                                <?php echo strtoupper(substr($s['owner_name'] ?? '?', 0, 1)); ?>
                                            </div>
                                            <span class="owner-name text-xs font-semibold text-slate-600"><?php echo htmlspecialchars($s['owner_name'] ?? 'N/A'); ?></span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[9px] font-bold uppercase tracking-wider border <?php echo $sc['badge']; ?>">
                                            <span class="size-1.5 rounded-full <?php echo $sc['dot']; ?>"></span>
                                            <?php echo htmlspecialchars($s['status']); ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-1.5">
                                            <i data-lucide="calendar" class="size-3 text-slate-400"></i>
                                            <span class="text-xs font-medium text-slate-500"><?php echo date('M d, Y', strtotime($s['created_at'])); ?></span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <div class="flex items-center justify-end gap-1.5">
                                            <?php if ($st === 'pending'): ?>
                                                <form method="POST" class="inline">
                                                    <input type="hidden" name="action" value="approve_store">
                                                    <input type="hidden" name="store_id" value="<?php echo $s['id']; ?>">
                                                    <button type="submit" class="h-8 px-3 bg-emerald-500 hover:bg-emerald-600 text-white rounded-lg text-[8px] font-black uppercase tracking-wider transition-all shadow-sm flex items-center gap-1">
                                                        <i data-lucide="check" class="size-3"></i>
                                                        Approve
                                                    </button>
                                                </form>
                                                <form method="POST" class="inline">
                                                    <input type="hidden" name="action" value="reject_store">
                                                    <input type="hidden" name="store_id" value="<?php echo $s['id']; ?>">
                                                    <button type="submit" class="h-8 px-3 bg-white border border-slate-200 hover:bg-red-50 hover:text-red-500 hover:border-red-100 text-slate-500 rounded-lg text-[8px] font-black uppercase tracking-wider transition-all flex items-center gap-1">
                                                        <i data-lucide="x" class="size-3"></i>
                                                        Reject
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <form method="POST" class="inline">
                                                    <input type="hidden" name="action" value="reject_store">
                                                    <input type="hidden" name="store_id" value="<?php echo $s['id']; ?>">
                                                    <button type="submit" class="size-8 bg-white border border-slate-200 hover:bg-red-50 hover:text-red-500 hover:border-red-100 text-slate-400 rounded-lg flex items-center justify-center transition-all shadow-sm" title="Suspend">
                                                        <i data-lucide="slash" class="size-3.5"></i>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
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

<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof lucide !== 'undefined') lucide.createIcons();
        const isCollapsed = localStorage.getItem('adminSidebarCollapsed') === 'true';
        if (isCollapsed) {
            document.getElementById('admin-sidebar')?.classList.add('collapsed');
            document.getElementById('admin-content')?.classList.add('sidebar-collapsed');
        }
    });

    function filterTable() {
        const query = document.getElementById('table-search')?.value.toLowerCase() || '';
        const rows = document.querySelectorAll('#stores-table tbody tr');
        rows.forEach(row => {
            const name = row.querySelector('.product-name')?.textContent.toLowerCase() || '';
            const owner = row.querySelector('.owner-name')?.textContent.toLowerCase() || '';
            const status = row.querySelector('.font-bold.uppercase.tracking-wider')?.textContent.toLowerCase() || '';
            row.style.display = name.includes(query) || owner.includes(query) || status.includes(query) ? '' : 'none';
        });
    }
</script>

</body>
</html>
