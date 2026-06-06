<?php
// src/includes/hero.php
$currency = 'UGX ';
?>

<div class="relative bg-gradient-to-br from-stone-900 via-stone-800 to-amber-900 overflow-hidden">
    <!-- Decorative background pattern -->
    <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 25% 25%, #fff 1px, transparent 1px), radial-gradient(circle at 75% 75%, #fff 1px, transparent 1px); background-size: 60px 60px;"></div>
    <div class="absolute -top-40 -right-40 size-[500px] bg-amber-500/5 rounded-full blur-3xl"></div>
    <div class="absolute -bottom-40 -left-40 size-[500px] bg-amber-600/5 rounded-full blur-3xl"></div>

    <div class="mx-4 sm:mx-6">
        <div class="max-w-7xl mx-auto">
            <div class="flex flex-col lg:flex-row items-center gap-10 lg:gap-16 py-16 sm:py-20 lg:py-28 relative z-10">
                
                <!-- Left Content -->
                <div class="flex-1 text-center lg:text-left">
                    <!-- Announcement Badge -->
                    <div class="inline-flex items-center gap-2 bg-white/10 backdrop-blur-md text-amber-200 pr-4 p-1 rounded-full text-[9px] sm:text-[10px] font-bold uppercase tracking-widest border border-white/10 shadow-sm w-fit mb-6 hover:bg-white/15 transition-all">
                        <span class="bg-amber-500 px-2.5 py-0.5 ml-0.5 rounded-full text-stone-900 text-[8px] font-black">NEW</span> 
                        Free Shipping on Orders Above UGX 500,000 
                    </div>
                    
                    <!-- Headline -->
                    <h2 class="text-4xl sm:text-5xl lg:text-7xl leading-[1.05] font-black text-white max-w-2xl uppercase tracking-tighter">
                        Premium beans<br>
                        <span class="text-amber-400 italic">you'll love.</span>
                    </h2>
                    
                    <!-- Subtext -->
                    <p class="text-stone-300 text-sm sm:text-base max-w-lg leading-relaxed mt-6 mb-8">
                        Sourced directly from the finest farms across Uganda. Every batch is hand-selected for exceptional quality and rich flavor.
                    </p>
                    
                    <!-- CTA Row -->
                    <div class="flex items-center gap-4 justify-center lg:justify-start flex-wrap">
                        <a href="/shop" class="inline-flex items-center gap-2 bg-amber-500 hover:bg-amber-400 text-stone-900 text-xs font-black uppercase tracking-widest py-4 px-8 rounded-xl hover:scale-105 active:scale-95 transition-all shadow-xl shadow-amber-500/30">
                            Shop Now
                            <i data-lucide="arrow-right" class="size-4"></i>
                        </a>
                        <a href="/about" class="inline-flex items-center gap-2 text-stone-300 hover:text-white text-xs font-bold uppercase tracking-widest py-4 px-6 rounded-xl border border-white/10 hover:border-white/20 transition-all">
                            Our Story
                        </a>
                    </div>

                    <!-- Trust Stats -->
                    <div class="flex items-center gap-8 sm:gap-12 justify-center lg:justify-start mt-10 pt-10 border-t border-white/10">
                        <div class="text-center lg:text-left">
                            <p class="text-2xl font-black text-white">50+</p>
                            <p class="text-[9px] font-bold text-stone-400 uppercase tracking-widest mt-1">Farm Partners</p>
                        </div>
                        <div class="text-center lg:text-left">
                            <p class="text-2xl font-black text-white">200+</p>
                            <p class="text-[9px] font-bold text-stone-400 uppercase tracking-widest mt-1">Happy Customers</p>
                        </div>
                        <div class="text-center lg:text-left">
                            <p class="text-2xl font-black text-white">100%</p>
                            <p class="text-[9px] font-bold text-stone-400 uppercase tracking-widest mt-1">Satisfaction</p>
                        </div>
                    </div>
                </div>

                <!-- Right Visual -->
                <div class="flex-1 flex justify-center lg:justify-end relative">
                    <div class="relative w-full max-w-[400px] aspect-square">
                        <!-- Glow behind image -->
                        <div class="absolute inset-0 bg-amber-500/10 rounded-full blur-3xl"></div>
                        
                        <!-- Main Image -->
                        <div class="relative h-full flex items-center justify-center">
                            <img src="/assets/hero_coffee_beans.png" 
                                 alt="Premium Coffee Beans" 
                                 class="w-full h-full object-contain drop-shadow-2xl animate-float" />
                        </div>

                        <!-- Floating price tag -->
                        <div class="absolute -top-4 -right-4 sm:top-0 sm:right-4 bg-white/10 backdrop-blur-xl border border-white/10 rounded-2xl px-5 py-3 text-center shadow-xl">
                            <p class="text-[8px] font-bold text-amber-300 uppercase tracking-widest">Starting from</p>
                            <p class="text-xl font-black text-white"><?php echo $currency; ?>20k</p>
                        </div>

                        <!-- Floating quality badge -->
                        <div class="absolute -bottom-2 -left-2 sm:bottom-4 sm:left-0 bg-emerald-500/10 backdrop-blur-xl border border-emerald-500/20 rounded-2xl px-4 py-2.5 flex items-center gap-2 shadow-xl">
                            <div class="size-8 bg-emerald-500 rounded-lg flex items-center justify-center">
                                <i data-lucide="award" class="size-4 text-white"></i>
                            </div>
                            <div class="text-left">
                                <p class="text-[10px] font-bold text-white leading-tight">Premium Grade</p>
                                <p class="text-[8px] text-emerald-300">Top Quality Beans</p>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<!-- Side Banners below hero -->
<div class="mx-4 sm:mx-6 -mt-6 relative z-20">
    <div class="max-w-7xl mx-auto">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <!-- Best Products -->
            <div class="flex items-center justify-between bg-white rounded-2xl p-5 px-6 group border border-stone-100 shadow-sm hover:shadow-lg hover:-translate-y-0.5 transition-all duration-300">
                <div>
                    <div class="size-9 bg-amber-100 rounded-xl flex items-center justify-center mb-3">
                        <i data-lucide="award" class="size-4 text-amber-700"></i>
                    </div>
                    <p class="text-base font-black text-stone-800 leading-tight mb-1">Best Products</p>
                    <p class="text-xs text-stone-400">Hand-picked for quality</p>
                </div>
                <a href="/shop" class="size-12 bg-stone-50 hover:bg-amber-50 rounded-xl flex items-center justify-center text-stone-400 hover:text-amber-700 transition-all border border-stone-100 shrink-0">
                    <i data-lucide="arrow-right" class="size-5"></i>
                </a>
            </div>

            <!-- 20% Discount -->
            <div class="flex items-center justify-between bg-white rounded-2xl p-5 px-6 group border border-stone-100 shadow-sm hover:shadow-lg hover:-translate-y-0.5 transition-all duration-300">
                <div>
                    <div class="size-9 bg-orange-100 rounded-xl flex items-center justify-center mb-3">
                        <i data-lucide="percent" class="size-4 text-orange-600"></i>
                    </div>
                    <p class="text-base font-black text-stone-800 leading-tight mb-1">20% Discount</p>
                    <p class="text-xs text-stone-400">On your first order</p>
                </div>
                <a href="/shop" class="size-12 bg-stone-50 hover:bg-orange-50 rounded-xl flex items-center justify-center text-stone-400 hover:text-orange-600 transition-all border border-stone-100 shrink-0">
                    <i data-lucide="arrow-right" class="size-5"></i>
                </a>
            </div>
        </div>
    </div>
</div>

<style>
    @keyframes float {
        0%, 100% { transform: translateY(0px); }
        50% { transform: translateY(-12px); }
    }
    .animate-float {
        animation: float 6s ease-in-out infinite;
    }
</style>

<script>
    if (typeof lucide !== 'undefined') lucide.createIcons();
</script>
