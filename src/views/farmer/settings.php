<?php
// src/views/farmer/settings.php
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

// Fetch Farmer's User Account & Store Info
try {
    // User Data
    $stmt = db()->prepare("SELECT name, email, password FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // Store Data
    $stmt = db()->prepare("SELECT id, status, is_active FROM stores WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $store = $stmt->fetch(PDO::FETCH_ASSOC);
    $status = $store['status'] ?? 'none';
    $store_id = $store['id'] ?? null;

} catch (PDOException $e) {
    $user = null;
    $store = null;
    $status = 'none';
}

if ($status !== 'approved') {
    header("Location: /farmer");
    exit;
}

// --- Handle Form Actions ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    // 1. Profile Update
    if ($action === 'update_profile') {
        $name  = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        if ($name && $email) {
            try {
                $stmt = db()->prepare("UPDATE users SET name = ?, email = ? WHERE id = ?");
                $stmt->execute([$name, $email, $user_id]);
                $_SESSION['user_name'] = $name;
                $_SESSION['user_email'] = $email;
                $message = "Personal profile updated successfully!";
                $user['name'] = $name;
                $user['email'] = $email;
            } catch (PDOException $e) {
                $error = "Failed to update profile. Email might be in use.";
            }
        }
    }

    // 2. Password Change
    if ($action === 'change_password') {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if (!password_verify($current, $user['password'])) {
            $error = "Incorrect current password.";
        } elseif ($new !== $confirm) {
            $error = "New passwords do not match.";
        } elseif (strlen($new) < 6) {
            $error = "Password must be at least 6 characters.";
        } else {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            db()->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$hash, $user_id]);
            $message = "Password updated successfully!";
        }
    }

    // 3. Store Status Toggle
    if ($action === 'toggle_store_status') {
        $new_status = isset($_POST['is_active']) ? 1 : 0;
        try {
            db()->prepare("UPDATE stores SET is_active = ? WHERE id = ?")->execute([$new_status, $store_id]);
            $store['is_active'] = $new_status;
            $message = "Store status updated to " . ($new_status ? "ACTIVE" : "CLOSED");
        } catch (PDOException $e) {
            $error = "Failed to update store status.";
        }
    }
}

// Custom layout flags
$hide_nav = true;
$hide_footer = true;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Farmer Settings — Coffee Connect</title>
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
                    <a href="/farmer" class="text-[9px] font-bold text-indigo-500 uppercase tracking-widest hover:text-indigo-600 transition-colors">Portal</a>
                    <i data-lucide="chevron-right" class="size-2.5 text-slate-300"></i>
                    <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest">Settings</span>
                </nav>
                <h1 class="text-lg font-black text-slate-800 tracking-tight leading-none">Settings</h1>
            </div>
            <div class="size-9 bg-gradient-to-br from-indigo-500 to-indigo-700 rounded-xl flex items-center justify-center text-xs font-black text-white shadow-lg shadow-indigo-100 ring-2 ring-white">
                <?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?>
            </div>
        </header>

        <main class="px-4 lg:px-8 py-6 max-w-4xl mx-auto">

            <?php if ($message): ?>
                <div class="fade-in mb-6 p-4 bg-emerald-50 border border-emerald-200 rounded-2xl flex items-center gap-3 text-emerald-700 text-xs font-bold shadow-sm">
                    <div class="size-7 bg-emerald-100 rounded-lg flex items-center justify-center shrink-0"><i data-lucide="check-circle" class="size-4 text-emerald-600"></i></div>
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="fade-in mb-6 p-4 bg-red-50 border border-red-200 rounded-2xl flex items-center gap-3 text-red-700 text-xs font-bold shadow-sm">
                    <div class="size-7 bg-red-100 rounded-lg flex items-center justify-center shrink-0"><i data-lucide="alert-circle" class="size-4 text-red-500"></i></div>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                
                <!-- Personal Account Card -->
                <div class="fade-in bg-white rounded-2xl border border-slate-200/60 p-5 md:p-6 shadow-sm">
                    <div class="flex items-center gap-3 mb-5 pb-4 border-b border-slate-100">
                        <div class="size-9 bg-indigo-50 rounded-xl flex items-center justify-center border border-indigo-100">
                            <i data-lucide="user" class="size-4 text-indigo-600"></i>
                        </div>
                        <div>
                            <h3 class="text-xs font-black text-slate-800 tracking-tight">Personal Profile</h3>
                            <p class="text-[8px] text-slate-400">Your account details</p>
                        </div>
                    </div>
                    <form method="POST" class="space-y-3.5">
                        <input type="hidden" name="action" value="update_profile">
                        <div class="relative group">
                            <label class="block text-[8px] font-black text-slate-400 uppercase tracking-widest mb-1.5 ml-1">Full Name</label>
                            <div class="relative">
                                <i data-lucide="user" class="size-3.5 absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-300 group-focus-within:text-indigo-400 transition-colors pointer-events-none"></i>
                                <input type="text" name="full_name" value="<?php echo htmlspecialchars($user['name'] ?? ''); ?>" required
                                       class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-4 py-2.5 text-xs font-semibold text-slate-700 placeholder:text-slate-300 focus:outline-none focus:ring-2 focus:ring-indigo-500/10 focus:border-indigo-400/30 transition-all">
                            </div>
                        </div>
                        <div class="relative group">
                            <label class="block text-[8px] font-black text-slate-400 uppercase tracking-widest mb-1.5 ml-1">Email Address</label>
                            <div class="relative">
                                <i data-lucide="mail" class="size-3.5 absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-300 group-focus-within:text-indigo-400 transition-colors pointer-events-none"></i>
                                <input type="email" name="email" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" required
                                       class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-4 py-2.5 text-xs font-semibold text-slate-700 placeholder:text-slate-300 focus:outline-none focus:ring-2 focus:ring-indigo-500/10 focus:border-indigo-400/30 transition-all">
                            </div>
                        </div>
                        <button type="submit" class="w-full bg-gradient-to-r from-indigo-500 to-indigo-600 text-white text-[9px] font-black uppercase tracking-widest py-3 rounded-xl transition-all hover:-translate-y-0.5 active:translate-y-0 shadow-md shadow-indigo-200/40 mt-1">
                            Save Profile
                        </button>
                    </form>
                </div>

                <!-- Security Card -->
                <div class="fade-in-d1 bg-white rounded-2xl border border-slate-200/60 p-5 md:p-6 shadow-sm">
                    <div class="flex items-center gap-3 mb-5 pb-4 border-b border-slate-100">
                        <div class="size-9 bg-red-50 rounded-xl flex items-center justify-center border border-red-100">
                            <i data-lucide="shield" class="size-4 text-red-600"></i>
                        </div>
                        <div>
                            <h3 class="text-xs font-black text-slate-800 tracking-tight">Access Security</h3>
                            <p class="text-[8px] text-slate-400">Change your password</p>
                        </div>
                    </div>
                    <form method="POST" class="space-y-3.5">
                        <input type="hidden" name="action" value="change_password">
                        <div class="relative group">
                            <label class="block text-[8px] font-black text-slate-400 uppercase tracking-widest mb-1.5 ml-1">Current Password</label>
                            <div class="relative">
                                <i data-lucide="lock" class="size-3.5 absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-300 group-focus-within:text-red-400 transition-colors pointer-events-none"></i>
                                <input type="password" name="current_password" required
                                       class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-4 py-2.5 text-xs font-semibold text-slate-700 placeholder:text-slate-300 focus:outline-none focus:ring-2 focus:ring-red-500/10 focus:border-red-400/30 transition-all">
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div class="relative group">
                                <label class="block text-[8px] font-black text-slate-400 uppercase tracking-widest mb-1.5 ml-1">New Password</label>
                                <div class="relative">
                                    <i data-lucide="key" class="size-3.5 absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-300 group-focus-within:text-red-400 transition-colors pointer-events-none"></i>
                                    <input type="password" name="new_password" required
                                           class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-4 py-2.5 text-xs font-semibold text-slate-700 placeholder:text-slate-300 focus:outline-none focus:ring-2 focus:ring-red-500/10 focus:border-red-400/30 transition-all">
                                </div>
                            </div>
                            <div class="relative group">
                                <label class="block text-[8px] font-black text-slate-400 uppercase tracking-widest mb-1.5 ml-1">Confirm New</label>
                                <div class="relative">
                                    <i data-lucide="check-circle" class="size-3.5 absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-300 group-focus-within:text-red-400 transition-colors pointer-events-none"></i>
                                    <input type="password" name="confirm_password" required
                                           class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-4 py-2.5 text-xs font-semibold text-slate-700 placeholder:text-slate-300 focus:outline-none focus:ring-2 focus:ring-red-500/10 focus:border-red-400/30 transition-all">
                                </div>
                            </div>
                        </div>
                        <button type="submit" class="w-full bg-gradient-to-r from-red-500 to-red-600 text-white text-[9px] font-black uppercase tracking-widest py-3 rounded-xl transition-all hover:-translate-y-0.5 active:translate-y-0 shadow-md shadow-red-200/40 mt-1">
                            Update Password
                        </button>
                    </form>
                </div>

                <!-- Operational Status Card -->
                <div class="fade-in-d2 bg-white rounded-2xl border border-slate-200/60 p-5 md:p-6 shadow-sm md:col-span-2">
                    <div class="flex items-center gap-3 mb-5 pb-4 border-b border-slate-100">
                        <div class="size-9 bg-emerald-50 rounded-xl flex items-center justify-center border border-emerald-100">
                            <i data-lucide="store" class="size-4 text-emerald-600"></i>
                        </div>
                        <div>
                            <h3 class="text-xs font-black text-slate-800 tracking-tight">Operational Status</h3>
                            <p class="text-[8px] text-slate-400">Global Store Visibility</p>
                        </div>
                    </div>
                    
                    <div class="flex flex-col sm:flex-row items-center justify-between p-5 bg-slate-50 rounded-xl border border-slate-100 gap-4">
                        <div class="space-y-1 text-center sm:text-left">
                            <h4 class="text-xs font-black text-slate-700 leading-none">Marketplace Availability</h4>
                            <p class="text-[10px] font-medium text-slate-400 max-w-md leading-tight">Temporarily hide your farm store from the global catalog.</p>
                        </div>
                        
                        <form method="POST" class="flex items-center gap-4 shrink-0">
                            <input type="hidden" name="action" value="toggle_store_status">
                            <div class="flex items-center gap-3">
                                <span class="text-[9px] font-black uppercase tracking-widest <?php echo ($store['is_active'] ?? 0) ? 'text-emerald-600' : 'text-slate-400'; ?>">
                                    <?php echo ($store['is_active'] ?? 0) ? 'Open' : 'Closed'; ?>
                                </span>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="is_active" class="sr-only peer" <?php echo ($store['is_active'] ?? 0) ? 'checked' : ''; ?> onchange="this.form.submit()">
                                    <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-500"></div>
                                </label>
                            </div>
                        </form>
                    </div>
                </div>

            </div>
        </main>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (typeof lucide !== 'undefined') lucide.createIcons();
            if (localStorage.getItem('farmerSidebarCollapsed') === 'true') {
                document.getElementById('farmer-sidebar')?.classList.add('collapsed');
                document.getElementById('farmer-content')?.classList.add('sidebar-collapsed');
            }
        });
    </script>
</body>
</html>
