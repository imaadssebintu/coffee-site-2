<?php
// src/views/become-farmer.php
require_once __DIR__ . '/../includes/db.php';

// Guard: User only
if (!isset($_SESSION['user_id'])) {
    header("Location: /login?redirect=/become-farmer");
    exit;
}

$user_id = $_SESSION['user_id'];

// Check if user already has a store or a pending request
$stmt = db()->prepare("SELECT status FROM stores WHERE user_id = ?");
$stmt->execute([$user_id]);
$existing_store = $stmt->fetch();

if ($existing_store) {
    if ($existing_store['status'] === 'approved') {
        header("Location: /farmer");
        exit;
    }
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/helpers.php';

$message = '';
$error   = '';

// --- Handle Form Submission ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $store_name = trim($_POST['store_name'] ?? '');
    $store_username = trim($_POST['store_username'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $contact = trim($_POST['contact'] ?? '');
    $address = trim($_POST['address'] ?? '');

    // Basic validation
    if (!$store_name || !$store_username || !$email) {
        $error = "Please fill in all required fields.";
    } elseif (!preg_match('/^[a-z0-9-]+$/', $store_username)) {
        $error = "Store username can only contain lowercase letters, numbers, and hyphens.";
    } else {
        try {
            // Check if store username is taken
            $check = db()->prepare("SELECT id FROM stores WHERE username = ?");
            $check->execute([$store_username]);
            if ($check->fetch()) {
                $error = "This store username is already taken. Please choose another.";
            } else {
                $store_id = uuidv4();
                $stmt = db()->prepare("INSERT INTO stores (id, user_id, name, username, description, email, contact, address, status, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', FALSE)");
                $stmt->execute([$store_id, $user_id, $store_name, $store_username, $description, $email, $contact, $address]);
                
                $message = "Your store request has been submitted successfully! We will review it shortly.";
                // Refresh existing_store state
                $existing_store = ['status' => 'pending'];
            }
        } catch (PDOException $e) {
            $error = "An error occurred while submitting your request. Please try again.";
        }
    }
}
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
        <div class="absolute -top-32 -right-32 size-[600px] bg-emerald-500/10 rounded-full blur-[180px] animate-pulse"></div>
        <div class="absolute top-1/3 -left-32 size-[500px] bg-amber-500/8 rounded-full blur-[160px] animate-pulse" style="animation-delay: 2s"></div>
        <div class="absolute -bottom-32 right-1/3 size-[400px] bg-indigo-500/8 rounded-full blur-[140px] animate-pulse" style="animation-delay: 4s"></div>
        <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 25% 25%, white 1px, transparent 1px); background-size: 40px 40px;"></div>
    </div>

    <div class="relative z-10 max-w-5xl mx-auto px-6 py-24 md:py-32 text-center">
        <div class="fade-up">
            <div class="inline-flex items-center gap-2 px-4 py-1.5 bg-white/5 border border-white/10 rounded-full backdrop-blur-md mb-6">
                <span class="size-1.5 bg-emerald-400 rounded-full animate-ping"></span>
                <span class="text-[9px] font-black text-white/50 uppercase tracking-[0.25em]">Become a Partner</span>
            </div>
            <h1 class="text-4xl md:text-6xl font-black text-white tracking-tight leading-tight mb-4">
                Start Your<br>
                <span class="text-transparent bg-clip-text bg-gradient-to-r from-emerald-400 to-amber-400">Coffee Store</span>
            </h1>
            <p class="text-slate-400 text-base md:text-lg max-w-2xl mx-auto font-medium leading-relaxed">
                Join our community of premium coffee farmers and reach enthusiasts worldwide. Fill out the details below to get started.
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

<!-- Form Section -->
<section class="bg-slate-50 py-16 md:py-20">
    <div class="max-w-3xl mx-auto px-6">

        <?php if ($message): ?>
            <!-- Success State -->
            <div class="fade-up bg-white rounded-2xl border border-emerald-100 p-10 text-center shadow-sm">
                <div class="size-16 bg-emerald-50 rounded-2xl flex items-center justify-center mx-auto mb-6 border border-emerald-100">
                    <i data-lucide="check-circle" class="size-8 text-emerald-500"></i>
                </div>
                <h3 class="text-xl font-black text-slate-800 tracking-tight mb-2">Request Submitted</h3>
                <p class="text-sm text-slate-500 mb-8 max-w-sm mx-auto"><?php echo $message; ?></p>
                <a href="/account" class="inline-flex items-center gap-2 bg-gradient-to-r from-indigo-500 to-indigo-600 text-white px-8 py-3.5 rounded-xl text-[10px] font-black uppercase tracking-widest transition-all hover:-translate-y-0.5 active:translate-y-0 shadow-lg shadow-indigo-500/25">
                    <i data-lucide="user" class="size-3.5"></i> Back to My Account
                </a>
            </div>
        <?php elseif ($existing_store && $existing_store['status'] === 'pending'): ?>
            <!-- Pending State -->
            <div class="fade-up bg-white rounded-2xl border border-amber-100 p-10 text-center shadow-sm">
                <div class="size-16 bg-amber-50 rounded-2xl flex items-center justify-center mx-auto mb-6 border border-amber-100">
                    <i data-lucide="clock" class="size-8 text-amber-500"></i>
                </div>
                <h3 class="text-xl font-black text-slate-800 tracking-tight mb-2">Request Pending</h3>
                <p class="text-sm text-slate-500 mb-8 max-w-sm mx-auto">We are currently reviewing your store application. This usually takes 24-48 hours. We'll notify you once it's approved!</p>
                <a href="/account" class="inline-flex items-center gap-2 bg-gradient-to-r from-indigo-500 to-indigo-600 text-white px-8 py-3.5 rounded-xl text-[10px] font-black uppercase tracking-widest transition-all hover:-translate-y-0.5 active:translate-y-0 shadow-lg shadow-indigo-500/25">
                    <i data-lucide="user" class="size-3.5"></i> Back to My Account
                </a>
            </div>
        <?php else: ?>

            <?php if ($error): ?>
                <div class="fade-up mb-8 p-4 bg-red-50 border border-red-200 rounded-xl text-[10px] font-black uppercase tracking-widest text-red-700 flex items-center gap-3 shadow-sm">
                    <div class="size-7 bg-red-100 rounded-lg flex items-center justify-center shrink-0">
                        <i data-lucide="alert-circle" class="size-4 text-red-500"></i>
                    </div>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-6">
                <!-- Benefits Bar -->
                <div class="fade-up bg-gradient-to-r from-emerald-50 to-white rounded-2xl border border-emerald-100 p-5 flex items-center gap-6 flex-wrap shadow-sm">
                    <span class="inline-flex items-center gap-2 text-[9px] font-black text-emerald-600 uppercase tracking-widest">
                        <i data-lucide="check-circle" class="size-3.5"></i> No Fees
                    </span>
                    <span class="inline-flex items-center gap-2 text-[9px] font-black text-emerald-600 uppercase tracking-widest">
                        <i data-lucide="check-circle" class="size-3.5"></i> Direct Sales
                    </span>
                    <span class="inline-flex items-center gap-2 text-[9px] font-black text-emerald-600 uppercase tracking-widest">
                        <i data-lucide="check-circle" class="size-3.5"></i> Global Reach
                    </span>
                    <span class="inline-flex items-center gap-2 text-[9px] font-black text-emerald-600 uppercase tracking-widest">
                        <i data-lucide="check-circle" class="size-3.5"></i> Fair Pricing
                    </span>
                </div>

                <!-- Store Branding Section -->
                <div class="fade-up-d1 bg-white rounded-2xl border border-slate-200/60 p-6 md:p-8 shadow-sm">
                    <div class="flex items-center gap-3 mb-6 pb-4 border-b border-slate-100">
                        <div class="size-9 bg-indigo-50 rounded-xl flex items-center justify-center border border-indigo-100">
                            <i data-lucide="store" class="size-4 text-indigo-600"></i>
                        </div>
                        <div>
                            <h3 class="text-xs font-black text-slate-800 tracking-tight">Store Branding</h3>
                            <p class="text-[9px] text-slate-400">Tell customers who you are</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div class="relative group">
                            <label class="block text-[9px] font-black text-slate-400 uppercase tracking-[0.2em] mb-1.5 ml-1">Store Name *</label>
                            <div class="relative">
                                <i data-lucide="tag" class="size-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-300 group-focus-within:text-indigo-400 transition-colors pointer-events-none"></i>
                                <input type="text" name="store_name" value="<?php echo htmlspecialchars($_POST['store_name'] ?? ''); ?>" required placeholder="e.g. Arabica Heights"
                                       class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-4 py-3 text-xs font-bold text-slate-700 placeholder:text-slate-300 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-400 transition-all">
                            </div>
                        </div>
                        <div class="relative group">
                            <label class="block text-[9px] font-black text-slate-400 uppercase tracking-[0.2em] mb-1.5 ml-1">Username (URL) *</label>
                            <div class="relative">
                                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-300 font-bold text-[10px] pointer-events-none">coffeeconnect.ug/shop/</span>
                                <input type="text" name="store_username" value="<?php echo htmlspecialchars($_POST['store_username'] ?? ''); ?>" required placeholder="arabica-heights"
                                       class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-[120px] pr-4 py-3 text-xs font-bold text-slate-700 placeholder:text-slate-300 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-400 transition-all">
                            </div>
                        </div>
                    </div>

                    <div class="mt-5 relative group">
                        <label class="block text-[9px] font-black text-slate-400 uppercase tracking-[0.2em] mb-1.5 ml-1">Store Description</label>
                        <div class="relative">
                            <i data-lucide="align-left" class="size-4 absolute left-3.5 top-3 text-slate-300 group-focus-within:text-indigo-400 transition-colors pointer-events-none"></i>
                            <textarea name="description" rows="3" placeholder="Tell us about your coffee beans and harvesting process..."
                                      class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-4 py-3 text-xs font-bold text-slate-700 placeholder:text-slate-300 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-400 transition-all resize-none"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                        </div>
                    </div>
                </div>

                <!-- Contact & Logistics Section -->
                <div class="fade-up-d2 bg-white rounded-2xl border border-slate-200/60 p-6 md:p-8 shadow-sm">
                    <div class="flex items-center gap-3 mb-6 pb-4 border-b border-slate-100">
                        <div class="size-9 bg-emerald-50 rounded-xl flex items-center justify-center border border-emerald-100">
                            <i data-lucide="map-pin" class="size-4 text-emerald-600"></i>
                        </div>
                        <div>
                            <h3 class="text-xs font-black text-slate-800 tracking-tight">Contact & Logistics</h3>
                            <p class="text-[9px] text-slate-400">How customers reach you</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div class="relative group">
                            <label class="block text-[9px] font-black text-slate-400 uppercase tracking-[0.2em] mb-1.5 ml-1">Business Email *</label>
                            <div class="relative">
                                <i data-lucide="mail" class="size-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-300 group-focus-within:text-emerald-400 transition-colors pointer-events-none"></i>
                                <input type="email" name="email" value="<?php echo htmlspecialchars($_POST['email'] ?? $_SESSION['user_email']); ?>" required
                                       class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-4 py-3 text-xs font-bold text-slate-700 placeholder:text-slate-300 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-400 transition-all">
                            </div>
                        </div>
                        <div class="relative group">
                            <label class="block text-[9px] font-black text-slate-400 uppercase tracking-[0.2em] mb-1.5 ml-1">Contact Number</label>
                            <div class="relative">
                                <i data-lucide="phone" class="size-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-300 group-focus-within:text-emerald-400 transition-colors pointer-events-none"></i>
                                <input type="text" name="contact" value="<?php echo htmlspecialchars($_POST['contact'] ?? ''); ?>" placeholder="+256..."
                                       class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-4 py-3 text-xs font-bold text-slate-700 placeholder:text-slate-300 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-400 transition-all">
                            </div>
                        </div>
                    </div>

                    <div class="mt-5 relative group">
                        <label class="block text-[9px] font-black text-slate-400 uppercase tracking-[0.2em] mb-1.5 ml-1">Pick-up Address / Farm Location</label>
                        <div class="relative">
                            <i data-lucide="map-pin" class="size-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-300 group-focus-within:text-emerald-400 transition-colors pointer-events-none"></i>
                            <input type="text" name="address" value="<?php echo htmlspecialchars($_POST['address'] ?? ''); ?>" placeholder="Street, City, Region"
                                   class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-4 py-3 text-xs font-bold text-slate-700 placeholder:text-slate-300 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-400 transition-all">
                        </div>
                    </div>
                </div>

                <!-- Submit -->
                <div class="fade-up-d3 pt-2 text-center">
                    <button type="submit" class="w-full md:w-auto min-w-[260px] bg-gradient-to-r from-indigo-500 to-indigo-600 text-white py-4 px-10 rounded-xl text-[11px] font-black uppercase tracking-[0.2em] transition-all hover:-translate-y-0.5 active:translate-y-0 shadow-xl shadow-indigo-500/25 hover:shadow-indigo-500/35 flex items-center justify-center gap-3">
                        <i data-lucide="store" class="size-4"></i>
                        Submit Store Request
                    </button>
                    <p class="mt-4 text-[9px] font-bold text-slate-400 uppercase tracking-widest">By submitting, you agree to our Vendor Terms & Conditions</p>
                </div>
            </form>
        <?php endif; ?>

    </div>
</section>

<script>
    if (typeof lucide !== 'undefined') lucide.createIcons();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
