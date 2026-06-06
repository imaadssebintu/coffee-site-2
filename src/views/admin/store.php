<?php
// src/views/admin/store.php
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

// Custom layout flags
$hide_nav    = true;
$hide_footer = true;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Store Profile — Coffee Connect</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { font-family: 'Inter', sans-serif; background: #f8fafc; }
    </style>
</head>
<body class="text-slate-900 min-h-screen">

<?php require_once __DIR__ . '/includes/admin-sidebar.php'; ?>

<div id="admin-content" class="min-h-screen transition-all duration-300">

    <header class="bg-white border-b border-slate-200/60 sticky top-0 z-30 flex items-center justify-between px-4 lg:px-6 py-3 shadow-sm text-sm">
        <div>
            <h1 class="text-base font-black text-slate-800 leading-tight">Store Profile</h1>
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest hidden sm:block">Public Shopfront Customization</p>
        </div>
        <div class="size-9 bg-indigo-500 rounded-xl flex items-center justify-center text-[10px] font-black text-white shadow-md ring-2 ring-white">
            <?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?>
        </div>
    </header>

    <main class="p-6 max-w-5xl mx-auto">

        <?php if ($message): ?>
            <div class="mb-6 p-4 bg-emerald-50 border border-emerald-100 rounded-2xl flex items-center gap-3 text-emerald-600 text-sm font-bold">
                <i data-lucide="check-circle" class="size-5"></i> <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="mb-6 p-4 bg-red-50 border border-red-100 rounded-2xl flex items-center gap-3 text-red-600 text-sm font-bold">
                <i data-lucide="alert-circle" class="size-5"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" class="space-y-6">
            <input type="hidden" name="action" value="update_store">

            <!-- Banner Preview -->
            <div class="bg-white rounded-3xl border border-slate-200 overflow-hidden shadow-sm aspect-[4/1] relative group">
                <?php if (!empty($store['banner'])): ?>
                    <img src="<?php echo htmlspecialchars($store['banner']); ?>" class="w-full h-full object-cover">
                <?php else: ?>
                    <div class="w-full h-full bg-slate-50 flex flex-col items-center justify-center text-slate-300">
                        <i data-lucide="image" class="size-12 mb-2"></i>
                        <span class="text-[10px] font-black uppercase tracking-widest">No Banner Set</span>
                    </div>
                <?php endif; ?>
                <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-all flex items-center justify-center">
                    <label class="cursor-pointer bg-white/20 hover:bg-white/30 backdrop-blur-md text-white text-[10px] font-black uppercase tracking-widest px-6 py-3 rounded-full border border-white/30 transition-all">
                        Update Banner
                        <input type="file" name="banner" class="hidden" onchange="this.form.submit()">
                    </label>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm">
                <div class="px-8 py-10">
                    <div class="flex flex-col md:flex-row gap-12">
                        
                        <!-- Left: Logo & Status -->
                        <div class="md:w-1/3 flex flex-col items-center gap-6">
                            <div onclick="document.getElementById('logo-upload').click()" class="size-40 bg-slate-50 rounded-3xl border-2 border-dashed border-slate-200 flex items-center justify-center relative overflow-hidden group shadow-inner cursor-pointer hover:border-indigo-300 hover:bg-indigo-50/30 transition-all">
                            <?php if (!empty($store['logo'])): ?>
                                <img src="<?php echo htmlspecialchars($store['logo']); ?>" alt="Logo" class="max-h-full w-auto object-contain transition-transform duration-500 group-hover:scale-110">
                            <?php else: ?>
                                <div class="flex flex-col items-center gap-2">
                                    <i data-lucide="image-plus" class="size-10 text-slate-300 group-hover:text-indigo-400 transition-colors"></i>
                                    <span class="text-[8px] font-black text-slate-400 uppercase tracking-widest group-hover:text-indigo-500">Add Logo</span>
                                </div>
                            <?php endif; ?>
                            <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-all flex items-center justify-center">
                                <i data-lucide="camera" class="size-6 text-white translate-y-2 group-hover:translate-y-0 transition-all"></i>
                            </div>
                            <input type="file" id="logo-upload" name="logo" class="hidden" onchange="this.form.submit()">
                            </div>
                            <div class="text-center">
                                <span class="bg-indigo-50 text-indigo-600 px-4 py-1.5 rounded-full text-[10px] font-black uppercase tracking-widest border border-indigo-100/50">
                                    Admin Store
                                </span>
                                <p class="text-slate-400 text-[10px] font-bold mt-3 uppercase tracking-tight">Status: <?php echo ucfirst($status); ?></p>
                            </div>
                        </div>

                        <!-- Right: Editable Details -->
                        <div class="md:w-2/3 space-y-6">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div class="space-y-1.5">
                                    <label class="text-[9px] font-black text-slate-400 uppercase tracking-widest pl-1">Store Name</label>
                                    <input type="text" name="name" value="<?php echo htmlspecialchars($store['name'] ?? ''); ?>" required class="w-full bg-slate-50 border border-slate-100 rounded-xl px-4 py-3 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-indigo-500/10 transition-all">
                                </div>
                                <div class="space-y-1.5">
                                    <label class="text-[9px] font-black text-slate-400 uppercase tracking-widest pl-1">Shop Username (Read-only)</label>
                                    <input type="text" value="<?php echo htmlspecialchars($store['username'] ?? ''); ?>" disabled class="w-full bg-slate-100 border border-slate-100 rounded-xl px-4 py-3 text-sm font-semibold text-slate-400 cursor-not-allowed">
                                </div>
                            </div>

                            <div class="space-y-1.5">
                                <label class="text-[9px] font-black text-slate-400 uppercase tracking-widest pl-1">Store Description</label>
                                <textarea name="description" rows="3" class="w-full bg-slate-50 border border-slate-100 rounded-xl px-4 py-3 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-indigo-500/10 transition-all"><?php echo htmlspecialchars($store['description'] ?? ''); ?></textarea>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div class="space-y-1.5 opacity-70">
                                    <div class="flex items-center justify-between pl-1">
                                        <label class="text-[9px] font-black text-slate-400 uppercase tracking-widest">Account Email</label>
                                        <a href="/account" class="text-[8px] font-bold text-indigo-500 hover:underline">Change</a>
                                    </div>
                                    <div class="w-full bg-slate-100 border border-slate-100 rounded-xl px-4 py-3 text-xs font-bold text-slate-500 italic">
                                        <?php echo htmlspecialchars($store['user_email'] ?? 'Not set'); ?>
                                    </div>
                                </div>
                                <div class="space-y-1.5 opacity-70">
                                    <div class="flex items-center justify-between pl-1">
                                        <label class="text-[9px] font-black text-slate-400 uppercase tracking-widest">Contact Phone</label>
                                        <a href="/account" class="text-[8px] font-bold text-indigo-500 hover:underline">Change</a>
                                    </div>
                                    <div class="w-full bg-slate-100 border border-slate-100 rounded-xl px-4 py-3 text-xs font-bold text-slate-500 italic">
                                        <?php echo htmlspecialchars($store['user_phone'] ?: 'Not set — Update in Profile'); ?>
                                    </div>
                                </div>
                            </div>

                            <div class="space-y-1.5">
                                <label class="text-[9px] font-black text-slate-400 uppercase tracking-widest pl-1">Business Address</label>
                                <input type="text" name="address" value="<?php echo htmlspecialchars($store['address'] ?? ''); ?>" class="w-full bg-slate-50 border border-slate-100 rounded-xl px-4 py-3 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-indigo-500/10 transition-all">
                            </div>

                            <div class="pt-4 flex justify-end">
                                <button type="submit" class="bg-slate-900 border border-slate-800 text-white text-[11px] font-black uppercase tracking-widest px-10 py-4 rounded-xl hover:bg-black transition-all hover:scale-105 active:scale-95 shadow-xl shadow-slate-200">
                                    Update My Store
                                </button>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </form>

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
