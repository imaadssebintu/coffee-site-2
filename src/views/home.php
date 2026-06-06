<?php
// src/views/home.php
require_once __DIR__ . '/../includes/header.php';
?>

<main class="page-fade-in">
    <!-- Hero Section -->
    <?php include __DIR__ . '/../includes/hero.php'; ?>

    <!-- Brand Trust Strip -->
    <div class="mx-4 sm:mx-6 mt-12 max-w-7xl mx-auto">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
            <div class="flex items-center gap-3 px-4 py-3.5 bg-white rounded-xl border border-stone-100 shadow-sm">
                <div class="size-9 bg-emerald-50 rounded-lg flex items-center justify-center shrink-0">
                    <i data-lucide="check-circle" class="size-4 text-emerald-600"></i>
                </div>
                <div>
                    <p class="text-[10px] font-black text-stone-800 leading-tight">Farm Direct</p>
                    <p class="text-[8px] text-stone-400 font-medium">Straight from growers</p>
                </div>
            </div>
            <div class="flex items-center gap-3 px-4 py-3.5 bg-white rounded-xl border border-stone-100 shadow-sm">
                <div class="size-9 bg-emerald-50 rounded-lg flex items-center justify-center shrink-0">
                    <i data-lucide="check-circle" class="size-4 text-emerald-600"></i>
                </div>
                <div>
                    <p class="text-[10px] font-black text-stone-800 leading-tight">Premium Quality</p>
                    <p class="text-[8px] text-stone-400 font-medium">Hand-selected beans</p>
                </div>
            </div>
            <div class="flex items-center gap-3 px-4 py-3.5 bg-white rounded-xl border border-stone-100 shadow-sm">
                <div class="size-9 bg-emerald-50 rounded-lg flex items-center justify-center shrink-0">
                    <i data-lucide="check-circle" class="size-4 text-emerald-600"></i>
                </div>
                <div>
                    <p class="text-[10px] font-black text-stone-800 leading-tight">Fair Trade</p>
                    <p class="text-[8px] text-stone-400 font-medium">Ethical sourcing</p>
                </div>
            </div>
            <div class="flex items-center gap-3 px-4 py-3.5 bg-white rounded-xl border border-stone-100 shadow-sm">
                <div class="size-9 bg-emerald-50 rounded-lg flex items-center justify-center shrink-0">
                    <i data-lucide="check-circle" class="size-4 text-emerald-600"></i>
                </div>
                <div>
                    <p class="text-[10px] font-black text-stone-800 leading-tight">Free Delivery</p>
                    <p class="text-[8px] text-stone-400 font-medium">On orders above 500k</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Latest Products Section -->
    <?php include __DIR__ . '/../includes/latest-products.php'; ?>

    <!-- Best Selling Section -->
    <?php include __DIR__ . '/../includes/best-selling.php'; ?>

    <!-- Our Specifications Section -->
    <?php include __DIR__ . '/../includes/our-specs.php'; ?>

</main>

<script>
    // Smooth scroll for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            const href = this.getAttribute('href');
            if (href !== '#') {
                const target = document.querySelector(href);
                if (target) {
                    e.preventDefault();
                    target.scrollIntoView({ behavior: 'smooth' });
                }
            }
        });
    });
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
