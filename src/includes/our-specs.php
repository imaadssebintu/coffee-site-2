<?php
// src/includes/our-specs.php

$ourSpecsData = [
    [
        'title' => 'Express Delivery',
        'description' => 'Fast and reliable shipping to your doorstep across Uganda, ensuring your fresh beans arrive exactly when you need them.',
        'icon' => 'truck',
        'gradient' => 'from-indigo-500 to-indigo-600',
        'lightBg' => 'bg-indigo-50',
        'lightBorder' => 'border-indigo-100',
        'shadow' => 'shadow-indigo-500/20',
    ],
    [
        'title' => 'Secure Payments',
        'description' => 'Experience peace of mind with our highly encrypted and safe payment gateways — your financial data is always protected.',
        'icon' => 'shield-check',
        'gradient' => 'from-emerald-500 to-emerald-600',
        'lightBg' => 'bg-emerald-50',
        'lightBorder' => 'border-emerald-100',
        'shadow' => 'shadow-emerald-500/20',
    ],
    [
        'title' => '24/7 Support',
        'description' => 'Our dedicated team is always available to assist you with any questions, order inquiries, or coffee recommendations — anytime.',
        'icon' => 'headphones',
        'gradient' => 'from-amber-500 to-amber-600',
        'lightBg' => 'bg-amber-50',
        'lightBorder' => 'border-amber-100',
        'shadow' => 'shadow-amber-500/20',
    ]
];
?>

<div class="mx-4 sm:mx-6 my-20 sm:my-28 max-w-7xl mx-auto">
    <!-- Section Header -->
    <div class="text-center mb-14">
        <span class="text-[9px] font-bold text-stone-400 uppercase tracking-[0.25em]">Why choose us</span>
        <h2 class="text-3xl sm:text-4xl font-black text-stone-900 tracking-tighter uppercase mt-1">
            Our Specifications
        </h2>
        <p class="text-sm text-stone-400 mt-3 max-w-lg mx-auto">
            We offer top-tier service and convenience to ensure your shopping experience is smooth, secure, and hassle-free.
        </p>
    </div>

    <!-- Cards Grid -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <?php foreach ($ourSpecsData as $spec): ?>
            <div class="group relative bg-white border border-stone-100 rounded-2xl p-8 text-center hover:shadow-xl hover:-translate-y-1 transition-all duration-300 overflow-hidden">
                <!-- Top gradient bar -->
                <div class="absolute top-0 left-0 right-0 h-1 bg-gradient-to-r <?php echo $spec['gradient']; ?> opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
                
                <!-- Icon Container -->
                <div class="relative mx-auto mb-6">
                    <div class="absolute inset-0 bg-gradient-to-br <?php echo $spec['gradient']; ?> rounded-2xl blur-xl opacity-20 group-hover:opacity-30 transition-opacity"></div>
                    <div class="relative size-16 bg-gradient-to-br <?php echo $spec['gradient']; ?> rounded-2xl flex items-center justify-center text-white shadow-lg group-hover:scale-110 group-hover:-rotate-3 transition-all duration-300 <?php echo $spec['shadow']; ?>">
                        <i data-lucide="<?php echo $spec['icon']; ?>" class="size-7"></i>
                    </div>
                </div>

                <!-- Content -->
                <h3 class="text-lg font-black text-stone-800 mb-3 tracking-tight"><?php echo $spec['title']; ?></h3>
                <p class="text-sm text-stone-500 leading-relaxed max-w-xs mx-auto"><?php echo $spec['description']; ?></p>
                
                <!-- Bottom accent indicator -->
                <div class="flex items-center justify-center gap-1 mt-6 opacity-0 group-hover:opacity-100 transition-opacity duration-300">
                    <span class="size-1.5 rounded-full bg-gradient-to-r <?php echo $spec['gradient']; ?>"></span>
                    <span class="size-1 rounded-full bg-stone-300"></span>
                    <span class="size-1 rounded-full bg-stone-300"></span>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<script>
    if (typeof lucide !== 'undefined') lucide.createIcons();
</script>
