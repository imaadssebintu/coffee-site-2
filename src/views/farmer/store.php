<?php
// src/views/farmer/store.php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

// Guard: Farmer only
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'FARMER') {
    redirect('/login');
}

$user_id = $_SESSION['user_id'];
$message = '';
$error   = '';

// Fetch current store stats/info with owner contact details
try {
    $stmt = db()->prepare("SELECT s.*, u.email as user_email, u.phone as user_phone 
                          FROM stores s 
                          JOIN users u ON s.user_id = u.id 
                          WHERE s.user_id = ?");
    $stmt->execute([$user_id]);
    $store = $stmt->fetch(PDO::FETCH_ASSOC);
    $status = $store['status'] ?? 'none';
} catch (PDOException $e) {
    $store = null;
    $status = 'none';
}

if ($status !== 'approved') {
    redirect('/farmer');
}

// Handle Store Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_store') {
    $name     = trim($_POST['name'] ?? '');
    $desc     = trim($_POST['description'] ?? '');
    $address  = trim($_POST['address'] ?? '');
    $logo_url = $store['logo'] ?? '';
    $banner_url = $store['banner'] ?? '';

    // Ensure upload directory exists
    if (!is_dir(__DIR__ . '/../../../assets/uploads/')) {
        mkdir(__DIR__ . '/../../../assets/uploads/', 0777, true);
    }

    // Handle Logo Upload
    if (!empty($_FILES['logo']['name'])) {
        $file_name = 'logo_' . time() . '_' . $_FILES['logo']['name'];
        $target_path = __DIR__ . '/../../../assets/uploads/' . $file_name;
        if (move_uploaded_file($_FILES['logo']['tmp_name'], $target_path)) {
            $logo_url = '/assets/uploads/' . $file_name;
        }
    }

    // Handle Banner Upload
    if (!empty($_FILES['banner']['name'])) {
        $file_name = 'banner_' . time() . '_' . $_FILES['banner']['name'];
        $target_path = __DIR__ . '/../../../assets/uploads/' . $file_name;
        if (move_uploaded_file($_FILES['banner']['tmp_name'], $target_path)) {
            $banner_url = '/assets/uploads/' . $file_name;
        }
    }

    if (empty($name)) {
        $error = "Store name cannot be empty.";
    } else {
        try {
            $stmt = db()->prepare("UPDATE stores SET name=?, description=?, address=?, logo=?, banner=? WHERE id=?");
            $stmt->execute([$name, $desc, $address, $logo_url, $banner_url, $store['id']]);
            $message = "Store profile updated successfully!";
            
            // Re-fetch store data
            $stmt = db()->prepare("SELECT s.*, u.email as user_email, u.phone as user_phone 
                                  FROM stores s 
                                  JOIN users u ON s.user_id = u.id 
                                  WHERE s.user_id = ?");
            $stmt->execute([$user_id]);
            $store = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $error = "Failed to update store: " . $e->getMessage();
        }
    }
}

// Compute stats
$totalProducts = 0;
$totalOrders = 0;
$totalRevenue = 0;
if ($store_id = $store['id'] ?? null) {
    try {
        $stmt = db()->prepare("SELECT COUNT(*) FROM products WHERE store_id = ?");
        $stmt->execute([$store_id]);
        $totalProducts = (int)$stmt->fetchColumn();
    } catch (PDOException $e) {}
    try {
        $stmt = db()->prepare("SELECT COUNT(*) FROM orders WHERE store_id = ?");
        $stmt->execute([$store_id]);
        $totalOrders = (int)$stmt->fetchColumn();
    } catch (PDOException $e) {}
    try {
        $stmt = db()->prepare("SELECT SUM(total) FROM orders WHERE store_id = ? AND status != 'CANCELLED'");
        $stmt->execute([$store_id]);
        $totalRevenue = (float)($stmt->fetchColumn() ?: 0);
    } catch (PDOException $e) {}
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
    <title>Store Profile — Coffee Connect</title>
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
    </style>
</head>
<body class="text-slate-900 min-h-screen antialiased">

<?php require_once __DIR__ . '/includes/farmer-sidebar.php'; ?>

<div id="farmer-content" class="min-h-screen transition-all duration-300">

    <!-- Top bar -->
    <header class="glass-header sticky top-0 z-30 flex items-center justify-between px-4 lg:px-8 py-3.5 shadow-sm">
        <div>
            <nav class="flex items-center gap-1.5 mb-0.5">
                <a href="<?php echo url('/farmer'); ?>" class="text-[9px] font-bold text-indigo-500 uppercase tracking-widest hover:text-indigo-600 transition-colors">Portal</a>
                <i data-lucide="chevron-right" class="size-2.5 text-slate-300"></i>
                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest">Store</span>
            </nav>
            <h1 class="text-lg font-black text-slate-800 tracking-tight leading-none">Store Profile</h1>
        </div>
        <div class="flex items-center gap-3">
            <a href="<?php echo url('/shop/' . htmlspecialchars($store['username'])); ?>" target="_blank" class="hidden sm:flex items-center gap-1.5 bg-white border border-slate-200 hover:bg-slate-50 text-slate-600 px-3.5 py-2 rounded-xl text-[10px] font-bold transition-all shadow-sm">
                <i data-lucide="external-link" class="size-3.5"></i>
                View Storefront
            </a>
            <div class="h-7 w-px bg-slate-200 mx-0.5"></div>
            <div class="size-9 bg-gradient-to-br from-indigo-500 to-indigo-700 rounded-xl flex items-center justify-center text-xs font-black text-white shadow-lg shadow-indigo-100 ring-2 ring-white">
                <?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?>
            </div>
        </div>
    </header>

    <!-- Page body -->
    <main class="px-4 lg:px-8 py-6 max-w-5xl mx-auto">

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

        <form method="POST" enctype="multipart/form-data" class="space-y-6">
            <input type="hidden" name="action" value="update_store">

            <!-- Banner -->
            <div class="fade-in bg-white rounded-2xl border border-slate-200/60 overflow-hidden shadow-sm aspect-[4/1] relative group">
                <?php if (!empty($store['banner'])): ?>
                    <img src="<?php echo htmlspecialchars(url($store['banner'])); ?>" class="w-full h-full object-cover">
                <?php else: ?>
                    <div class="w-full h-full bg-gradient-to-br from-slate-50 to-slate-100 flex flex-col items-center justify-center text-slate-300">
                        <i data-lucide="image" class="size-10 mb-2 text-slate-200"></i>
                        <span class="text-[9px] font-black uppercase tracking-widest text-slate-300">No Banner Set</span>
                    </div>
                <?php endif; ?>
                <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-all flex items-center justify-center rounded-2xl">
                    <label class="cursor-pointer bg-white/20 hover:bg-white/30 backdrop-blur-md text-white text-[9px] font-black uppercase tracking-widest px-6 py-2.5 rounded-full border border-white/30 transition-all hover:scale-105">
                        <i data-lucide="camera" class="size-3.5 inline-block mr-1.5"></i>
                        Update Banner
                        <input type="file" name="banner" class="hidden" onchange="this.form.submit()">
                    </label>
                </div>
            </div>

            <!-- Main Card -->
            <div class="fade-in-d1 bg-white rounded-2xl border border-slate-200/60 overflow-hidden shadow-sm">
                <div class="px-6 md:px-8 py-8">
                    <div class="flex flex-col md:flex-row gap-8 md:gap-12">
                        
                        <!-- Left: Logo & Status -->
                        <div class="md:w-1/3 flex flex-col items-center gap-5">
                            <div onclick="document.getElementById('logo-upload').click()" class="size-36 md:size-40 bg-slate-50 rounded-2xl border-2 border-dashed border-slate-200 flex items-center justify-center relative overflow-hidden group shadow-inner cursor-pointer hover:border-indigo-300 hover:bg-indigo-50/30 transition-all">
                            <?php if (!empty($store['logo'])): ?>
                                <img src="<?php echo htmlspecialchars(url($store['logo'])); ?>" alt="Logo" class="max-h-full w-auto object-contain transition-transform duration-500 group-hover:scale-110">
                            <?php else: ?>
                                <div class="flex flex-col items-center gap-2">
                                    <i data-lucide="image-plus" class="size-9 text-slate-300 group-hover:text-indigo-400 transition-colors"></i>
                                    <span class="text-[8px] font-black text-slate-400 uppercase tracking-widest group-hover:text-indigo-500">Add Logo</span>
                                </div>
                            <?php endif; ?>
                            <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-all flex items-center justify-center rounded-2xl">
                                <i data-lucide="camera" class="size-6 text-white translate-y-2 group-hover:translate-y-0 transition-all"></i>
                            </div>
                            <input type="file" id="logo-upload" name="logo" class="hidden" onchange="this.form.submit()">
                            </div>
                            <div class="text-center">
                                <span class="inline-flex items-center gap-1.5 bg-indigo-50 text-indigo-600 px-3.5 py-1.5 rounded-full text-[8px] font-black uppercase tracking-widest border border-indigo-100">
                                    <i data-lucide="check" class="size-2.5 stroke-[4px]"></i>
                                    Verified Store
                                </span>
                                <p class="text-[9px] font-bold text-slate-400 mt-3 uppercase tracking-widest">Status: <?php echo ucfirst($status); ?></p>
                            </div>
                        </div>

                        <!-- Right: Editable Details -->
                        <div class="md:w-2/3 space-y-5">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                <div class="relative group">
                                    <label class="block text-[8px] font-black text-slate-400 uppercase tracking-widest mb-1.5 ml-1">Store Name</label>
                                    <div class="relative">
                                        <i data-lucide="store" class="size-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-300 group-focus-within:text-indigo-400 transition-colors pointer-events-none"></i>
                                        <input type="text" name="name" value="<?php echo htmlspecialchars($store['name'] ?? ''); ?>" required
                                               class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-4 py-3 text-sm font-semibold text-slate-700 placeholder:text-slate-300 focus:outline-none focus:ring-2 focus:ring-indigo-500/10 focus:border-indigo-400/30 transition-all">
                                    </div>
                                </div>
                                <div class="relative group">
                                    <label class="block text-[8px] font-black text-slate-400 uppercase tracking-widest mb-1.5 ml-1">Shop Username</label>
                                    <div class="relative">
                                        <i data-lucide="link" class="size-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-300 pointer-events-none"></i>
                                        <input type="text" value="<?php echo htmlspecialchars($store['username'] ?? ''); ?>" disabled
                                               class="w-full bg-slate-100 border border-slate-200 rounded-xl pl-10 pr-4 py-3 text-sm font-semibold text-slate-400 cursor-not-allowed">
                                    </div>
                                </div>
                            </div>

                            <div class="relative group">
                                <label class="block text-[8px] font-black text-slate-400 uppercase tracking-widest mb-1.5 ml-1">Store Description</label>
                                <div class="relative">
                                    <i data-lucide="align-left" class="size-4 absolute left-3.5 top-3 text-slate-300 group-focus-within:text-indigo-400 transition-colors pointer-events-none"></i>
                                    <textarea name="description" rows="3"
                                              class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-4 py-3 text-sm font-semibold text-slate-700 placeholder:text-slate-300 focus:outline-none focus:ring-2 focus:ring-indigo-500/10 focus:border-indigo-400/30 transition-all resize-none"><?php echo htmlspecialchars($store['description'] ?? ''); ?></textarea>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                <div class="relative group">
                                    <div class="flex items-center justify-between mb-1.5 ml-1">
                                        <label class="text-[8px] font-black text-slate-400 uppercase tracking-widest">Account Email</label>
                                        <a href="<?php echo url('/account'); ?>" class="text-[7px] font-bold text-indigo-400 hover:text-indigo-500 transition-colors uppercase tracking-widest">Change</a>
                                    </div>
                                    <div class="relative">
                                        <i data-lucide="mail" class="size-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-300 pointer-events-none"></i>
                                        <div class="w-full bg-slate-100 border border-slate-200 rounded-xl pl-10 pr-4 py-3 text-xs font-semibold text-slate-500 italic">
                                            <?php echo htmlspecialchars($store['user_email'] ?? 'Not set'); ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="relative group">
                                    <div class="flex items-center justify-between mb-1.5 ml-1">
                                        <label class="text-[8px] font-black text-slate-400 uppercase tracking-widest">Contact Phone</label>
                                        <a href="<?php echo url('/account'); ?>" class="text-[7px] font-bold text-indigo-400 hover:text-indigo-500 transition-colors uppercase tracking-widest">Change</a>
                                    </div>
                                    <div class="relative">
                                        <i data-lucide="phone" class="size-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-300 pointer-events-none"></i>
                                        <div class="w-full bg-slate-100 border border-slate-200 rounded-xl pl-10 pr-4 py-3 text-xs font-semibold text-slate-500 italic">
                                            <?php echo htmlspecialchars($store['user_phone'] ?: 'Not set — Update in Profile'); ?>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="relative group">
                                <label class="block text-[8px] font-black text-slate-400 uppercase tracking-widest mb-1.5 ml-1">Business Address</label>
                                <div class="relative">
                                    <i data-lucide="map-pin" class="size-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-300 group-focus-within:text-indigo-400 transition-colors pointer-events-none"></i>
                                    <input type="text" name="address" value="<?php echo htmlspecialchars($store['address'] ?? ''); ?>"
                                           class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-4 py-3 text-sm font-semibold text-slate-700 placeholder:text-slate-300 focus:outline-none focus:ring-2 focus:ring-indigo-500/10 focus:border-indigo-400/30 transition-all"
                                           placeholder="Kampala, Uganda">
                                </div>
                            </div>

                            <div class="pt-4 flex justify-end">
                                <button type="submit" class="inline-flex items-center gap-2 bg-gradient-to-r from-indigo-500 to-indigo-600 text-white text-[10px] font-black uppercase tracking-widest px-8 py-3.5 rounded-xl transition-all hover:-translate-y-0.5 active:translate-y-0 shadow-lg shadow-indigo-200/40">
                                    <i data-lucide="save" class="size-3.5"></i>
                                    Save Profile Details
                                </button>
                            </div>
                        </div>

                    </div>
                </div>
            </div>

            <!-- Quick Stats Row -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 fade-in-d2">
                <div class="bg-white rounded-xl border border-slate-200/60 p-3.5 shadow-sm">
                    <p class="text-[7px] font-black text-slate-400 uppercase tracking-widest">Total Products</p>
                    <p class="text-lg font-black text-slate-800 mt-0.5"><?php echo $totalProducts; ?></p>
                </div>
                <div class="bg-white rounded-xl border border-slate-200/60 p-3.5 shadow-sm">
                    <p class="text-[7px] font-black text-slate-400 uppercase tracking-widest">Total Orders</p>
                    <p class="text-lg font-black text-slate-800 mt-0.5"><?php echo $totalOrders; ?></p>
                </div>
                <div class="bg-white rounded-xl border border-slate-200/60 p-3.5 shadow-sm">
                    <p class="text-[7px] font-black text-slate-400 uppercase tracking-widest">Total Revenue</p>
                    <p class="text-lg font-black text-slate-800 mt-0.5">UGX <?php echo number_format($totalRevenue, 0); ?></p>
                </div>
                <div class="bg-white rounded-xl border border-slate-200/60 p-3.5 shadow-sm">
                    <p class="text-[7px] font-black text-slate-400 uppercase tracking-widest">Store URL</p>
                    <a href="<?php echo url('/shop/' . htmlspecialchars($store['username'])); ?>" target="_blank" class="text-xs font-bold text-indigo-500 hover:text-indigo-600 transition-colors truncate block mt-0.5">
                        /shop/<?php echo htmlspecialchars($store['username']); ?>
                    </a>
                </div>
            </div>
        </form>

    </main>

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
