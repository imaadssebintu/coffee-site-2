<?php
// src/views/admin/settings.php
require_once __DIR__ . '/../../includes/db.php';

// Guard: Admin only
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'ADMIN') {
    header("Location: /login");
    exit;
}

// Custom layout flags — suppress public header/footer
$hide_nav    = true;
$hide_footer = true;

// Placeholder for platform settings
$settings = [
    'site_name'        => 'Coffee Connect',
    'site_description' => 'Multi-vendor E-commerce Platform',
    'contact_email'    => 'admin@coffeeconnect.ug',
    'currency'         => 'USD',
    'maintenance_mode' => false,
    'allow_registrations' => true,
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Platform Settings — Coffee Connect</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { font-family: 'Inter', sans-serif; background: #f1f5f9; }
        .glass-header { backdrop-filter: blur(12px); background: rgba(255, 255, 255, 0.85); border-bottom: 1px solid rgba(226, 232, 240, 0.6); }
        @supports (background: -webkit-backdrop-filter) { .glass-header { background: rgba(255, 255, 255, 0.75); } }
        .fade-in { animation: fadeInUp 0.4s ease-out both; }
        .fade-in-d1 { animation: fadeInUp 0.4s ease-out 0.08s both; }
        .fade-in-d2 { animation: fadeInUp 0.4s ease-out 0.16s both; }
        @keyframes fadeInUp { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        .toggle-switch { transition: all 0.2s ease; }
        .toggle-switch.active { background: #6366f1; }
        .toggle-switch.active .toggle-knob { transform: translateX(100%); background: white; }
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
                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest">Settings</span>
            </nav>
            <h1 class="text-lg font-black text-slate-800 tracking-tight leading-none">Settings</h1>
        </div>
        <div class="flex items-center gap-3">
             <button class="flex items-center gap-1.5 bg-indigo-500 hover:bg-indigo-600 text-white px-3.5 py-2 rounded-xl text-[10px] font-bold transition-all shadow-lg shadow-indigo-100 hover:shadow-indigo-200 active:scale-[0.98]">
                <i data-lucide="save" class="size-3.5"></i>
                <span>Save Changes</span>
            </button>
            <div class="h-7 w-px bg-slate-200 mx-0.5"></div>
            <div class="size-9 bg-gradient-to-br from-indigo-500 to-indigo-700 rounded-xl flex items-center justify-center text-xs font-black text-white shadow-lg shadow-indigo-100 ring-2 ring-white">
                <?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?>
            </div>
        </div>
    </header>

    <!-- Page body -->
    <main class="px-4 lg:px-8 py-6 max-w-4xl mx-auto space-y-6">

        <!-- General Settings -->
        <section class="fade-in bg-white rounded-2xl border border-slate-200/60 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center gap-2.5 bg-slate-50/50">
                <div class="size-8 bg-indigo-50 rounded-xl flex items-center justify-center border border-indigo-100">
                    <i data-lucide="settings-2" class="size-4 text-indigo-600"></i>
                </div>
                <div>
                    <h2 class="text-[10px] font-black text-slate-700 uppercase tracking-widest">General Configuration</h2>
                    <p class="text-[8px] text-slate-400 font-bold uppercase tracking-wider mt-0.5">Core platform settings</p>
                </div>
            </div>
            <div class="p-5 space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <label class="text-[8px] font-black text-slate-400 uppercase tracking-widest flex items-center gap-1">
                            <i data-lucide="globe" class="size-2.5"></i> Site Name
                        </label>
                        <input type="text" value="<?php echo htmlspecialchars($settings['site_name']); ?>"
                               class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/10 focus:border-indigo-300 transition-all">
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-[8px] font-black text-slate-400 uppercase tracking-widest flex items-center gap-1">
                            <i data-lucide="mail" class="size-2.5"></i> Support Email
                        </label>
                        <input type="email" value="<?php echo htmlspecialchars($settings['contact_email']); ?>"
                               class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/10 focus:border-indigo-300 transition-all">
                    </div>
                </div>
                <div class="space-y-1.5">
                    <label class="text-[8px] font-black text-slate-400 uppercase tracking-widest flex items-center gap-1">
                        <i data-lucide="align-left" class="size-2.5"></i> Meta Description
                    </label>
                    <textarea rows="3" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/10 focus:border-indigo-300 transition-all resize-none"><?php echo htmlspecialchars($settings['site_description']); ?></textarea>
                </div>
            </div>
        </section>

        <!-- Feature Controls -->
        <section class="fade-in-d1 bg-white rounded-2xl border border-slate-200/60 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center gap-2.5 bg-slate-50/50">
                <div class="size-8 bg-emerald-50 rounded-xl flex items-center justify-center border border-emerald-100">
                    <i data-lucide="toggle-right" class="size-4 text-emerald-600"></i>
                </div>
                <div>
                    <h2 class="text-[10px] font-black text-slate-700 uppercase tracking-widest">Feature Controls</h2>
                    <p class="text-[8px] text-slate-400 font-bold uppercase tracking-wider mt-0.5">Toggle platform features</p>
                </div>
            </div>
            <div class="p-5 divide-y divide-slate-100">
                <!-- Maintenance Mode -->
                <div class="flex items-center justify-between py-4 first:pt-0 last:pb-0">
                    <div class="flex items-start gap-3 min-w-0">
                        <div class="size-9 bg-amber-50 rounded-xl flex items-center justify-center border border-amber-100 flex-shrink-0 mt-0.5">
                            <i data-lucide="power" class="size-4 text-amber-600"></i>
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-slate-700">Maintenance Mode</p>
                            <p class="text-[9px] text-slate-400 font-medium mt-0.5">Take the site offline for updates and maintenance</p>
                        </div>
                    </div>
                    <button class="toggle-switch relative w-12 h-6 bg-slate-200 rounded-full flex-shrink-0 ml-3" onclick="this.classList.toggle('active')">
                        <span class="toggle-knob absolute top-0.5 left-0.5 size-5 bg-white rounded-full shadow-md border border-slate-200 transition-transform duration-200"></span>
                    </button>
                </div>
                <!-- User Registration -->
                <div class="flex items-center justify-between py-4 first:pt-0 last:pb-0">
                    <div class="flex items-start gap-3 min-w-0">
                        <div class="size-9 bg-emerald-50 rounded-xl flex items-center justify-center border border-emerald-100 flex-shrink-0 mt-0.5">
                            <i data-lucide="user-plus" class="size-4 text-emerald-600"></i>
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-slate-700">Allow Farmer Registrations</p>
                            <p class="text-[9px] text-slate-400 font-medium mt-0.5">Enable or disable new farmer account signups</p>
                        </div>
                    </div>
                    <button class="toggle-switch active relative w-12 h-6 bg-slate-200 rounded-full flex-shrink-0 ml-3" onclick="this.classList.toggle('active')">
                        <span class="toggle-knob absolute top-0.5 left-0.5 size-5 bg-white rounded-full shadow-md border border-slate-200 transition-transform duration-200"></span>
                    </button>
                </div>
                <!-- Email Notifications -->
                <div class="flex items-center justify-between py-4 first:pt-0 last:pb-0">
                    <div class="flex items-start gap-3 min-w-0">
                        <div class="size-9 bg-blue-50 rounded-xl flex items-center justify-center border border-blue-100 flex-shrink-0 mt-0.5">
                            <i data-lucide="bell" class="size-4 text-blue-600"></i>
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-slate-700">System Notifications</p>
                            <p class="text-[9px] text-slate-400 font-medium mt-0.5">Send automated alerts for orders and registrations</p>
                        </div>
                    </div>
                    <button class="toggle-switch active relative w-12 h-6 bg-slate-200 rounded-full flex-shrink-0 ml-3" onclick="this.classList.toggle('active')">
                        <span class="toggle-knob absolute top-0.5 left-0.5 size-5 bg-white rounded-full shadow-md border border-slate-200 transition-transform duration-200"></span>
                    </button>
                </div>
            </div>
        </section>

        <!-- Danger Zone -->
        <section class="fade-in-d2 rounded-2xl border border-red-200/60 shadow-sm overflow-hidden"
                 style="background: linear-gradient(135deg, #fef2f2 0%, #fff 100%);">
            <div class="px-5 py-4 border-b border-red-100 flex items-center gap-2.5 bg-red-50/80">
                <div class="size-8 bg-red-100 rounded-xl flex items-center justify-center border border-red-200">
                    <i data-lucide="alert-triangle" class="size-4 text-red-600"></i>
                </div>
                <div>
                    <h2 class="text-[10px] font-black text-red-700 uppercase tracking-widest">Danger Zone</h2>
                    <p class="text-[8px] text-red-500/70 font-bold uppercase tracking-wider mt-0.5">Irreversible actions</p>
                </div>
            </div>
            <div class="p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <div class="flex items-start gap-3 min-w-0">
                        <div class="size-9 bg-red-100 rounded-xl flex items-center justify-center border border-red-200 flex-shrink-0 mt-0.5">
                            <i data-lucide="trash-2" class="size-4 text-red-500"></i>
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-red-700">Purge System Logs</p>
                            <p class="text-[9px] text-red-500/70 font-medium mt-0.5">Permanently delete all historical event logs. This cannot be undone.</p>
                        </div>
                    </div>
                    <button class="px-4 py-2.5 bg-red-500 hover:bg-red-600 text-white rounded-xl text-[9px] font-black uppercase tracking-widest transition-all shadow-lg shadow-red-100 active:scale-[0.98] flex items-center gap-1.5 flex-shrink-0 ml-3">
                        <i data-lucide="trash-2" class="size-3.5"></i>
                        Purge
                    </button>
                </div>
                <div class="border-t border-red-100 pt-4 flex items-center justify-between">
                    <div class="flex items-start gap-3 min-w-0">
                        <div class="size-9 bg-red-100 rounded-xl flex items-center justify-center border border-red-200 flex-shrink-0 mt-0.5">
                            <i data-lucide="database" class="size-4 text-red-500"></i>
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-red-700">Reset Platform Data</p>
                            <p class="text-[9px] text-red-500/70 font-medium mt-0.5">Remove all products, orders, and user data except admin accounts.</p>
                        </div>
                    </div>
                    <button class="px-4 py-2.5 bg-white border border-red-200 hover:bg-red-50 text-red-600 rounded-xl text-[9px] font-black uppercase tracking-widest transition-all shadow-sm flex items-center gap-1.5 flex-shrink-0 ml-3">
                        <i data-lucide="refresh-cw" class="size-3.5"></i>
                        Reset
                    </button>
                </div>
            </div>
        </section>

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
</script>

</body>
</html>
