<?php
// src/views/contacts.php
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
        <div class="absolute -top-32 -right-32 size-[600px] bg-indigo-500/10 rounded-full blur-[180px] animate-pulse"></div>
        <div class="absolute top-1/3 -left-32 size-[500px] bg-amber-500/8 rounded-full blur-[160px] animate-pulse" style="animation-delay: 2s"></div>
        <div class="absolute -bottom-32 right-1/3 size-[400px] bg-emerald-500/8 rounded-full blur-[140px] animate-pulse" style="animation-delay: 4s"></div>
        <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 25% 25%, white 1px, transparent 1px); background-size: 40px 40px;"></div>
    </div>

    <div class="relative z-10 max-w-5xl mx-auto px-6 py-24 md:py-32 text-center">
        <div class="fade-up">
            <div class="inline-flex items-center gap-2 px-4 py-1.5 bg-white/5 border border-white/10 rounded-full backdrop-blur-md mb-6">
                <span class="size-1.5 bg-indigo-400 rounded-full animate-ping"></span>
                <span class="text-[9px] font-black text-white/50 uppercase tracking-[0.25em]">Get in Touch</span>
            </div>
            <h1 class="text-4xl md:text-6xl font-black text-white tracking-tight leading-tight mb-4">
                We'd Love to<br>
                <span class="text-transparent bg-clip-text bg-gradient-to-r from-indigo-400 to-amber-400">Hear From You</span>
            </h1>
            <p class="text-slate-400 text-base md:text-lg max-w-2xl mx-auto font-medium leading-relaxed">
                Have a question, feedback, or just want to say hello? Our team is always ready to help.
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

<!-- Contact Section -->
<section class="bg-slate-50 py-16 md:py-20">
    <div class="max-w-5xl mx-auto px-6">
        <div class="grid grid-cols-1 lg:grid-cols-5 gap-8">
            <!-- Contact Info - 2 columns -->
            <div class="lg:col-span-2 space-y-5">
                <div class="fade-up">
                    <span class="text-[9px] font-black text-indigo-500 uppercase tracking-[0.25em]">Contact Information</span>
                    <h2 class="text-2xl md:text-3xl font-black text-slate-800 tracking-tight mt-2 mb-6">How to Reach Us</h2>
                </div>

                <div class="fade-up-d1 bg-white rounded-2xl border border-slate-200/60 p-5 shadow-sm hover:shadow-md transition-all duration-300 group">
                    <div class="flex items-start gap-4">
                        <div class="size-11 bg-indigo-50 rounded-xl flex items-center justify-center shrink-0 border border-indigo-100 group-hover:bg-indigo-100 transition-colors">
                            <i data-lucide="phone" class="size-5 text-indigo-600"></i>
                        </div>
                        <div>
                            <p class="text-[9px] font-black text-slate-400 uppercase tracking-[0.2em]">Phone</p>
                            <p class="text-sm font-bold text-slate-700 mt-0.5">+256 782 202 795</p>
                            <p class="text-[10px] text-slate-400 mt-0.5">Mon–Fri, 8am–6pm</p>
                        </div>
                    </div>
                </div>

                <div class="fade-up-d2 bg-white rounded-2xl border border-slate-200/60 p-5 shadow-sm hover:shadow-md transition-all duration-300 group">
                    <div class="flex items-start gap-4">
                        <div class="size-11 bg-indigo-50 rounded-xl flex items-center justify-center shrink-0 border border-indigo-100 group-hover:bg-indigo-100 transition-colors">
                            <i data-lucide="mail" class="size-5 text-indigo-600"></i>
                        </div>
                        <div>
                            <p class="text-[9px] font-black text-slate-400 uppercase tracking-[0.2em]">Email</p>
                            <p class="text-sm font-bold text-slate-700 mt-0.5">contact@example.com</p>
                            <p class="text-[10px] text-slate-400 mt-0.5">We reply within 24 hours</p>
                        </div>
                    </div>
                </div>

                <div class="fade-up-d3 bg-white rounded-2xl border border-slate-200/60 p-5 shadow-sm hover:shadow-md transition-all duration-300 group">
                    <div class="flex items-start gap-4">
                        <div class="size-11 bg-indigo-50 rounded-xl flex items-center justify-center shrink-0 border border-indigo-100 group-hover:bg-indigo-100 transition-colors">
                            <i data-lucide="map-pin" class="size-5 text-indigo-600"></i>
                        </div>
                        <div>
                            <p class="text-[9px] font-black text-slate-400 uppercase tracking-[0.2em]">Address</p>
                            <p class="text-sm font-bold text-slate-700 mt-0.5">Kampala, Uganda</p>
                            <p class="text-[10px] text-slate-400 mt-0.5">Visit us during business hours</p>
                        </div>
                    </div>
                </div>

                <div class="fade-up-d4 bg-gradient-to-br from-indigo-50 to-white rounded-2xl border border-indigo-100 p-5 shadow-sm">
                    <p class="text-[9px] font-black text-indigo-500 uppercase tracking-[0.2em] mb-2">Follow Us</p>
                    <div class="flex gap-3">
                        <a href="#" class="size-9 bg-white rounded-xl border border-slate-200 flex items-center justify-center text-slate-500 hover:text-indigo-600 hover:border-indigo-200 hover:shadow-sm transition-all">
                            <i data-lucide="globe" class="size-4"></i>
                        </a>
                        <a href="#" class="size-9 bg-white rounded-xl border border-slate-200 flex items-center justify-center text-slate-500 hover:text-indigo-600 hover:border-indigo-200 hover:shadow-sm transition-all">
                            <i data-lucide="camera" class="size-4"></i>
                        </a>
                        <a href="#" class="size-9 bg-white rounded-xl border border-slate-200 flex items-center justify-center text-slate-500 hover:text-indigo-600 hover:border-indigo-200 hover:shadow-sm transition-all">
                            <i data-lucide="message-circle" class="size-4"></i>
                        </a>
                        <a href="#" class="size-9 bg-white rounded-xl border border-slate-200 flex items-center justify-center text-slate-500 hover:text-indigo-600 hover:border-indigo-200 hover:shadow-sm transition-all">
                            <i data-lucide="linkedin" class="size-4"></i>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Contact Form - 3 columns -->
            <div class="lg:col-span-3 fade-up-d1">
                <div class="bg-white rounded-2xl border border-slate-200/60 shadow-sm p-6 md:p-8">
                    <div class="flex items-center gap-3 mb-6">
                        <div class="size-10 bg-indigo-50 rounded-xl flex items-center justify-center border border-indigo-100">
                            <i data-lucide="message-square" class="size-5 text-indigo-600"></i>
                        </div>
                        <div>
                            <h3 class="text-sm font-black text-slate-800 tracking-tight">Send Us a Message</h3>
                            <p class="text-[10px] text-slate-400">We'll get back to you asap</p>
                        </div>
                    </div>

                    <form class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="relative group">
                                <label class="block text-[9px] font-black text-slate-400 uppercase tracking-[0.2em] mb-1.5 ml-1">Your Name</label>
                                <div class="relative">
                                    <i data-lucide="user" class="size-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-300 group-focus-within:text-indigo-400 transition-colors pointer-events-none"></i>
                                    <input type="text" value="<?php echo isset($_SESSION['user_name']) ? htmlspecialchars($_SESSION['user_name']) : ''; ?>"
                                           class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-4 py-3 text-sm font-semibold text-slate-700 placeholder:text-slate-300 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-400 transition-all"
                                           placeholder="John Doe">
                                </div>
                            </div>
                            <div class="relative group">
                                <label class="block text-[9px] font-black text-slate-400 uppercase tracking-[0.2em] mb-1.5 ml-1">Email Address</label>
                                <div class="relative">
                                    <i data-lucide="mail" class="size-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-300 group-focus-within:text-indigo-400 transition-colors pointer-events-none"></i>
                                    <input type="email" value="<?php echo isset($_SESSION['user_email']) ? htmlspecialchars($_SESSION['user_email']) : ''; ?>"
                                           class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-4 py-3 text-sm font-semibold text-slate-700 placeholder:text-slate-300 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-400 transition-all"
                                           placeholder="john@example.com">
                                </div>
                            </div>
                        </div>
                        <div class="relative group">
                            <label class="block text-[9px] font-black text-slate-400 uppercase tracking-[0.2em] mb-1.5 ml-1">Subject</label>
                            <div class="relative">
                                <i data-lucide="edit-3" class="size-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-300 group-focus-within:text-indigo-400 transition-colors pointer-events-none"></i>
                                <input type="text" class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-4 py-3 text-sm font-semibold text-slate-700 placeholder:text-slate-300 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-400 transition-all"
                                       placeholder="How can we help?">
                            </div>
                        </div>
                        <div class="relative group">
                            <label class="block text-[9px] font-black text-slate-400 uppercase tracking-[0.2em] mb-1.5 ml-1">Your Message</label>
                            <div class="relative">
                                <i data-lucide="message-circle" class="size-4 absolute left-3.5 top-3 text-slate-300 group-focus-within:text-indigo-400 transition-colors pointer-events-none"></i>
                                <textarea rows="4" class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-4 py-3 text-sm font-semibold text-slate-700 placeholder:text-slate-300 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-400 transition-all resize-none"
                                          placeholder="Tell us more about your inquiry..."></textarea>
                            </div>
                        </div>
                        <button type="button" class="w-full bg-gradient-to-r from-indigo-500 to-indigo-600 text-white py-3.5 rounded-xl text-[10px] font-black uppercase tracking-widest transition-all hover:-translate-y-0.5 active:translate-y-0 shadow-lg shadow-indigo-500/25 hover:shadow-indigo-500/35">
                            <span class="flex items-center justify-center gap-2">
                                <i data-lucide="send" class="size-3.5"></i>
                                Send Message
                            </span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Quick Help Section -->
<section class="bg-white py-16 md:py-20">
    <div class="max-w-5xl mx-auto px-6">
        <div class="text-center mb-12 fade-up">
            <span class="text-[9px] font-black text-indigo-500 uppercase tracking-[0.25em]">Need Help?</span>
            <h2 class="text-3xl md:text-4xl font-black text-slate-800 tracking-tight mt-2">Frequently Asked</h2>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="fade-up-d1 bg-gradient-to-br from-stone-50 to-white rounded-2xl border border-slate-200/60 p-6 shadow-sm">
                <div class="size-10 bg-amber-50 rounded-xl flex items-center justify-center mb-4 border border-amber-100">
                    <i data-lucide="clock" class="size-5 text-amber-600"></i>
                </div>
                <h3 class="text-sm font-black text-slate-800 tracking-tight mb-2">Response Time</h3>
                <p class="text-xs text-slate-500 leading-relaxed">We typically respond within 24 hours during business days. For urgent inquiries, give us a call.</p>
            </div>

            <div class="fade-up-d2 bg-gradient-to-br from-stone-50 to-white rounded-2xl border border-slate-200/60 p-6 shadow-sm">
                <div class="size-10 bg-emerald-50 rounded-xl flex items-center justify-center mb-4 border border-emerald-100">
                    <i data-lucide="shopping-bag" class="size-5 text-emerald-600"></i>
                </div>
                <h3 class="text-sm font-black text-slate-800 tracking-tight mb-2">Order Support</h3>
                <p class="text-xs text-slate-500 leading-relaxed">Questions about your order? Check your dashboard for order status or reach out with your order ID.</p>
            </div>

            <div class="fade-up-d3 bg-gradient-to-br from-stone-50 to-white rounded-2xl border border-slate-200/60 p-6 shadow-sm">
                <div class="size-10 bg-indigo-50 rounded-xl flex items-center justify-center mb-4 border border-indigo-100">
                    <i data-lucide="users" class="size-5 text-indigo-600"></i>
                </div>
                <h3 class="text-sm font-black text-slate-800 tracking-tight mb-2">Become a Farmer</h3>
                <p class="text-xs text-slate-500 leading-relaxed">Interested in selling your coffee on our platform? Head to the Become a Farmer page to get started.</p>
            </div>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section class="bg-gradient-to-br from-indigo-600 to-indigo-800 py-16 md:py-20">
    <div class="max-w-3xl mx-auto px-6 text-center">
        <div class="fade-up">
            <h2 class="text-3xl md:text-4xl font-black text-white tracking-tight mb-4">Start Your Coffee Journey</h2>
            <p class="text-indigo-200 text-sm md:text-base leading-relaxed max-w-xl mx-auto mb-8">
                Whether you're looking for the perfect bean or want to share your harvest with the world, we're here to help every step of the way.
            </p>
            <div class="flex flex-col sm:flex-row items-center justify-center gap-3">
                <a href="/shop" class="inline-flex items-center gap-2 bg-white text-indigo-700 px-8 py-3.5 rounded-xl text-[10px] font-black uppercase tracking-widest transition-all hover:-translate-y-0.5 active:translate-y-0 shadow-xl shadow-indigo-900/30 hover:shadow-indigo-900/40">
                    <i data-lucide="shopping-bag" class="size-3.5"></i>
                    Browse Products
                </a>
                <a href="/become-farmer" class="inline-flex items-center gap-2 bg-white/10 border border-white/20 text-white px-8 py-3.5 rounded-xl text-[10px] font-black uppercase tracking-widest transition-all hover:bg-white/20">
                    <i data-lucide="store" class="size-3.5"></i>
                    Sell Your Coffee
                </a>
            </div>
        </div>
    </div>
</section>

<script>
    if (typeof lucide !== 'undefined') lucide.createIcons();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
