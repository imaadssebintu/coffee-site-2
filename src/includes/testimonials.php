<?php
// src/includes/testimonials.php

$testimonials = [
    [
        'name' => 'Rebecca Nakato',
        'role' => 'Coffee Enthusiast',
        'initials' => 'RN',
        'quote' => "I never knew coffee could taste this fresh until I ordered from here. The beans arrived within two days and the aroma when I opened the bag was unbelievable. Absolutely hooked!",
        'rating' => 5,
        'color' => 'from-amber-800 to-amber-900',
        'shadow' => 'shadow-amber-500/20',
    ],
    [
        'name' => 'Daniel Wasswa',
        'role' => 'Café Owner',
        'initials' => 'DW',
        'quote' => "We serve over 200 cups a day and our customers can instantly taste the difference. Switching to this supplier was the best business move we made this year.",
        'rating' => 5,
        'color' => 'from-emerald-700 to-emerald-800',
        'shadow' => 'shadow-emerald-500/20',
    ],
    [
        'name' => 'Lillian Atim',
        'role' => 'Verified Buyer',
        'initials' => 'LA',
        'quote' => "The farm-to-cup experience is real here. Knowing exactly where my coffee comes from and that farmers are paid fairly makes every morning brew taste even better.",
        'rating' => 5,
        'color' => 'from-indigo-600 to-indigo-700',
        'shadow' => 'shadow-indigo-500/20',
    ],
    [
        'name' => 'Michael Ssali',
        'role' => 'Restaurant Owner',
        'initials' => 'MS',
        'quote' => "Our guests constantly compliment the coffee. It has become a signature part of the dining experience. Reliable supply, consistent quality, and fair pricing.",
        'rating' => 5,
        'color' => 'from-orange-600 to-orange-700',
        'shadow' => 'shadow-orange-500/20',
    ],
];
// Feature the first testimonial for consistency
$featured = $testimonials[0];
$others = array_slice($testimonials, 1, 3);
?>

<div class='px-6 my-24 max-w-7xl mx-auto'>
    <!-- Section Header -->
    <div class='flex flex-col items-center mb-14'>
        <span class='inline-flex items-center gap-1.5 text-[9px] font-black text-amber-900/70 uppercase tracking-[0.3em] mb-3'>
            <i data-lucide="sparkles" class='size-3.5'></i>
            Real Reviews
        </span>
        <h2 class='text-3xl sm:text-4xl font-black text-stone-900 tracking-tighter italic uppercase text-center leading-tight'>
            What Our Customers Say
        </h2>
        <div class='flex items-center gap-3 mt-4'>
            <div class='w-12 h-0.5 bg-gradient-to-r from-amber-900/40 via-amber-900 to-amber-900/40 rounded-full'></div>
            <div class='flex'>
                <i data-lucide="star" class='size-3.5 fill-amber-400 text-amber-400'></i>
                <i data-lucide="star" class='size-3.5 fill-amber-400 text-amber-400'></i>
                <i data-lucide="star" class='size-3.5 fill-amber-400 text-amber-400'></i>
                <i data-lucide="star" class='size-3.5 fill-amber-400 text-amber-400'></i>
                <i data-lucide="star" class='size-3.5 fill-amber-400 text-amber-400'></i>
            </div>
            <span class='text-xs font-bold text-stone-400'>4.9/5 from 200+ reviews</span>
        </div>
    </div>

    <div class='grid grid-cols-1 lg:grid-cols-12 gap-6'>
        
        <!-- Featured Testimonial — Large, visual card -->
        <div class='lg:col-span-5 relative overflow-hidden rounded-3xl bg-gradient-to-br <?php echo $featured['color']; ?> p-8 text-white <?php echo $featured['shadow']; ?> shadow-xl min-h-[320px] flex flex-col justify-between group'>
            <!-- Decorative elements -->
            <div class='absolute -top-8 -right-8 size-32 bg-white/5 rounded-full blur-2xl'></div>
            <div class='absolute -bottom-8 -left-8 size-24 bg-white/5 rounded-full blur-xl'></div>
            <div class='absolute top-1/2 right-4 text-[120px] font-black text-white/5 leading-none select-none pointer-events-none italic'>&ldquo;</div>
            
            <div class='relative z-10'>
                <div class='flex items-center gap-1 mb-5'>
                    <?php for ($i = 0; $i < 5; $i++): ?>
                        <i data-lucide="star" class='size-4 fill-white text-white <?php echo $i < $featured['rating'] ? 'opacity-100' : 'opacity-30'; ?>'></i>
                    <?php endfor; ?>
                </div>
                <p class='text-lg sm:text-xl leading-relaxed font-medium italic relative z-10'>
                    "<?php echo htmlspecialchars($featured['quote']); ?>"
                </p>
            </div>

            <div class='relative z-10 flex items-center gap-4 mt-8 pt-6 border-t border-white/20'>
                <div class='size-12 bg-white/20 backdrop-blur-sm rounded-2xl flex items-center justify-center text-white text-sm font-black ring-2 ring-white/30'>
                    <?php echo $featured['initials']; ?>
                </div>
                <div>
                    <p class='text-sm font-black leading-tight'><?php echo htmlspecialchars($featured['name']); ?></p>
                    <p class='text-[10px] font-bold text-white/70 uppercase tracking-widest'><?php echo htmlspecialchars($featured['role']); ?></p>
                </div>
                <div class='ml-auto bg-white/10 rounded-full px-3 py-1 text-[9px] font-black uppercase tracking-widest'>
                    Featured
                </div>
            </div>
        </div>

        <!-- Smaller review cards -->
        <div class='lg:col-span-7 grid grid-cols-1 sm:grid-cols-2 gap-4'>
            <?php foreach ($displayOthers as $t): ?>
            <div class='bg-white border border-stone-100 rounded-2xl p-6 shadow-sm hover:shadow-lg hover:-translate-y-0.5 transition-all duration-300 flex flex-col group'>
                <!-- Top section with quote and rating -->
                <div class='flex items-start justify-between mb-3'>
                    <div class='flex gap-0.5'>
                        <?php for ($i = 0; $i < 5; $i++): ?>
                            <i data-lucide="star" class='size-3 <?php echo $i < $t['rating'] ? 'fill-amber-400 text-amber-400' : 'fill-stone-200 text-stone-200'; ?>'></i>
                        <?php endfor; ?>
                    </div>
                    <i data-lucide="message-circle" class='size-4 text-stone-200 group-hover:text-amber-900/30 transition-colors shrink-0'></i>
                </div>

                <!-- Quote -->
                <p class='text-stone-600 text-sm leading-relaxed flex-1'>
                    "<?php echo htmlspecialchars($t['quote']); ?>"
                </p>

                <!-- Author -->
                <div class='flex items-center gap-3 mt-5 pt-4 border-t border-stone-50'>
                    <div class='bg-gradient-to-br <?php echo $t['color']; ?> size-9 rounded-xl flex items-center justify-center text-white text-[10px] font-black shadow-md shrink-0'>
                        <?php echo $t['initials']; ?>
                    </div>
                    <div class='min-w-0'>
                        <p class='text-xs font-black text-stone-800 leading-tight truncate'><?php echo htmlspecialchars($t['name']); ?></p>
                        <p class='text-[9px] font-bold text-stone-400 uppercase tracking-widest truncate'><?php echo htmlspecialchars($t['role']); ?></p>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Trust Badges -->
    <div class='mt-12 bg-gradient-to-r from-stone-50 via-white to-stone-50 rounded-2xl border border-stone-100 p-6 shadow-sm'>
        <div class='flex items-center justify-center gap-8 sm:gap-12 flex-wrap'>
            <div class='flex items-center gap-2.5 text-[9px] font-black text-stone-400 uppercase tracking-widest'>
                <div class='size-8 bg-emerald-50 rounded-lg flex items-center justify-center'>
                    <i data-lucide="shield-check" class='size-4 text-emerald-500'></i>
                </div>
                Verified Purchases
            </div>
            <div class='flex items-center gap-2.5 text-[9px] font-black text-stone-400 uppercase tracking-widest'>
                <div class='size-8 bg-indigo-50 rounded-lg flex items-center justify-center'>
                    <i data-lucide="users" class='size-4 text-indigo-500'></i>
                </div>
                1,000+ Happy Customers
            </div>
            <div class='flex items-center gap-2.5 text-[9px] font-black text-stone-400 uppercase tracking-widest'>
                <div class='size-8 bg-amber-50 rounded-lg flex items-center justify-center'>
                    <i data-lucide="refresh-cw" class='size-4 text-amber-500'></i>
                </div>
                Satisfaction Guaranteed
            </div>
        </div>
    </div>
</div>

<script>
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
</script>
