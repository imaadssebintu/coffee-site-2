<?php
// src/includes/footer.php
?>
<?php if (!isset($hide_footer) || !$hide_footer): ?>
    <footer class="bg-stone-900 border-t border-stone-800">
        <div class="mx-4 sm:mx-6 max-w-7xl mx-auto">
            <!-- Main Footer Content -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-10 py-14">
                
                <!-- Brand Column -->
                <div class="sm:col-span-2 lg:col-span-1">
                    <div class="flex items-center gap-2 mb-4">
                        <div class="size-9 bg-gradient-to-br from-amber-600 to-amber-700 rounded-xl flex items-center justify-center shadow-lg shadow-amber-900/30">
                            <i data-lucide="coffee" class="size-5 text-white"></i>
                        </div>
                        <span class="text-xl font-black text-white tracking-tighter uppercase">Coffee Connect</span>
                    </div>
                    <p class="text-sm text-stone-400 leading-relaxed max-w-xs">
                        Your premium marketplace for the finest coffee beans, connecting farmers directly to enthusiasts worldwide.
                    </p>
                    <div class="flex items-center gap-2.5 mt-5">
                        <a href="#" class="size-9 bg-stone-800 hover:bg-amber-900/50 rounded-xl flex items-center justify-center text-stone-400 hover:text-white transition-all border border-stone-700">
                            <i data-lucide="globe" class="size-4"></i>
                        </a>
                        <a href="#" class="size-9 bg-stone-800 hover:bg-amber-900/50 rounded-xl flex items-center justify-center text-stone-400 hover:text-white transition-all border border-stone-700">
                            <i data-lucide="camera" class="size-4"></i>
                        </a>
                        <a href="#" class="size-9 bg-stone-800 hover:bg-amber-900/50 rounded-xl flex items-center justify-center text-stone-400 hover:text-white transition-all border border-stone-700">
                            <i data-lucide="message-circle" class="size-4"></i>
                        </a>
                    </div>
                </div>

                <!-- Quick Links -->
                <div>
                    <h3 class="text-[10px] font-bold text-amber-400 uppercase tracking-widest mb-4">Quick Links</h3>
                    <ul class="space-y-3">
                        <li><a href="<?php echo url('/'); ?>" class="text-sm text-stone-400 hover:text-white transition-colors">Home</a></li>
                        <li><a href="<?php echo url('/shop'); ?>" class="text-sm text-stone-400 hover:text-white transition-colors">Shop</a></li>
                        <li><a href="<?php echo url('/about'); ?>" class="text-sm text-stone-400 hover:text-white transition-colors">Our Story</a></li>
                        <li><a href="<?php echo url('/contacts'); ?>" class="text-sm text-stone-400 hover:text-white transition-colors">Contact</a></li>
                    </ul>
                </div>

                <!-- Account -->
                <div>
                    <h3 class="text-[10px] font-bold text-amber-400 uppercase tracking-widest mb-4">Account</h3>
                    <ul class="space-y-3">
                        <?php if (isset($_SESSION['user_id'])): ?>
                            <li><a href="<?php echo url('/dashboard'); ?>" class="text-sm text-stone-400 hover:text-white transition-colors">Dashboard</a></li>
                            <li><a href="<?php echo url('/account'); ?>" class="text-sm text-stone-400 hover:text-white transition-colors">My Profile</a></li>
                            <li><a href="<?php echo url('/cart'); ?>" class="text-sm text-stone-400 hover:text-white transition-colors">Cart</a></li>
                        <?php else: ?>
                            <li><a href="<?php echo url('/login'); ?>" class="text-sm text-stone-400 hover:text-white transition-colors">Sign In</a></li>
                            <li><a href="<?php echo url('/register'); ?>" class="text-sm text-stone-400 hover:text-white transition-colors">Create Account</a></li>
                        <?php endif; ?>
                        <?php if ($_SESSION['user_role'] ?? '' === 'ADMIN'): ?>
                            <li><a href="<?php echo url('/admin'); ?>" class="text-sm text-amber-400 hover:text-amber-300 transition-colors font-semibold">Admin Panel</a></li>
                        <?php elseif ($_SESSION['user_role'] ?? '' === 'FARMER'): ?>
                            <li><a href="<?php echo url('/farmer'); ?>" class="text-sm text-emerald-400 hover:text-emerald-300 transition-colors font-semibold">Farmer Portal</a></li>
                        <?php else: ?>
                            <li><a href="<?php echo url('/become-farmer'); ?>" class="text-sm text-emerald-400 hover:text-emerald-300 transition-colors font-semibold">Sell Coffee</a></li>
                        <?php endif; ?>
                    </ul>
                </div>

                <!-- Contact -->
                <div>
                    <h3 class="text-[10px] font-bold text-amber-400 uppercase tracking-widest mb-4">Contact</h3>
                    <ul class="space-y-3">
                        <li class="flex items-center gap-2.5 text-sm text-stone-400">
                            <i data-lucide="phone" class="size-3.5 text-stone-500 shrink-0"></i>
                            <span>+256 782 202 795</span>
                        </li>
                        <li class="flex items-center gap-2.5 text-sm text-stone-400">
                            <i data-lucide="mail" class="size-3.5 text-stone-500 shrink-0"></i>
                            <span>info@coffeeconnect.ug</span>
                        </li>
                        <li class="flex items-center gap-2.5 text-sm text-stone-400">
                            <i data-lucide="map-pin" class="size-3.5 text-stone-500 shrink-0"></i>
                            <span>Kampala, Uganda</span>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Bottom Bar -->
            <div class="flex flex-col sm:flex-row items-center justify-between gap-4 py-6 border-t border-stone-800">
                <p class="text-xs text-stone-500">
                    &copy; <?php echo date('Y'); ?> Coffee Connect. All rights reserved.
                </p>
                <div class="flex items-center gap-5 text-xs text-stone-500">
                    <a href="#" class="hover:text-stone-300 transition-colors">Privacy Policy</a>
                    <a href="#" class="hover:text-stone-300 transition-colors">Terms of Service</a>
                </div>
            </div>
        </div>
    </footer>
<?php endif; ?>

<script>
    if (typeof lucide !== 'undefined') lucide.createIcons();
</script>
</body>
</html>
