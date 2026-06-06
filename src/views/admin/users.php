<?php
// src/views/admin/users.php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

// Guard: Admin only
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'ADMIN') {
    header("Location: /login");
    exit;
}

// Custom layout flags — suppress public header/footer
$hide_nav    = true;
$hide_footer = true;

// Handle User Creation
$message = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_user') {
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role     = $_POST['role'] ?? 'USER';

    if (empty($name) || empty($email) || empty($username) || empty($password)) {
        $error = "All fields are required.";
    } else {
        try {
            $checkStmt = db()->prepare("SELECT username, email FROM users WHERE username = ? OR email = ?");
            $checkStmt->execute([$username, $email]);
            $existing = $checkStmt->fetch(PDO::FETCH_ASSOC);

            if ($existing) {
                if (strtolower($existing['email']) === strtolower($email)) {
                    $error = "This email address is already in use.";
                } else {
                    $error = "This username is already taken.";
                }
            } else {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $new_id = uuidv4();
                $stmt = db()->prepare("INSERT INTO users (id, name, email, username, password, role) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$new_id, $name, $email, $username, $hashed, $role]);
                $message = "User created successfully!";
            }
        } catch (PDOException $e) {
            $error = "Failed to create user. Please try again later.";
        }
    }
}

// Fetch users
try {
    $stmt = db()->prepare("SELECT * FROM users ORDER BY created_at DESC LIMIT 50");
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $users = [];
}

// Role counts
$total_users = count($users);
$admin_count = count(array_filter($users, fn($u) => strtoupper($u['role'] ?? '') === 'ADMIN'));
$farmer_count = count(array_filter($users, fn($u) => strtoupper($u['role'] ?? '') === 'FARMER'));
$buyer_count = count(array_filter($users, fn($u) => strtoupper($u['role'] ?? '') === 'USER'));

$roleClasses = [
    'ADMIN'  => ['badge' => 'bg-indigo-50 text-indigo-600 border-indigo-100', 'dot' => 'bg-indigo-500', 'bg' => 'bg-indigo-50'],
    'FARMER' => ['badge' => 'bg-emerald-50 text-emerald-600 border-emerald-100', 'dot' => 'bg-emerald-500', 'bg' => 'bg-emerald-50'],
    'USER'   => ['badge' => 'bg-slate-100 text-slate-600 border-slate-100', 'dot' => 'bg-slate-400', 'bg' => 'bg-slate-50'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users — Coffee Connect</title>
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

        /* Modal */
        #add-user-modal { transition: opacity 0.25s ease; }
        #add-user-modal.hidden { display: none; }
        .modal-container { transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1); }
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
                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest">Users</span>
            </nav>
            <h1 class="text-lg font-black text-slate-800 tracking-tight leading-none">Users</h1>
        </div>
        <div class="flex items-center gap-3">
            <div class="hidden sm:flex items-center bg-slate-100/70 border border-slate-200/60 px-3.5 py-2 rounded-xl text-xs text-slate-400 w-52 gap-2 hover:border-slate-300 transition-colors cursor-text">
                <i data-lucide="search" class="size-3.5 text-slate-400"></i>
                <input type="text" placeholder="Search users..." id="table-search" oninput="filterTable()" class="bg-transparent border-none outline-none text-xs font-medium text-slate-700 placeholder:text-slate-400 w-full">
            </div>
            <button id="add-user-btn" class="flex items-center gap-1.5 bg-indigo-500 hover:bg-indigo-600 text-white px-3.5 py-2 rounded-xl text-[10px] font-bold transition-all shadow-lg shadow-indigo-100 hover:shadow-indigo-200 active:scale-[0.98]">
                <i data-lucide="user-plus" class="size-4"></i>
                <span>Add User</span>
            </button>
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
                    <div class="size-8 bg-indigo-50 rounded-xl flex items-center justify-center"><i data-lucide="users" class="size-4 text-indigo-600"></i></div>
                    <span class="text-[8px] font-bold text-indigo-500 uppercase tracking-widest">Total</span>
                </div>
                <p class="text-2xl font-black text-slate-800"><?php echo number_format($total_users); ?></p>
            </div>
            <div class="fade-in-d1 bg-white rounded-2xl border border-slate-200/60 p-4 shadow-sm">
                <div class="flex items-center gap-2 mb-2">
                    <div class="size-8 bg-emerald-50 rounded-xl flex items-center justify-center"><i data-lucide="tractor" class="size-4 text-emerald-600"></i></div>
                    <span class="text-[8px] font-bold text-emerald-500 uppercase tracking-widest">Farmers</span>
                </div>
                <p class="text-2xl font-black text-slate-800"><?php echo number_format($farmer_count); ?></p>
            </div>
            <div class="fade-in-d2 bg-white rounded-2xl border border-slate-200/60 p-4 shadow-sm">
                <div class="flex items-center gap-2 mb-2">
                    <div class="size-8 bg-indigo-50 rounded-xl flex items-center justify-center"><i data-lucide="shield" class="size-4 text-indigo-600"></i></div>
                    <span class="text-[8px] font-bold text-indigo-500 uppercase tracking-widest">Admins</span>
                </div>
                <p class="text-2xl font-black text-slate-800"><?php echo number_format($admin_count); ?></p>
            </div>
            <div class="fade-in-d3 bg-white rounded-2xl border border-slate-200/60 p-4 shadow-sm">
                <div class="flex items-center gap-2 mb-2">
                    <div class="size-8 bg-amber-50 rounded-xl flex items-center justify-center"><i data-lucide="shopping-bag" class="size-4 text-amber-600"></i></div>
                    <span class="text-[8px] font-bold text-amber-500 uppercase tracking-widest">Buyers</span>
                </div>
                <p class="text-2xl font-black text-slate-800"><?php echo number_format($buyer_count); ?></p>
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

        <!-- Users List -->
        <div class="bg-white rounded-2xl border border-slate-200/60 shadow-sm overflow-hidden fade-in">

            <!-- Mobile View -->
            <div class="md:hidden divide-y divide-slate-100">
                <?php if (empty($users)): ?>
                    <div class="px-6 py-16 text-center">
                        <div class="size-12 bg-slate-50 rounded-2xl flex items-center justify-center mx-auto mb-3 border border-slate-100">
                            <i data-lucide="users" class="size-5 text-slate-300"></i>
                        </div>
                        <p class="text-xs font-bold text-slate-400">No users found</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($users as $user_item):
                        $role_key = strtoupper($user_item['role'] ?? 'USER');
                        $rc = $roleClasses[$role_key] ?? ['badge' => 'bg-slate-100 text-slate-600 border-slate-100', 'dot' => 'bg-slate-400', 'bg' => 'bg-slate-50'];
                    ?>
                    <div class="p-4 space-y-2.5 hover:bg-slate-50/50 transition-colors">
                        <div class="flex justify-between items-start">
                            <div class="flex items-center gap-3">
                                <div class="size-10 <?php echo $rc['bg']; ?> rounded-xl flex items-center justify-center font-black text-sm border border-white/50 shadow-inner"
                                     style="color: <?php echo $role_key === 'ADMIN' ? '#6366f1' : ($role_key === 'FARMER' ? '#059669' : '#64748b'); ?>">
                                    <?php echo strtoupper(substr($user_item['name'], 0, 1)); ?>
                                </div>
                                <div>
                                    <p class="text-sm font-bold text-slate-800 leading-none mb-0.5"><?php echo htmlspecialchars($user_item['name']); ?></p>
                                    <p class="text-[9px] text-slate-400 font-medium"><?php echo htmlspecialchars($user_item['email']); ?></p>
                                </div>
                            </div>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[7px] font-black uppercase tracking-wider border <?php echo $rc['badge']; ?>">
                                <span class="size-1 rounded-full <?php echo $rc['dot']; ?>"></span>
                                <?php echo htmlspecialchars($user_item['role'] ?? 'USER'); ?>
                            </span>
                        </div>
                        <div class="flex justify-between items-center pl-[52px]">
                            <span class="text-[9px] text-slate-400 font-medium">Joined <?php echo date('M d, Y', strtotime($user_item['created_at'])); ?></span>
                            <div class="flex items-center gap-1.5">
                                <button class="size-7 bg-white border border-slate-200 rounded-lg flex items-center justify-center text-slate-400 hover:text-indigo-500 hover:border-indigo-200 transition-all shadow-sm" title="Edit">
                                    <i data-lucide="edit-2" class="size-3"></i>
                                </button>
                                <button class="size-7 bg-white border border-slate-200 rounded-lg flex items-center justify-center text-slate-400 hover:text-red-500 hover:border-red-200 transition-all shadow-sm" title="Suspend">
                                    <i data-lucide="shield-off" class="size-3"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Desktop View -->
            <div class="hidden md:block">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse" id="users-table">
                        <thead>
                            <tr class="bg-slate-50/80">
                                <th class="px-6 py-3.5 text-[8px] font-black text-slate-400 uppercase tracking-widest">User</th>
                                <th class="px-6 py-3.5 text-[8px] font-black text-slate-400 uppercase tracking-widest">Role</th>
                                <th class="px-6 py-3.5 text-[8px] font-black text-slate-400 uppercase tracking-widest">Joined</th>
                                <th class="px-6 py-3.5 text-[8px] font-black text-slate-400 uppercase tracking-widest text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100/50">
                            <?php if (empty($users)): ?>
                                <tr>
                                    <td colspan="4" class="px-6 py-16 text-center">
                                        <div class="flex flex-col items-center justify-center">
                                            <div class="size-14 bg-slate-50 rounded-2xl flex items-center justify-center mb-3 border border-slate-100">
                                                <i data-lucide="users" class="size-6 text-slate-300"></i>
                                            </div>
                                            <p class="text-sm font-bold text-slate-400">No users found</p>
                                            <p class="text-[10px] text-slate-300 font-medium mt-0.5">Users will appear here once they register.</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($users as $user_item):
                                    $role_key = strtoupper($user_item['role'] ?? 'USER');
                                    $rc = $roleClasses[$role_key] ?? ['badge' => 'bg-slate-100 text-slate-600 border-slate-100', 'dot' => 'bg-slate-400', 'bg' => 'bg-slate-50'];
                                ?>
                                <tr class="table-row">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3">
                                            <div class="size-10 <?php echo $rc['bg']; ?> rounded-xl flex items-center justify-center font-black text-sm border border-white/50 shadow-inner flex-shrink-0"
                                                 style="color: <?php echo $role_key === 'ADMIN' ? '#6366f1' : ($role_key === 'FARMER' ? '#059669' : '#64748b'); ?>">
                                                <?php echo strtoupper(substr($user_item['name'], 0, 1)); ?>
                                            </div>
                                            <div class="min-w-0">
                                                <p class="product-name text-xs font-bold text-slate-700 leading-none mb-0.5 truncate"><?php echo htmlspecialchars($user_item['name']); ?></p>
                                                <p class="text-[9px] text-slate-400 font-medium truncate"><?php echo htmlspecialchars($user_item['email']); ?></p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[9px] font-bold uppercase tracking-wider border <?php echo $rc['badge']; ?>">
                                            <span class="size-1.5 rounded-full <?php echo $rc['dot']; ?>"></span>
                                            <?php echo htmlspecialchars($user_item['role'] ?? 'USER'); ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-1.5">
                                            <i data-lucide="calendar" class="size-3 text-slate-400"></i>
                                            <span class="text-xs font-medium text-slate-500"><?php echo date('M d, Y', strtotime($user_item['created_at'])); ?></span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <div class="flex items-center justify-end gap-1.5">
                                            <button class="size-8 bg-white border border-slate-200 rounded-lg flex items-center justify-center text-slate-400 hover:text-indigo-500 hover:border-indigo-200 hover:bg-indigo-50 transition-all shadow-sm" title="Edit User">
                                                <i data-lucide="edit-2" class="size-3.5"></i>
                                            </button>
                                            <button class="size-8 bg-white border border-slate-200 rounded-lg flex items-center justify-center text-slate-400 hover:text-red-500 hover:border-red-200 hover:bg-red-50 transition-all shadow-sm" title="Suspend User">
                                                <i data-lucide="shield-off" class="size-3.5"></i>
                                            </button>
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

<!-- Add User Modal -->
<div id="add-user-modal" class="fixed inset-0 z-[100] hidden" role="dialog" aria-modal="true">
    <div class="flex items-center justify-center min-h-screen px-4">
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity modal-overlay" onclick="closeUserModal()"></div>
        <div class="modal-container relative bg-white w-full max-w-sm rounded-2xl shadow-2xl border border-slate-200/60 scale-95 opacity-0 p-0 overflow-hidden">
            <!-- Header -->
            <div class="px-6 pt-6 pb-4 border-b border-slate-100">
                <div class="flex items-center gap-3">
                    <div class="size-10 bg-indigo-50 rounded-xl flex items-center justify-center border border-indigo-100">
                        <i data-lucide="user-plus" class="size-5 text-indigo-600"></i>
                    </div>
                    <div>
                        <h2 class="text-sm font-black text-slate-800 tracking-tight">New User</h2>
                        <p class="text-[8px] text-slate-400 font-bold uppercase tracking-widest mt-0.5">Manual Account Creation</p>
                    </div>
                    <button onclick="closeUserModal()" class="ml-auto size-8 bg-slate-50 hover:bg-slate-100 border border-slate-200 rounded-full flex items-center justify-center text-slate-400 hover:text-slate-600 transition-all">
                        <i data-lucide="x" class="size-4"></i>
                    </button>
                </div>
            </div>

            <form method="POST" class="p-6 space-y-4">
                <input type="hidden" name="action" value="add_user">
                
                <div class="space-y-1.5">
                    <label class="text-[8px] font-black text-slate-400 uppercase tracking-widest flex items-center gap-1"><i data-lucide="user" class="size-3"></i> Full Name</label>
                    <input type="text" name="name" required placeholder="e.g. John Doe"
                           class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/10 focus:border-indigo-300 transition-all placeholder:text-slate-300">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="space-y-1.5">
                        <label class="text-[8px] font-black text-slate-400 uppercase tracking-widest flex items-center gap-1"><i data-lucide="at-sign" class="size-3"></i> Username</label>
                        <input type="text" name="username" required placeholder="johndoe"
                               class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/10 focus:border-indigo-300 transition-all placeholder:text-slate-300">
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-[8px] font-black text-slate-400 uppercase tracking-widest flex items-center gap-1"><i data-lucide="shield" class="size-3"></i> Role</label>
                        <select name="role"
                                class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-bold text-slate-600 focus:outline-none focus:ring-2 focus:ring-indigo-500/10 focus:border-indigo-300 transition-all appearance-none">
                            <option value="USER">Buyer</option>
                            <option value="FARMER">Farmer</option>
                            <option value="ADMIN">Admin</option>
                        </select>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label class="text-[8px] font-black text-slate-400 uppercase tracking-widest flex items-center gap-1"><i data-lucide="mail" class="size-3"></i> Email</label>
                    <input type="email" name="email" required placeholder="john@example.com"
                           class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/10 focus:border-indigo-300 transition-all placeholder:text-slate-300">
                </div>

                <div class="space-y-1.5">
                    <label class="text-[8px] font-black text-slate-400 uppercase tracking-widest flex items-center gap-1"><i data-lucide="lock" class="size-3"></i> Password</label>
                    <input type="password" name="password" required placeholder="••••••••"
                           class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/10 focus:border-indigo-300 transition-all placeholder:text-slate-300">
                </div>

                <button type="submit" class="w-full bg-indigo-500 hover:bg-indigo-600 text-white py-3 rounded-xl text-[10px] font-black uppercase tracking-[0.2em] transition-all shadow-lg shadow-indigo-100 active:scale-[0.98] flex items-center justify-center gap-2 mt-2">
                    <i data-lucide="sparkles" class="size-3.5"></i>
                    Create Account
                </button>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof lucide !== 'undefined') lucide.createIcons();

        // Modal Logic
        const modal = document.getElementById('add-user-modal');
        const modalContainer = modal.querySelector('.modal-container');
        const openBtn = document.getElementById('add-user-btn');

        window.openUserModal = function() {
            modal.classList.remove('hidden');
            setTimeout(() => {
                modalContainer.classList.remove('scale-95', 'opacity-0');
                modalContainer.classList.add('scale-100', 'opacity-100');
            }, 10);
            document.body.style.overflow = 'hidden';
        };

        window.closeUserModal = function() {
            modalContainer.classList.add('scale-95', 'opacity-0');
            modalContainer.classList.remove('scale-100', 'opacity-100');
            setTimeout(() => {
                modal.classList.add('hidden');
                document.body.style.overflow = '';
            }, 250);
        };

        openBtn.addEventListener('click', window.openUserModal);

        // Re-apply saved sidebar state
        const isCollapsed = localStorage.getItem('adminSidebarCollapsed') === 'true';
        if (isCollapsed) {
            document.getElementById('admin-sidebar')?.classList.add('collapsed');
            document.getElementById('admin-content')?.classList.add('sidebar-collapsed');
        }
    });

    // Table search filter
    function filterTable() {
        const query = document.getElementById('table-search')?.value.toLowerCase() || '';
        const rows = document.querySelectorAll('#users-table tbody tr');
        rows.forEach(row => {
            const name = row.querySelector('.product-name')?.textContent.toLowerCase() || '';
            const email = row.querySelector('.text-slate-400.font-medium')?.textContent.toLowerCase() || '';
            const role = row.querySelector('.font-bold.uppercase.tracking-wider')?.textContent.toLowerCase() || '';
            row.style.display = name.includes(query) || email.includes(query) || role.includes(query) ? '' : 'none';
        });
    }
</script>

</body>
</html>
