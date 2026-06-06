<?php
// src/views/about.php
require_once __DIR__ . '/../includes/header.php';
?>

<style>
    @keyframes fadeInUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
    .fade-up { animation: fadeInUp 0.6s ease-out both; }
    .fade-up-d1 { animation: fadeInUp 0.6s ease-out 0.1s both; }
    .fade-up-d2 { animation: fadeInUp 0.6s ease-out 0.2s both; }
    .fade-up-d3 { animation: fadeInUp 0.6s ease-out 0.3s both; }
    .fade-up-d4 { animation: fadeInUp 0.6s ease-out 0.4s both; }
</style>

<!-- Hero Section -->
<section class="relative overflow-hidden bg-gradient-to-br from-stone-950 via-slate-900 to-stone-950">
    <div class="absolute inset-0 pointer-events-none">
        <div class="absolute -top-32 -left-32 size-[600px] bg-emerald-500/10 rounded-full blur-[180px] animate-pulse"></div>
        <div class="absolute top-1/3 -right-32 size-[500px] bg-indigo-500/8 rounded-full blur-[160px] animate-pulse" style="animation-delay: 2s"></div>
        <div class="absolute -bottom-32 left-1/3 size-[400px] bg-amber-500/8 rounded-full blur-[140px] animate-pulse" style="animation-delay: 4s"></div>
        <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 25% 25%, white 1px, transparent 1px); background-size: 40px 40px;"></div>
    </div>

    <div class="relative z-10 max-w-5xl mx-auto px-6 py-24 md:py-32 text-center">
        <div class="fade-up">
            <div class="inline-flex items-center gap-2 px-4 py-1.5 bg-white/5 border border-white/10 rounded-full backdrop-blur-md mb-6">
                <span class="size-1.5 bg-emerald-400 rounded-full animate-ping"></span>
                <span class="text-[9px] font-black text-white/50 uppercase tracking-[0.25em]">Our Story</span>
            </div>
            <h1 class="text-4xl md:text-6xl font-black text-white tracking-tight leading-tight mb-4">
                Connecting Farmers to<br>
                <span class="text-transparent bg-clip-text bg-gradient-to-r from-emerald-400 to-amber-400">Coffee Lovers</span> Worldwide
            </h1>
            <p class="text-slate-400 text-base md:text-lg max-w-2xl mx-auto font-medium leading-relaxed">
                We bridge the gap between the farmers who grow the world's finest beans and the enthusiasts who appreciate them.
            </p>
        </div>
    </div>

    <!-- Wave divider -->
    <div class="relative z-10 -mb-1">
        <svg viewBox="0 0 1440 60" preserveAspectRatio="none" class="w-full h-auto">
            <path d="M0,30 C360,60 1080,0 1440,30 L1440,60 L0,60 Z" fill="#f8fafc"></path>
        </svg>
    </div>
</section>

<!-- Mission Section -->
<section class="bg-slate-50 py-16 md:py-20">
    <div class="max-w-5xl mx-auto px-6">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-10 items-center">
            <div class="fade-up">
                <span class="text-[9px] font-black text-indigo-500 uppercase tracking-[0.25em]">Our Mission</span>
                <h2 class="text-3xl md:text-4xl font-black text-slate-800 tracking-tight mt-2 mb-4">
                    From Bean to Cup,<br>
                    <span class="text-indigo-600">With Integrity</span>
                </h2>
                <p class="text-slate-500 text-sm leading-relaxed">
                    Coffee Connect was born from a simple belief: the best coffee comes from fair, transparent relationships 
                    between growers and consumers. We empower farmers by giving them direct access to the global market, 
                    eliminating middlemen, and ensuring they receive fair compensation for their craft.
                </p>
                <p class="text-slate-500 text-sm leading-relaxed mt-4">
                    Every bean on our platform is hand-selected, ethically sourced, and delivered with care. 
                    Whether you're a seasoned connoisseur or new to specialty coffee, we invite you to explore, 
                    learn, and taste the difference that genuine connection makes.
                </p>
            </div>
            <div class="fade-up-d1 grid grid-cols-2 gap-4">
                <div class="bg-white rounded-2xl border border-slate-200/60 p-5 shadow-sm text-center">
                    <p class="text-3xl font-black text-indigo-600">50+</p>
                    <p class="text-[9px] font-bold text-slate-400 uppercase tracking-widest mt-1">Partner Farms</p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/60 p-5 shadow-sm text-center">
                    <p class="text-3xl font-black text-emerald-600">200+</p>
                    <p class="text-[9px] font-bold text-slate-400 uppercase tracking-widest mt-1">Happy Customers</p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/60 p-5 shadow-sm text-center">
                    <p class="text-3xl font-black text-amber-600">100%</p>
                    <p class="text-[9px] font-bold text-slate-400 uppercase tracking-widest mt-1">Ethical Sourcing</p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/60 p-5 shadow-sm text-center">
                    <p class="text-3xl font-black text-purple-600">4.9★</p>
                    <p class="text-[9px] font-bold text-slate-400 uppercase tracking-widest mt-1">Avg. Rating</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Values Section -->
<section class="bg-white py-16 md:py-20">
    <div class="max-w-5xl mx-auto px-6">
        <div class="text-center mb-12 fade-up">
            <span class="text-[9px] font-black text-indigo-500 uppercase tracking-[0.25em]">What We Stand For</span>
            <h2 class="text-3xl md:text-4xl font-black text-slate-800 tracking-tight mt-2">Our Core Values</h2>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="fade-up-d1 bg-gradient-to-br from-stone-50 to-white rounded-2xl border border-slate-200/60 p-6 shadow-sm hover:shadow-md transition-all duration-300 group">
                <div class="size-12 bg-indigo-50 rounded-2xl flex items-center justify-center mb-4 border border-indigo-100 group-hover:bg-indigo-100 transition-colors">
                    <i data-lucide="award" class="size-6 text-indigo-600"></i>
                </div>
                <h3 class="text-sm font-black text-slate-800 tracking-tight mb-2">Quality Guarantee</h3>
                <p class="text-xs text-slate-500 leading-relaxed">We source only the finest beans through rigorous quality checks. Every batch is hand-inspected before it reaches your cup.</p>
            </div>

            <div class="fade-up-d2 bg-gradient-to-br from-stone-50 to-white rounded-2xl border border-slate-200/60 p-6 shadow-sm hover:shadow-md transition-all duration-300 group">
                <div class="size-12 bg-emerald-50 rounded-2xl flex items-center justify-center mb-4 border border-emerald-100 group-hover:bg-emerald-100 transition-colors">
                    <i data-lucide="handshake" class="size-6 text-emerald-600"></i>
                </div>
                <h3 class="text-sm font-black text-slate-800 tracking-tight mb-2">Fair Trade</h3>
                <p class="text-xs text-slate-500 leading-relaxed">Farmers receive direct, fair compensation for their work. We believe ethical sourcing starts with respecting the grower.</p>
            </div>

            <div class="fade-up-d3 bg-gradient-to-br from-stone-50 to-white rounded-2xl border border-slate-200/60 p-6 shadow-sm hover:shadow-md transition-all duration-300 group">
                <div class="size-12 bg-amber-50 rounded-2xl flex items-center justify-center mb-4 border border-amber-100 group-hover:bg-amber-100 transition-colors">
                    <i data-lucide="leaf" class="size-6 text-amber-600"></i>
                </div>
                <h3 class="text-sm font-black text-slate-800 tracking-tight mb-2">Sustainability</h3>
                <p class="text-xs text-slate-500 leading-relaxed">We promote environmentally responsible farming practices and work to minimize our ecological footprint.</p>
            </div>

            <div class="fade-up-d1 bg-gradient-to-br from-stone-50 to-white rounded-2xl border border-slate-200/60 p-6 shadow-sm hover:shadow-md transition-all duration-300 group">
                <div class="size-12 bg-blue-50 rounded-2xl flex items-center justify-center mb-4 border border-blue-100 group-hover:bg-blue-100 transition-colors">
                    <i data-lucide="truck" class="size-6 text-blue-600"></i>
                </div>
                <h3 class="text-sm font-black text-slate-800 tracking-tight mb-2">Fast Delivery</h3>
                <p class="text-xs text-slate-500 leading-relaxed">Our logistics network ensures your orders arrive quickly and safely, preserving freshness from roastery to doorstep.</p>
            </div>

            <div class="fade-up-d2 bg-gradient-to-br from-stone-50 to-white rounded-2xl border border-slate-200/60 p-6 shadow-sm hover:shadow-md transition-all duration-300 group">
                <div class="size-12 bg-purple-50 rounded-2xl flex items-center justify-center mb-4 border border-purple-100 group-hover:bg-purple-100 transition-colors">
                    <i data-lucide="headphones" class="size-6 text-purple-600"></i>
                </div>
                <h3 class="text-sm font-black text-slate-800 tracking-tight mb-2">24/7 Support</h3>
                <p class="text-xs text-slate-500 leading-relaxed">Our dedicated team is always available to assist with orders, inquiries, or anything you need. We're here for you.</p>
            </div>

            <div class="fade-up-d3 bg-gradient-to-br from-stone-50 to-white rounded-2xl border border-slate-200/60 p-6 shadow-sm hover:shadow-md transition-all duration-300 group">
                <div class="size-12 bg-rose-50 rounded-2xl flex items-center justify-center mb-4 border border-rose-100 group-hover:bg-rose-100 transition-colors">
                    <i data-lucide="heart" class="size-6 text-rose-600"></i>
                </div>
                <h3 class="text-sm font-black text-slate-800 tracking-tight mb-2">Community</h3>
                <p class="text-xs text-slate-500 leading-relaxed">We're building more than a marketplace — it's a community of coffee enthusiasts, growers, and changemakers.</p>
            </div>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section class="bg-gradient-to-br from-indigo-600 to-indigo-800 py-16 md:py-20">
    <div class="max-w-3xl mx-auto px-6 text-center">
        <div class="fade-up">
            <h2 class="text-3xl md:text-4xl font-black text-white tracking-tight mb-4">Ready to Taste the Difference?</h2>
            <p class="text-indigo-200 text-sm md:text-base leading-relaxed max-w-xl mx-auto mb-8">
                Join thousands of coffee lovers who have discovered the richness of farm-direct beans. 
                Every purchase supports sustainable farming and fair communities.
            </p>
            <div class="flex flex-col sm:flex-row items-center justify-center gap-3">
                <a href="/shop" class="inline-flex items-center gap-2 bg-white text-indigo-700 px-8 py-3.5 rounded-xl text-[10px] font-black uppercase tracking-widest transition-all hover:-translate-y-0.5 active:translate-y-0 shadow-xl shadow-indigo-900/30 hover:shadow-indigo-900/40">
                    <i data-lucide="shopping-bag" class="size-3.5"></i>
                    Explore Our Shop
                </a>
                <a href="/contacts" class="inline-flex items-center gap-2 bg-white/10 border border-white/20 text-white px-8 py-3.5 rounded-xl text-[10px] font-black uppercase tracking-widest transition-all hover:bg-white/20">
                    <i data-lucide="message-circle" class="size-3.5"></i>
                    Get in Touch
                </a>
            </div>
        </div>
    </div>
</section>

<script>
    if (typeof lucide !== 'undefined') lucide.createIcons();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
