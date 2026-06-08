<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <base href="<?= rtrim(dirname($_SERVER['SCRIPT_NAME']), '\\/') ?>/" />
    <script>
        // Auto-fix absolute-path URLs for subdirectory deployments (e.g. XAMPP with /coffee-site/)
        // The <base> tag only affects relative URLs, NOT absolute-path URLs like href="/login".
        // Run on DOMContentLoaded so all body elements are available.
        document.addEventListener('DOMContentLoaded', function() {
            var baseEl = document.querySelector('base');
            if (!baseEl) return;
            var base = baseEl.getAttribute('href').replace(/\/+$/, '');
            if (!base) return; // running at document root, nothing to fix

            function fixAttr(selector, attr) {
                document.querySelectorAll(selector).forEach(function(el) {
                    var val = el.getAttribute(attr);
                    if (!val || val.charAt(0) !== '/') return;
                    // Skip protocol-relative (//) and fully-qualified URLs
                    if (val.charAt(1) === '/' || val.startsWith('http')) return;
                    // Skip if already prefixed
                    if (val.startsWith(base)) return;
                    el.setAttribute(attr, base + val);
                });
            }

            fixAttr('a[href^="/"]', 'href');
            fixAttr('form[action^="/"]', 'action');
            fixAttr('img[src^="/"]', 'src');
        });
    </script>
    <title>Coffee Connect — Premium Coffee Market</title>
    <!-- Tailwind CSS Play CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Google Fonts: Inter + Playfair Display -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&family=Playfair+Display:ital,wght@0,600;0,700;0,800;1,600;1,700;1,800&display=swap" rel="stylesheet">
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { font-family: 'Inter', sans-serif; }
        .font-serif { font-family: 'Playfair Display', serif; }

        /* Custom scrollbar */
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: #f1f1f1; }
        ::-webkit-scrollbar-thumb { background: #d4d4d4; border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: #a3a3a3; }

        /* Smooth page transitions */
        .page-fade-in { animation: fadeIn 0.4s ease-out; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }

        /* Skeleton pulse for loading states */
        .skeleton-pulse { animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite; }
        @keyframes pulse { 0%, 100% { opacity: 1; } 50% { opacity: 0.5; } }
    </style>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50: '#fef8ee',
                            100: '#fdf0d8',
                            200: '#faddb0',
                            300: '#f6c47e',
                            400: '#f2a64a',
                            500: '#ef8d24',
                            600: '#e07318',
                            700: '#ba5a16',
                            800: '#93481a',
                            900: '#773d19',
                            950: '#411e0a',
                        },
                        stone: {
                            950: '#0c0a09',
                        }
                    },
                    fontFamily: {
                        display: ['Playfair Display', 'serif'],
                    },
                    animation: {
                        'fade-in': 'fadeIn 0.5s ease-out forwards',
                        'slide-up': 'slideUp 0.5s ease-out forwards',
                        'scale-in': 'scaleIn 0.3s ease-out forwards',
                    },
                    keyframes: {
                        fadeIn: { '0%': { opacity: '0' }, '100%': { opacity: '1' } },
                        slideUp: { '0%': { opacity: '0', transform: 'translateY(20px)' }, '100%': { opacity: '1', transform: 'translateY(0)' } },
                        scaleIn: { '0%': { opacity: '0', transform: 'scale(0.95)' }, '100%': { opacity: '1', transform: 'scale(1)' } },
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-stone-50 text-stone-900 antialiased">

    <!-- ==================== PAGE LOADING SKELETON ==================== -->
    <div id="page-loader" class="fixed inset-0 z-[9999] bg-white flex flex-col transition-opacity duration-500 overflow-hidden">
        <!-- Navbar Skeleton -->
        <div class="flex items-center justify-between px-6 py-3 border-b border-stone-100">
            <div class="flex items-center gap-2">
                <div class="size-9 rounded-xl skeleton-pulse bg-stone-200"></div>
                <div class="h-5 w-24 rounded-lg skeleton-pulse bg-stone-200"></div>
            </div>
            <div class="flex items-center gap-3">
                <div class="h-8 w-20 rounded-xl skeleton-pulse bg-stone-200"></div>
                <div class="size-9 rounded-xl skeleton-pulse bg-stone-200"></div>
            </div>
        </div>

        <!-- Hero Skeleton -->
        <div class="flex-1 flex flex-col lg:flex-row items-center gap-8 px-6 py-10 max-w-7xl mx-auto w-full">
            <div class="flex-1 w-full space-y-5">
                <div class="h-4 w-48 rounded-full skeleton-pulse bg-stone-100"></div>
                <div class="h-12 w-full max-w-lg rounded-xl skeleton-pulse bg-stone-100"></div>
                <div class="h-12 w-3/4 max-w-md rounded-xl skeleton-pulse bg-stone-100"></div>
                <div class="h-4 w-full max-w-sm rounded-full skeleton-pulse bg-stone-100 mt-4"></div>
                <div class="flex items-center gap-4 mt-6">
                    <div class="h-12 w-36 rounded-xl skeleton-pulse bg-stone-200"></div>
                    <div class="h-12 w-32 rounded-xl skeleton-pulse bg-stone-100"></div>
                </div>
            </div>
            <div class="flex-1 flex justify-center w-full">
                <div class="size-64 rounded-3xl skeleton-pulse bg-stone-100"></div>
            </div>
        </div>

        <!-- Side banners skeleton -->
        <div class="hidden sm:grid grid-cols-2 gap-4 px-6 max-w-7xl mx-auto w-full pb-10">
            <div class="h-24 rounded-2xl skeleton-pulse bg-stone-100"></div>
            <div class="h-24 rounded-2xl skeleton-pulse bg-stone-100"></div>
        </div>

        <!-- Loading text -->
        <div class="absolute bottom-8 left-1/2 -translate-x-1/2 flex items-center gap-2">
            <div class="size-2 rounded-full bg-amber-900/20 animate-bounce" style="animation-delay: 0ms"></div>
            <div class="size-2 rounded-full bg-amber-900/20 animate-bounce" style="animation-delay: 150ms"></div>
            <div class="size-2 rounded-full bg-amber-900/20 animate-bounce" style="animation-delay: 300ms"></div>
        </div>
    </div>

    <script>
        // Show loader immediately — it's already visible by default. 
        // Wait for full page load (including images), then fade out.
        window.addEventListener('load', function() {
            var loader = document.getElementById('page-loader');
            if (loader) {
                loader.style.opacity = '0';
                setTimeout(function() {
                    loader.style.display = 'none';
                }, 500);
            }
        });

        // Fallback: if load event takes too long, hide after 5s max
        setTimeout(function() {
            var loader = document.getElementById('page-loader');
            if (loader && loader.style.display !== 'none') {
                loader.style.opacity = '0';
                setTimeout(function() {
                    loader.style.display = 'none';
                }, 500);
            }
        }, 5000);
    </script>

    <?php if (!isset($hide_nav) || !$hide_nav): ?>
        <?php include __DIR__ . '/navbar.php'; ?>
    <?php endif; ?>
