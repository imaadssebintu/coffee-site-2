<?php
// src/views/account.php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/db.php';

// Guard: User only
if (!isset($_SESSION['user_id'])) {
    header("Location: /login?redirect=/account");
    exit;
}

$user_id = $_SESSION['user_id'];
$message = '';
$error   = '';

// Fetch current user details
$stmt_user = db()->prepare("SELECT * FROM users WHERE id = ?");
$stmt_user->execute([$user_id]);
$currentUser = $stmt_user->fetch(PDO::FETCH_ASSOC);

// --- Handle Profile Update ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    $name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    
    if ($name && $email) {
        try {
            $stmt = db()->prepare("UPDATE users SET name = ?, email = ?, phone = ? WHERE id = ?");
            $stmt->execute([$name, $email, $phone, $user_id]);
            $_SESSION['user_name'] = $name;
            $_SESSION['user_email'] = $email;
            $_SESSION['user_phone'] = $phone;
            $message = "Profile updated successfully!";
            
            // Refresh local data
            $currentUser['name'] = $name;
            $currentUser['email'] = $email;
            $currentUser['phone'] = $phone;
        } catch (PDOException $e) {
            $error = "Failed to update profile. Email might already be taken.";
        }
    }
}

// --- Handle Password Change ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    $current = $_POST['current_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    $stmt = db()->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($current, $user['password'])) {
        $error = "Incorrect current password.";
    } elseif ($new !== $confirm) {
        $error = "New passwords do not match.";
    } elseif (strlen($new) < 6) {
        $error = "New password must be at least 6 characters long.";
    } else {
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $update = db()->prepare("UPDATE users SET password = ? WHERE id = ?");
        $update->execute([$hash, $user_id]);
        $message = "Password updated successfully!";
    }
}

// --- Fetch User Orders with Store Info ---
try {
    $stmt = db()->prepare("SELECT o.*, s.name as store_name, s.logo as store_logo
                          FROM orders o 
                          JOIN stores s ON o.store_id = s.id
                          WHERE o.user_id = ? 
                          ORDER BY o.created_at DESC");
    $stmt->execute([$user_id]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch items for each order
    foreach ($orders as &$order) {
        $stmt_items = db()->prepare("SELECT oi.*, p.name, p.images 
                                     FROM order_items oi 
                                     JOIN products p ON oi.product_id = p.id 
                                     WHERE oi.order_id = ?");
        $stmt_items->execute([$order['id']]);
        $order['items'] = $stmt_items->fetchAll(PDO::FETCH_ASSOC);
    }

    // --- Fetch Store Status ---
    $stmt_store = db()->prepare("SELECT * FROM stores WHERE user_id = ?");
    $stmt_store->execute([$user_id]);
    $user_store = $stmt_store->fetch(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $orders = [];
    $error = "Failed to retrieve order history.";
}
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
        <div class="fade-in">
            <div class="inline-flex items-center gap-2 px-4 py-1.5 bg-white/5 border border-white/10 rounded-full backdrop-blur-md mb-5">
                <span class="size-1.5 bg-indigo-400 rounded-full animate-ping"></span>
                <span class="text-[9px] font-black text-white/50 uppercase tracking-[0.25em]">My Account</span>
            </div>
            <h1 class="text-3xl md:text-5xl font-black text-white tracking-tight leading-tight">
                Welcome back,<br>
                <span class="text-transparent bg-clip-text bg-gradient-to-r from-indigo-400 to-amber-400"><?php echo htmlspecialchars(explode(' ', $_SESSION['user_name'])[0]); ?></span>
            </h1>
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
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            
            <!-- Left: Profile -->
            <div class="lg:col-span-4 space-y-4">
                <?php if ($message): ?>
                    <div class="fade-in p-3.5 bg-emerald-50 border border-emerald-200 rounded-xl text-emerald-700 text-[10px] font-black uppercase tracking-widest shadow-sm flex items-center gap-2.5">
                        <div class="size-6 bg-emerald-100 rounded-lg flex items-center justify-center shrink-0"><i data-lucide="check" class="size-3 text-emerald-600"></i></div>
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="fade-in p-3.5 bg-red-50 border border-red-200 rounded-xl text-red-700 text-[10px] font-black uppercase tracking-widest shadow-sm flex items-center gap-2.5">
                        <div class="size-6 bg-red-100 rounded-lg flex items-center justify-center shrink-0"><i data-lucide="alert-triangle" class="size-3 text-red-500"></i></div>
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <!-- Personal Settings -->
                <div class="fade-in bg-white rounded-2xl border border-slate-200/60 p-5 shadow-sm">
                    <div class="flex items-center gap-3 mb-4 pb-3 border-b border-slate-100">
                        <div class="size-8 bg-indigo-50 rounded-xl flex items-center justify-center border border-indigo-100">
                            <i data-lucide="settings" class="size-4 text-indigo-600"></i>
                        </div>
                        <div>
                            <h3 class="text-[10px] font-black text-slate-800 tracking-tight">Personal Settings</h3>
                            <p class="text-[7px] text-slate-400 uppercase tracking-widest">Update your details</p>
                        </div>
                    </div>
                    <form method="POST" class="space-y-3.5">
                        <input type="hidden" name="action" value="update_profile">
                        <div class="relative group">
                            <label class="block text-[8px] font-black text-slate-400 uppercase tracking-widest mb-1 ml-1">Full Name</label>
                            <div class="relative">
                                <i data-lucide="user" class="size-3.5 absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-300 group-focus-within:text-indigo-400 transition-colors pointer-events-none"></i>
                                <input type="text" name="full_name" value="<?php echo htmlspecialchars($_SESSION['user_name']); ?>" required
                                       class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-4 py-2.5 text-xs font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/10 focus:border-indigo-400/30 transition-all">
                            </div>
                        </div>
                        <div class="relative group">
                            <label class="block text-[8px] font-black text-slate-400 uppercase tracking-widest mb-1 ml-1">Email</label>
                            <div class="relative">
                                <i data-lucide="mail" class="size-3.5 absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-300 group-focus-within:text-indigo-400 transition-colors pointer-events-none"></i>
                                <input type="email" name="email" value="<?php echo htmlspecialchars($currentUser['email']); ?>" required
                                       class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-4 py-2.5 text-xs font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/10 focus:border-indigo-400/30 transition-all">
                            </div>
                        </div>
                        <div class="relative group">
                            <label class="block text-[8px] font-black text-slate-400 uppercase tracking-widest mb-1 ml-1">Phone Number</label>
                            <div class="relative">
                                <i data-lucide="phone" class="size-3.5 absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-300 group-focus-within:text-indigo-400 transition-colors pointer-events-none"></i>
                                <input type="text" name="phone" value="<?php echo htmlspecialchars($currentUser['phone'] ?? ''); ?>" placeholder="+256..."
                                       class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-4 py-2.5 text-xs font-bold text-slate-700 placeholder:text-slate-300 focus:outline-none focus:ring-2 focus:ring-indigo-500/10 focus:border-indigo-400/30 transition-all">
                            </div>
                        </div>
                        <button type="submit" class="w-full bg-gradient-to-r from-indigo-500 to-indigo-600 text-white py-3 rounded-xl font-black text-[10px] uppercase tracking-widest transition-all hover:-translate-y-0.5 active:translate-y-0 shadow-md shadow-indigo-200/40">
                            Update Profile
                        </button>
                    </form>
                </div>

                <!-- Security -->
                <div class="fade-in-d1 bg-white rounded-2xl border border-slate-200/60 p-5 shadow-sm">
                    <div class="flex items-center gap-3 mb-4 pb-3 border-b border-slate-100">
                        <div class="size-8 bg-red-50 rounded-xl flex items-center justify-center border border-red-100">
                            <i data-lucide="lock" class="size-4 text-red-600"></i>
                        </div>
                        <div>
                            <h3 class="text-[10px] font-black text-slate-800 tracking-tight">Security</h3>
                            <p class="text-[7px] text-slate-400 uppercase tracking-widest">Change your password</p>
                        </div>
                    </div>
                    <form method="POST" class="space-y-3.5">
                        <input type="hidden" name="action" value="change_password">
                        <div class="relative group">
                            <label class="block text-[8px] font-black text-slate-400 uppercase tracking-widest mb-1 ml-1">Current Password</label>
                            <div class="relative">
                                <i data-lucide="lock" class="size-3.5 absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-300 group-focus-within:text-red-400 transition-colors pointer-events-none"></i>
                                <input type="password" name="current_password" required
                                       class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-4 py-2.5 text-xs font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-red-500/10 focus:border-red-400/30 transition-all">
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div class="relative group">
                                <label class="block text-[8px] font-black text-slate-400 uppercase tracking-widest mb-1 ml-1">New Password</label>
                                <div class="relative">
                                    <i data-lucide="key" class="size-3.5 absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-300 group-focus-within:text-red-400 transition-colors pointer-events-none"></i>
                                    <input type="password" name="new_password" required
                                           class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-4 py-2.5 text-xs font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-red-500/10 focus:border-red-400/30 transition-all">
                                </div>
                            </div>
                            <div class="relative group">
                                <label class="block text-[8px] font-black text-slate-400 uppercase tracking-widest mb-1 ml-1">Confirm New</label>
                                <div class="relative">
                                    <i data-lucide="check-circle" class="size-3.5 absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-300 group-focus-within:text-red-400 transition-colors pointer-events-none"></i>
                                    <input type="password" name="confirm_password" required
                                           class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-4 py-2.5 text-xs font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-red-500/10 focus:border-red-400/30 transition-all">
                                </div>
                            </div>
                        </div>
                        <button type="submit" class="w-full bg-gradient-to-r from-red-500 to-red-600 text-white py-3 rounded-xl font-black text-[10px] uppercase tracking-widest transition-all hover:-translate-y-0.5 active:translate-y-0 shadow-md shadow-red-200/40">
                            Update Password
                        </button>
                    </form>
                </div>

                <!-- Rewards Card -->
                <div class="fade-in-d2 bg-gradient-to-br from-indigo-600 to-indigo-800 rounded-2xl p-6 text-white shadow-xl shadow-indigo-200/40 relative overflow-hidden group">
                    <div class="relative z-10">
                        <p class="text-[8px] font-black text-indigo-200 uppercase tracking-[0.25em] mb-4">Coffee Connect Rewards</p>
                        <div class="flex items-baseline gap-1">
                            <span class="text-2xl font-black tracking-tight">UGX 0.00</span>
                        </div>
                        <button class="mt-4 text-[8px] font-black uppercase tracking-widest bg-white/10 hover:bg-white/20 px-3.5 py-1.5 rounded-lg transition-all border border-white/10">
                            <i data-lucide="sparkles" class="size-3 inline-block mr-1"></i>
                            Claim Points
                        </button>
                    </div>
                    <i data-lucide="sparkles" class="absolute -bottom-2 -right-2 size-20 text-white/5 rotate-12 group-hover:rotate-0 transition-transform duration-500"></i>
                </div>

                <!-- Store Status -->
                <?php if (!$user_store): ?>
                    <div class="fade-in-d3 bg-white rounded-2xl border border-slate-200/60 p-5 shadow-sm group hover:border-indigo-200 transition-all">
                        <div class="flex items-center gap-3 mb-4 pb-3 border-b border-slate-100">
                            <div class="size-8 bg-amber-50 rounded-xl flex items-center justify-center border border-amber-100 group-hover:bg-amber-100 transition-colors">
                                <i data-lucide="store" class="size-4 text-amber-600"></i>
                            </div>
                            <div>
                                <h3 class="text-[10px] font-black text-slate-800 tracking-tight">Become a Farmer</h3>
                                <p class="text-[7px] text-slate-400 uppercase tracking-widest">Start selling your coffee</p>
                            </div>
                        </div>
                        <p class="text-[10px] font-bold text-slate-500 mb-4 leading-relaxed">Start selling your premium coffee beans directly to enthusiasts.</p>
                        <a href="/become-farmer" class="flex items-center justify-center gap-2 w-full bg-gradient-to-r from-amber-500 to-amber-600 text-white py-3 rounded-xl font-black text-[10px] uppercase tracking-widest transition-all hover:-translate-y-0.5 active:translate-y-0 shadow-md shadow-amber-200/40">
                            <i data-lucide="plus-circle" class="size-3.5"></i>
                            Open Store
                        </a>
                    </div>
                <?php else: ?>
                    <div class="fade-in-d3 bg-white rounded-2xl border border-slate-200/60 p-5 shadow-sm">
                        <div class="flex items-center gap-3 mb-4 pb-3 border-b border-slate-100">
                            <div class="size-8 bg-emerald-50 rounded-xl flex items-center justify-center border border-emerald-100">
                                <i data-lucide="store" class="size-4 text-emerald-600"></i>
                            </div>
                            <div>
                                <h3 class="text-[10px] font-black text-slate-800 tracking-tight">Store Status</h3>
                            </div>
                        </div>
                        
                        <?php if ($user_store['status'] === 'pending'): ?>
                            <div class="flex items-center gap-3 p-3 bg-amber-50 rounded-xl border border-amber-100 mb-3">
                                <div class="size-8 bg-white rounded-lg flex items-center justify-center text-amber-500 shadow-sm shrink-0">
                                    <i data-lucide="clock" class="size-4"></i>
                                </div>
                                <div>
                                    <p class="text-[9px] font-black text-amber-800 uppercase tracking-widest leading-none mb-0.5">Under Review</p>
                                    <p class="text-[8px] font-bold text-amber-600/70 uppercase tracking-tight">Reviewing Request</p>
                                </div>
                            </div>
                        <?php elseif ($user_store['status'] === 'approved'): ?>
                            <div class="flex items-center gap-3 p-3 bg-emerald-50 rounded-xl border border-emerald-100 mb-4">
                                <div class="size-8 bg-white rounded-lg flex items-center justify-center text-emerald-500 shadow-sm shrink-0">
                                    <i data-lucide="check-circle" class="size-4"></i>
                                </div>
                                <div>
                                    <p class="text-[9px] font-black text-emerald-800 uppercase tracking-widest leading-none mb-0.5">Store Active</p>
                                    <p class="text-[10px] font-black text-slate-800 tracking-tight"><?php echo htmlspecialchars($user_store['name']); ?></p>
                                </div>
                            </div>
                            <a href="/farmer" class="flex items-center justify-center gap-2 w-full bg-gradient-to-r from-indigo-500 to-indigo-600 text-white py-3 rounded-xl font-black text-[10px] uppercase tracking-widest transition-all hover:-translate-y-0.5 active:translate-y-0 shadow-md shadow-indigo-200/40">
                                <i data-lucide="layout-dashboard" class="size-3.5"></i>
                                Farmer Portal
                            </a>
                        <?php elseif ($user_store['status'] === 'rejected'): ?>
                            <div class="flex items-center gap-3 p-3 bg-red-50 rounded-xl border border-red-100 mb-3">
                                <div class="size-8 bg-white rounded-lg flex items-center justify-center text-red-500 shadow-sm shrink-0">
                                    <i data-lucide="x-circle" class="size-4"></i>
                                </div>
                                <div>
                                    <p class="text-[9px] font-black text-red-800 uppercase tracking-widest leading-none mb-0.5">Rejected</p>
                                    <p class="text-[8px] font-bold text-red-600/70 uppercase tracking-tight">Policy Violation</p>
                                </div>
                            </div>
                            <a href="/become-farmer" class="block text-center text-[9px] font-black text-indigo-500 uppercase tracking-widest hover:text-indigo-600 transition-colors">Try Again</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Right: Order History -->
            <div class="lg:col-span-8 space-y-4">
                <div class="fade-in flex items-center justify-between px-1">
                    <div>
                        <h2 class="text-sm font-black text-slate-800 tracking-tight">My Purchases</h2>
                        <div class="flex items-center gap-2 mt-1">
                            <div class="flex items-center bg-slate-100/70 border border-slate-200/60 px-3 py-1.5 rounded-xl text-xs text-slate-400 w-44 gap-2 hover:border-slate-300 transition-colors cursor-text">
                                <i data-lucide="search" class="size-3 text-slate-400"></i>
                                <input type="text" placeholder="Search orders..." id="table-search" oninput="filterTable()" class="bg-transparent border-none outline-none text-[9px] font-medium text-slate-700 placeholder:text-slate-400 w-full">
                            </div>
                        </div>
                    </div>
                    <span class="text-[8px] font-black bg-white px-2.5 py-1 rounded-lg text-indigo-500 border border-slate-200 uppercase tracking-widest shadow-sm"><?php echo count($orders); ?> Orders</span>
                </div>

                <?php if (empty($orders)): ?>
                    <div class="fade-in-d1 bg-white rounded-2xl border border-dashed border-slate-200 p-16 text-center shadow-sm">
                        <div class="size-14 bg-slate-50 rounded-2xl flex items-center justify-center mx-auto mb-4 border border-slate-100">
                            <i data-lucide="package-search" class="size-6 text-slate-300"></i>
                        </div>
                        <h4 class="text-[10px] font-black text-slate-400 uppercase tracking-widest">History is Empty</h4>
                        <p class="text-[10px] text-slate-300 mt-1">Start shopping to see your orders here.</p>
                        <a href="/shop" class="inline-flex items-center gap-2 mt-6 bg-gradient-to-r from-indigo-500 to-indigo-600 text-white px-6 py-2.5 rounded-xl font-black text-[9px] uppercase tracking-widest transition-all hover:-translate-y-0.5 active:translate-y-0 shadow-md shadow-indigo-200/40">
                            <i data-lucide="shopping-bag" class="size-3.5"></i>
                            Browse Catalog
                        </a>
                    </div>
                <?php else: ?>
                    <div class="space-y-3" id="orders-list">
                        <?php foreach ($orders as $i => $o): 
                            $statusMap = [
                                'ORDER_PLACED' => ['label' => 'PLACED', 'color' => 'bg-amber-50 text-amber-600 border-amber-100', 'dot' => 'bg-amber-500'],
                                'PROCESSING'   => ['label' => 'INTAKE', 'color' => 'bg-indigo-50 text-indigo-600 border-indigo-100', 'dot' => 'bg-indigo-500'],
                                'SHIPPED'      => ['label' => 'TRANSIT', 'color' => 'bg-blue-50 text-blue-600 border-blue-100', 'dot' => 'bg-blue-500'],
                                'DELIVERED'    => ['label' => 'ARRIVED', 'color' => 'bg-emerald-50 text-emerald-600 border-emerald-100', 'dot' => 'bg-emerald-500'],
                            ];
                            $s = $statusMap[$o['status']] ?? ['label' => $o['status'], 'color' => 'bg-slate-50 text-slate-500 border-slate-100', 'dot' => 'bg-slate-500'];
                            $delay = $i === 0 ? '' : ($i <= 4 ? '-d' . $i : '');
                            $storeName = htmlspecialchars($o['store_name']);
                            $colorParts = explode(' ', $s['color']);
                            $borderColor = $colorParts[2] ?? 'border-slate-200';
                        ?>
                        <div class="fade-in<?php echo $delay; ?> bg-white rounded-2xl border border-slate-200/60 p-4 shadow-sm table-row border-l-[3px] <?php echo $borderColor; ?>" data-search="<?php echo strtolower($o['id'] . ' ' . ($o['store_name'] ?? '') . ' ' . $o['status']); ?>">
                            <div class="flex items-center justify-between gap-4">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="size-10 bg-slate-50 rounded-xl overflow-hidden flex items-center justify-center border border-slate-100 shrink-0">
                                        <?php if ($o['store_logo']): ?>
                                            <img src="<?php echo htmlspecialchars($o['store_logo']); ?>" class="w-full h-full object-cover">
                                        <?php else: ?>
                                            <i data-lucide="store" class="size-4 text-slate-300"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-[7px] font-black text-indigo-500 uppercase tracking-widest"><?php echo $storeName; ?></p>
                                        <h4 class="text-xs font-bold text-slate-800 tracking-tight truncate">#<?php echo substr($o['id'], 0, 8); ?></h4>
                                    </div>
                                </div>

                                <div class="flex items-center gap-3 shrink-0">
                                    <div class="text-right hidden sm:block">
                                        <p class="text-[8px] font-black text-slate-300 uppercase tracking-widest">Total</p>
                                        <p class="text-xs font-black text-slate-800">UGX <?php echo number_format($o['total'], 0); ?></p>
                                    </div>
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[7px] font-black uppercase tracking-wider border <?php echo $s['color']; ?>">
                                        <span class="size-1 rounded-full <?php echo $s['dot']; ?>"></span>
                                        <?php echo $s['label']; ?>
                                    </span>
                                    <a href="/order/<?php echo htmlspecialchars($o['id']); ?>" class="size-8 bg-white border border-slate-200 rounded-lg flex items-center justify-center text-slate-400 hover:text-indigo-500 hover:border-indigo-200 hover:bg-indigo-50 transition-all shadow-sm">
                                        <i data-lucide="chevron-right" class="size-4"></i>
                                    </a>
                                </div>
                            </div>

                            <!-- Order items mini-view -->
                            <div class="mt-3 pt-3 border-t border-slate-100 flex items-center gap-2 overflow-hidden">
                                <?php foreach (array_slice($o['items'], 0, 4) as $item): 
                                    $imgs = json_decode($item['images'], true);
                                    $img = !empty($imgs) ? $imgs[0] : '/assets/placeholder-product.png';
                                ?>
                                    <div class="size-7 bg-slate-50 rounded-lg overflow-hidden border border-slate-100 shrink-0 shadow-sm ring-1 ring-white">
                                        <img src="<?php echo htmlspecialchars($img); ?>" class="size-full object-cover grayscale hover:grayscale-0 transition-all">
                                    </div>
                                <?php endforeach; ?>
                                <?php if (count($o['items']) > 4): ?>
                                    <span class="text-[7px] font-black text-slate-300 ml-1">+<?php echo count($o['items']) - 4; ?></span>
                                <?php endif; ?>
                                <span class="ml-auto text-[7px] font-black text-slate-300 uppercase tracking-widest"><?php echo date('M d, Y', strtotime($o['created_at'])); ?></span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<script>
    if (typeof lucide !== 'undefined') lucide.createIcons();

    // Table search filter
    function filterTable() {
        const query = document.getElementById('table-search')?.value.toLowerCase() || '';
        const rows = document.querySelectorAll('#orders-list > div');
        rows.forEach(row => {
            const searchData = row.getAttribute('data-search') || '';
            row.style.display = searchData.includes(query) ? '' : 'none';
        });
    }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
