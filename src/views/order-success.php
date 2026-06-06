<?php
// src/views/order-success.php
$hide_nav    = true;
$hide_footer = true;
require_once __DIR__ . '/../includes/header.php';
?>

<style>
    @keyframes fadeInUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
    .fade-up { animation: fadeInUp 0.6s ease-out both; }
    .fade-up-d1 { animation: fadeInUp 0.6s ease-out 0.15s both; }
    .fade-up-d2 { animation: fadeInUp 0.6s ease-out 0.3s both; }
    .fade-up-d3 { animation: fadeInUp 0.6s ease-out 0.45s both; }
</style>

<div class="min-h-screen flex flex-col items-center justify-center bg-gradient-to-br from-stone-950 via-slate-900 to-stone-950 px-6 py-10 relative overflow-hidden">
    <!-- Animated Orbs -->
    <div class="absolute inset-0 pointer-events-none">
        <div class="absolute -top-32 -left-32 size-[500px] bg-emerald-500/10 rounded-full blur-[180px] animate-pulse"></div>
        <div class="absolute -bottom-32 -right-32 size-[500px] bg-indigo-500/8 rounded-full blur-[160px] animate-pulse" style="animation-delay: 2s"></div>
        <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 size-[400px] bg-amber-500/5 rounded-full blur-[140px] animate-pulse" style="animation-delay: 4s"></div>
        <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 25% 25%, white 1px, transparent 1px); background-size: 40px 40px;"></div>
    </div>

    <!-- Logo -->
    <div class="fade-up relative z-10 mb-6 text-center">
        <a href="/" class="inline-flex items-center gap-2 group">
            <div class="size-9 bg-gradient-to-br from-emerald-400 to-emerald-600 rounded-xl flex items-center justify-center shadow-lg shadow-emerald-500/20 group-hover:rotate-12 transition-transform duration-300">
                <i data-lucide="coffee" class="size-5 text-white"></i>
            </div>
            <span class="text-2xl md:text-3xl font-black text-white tracking-tight">
                Coffee <span class="text-emerald-400">Connect</span>
            </span>
        </a>
    </div>

    <!-- Card -->
    <div class="fade-up-d1 relative z-10 bg-white/5 border border-white/10 backdrop-blur-2xl rounded-[1.5rem] p-6 md:p-8 w-full max-w-sm shadow-2xl">

        <div class="text-center mb-6">
            <!-- Success Icon -->
            <div class="size-16 bg-gradient-to-br from-emerald-400 to-emerald-600 rounded-2xl flex items-center justify-center mx-auto mb-5 shadow-lg shadow-emerald-500/20">
                <i data-lucide="check" class="size-8 text-white"></i>
            </div>
            <h1 class="text-2xl font-black text-white tracking-tight leading-none">Order Placed!</h1>
            <p class="text-slate-400 mt-2 text-[9px] font-black uppercase tracking-widest">Purchase confirmed. Farmers are preparing your beans.</p>
        </div>

        <!-- Confirmation badge -->
        <div class="mb-5 p-3 bg-emerald-500/10 border border-emerald-500/20 rounded-xl text-emerald-300 text-[10px] font-bold flex items-center gap-2.5">
            <span class="size-1.5 bg-emerald-400 rounded-full animate-pulse shrink-0"></span>
            <span>Confirmation sent to your email</span>
        </div>

        <!-- Order ID Placeholder -->
        <?php if (isset($_GET['id'])): ?>
        <div class="mb-5 p-3 bg-white/5 border border-white/10 rounded-xl text-center">
            <p class="text-[8px] font-black text-slate-500 uppercase tracking-widest mb-1">Order Reference</p>
            <p class="text-xs font-black text-white tracking-tight">#<?php echo htmlspecialchars(substr($_GET['id'], 0, 12)); ?></p>
        </div>
        <?php endif; ?>

        <!-- Actions -->
        <div class="space-y-2.5">
            <a href="/dashboard" class="flex items-center justify-center gap-2 w-full bg-gradient-to-r from-emerald-500 to-emerald-600 text-white py-3.5 rounded-xl font-black text-[10px] uppercase tracking-[0.2em] transition-all hover:-translate-y-0.5 active:translate-y-0 shadow-lg shadow-emerald-500/20">
                <i data-lucide="layout-dashboard" class="size-3.5"></i>
                View My Orders
            </a>
            <a href="/shop" class="flex items-center justify-center gap-2 w-full py-3 border border-white/10 bg-white/5 text-slate-300 rounded-xl font-black text-[10px] uppercase tracking-[0.2em] hover:bg-white/10 transition-all active:scale-[0.98]">
                <i data-lucide="shopping-bag" class="size-3.5"></i>
                Continue Shopping
            </a>
        </div>

        <div class="mt-6 text-center border-t border-white/5 pt-5">
            <a href="/" class="text-[9px] font-black text-slate-500 hover:text-slate-300 uppercase tracking-widest transition-colors flex items-center justify-center gap-1.5">
                <i data-lucide="arrow-left" class="size-3"></i>
                Back to Home
            </a>
        </div>
    </div>
</div>

<script>
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
