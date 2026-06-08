<?php
// src/includes/admin-sidebar.php
$currentPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$adminName = $_SESSION['user_name'] ?? 'Admin';
$adminEmail = $_SESSION['user_email'] ?? '';
$adminInitial = strtoupper(substr($adminName, 0, 1));

$navItems = [
    ['href' => url('/admin'),          'icon' => 'layout-dashboard', 'label' => 'Dashboard'],
    ['href' => url('/admin/products'),   'icon' => 'package',           'label' => 'Products'],
    ['href' => url('/admin/categories'), 'icon' => 'layers',            'label' => 'Categories'],
    ['href' => url('/admin/orders'),     'icon' => 'shopping-cart',     'label' => 'Orders'],
    ['href' => url('/admin/store'),      'icon' => 'store',             'label' => 'My Store'],
    ['href' => url('/admin/users'),    'icon' => 'users',             'label' => 'Users'],
    ['href' => url('/admin/stores'),   'icon' => 'building-2',        'label' => 'Stores'],
    ['href' => url('/admin/settings'), 'icon' => 'settings',          'label' => 'Settings'],
];
?>

<!-- Mobile backdrop -->
<div id="admin-mobile-backdrop" class="fixed inset-0 bg-black/60 z-40 hidden lg:hidden backdrop-blur-sm" onclick="closeMobileAdminSidebar()"></div>

<!-- Mobile Top Bar (visible only on mobile) -->
<div class="lg:hidden fixed top-0 left-0 right-0 z-30 bg-slate-900 border-b border-slate-800 flex items-center justify-between px-4 py-3"
     style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);">
    <div class="flex items-center gap-2.5">
        <div class="size-8 bg-gradient-to-br from-indigo-500 to-indigo-700 rounded-xl flex items-center justify-center shadow-lg shadow-indigo-900/30">
            <i data-lucide="shield-check" class="size-4 text-white"></i>
        </div>
        <div>
            <span class="text-sm font-black text-white tracking-tight block leading-none">Coffee Connect</span>
            <span class="text-[8px] font-bold text-indigo-400 uppercase tracking-widest">Admin Panel</span>
        </div>
    </div>
    <button onclick="openMobileAdminSidebar()" class="size-9 bg-slate-800 hover:bg-slate-700 rounded-xl flex items-center justify-center text-slate-400 hover:text-white transition-all border border-slate-700/50">
        <i data-lucide="menu" class="size-5"></i>
    </button>
</div>

<!-- Sidebar -->
<aside id="admin-sidebar" class="fixed top-0 left-0 h-screen w-60 flex flex-col z-50 transition-all duration-300 ease-out
    -translate-x-full lg:translate-x-0"
    style="background: linear-gradient(180deg, #0f172a 0%, #0b1120 40%, #0a0f1d 100%);">

    <!-- Decorative gradient lines -->
    <div class="absolute inset-0 pointer-events-none overflow-hidden">
        <div class="absolute top-0 left-0 right-0 h-px bg-gradient-to-r from-transparent via-indigo-500/30 to-transparent"></div>
        <div class="absolute top-0 right-0 w-px h-32 bg-gradient-to-b from-indigo-500/20 to-transparent"></div>
    </div>

    <!-- Logo / Brand -->
    <div class="relative px-4 py-4 border-b border-white/5">
        <div class="flex items-center gap-3">
            <div class="size-9 bg-gradient-to-br from-indigo-500 via-indigo-600 to-indigo-700 rounded-xl flex items-center justify-center shadow-xl shadow-indigo-900/40 flex-shrink-0 ring-1 ring-white/10">
                <i data-lucide="shield-check" class="size-4.5 text-white"></i>
            </div>
            <div class="sidebar-text flex items-center gap-2 min-w-0">
                <div>
                    <span class="text-sm font-black tracking-tight text-white leading-none block">Coffee Connect</span>
                    <span class="text-[7px] font-bold text-indigo-400/70 uppercase tracking-[0.25em]">Admin Panel</span>
                </div>
            </div>
            <!-- Close button (mobile only) -->
            <button onclick="closeMobileAdminSidebar()" class="ml-auto size-7 bg-slate-800/50 hover:bg-slate-700 rounded-lg flex items-center justify-center text-slate-400 hover:text-white transition-all lg:hidden border border-white/5">
                <i data-lucide="x" class="size-3.5"></i>
            </button>
        </div>
    </div>

    <!-- Navigation -->
    <nav class="flex-1 overflow-y-auto py-4 px-3 space-y-0.5 scrollbar-thin">
        <p class="sidebar-text text-[8px] font-bold text-slate-500 uppercase tracking-[0.25em] px-3 pb-2 pt-1">Main Menu</p>
        <?php foreach ($navItems as $item):
            $isActive = ($currentPath === $item['href']);
        ?>
        <a href="<?php echo $item['href']; ?>"
           onclick="closeMobileAdminSidebar()"
           class="relative flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-200 group overflow-hidden <?php echo $isActive ? 'text-white' : 'text-slate-400 hover:text-white'; ?>">
            <!-- Active background -->
            <?php if ($isActive): ?>
                <div class="absolute inset-0 bg-gradient-to-r from-indigo-500/20 to-indigo-600/5 rounded-xl border border-indigo-500/15"></div>
                <div class="absolute left-0 top-1/2 -translate-y-1/2 w-0.5 h-5 bg-indigo-400 rounded-full shadow-lg shadow-indigo-500/50"></div>
            <?php else: ?>
                <div class="absolute inset-0 bg-slate-800/0 group-hover:bg-slate-800/60 rounded-xl transition-all duration-200"></div>
            <?php endif; ?>
            <!-- Icon -->
            <div class="relative z-10 flex items-center gap-3">
                <div class="size-[18px] flex items-center justify-center flex-shrink-0 <?php echo $isActive ? 'text-indigo-400' : 'text-slate-500 group-hover:text-indigo-400'; ?> transition-colors duration-200">
                    <i data-lucide="<?php echo $item['icon']; ?>" class="size-[18px]"></i>
                </div>
                <span class="sidebar-text text-xs font-semibold tracking-tight"><?php echo $item['label']; ?></span>
            </div>
            <?php if ($isActive): ?>
                <span class="sidebar-text relative z-10 ml-auto size-1.5 rounded-full bg-indigo-400 shadow-lg shadow-indigo-500/50 animate-pulse"></span>
            <?php endif; ?>
        </a>
        <?php endforeach; ?>
    </nav>

    <!-- User Footer -->
    <div class="relative border-t border-white/5 p-3">
        <!-- Decorative top line -->
        <div class="absolute -top-px left-4 right-4 h-px bg-gradient-to-r from-transparent via-indigo-500/10 to-transparent"></div>

        <!-- Back to site -->
        <a href="<?php echo url('/'); ?>" class="relative flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-semibold text-slate-400 hover:text-white transition-all duration-200 group overflow-hidden mb-0.5">
            <div class="absolute inset-0 bg-slate-800/0 group-hover:bg-slate-800/60 rounded-xl transition-all duration-200"></div>
            <div class="relative z-10 flex items-center gap-3">
                <i data-lucide="arrow-left" class="size-[16px] flex-shrink-0 text-slate-500 group-hover:text-white transition-colors"></i>
                <span class="sidebar-text text-xs font-semibold">Back to Site</span>
            </div>
        </a>
        <!-- Logout -->
        <a href="<?php echo url('/logout'); ?>" class="relative flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-semibold text-red-400/70 hover:text-red-400 transition-all duration-200 group overflow-hidden mb-2.5">
            <div class="absolute inset-0 bg-red-500/0 group-hover:bg-red-500/10 rounded-xl transition-all duration-200"></div>
            <div class="relative z-10 flex items-center gap-3">
                <i data-lucide="log-out" class="size-[16px] flex-shrink-0 text-red-400/50 group-hover:text-red-400 transition-colors"></i>
                <span class="sidebar-text text-xs font-semibold">Logout</span>
            </div>
        </a>
        <!-- User pill -->
        <div class="relative flex items-center gap-3 px-3 py-2.5 rounded-xl bg-white/[0.03] border border-white/5 overflow-hidden group hover:bg-white/[0.06] transition-all duration-200">
            <div class="size-8 bg-gradient-to-br from-indigo-500 via-indigo-600 to-purple-700 rounded-lg flex items-center justify-center text-xs font-black text-white shadow-lg shadow-indigo-900/30 flex-shrink-0 ring-1 ring-white/10">
                <?php echo $adminInitial; ?>
            </div>
            <div class="sidebar-text min-w-0 flex-1">
                <p class="text-xs font-bold text-white/90 truncate leading-tight"><?php echo htmlspecialchars(explode(' ', $adminName)[0]); ?></p>
                <p class="text-[9px] text-slate-500 truncate leading-tight font-medium"><?php echo htmlspecialchars($adminEmail); ?></p>
            </div>
        </div>
    </div>

    <!-- Collapse toggle (desktop only) -->
    <button id="sidebar-toggle"
            onclick="toggleSidebar()"
            title="Toggle sidebar"
            class="hidden lg:flex absolute -right-3 top-1/2 -translate-y-1/2 size-6 bg-slate-800 hover:bg-indigo-500 border border-slate-700 hover:border-indigo-400 rounded-full items-center justify-center transition-all shadow-xl z-10 group">
        <i data-lucide="chevron-left" id="sidebar-chevron" class="size-3 text-slate-400 group-hover:text-white transition-all duration-300"></i>
    </button>
</aside>

<style>
    /* Desktop collapsed state */
    #admin-sidebar.collapsed { width: 60px; }
    #admin-sidebar.collapsed .sidebar-text { display: none; }
    #admin-sidebar.collapsed #sidebar-chevron { transform: rotate(180deg); }
    #admin-sidebar.collapsed nav a,
    #admin-sidebar.collapsed .border-t a,
    #admin-sidebar.collapsed .border-t > div { justify-content: center; padding-left: 0; padding-right: 0; }
    #admin-sidebar.collapsed nav { padding-left: 6px; padding-right: 6px; }
    #admin-sidebar.collapsed .border-t { padding-left: 6px; padding-right: 6px; }
    #admin-sidebar:not(.collapsed) #sidebar-chevron { transform: rotate(0deg); }

    /* Content offset */
    #admin-content {
        margin-left: 240px;
        transition: margin-left 0.3s ease;
    }
    #admin-content.sidebar-collapsed {
        margin-left: 60px;
    }

    /* Thin custom scrollbar */
    .scrollbar-thin::-webkit-scrollbar { width: 3px; }
    .scrollbar-thin::-webkit-scrollbar-track { background: transparent; }
    .scrollbar-thin::-webkit-scrollbar-thumb { background: rgba(99, 102, 241, 0.2); border-radius: 10px; }
    .scrollbar-thin::-webkit-scrollbar-thumb:hover { background: rgba(99, 102, 241, 0.4); }

    /* Mobile: no margin, sidebar is off-screen by default */
    @media (max-width: 1023px) {
        #admin-content {
            margin-left: 0 !important;
            padding-top: 57px; /* space for mobile top bar */
        }
        #admin-sidebar {
            width: 280px !important;
        }
        #admin-sidebar.mobile-open {
            transform: translateX(0) !important;
        }
    }
</style>

<script>
    function openMobileAdminSidebar() {
        document.getElementById('admin-sidebar').classList.add('mobile-open');
        document.getElementById('admin-mobile-backdrop').classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    function closeMobileAdminSidebar() {
        document.getElementById('admin-sidebar').classList.remove('mobile-open');
        document.getElementById('admin-mobile-backdrop').classList.add('hidden');
        document.body.style.overflow = '';
    }

    function toggleSidebar() {
        const sidebar = document.getElementById('admin-sidebar');
        const content = document.getElementById('admin-content');
        sidebar.classList.toggle('collapsed');
        if (content) content.classList.toggle('sidebar-collapsed');
        const isCollapsed = sidebar.classList.contains('collapsed');
        localStorage.setItem('adminSidebarCollapsed', isCollapsed);
    }

    document.addEventListener('DOMContentLoaded', function () {
        // Restore desktop collapsed state only on desktop
        if (window.innerWidth >= 1024) {
            const isCollapsed = localStorage.getItem('adminSidebarCollapsed') === 'true';
            if (isCollapsed) {
                document.getElementById('admin-sidebar')?.classList.add('collapsed');
                document.getElementById('admin-content')?.classList.add('sidebar-collapsed');
            }
        }
        if (typeof lucide !== 'undefined') lucide.createIcons();
    });
</script>
