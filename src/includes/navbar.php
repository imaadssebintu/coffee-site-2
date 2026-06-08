<?php
// src/includes/navbar.php
$cartCount = 0;
if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    $cartCount = array_sum($_SESSION['cart']);
}
?>

<nav class="sticky top-0 z-50 bg-white/80 backdrop-blur-xl border-b border-stone-200/60 shadow-sm">
    <div class="mx-4 sm:mx-6">
        <div class="flex items-center justify-between max-w-7xl mx-auto py-3 transition-all">

            <!-- Logo -->
            <a href="<?php echo url('/'); ?>" class="relative flex items-center gap-2 group shrink-0">
                <div class="size-9 bg-gradient-to-br from-amber-800 to-amber-900 rounded-xl flex items-center justify-center shadow-lg shadow-amber-900/20 group-hover:shadow-amber-900/30 group-hover:scale-105 transition-all duration-300">
                    <i data-lucide="coffee" class="size-5 text-white"></i>
                </div>
                <span class="text-xl sm:text-2xl font-black text-stone-800 tracking-tighter uppercase">Coffee Connect</span>
            </a>

            <?php
            // Determine active page — strip base path for subdirectory deployment
            $currentPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
            $currentPath = rtrim($currentPath, '/') ?: '/';
            $base = base_path();
            if ($base !== '' && strpos($currentPath, $base) === 0) {
                $currentPath = substr($currentPath, strlen($base)) ?: '/';
            }
            $isHome = $currentPath === '/';
            $isShop = $currentPath === '/shop' || str_starts_with($currentPath, '/shop/');
            $isAbout = $currentPath === '/about';
            $isContact = $currentPath === '/contacts';
            ?>

            <!-- Desktop Menu -->
            <div class="hidden sm:flex items-center gap-1 lg:gap-2">
                <a href="<?php echo url('/'); ?>" class="px-3 lg:px-4 py-2 rounded-xl text-[11px] font-bold transition-all <?php echo $isHome ? 'text-amber-900 bg-amber-50' : 'text-stone-500 hover:text-stone-800 hover:bg-stone-50'; ?>">Home</a>
                <a href="<?php echo url('/shop'); ?>" class="px-3 lg:px-4 py-2 rounded-xl text-[11px] font-bold transition-all <?php echo $isShop ? 'text-amber-900 bg-amber-50' : 'text-stone-500 hover:text-stone-800 hover:bg-stone-50'; ?>">Shop</a>
                <a href="<?php echo url('/about'); ?>" class="px-3 lg:px-4 py-2 rounded-xl text-[11px] font-bold transition-all <?php echo $isAbout ? 'text-amber-900 bg-amber-50' : 'text-stone-500 hover:text-stone-800 hover:bg-stone-50'; ?>">Our Story</a>
                <a href="<?php echo url('/contacts'); ?>" class="px-3 lg:px-4 py-2 rounded-xl text-[11px] font-bold transition-all <?php echo $isContact ? 'text-amber-900 bg-amber-50' : 'text-stone-500 hover:text-stone-800 hover:bg-stone-50'; ?>">Contact</a>
                
                <!-- Search -->
                <form action="<?php echo url('/shop'); ?>" method="GET" class="hidden xl:flex items-center w-44 text-sm gap-2 bg-stone-50 px-3.5 py-2 rounded-xl border border-stone-200 focus-within:border-amber-300 focus-within:bg-white focus-within:shadow-sm transition-all ml-2">
                    <i data-lucide="search" class="size-[14px] text-stone-400 shrink-0"></i>
                    <input class="w-full bg-transparent outline-none placeholder:text-stone-400 text-xs font-medium" 
                           type="text" name="search" placeholder="Search beans..." 
                           value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>" required />
                </form>
            </div>

            <!-- Right Section -->
            <div class="flex items-center gap-2 sm:gap-3">
                <!-- Cart -->
                <a href="<?php echo url('/cart'); ?>" class="relative size-9 flex items-center justify-center bg-stone-50 hover:bg-stone-100 rounded-xl transition-all border border-stone-200">
                    <i data-lucide="shopping-bag" class="size-[16px] text-stone-600"></i>
                    <?php if ($cartCount > 0): ?>
                        <span class="absolute -top-1.5 -right-1.5 text-[8px] text-white bg-amber-900 size-4.5 rounded-full flex items-center justify-center font-black shadow-sm border-2 border-white min-w-[18px] h-[18px] px-1">
                            <?php echo $cartCount > 99 ? '99+' : $cartCount; ?>
                        </span>
                    <?php endif; ?>
                </a>

                <?php if (isset($_SESSION['user_id'])): ?>
                    <!-- Auth Dropdown -->
                    <div class="relative group">
                        <button class="flex items-center gap-2 px-3 py-2 bg-stone-50 hover:bg-stone-100 rounded-xl border border-stone-200 transition-all">
                            <div class="size-7 bg-gradient-to-br from-amber-800 to-amber-900 rounded-lg flex items-center justify-center text-white text-[10px] font-black shadow-sm shrink-0">
                                <?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?>
                            </div>
                            <span class="hidden sm:block text-[10px] font-bold text-stone-600"><?php echo htmlspecialchars(explode(' ', $_SESSION['user_name'])[0]); ?></span>
                            <i data-lucide="chevron-down" class="size-3 text-stone-400 group-hover:rotate-180 transition-transform duration-300"></i>
                        </button>

                        <div class="absolute right-0 mt-2 w-56 bg-white rounded-2xl shadow-xl border border-stone-100 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-200 z-50 origin-top-right translate-y-2 group-hover:translate-y-0">
                            <div class="p-2 space-y-0.5">
                                <div class="px-4 py-3 border-b border-stone-50 mb-1">
                                    <p class="text-[9px] font-bold text-stone-400 uppercase tracking-widest mb-0.5">Signed in as</p>
                                    <p class="text-xs font-bold text-stone-800 truncate"><?php echo htmlspecialchars($_SESSION['user_email']); ?></p>
                                </div>
                                
                                <?php if ($_SESSION['user_role'] === 'ADMIN'): ?>
                                    <a href="<?php echo url('/admin'); ?>" class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-[10px] font-bold text-amber-900 bg-amber-50/50 hover:bg-amber-50 transition-colors">
                                        <i data-lucide="shield-check" class="size-4"></i> Admin Panel
                                    </a>
                                <?php elseif ($_SESSION['user_role'] === 'FARMER'): ?>
                                    <a href="<?php echo url('/farmer'); ?>" class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-[10px] font-bold text-emerald-700 bg-emerald-50/50 hover:bg-emerald-50 transition-colors">
                                        <i data-lucide="layout-dashboard" class="size-4"></i> Farmer Portal
                                    </a>
                                <?php endif; ?>

                                <a href="<?php echo url('/dashboard'); ?>" class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-[10px] font-bold text-stone-600 hover:bg-stone-50 transition-colors">
                                    <i data-lucide="layout-dashboard" class="size-4"></i> My Dashboard
                                </a>
                                <a href="<?php echo url('/account'); ?>" class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-[10px] font-bold text-stone-600 hover:bg-stone-50 transition-colors">
                                    <i data-lucide="user-circle" class="size-4"></i> Account
                                </a>
                                <div class="h-px bg-stone-50 my-1"></div>
                                <a href="<?php echo url('/logout'); ?>" class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-[10px] font-bold text-red-500 hover:bg-red-50 transition-colors">
                                    <i data-lucide="log-out" class="size-4"></i> Sign Out
                                </a>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <a href="<?php echo url('/register'); ?>" class="hidden sm:inline-flex items-center gap-1.5 px-4 py-2 bg-amber-900 hover:bg-amber-800 text-white rounded-xl text-[10px] font-bold uppercase tracking-wider transition-all shadow-lg shadow-amber-900/20">
                        <i data-lucide="store" class="size-3.5"></i>
                        Sell
                    </a>
                    <a href="<?php echo url('/login'); ?>" class="px-4 py-2 text-[10px] font-bold text-stone-600 hover:text-stone-900 uppercase tracking-wider transition-all">
                        Sign In
                    </a>
                <?php endif; ?>

                <!-- Mobile Menu Toggle -->
                <button id="mobile-btn" class="sm:hidden size-9 flex items-center justify-center bg-stone-50 hover:bg-stone-100 rounded-xl border border-stone-200 transition-all">
                    <i data-lucide="menu" class="size-[18px] text-stone-500"></i>
                </button>
            </div>
        </div>
        
        <!-- Mobile Dropdown -->
        <div id="mobile-menu" class="hidden sm:hidden pb-6 pt-4 border-t border-stone-100 mt-2 space-y-1">
            <form action="<?php echo url('/shop'); ?>" method="GET" class="flex items-center gap-2 bg-stone-50 border border-stone-200 px-4 py-2.5 rounded-xl mb-4">
                <i data-lucide="search" class="size-4 text-stone-400 shrink-0"></i>
                <input class="w-full bg-transparent outline-none text-xs font-medium placeholder:text-stone-400" type="text" name="search" placeholder="Search beans..." value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>" required />
            </form>
            
            <a href="<?php echo url('/'); ?>" class="block px-4 py-2.5 rounded-xl text-xs font-bold transition-colors <?php echo $isHome ? 'text-stone-800 bg-stone-50' : 'text-stone-500 hover:text-stone-800 hover:bg-stone-50'; ?>">Home</a>
            <a href="<?php echo url('/shop'); ?>" class="block px-4 py-2.5 rounded-xl text-xs font-bold transition-colors <?php echo $isShop ? 'text-stone-800 bg-stone-50' : 'text-stone-500 hover:text-stone-800 hover:bg-stone-50'; ?>">Shop</a>
            <a href="<?php echo url('/about'); ?>" class="block px-4 py-2.5 rounded-xl text-xs font-bold transition-colors <?php echo $isAbout ? 'text-stone-800 bg-stone-50' : 'text-stone-500 hover:text-stone-800 hover:bg-stone-50'; ?>">Our Story</a>
            <a href="<?php echo url('/contacts'); ?>" class="block px-4 py-2.5 rounded-xl text-xs font-bold transition-colors <?php echo $isContact ? 'text-stone-800 bg-stone-50' : 'text-stone-500 hover:text-stone-800 hover:bg-stone-50'; ?>">Contact</a>
            
            <div class="h-px bg-stone-50 my-3"></div>
            
            <?php if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] === 'USER'): ?>
                <a href="<?php echo isset($_SESSION['user_id']) ? url('/become-farmer') : url('/register'); ?>" class="flex items-center gap-2 px-4 py-2.5 text-xs font-bold text-amber-900 hover:bg-amber-50 rounded-xl transition-colors">
                    <i data-lucide="store" class="size-4"></i> Start Selling
                </a>
            <?php endif; ?>

            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="<?php echo url('/account'); ?>" class="flex items-center gap-2 px-4 py-2.5 text-xs font-bold text-stone-500 hover:text-stone-800 hover:bg-stone-50 rounded-xl transition-colors">
                    <i data-lucide="settings" class="size-4"></i> Account
                </a>
                <a href="<?php echo url('/dashboard'); ?>" class="flex items-center gap-2 px-4 py-2.5 text-xs font-bold text-indigo-600 hover:bg-indigo-50 rounded-xl transition-colors">
                    <i data-lucide="layout-dashboard" class="size-4"></i> Dashboard
                </a>
                <?php if ($_SESSION['user_role'] === 'ADMIN'): ?>
                    <a href="<?php echo url('/admin'); ?>" class="flex items-center gap-2 px-4 py-2.5 text-xs font-bold text-amber-900 hover:bg-amber-50 rounded-xl transition-colors">
                        <i data-lucide="shield-check" class="size-4"></i> Admin
                    </a>
                <?php elseif ($_SESSION['user_role'] === 'FARMER'): ?>
                    <a href="<?php echo url('/farmer'); ?>" class="flex items-center gap-2 px-4 py-2.5 text-xs font-bold text-emerald-700 hover:bg-emerald-50 rounded-xl transition-colors">
                        <i data-lucide="layout-dashboard" class="size-4"></i> Farmer Portal
                    </a>
                <?php endif; ?>
                <div class="h-px bg-stone-50 my-1"></div>
                <a href="<?php echo url('/logout'); ?>" class="flex items-center gap-2 px-4 py-2.5 text-xs font-bold text-red-500 hover:bg-red-50 rounded-xl transition-colors">
                    <i data-lucide="log-out" class="size-4"></i> Sign Out
                </a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<script>
    if (typeof lucide !== 'undefined') lucide.createIcons();
    
    document.getElementById('mobile-btn')?.addEventListener('click', function() {
        document.getElementById('mobile-menu')?.classList.toggle('hidden');
    });
</script>
