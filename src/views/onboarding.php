<?php
// src/views/onboarding.php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';

// Guard: Must be logged in and must be ADMIN or FARMER
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['ADMIN', 'FARMER'])) {
    header("Location: /login");
    exit;
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];
$error = '';
$message = '';

// check if store already exists
try {
    $stmt = db()->prepare("SELECT id FROM stores WHERE user_id = ?");
    $stmt->execute([$user_id]);
    if ($stmt->fetch()) {
        header("Location: " . ($user_role === 'ADMIN' ? '/admin' : '/farmer'));
        exit;
    }
} catch (PDOException $e) {
    $error = "Database error: " . $e->getMessage();
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    if (empty($name) || empty($username)) {
        $error = "Store name and username are required.";
    } elseif (!preg_match('/^[a-z0-9-]+$/', $username)) {
        $error = "Username can only contain lowercase letters, numbers, and hyphens.";
    } else {
        try {
            // Check if username unique
            $check = db()->prepare("SELECT id FROM stores WHERE username = ?");
            $check->execute([$username]);
            if ($check->fetch()) {
                $error = "This shop username is already taken.";
            } else {
                $store_id = uuidv4();
                
                // Update user phone if provided
                if ($phone) {
                    $updateUser = db()->prepare("UPDATE users SET phone = ? WHERE id = ?");
                    $updateUser->execute([$phone, $user_id]);
                    $_SESSION['user_phone'] = $phone;
                }

                $stmt = db()->prepare("INSERT INTO stores (id, user_id, name, username, description, address, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')");
                $stmt->execute([$store_id, $user_id, $name, $username, $description, $address]);
                
                $message = "Your shop has been created! Redirecting to your dashboard...";
                $redirect = ($user_role === 'ADMIN' ? '/admin' : '/farmer');
                header("Refresh: 3; url=$redirect");
            }
        } catch (PDOException $e) {
            $error = "Error creating shop: " . $e->getMessage();
        }
    }
}

$hide_nav = true;
$hide_footer = true;
require_once __DIR__ . '/../includes/header.php';

// For the live preview, grab submitted values
$preview_name = htmlspecialchars($_POST['name'] ?? '');
$preview_username = htmlspecialchars($_POST['username'] ?? '');
$preview_desc = htmlspecialchars($_POST['description'] ?? '');
$preview_phone = htmlspecialchars($_POST['phone'] ?? '');
$preview_address = htmlspecialchars($_POST['address'] ?? '');
$has_preview = $preview_name !== '';
?>

<div class="min-h-screen relative flex items-center justify-center bg-gradient-to-br from-stone-950 via-slate-900 to-stone-950 overflow-hidden py-10">

    <!-- Animated Background Orbs -->
    <div class="absolute inset-0 overflow-hidden pointer-events-none">
        <div class="absolute -top-32 -left-32 size-[500px] bg-emerald-500/15 rounded-full blur-[160px] animate-pulse"></div>
        <div class="absolute top-1/3 -right-32 size-[600px] bg-amber-500/8 rounded-full blur-[180px] animate-pulse" style="animation-delay: 2.5s"></div>
        <div class="absolute -bottom-32 left-1/3 size-[450px] bg-indigo-500/10 rounded-full blur-[140px] animate-pulse" style="animation-delay: 5s"></div>
        <!-- Grid overlay -->
        <div class="absolute inset-0 opacity-[0.03]" style="background-image: linear-gradient(rgba(255,255,255,.1) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,.1) 1px, transparent 1px); background-size: 60px 60px;"></div>
    </div>

    <div class="w-full max-w-5xl px-4 relative z-10">

        <!-- Top Header -->
        <div class="text-center mb-8 animate-[fadeIn_0.6s_ease-out_both]">
            <div class="inline-flex items-center gap-2 px-4 py-1.5 bg-white/5 border border-white/10 rounded-full backdrop-blur-md mb-4">
                <span class="size-1.5 bg-emerald-400 rounded-full animate-ping"></span>
                <span class="text-[9px] font-black text-white/50 uppercase tracking-[0.25em]">Step 1 of 2</span>
            </div>
            <h1 class="text-4xl md:text-5xl font-black text-white tracking-tight leading-tight">
                Set Up Your <span class="text-transparent bg-clip-text bg-gradient-to-r from-emerald-400 to-amber-400">Shopfront</span>
            </h1>
            <p class="text-slate-500 text-sm font-medium mt-2 max-w-md mx-auto">
                Create your store identity and start selling directly to coffee lovers.
            </p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-5 gap-6 items-start">

            <!-- === FORM CARD === -->
            <div class="lg:col-span-3 animate-[fadeIn_0.8s_ease-out_both]">
                <div class="bg-white/5 border border-white/10 backdrop-blur-2xl rounded-[2rem] shadow-2xl p-6 md:p-8">

                    <!-- Progress Steps -->
                    <div class="flex items-center gap-3 mb-8">
                        <div class="flex items-center gap-2">
                            <div class="size-8 bg-emerald-400 text-stone-900 rounded-xl flex items-center justify-center shadow-lg shadow-emerald-500/20">
                                <i data-lucide="store" class="size-4"></i>
                            </div>
                            <span class="text-[10px] font-black text-emerald-400 uppercase tracking-wider">Store Info</span>
                        </div>
                        <div class="flex-1 h-px bg-gradient-to-r from-emerald-400/50 to-white/10"></div>
                        <div class="flex items-center gap-2">
                            <div class="size-8 bg-white/10 text-white/50 rounded-xl flex items-center justify-center border border-white/10">
                                <i data-lucide="check-circle" class="size-4"></i>
                            </div>
                            <span class="text-[10px] font-black text-white/30 uppercase tracking-wider">Review</span>
                        </div>
                    </div>

                    <?php if ($message): ?>
                        <div class="mb-6 p-5 bg-emerald-500/10 border border-emerald-500/20 rounded-2xl">
                            <div class="flex items-center gap-4">
                                <div class="size-12 bg-emerald-500 text-white rounded-2xl flex items-center justify-center flex-shrink-0 shadow-xl shadow-emerald-500/20">
                                    <i data-lucide="party-popper" class="size-6"></i>
                                </div>
                                <div>
                                    <p class="text-emerald-400 text-sm font-bold">Success!</p>
                                    <p class="text-emerald-300/70 text-xs font-medium mt-0.5"><?php echo $message; ?></p>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($error): ?>
                        <div class="mb-6 p-4 bg-red-500/10 border border-red-500/20 rounded-2xl flex items-center gap-3">
                            <div class="size-8 bg-red-500 text-white rounded-xl flex items-center justify-center flex-shrink-0 shadow-lg shadow-red-500/20">
                                <i data-lucide="alert-circle" class="size-5"></i>
                            </div>
                            <p class="text-red-400 text-xs font-bold"><?php echo $error; ?></p>
                        </div>
                    <?php endif; ?>

                    <form method="POST" class="space-y-6" id="onboardingForm" oninput="updatePreview()">

                        <!-- Section: Basic Info -->
                        <div>
                            <h3 class="text-white/60 text-[9px] font-black uppercase tracking-[0.25em] mb-4 flex items-center gap-2">
                                <span class="flex-1 h-px bg-white/5"></span>
                                <span>Basic Information</span>
                                <span class="flex-1 h-px bg-white/5"></span>
                            </h3>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="space-y-1.5 group">
                                    <label class="text-[9px] font-black text-white/30 uppercase tracking-[0.2em] ml-1 flex items-center gap-1.5 transition-colors duration-300">
                                        <i data-lucide="type" class="size-3"></i>
                                        Public Name <span class="text-red-400">*</span>
                                    </label>
                                    <input type="text" name="name" required placeholder="e.g. Arabica Heights"
                                           value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>"
                                           class="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-3.5 text-white text-sm font-semibold focus:outline-none focus:ring-4 focus:ring-emerald-500/15 focus:border-emerald-500/50 transition-all placeholder:text-white/10 group-hover:border-white/20">
                                </div>
                                <div class="space-y-1.5 group">
                                    <label class="text-[9px] font-black text-white/30 uppercase tracking-[0.2em] ml-1 flex items-center gap-1.5 transition-colors duration-300">
                                        <i data-lucide="at-sign" class="size-3"></i>
                                        Handle <span class="text-red-400">*</span>
                                    </label>
                                    <div class="relative">
                                        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-white/20 text-sm font-bold italic">/</span>
                                        <input type="text" name="username" required placeholder="arabica-heights"
                                               value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                                               class="w-full bg-white/5 border border-white/10 rounded-xl pl-8 pr-4 py-3.5 text-white text-sm font-semibold focus:outline-none focus:ring-4 focus:ring-emerald-500/15 focus:border-emerald-500/50 transition-all placeholder:text-white/10 group-hover:border-white/20">
                                    </div>
                                    <p class="text-[8px] text-white/20 ml-1">Lowercase letters, numbers, and hyphens only</p>
                                </div>
                            </div>
                        </div>

                        <!-- Section: Details -->
                        <div>
                            <h3 class="text-white/60 text-[9px] font-black uppercase tracking-[0.25em] mb-4 flex items-center gap-2">
                                <span class="flex-1 h-px bg-white/5"></span>
                                <span>Store Details</span>
                                <span class="flex-1 h-px bg-white/5"></span>
                            </h3>

                            <div class="space-y-1.5 mb-4 group">
                                <label class="text-[9px] font-black text-white/30 uppercase tracking-[0.2em] ml-1 flex items-center gap-1.5 transition-colors duration-300">
                                    <i data-lucide="align-left" class="size-3"></i>
                                    Description
                                </label>
                                <textarea name="description" rows="3" placeholder="Tell us about your coffee journey and what makes your beans special..."
                                          class="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-3.5 text-white text-sm font-semibold focus:outline-none focus:ring-4 focus:ring-emerald-500/15 focus:border-emerald-500/50 transition-all placeholder:text-white/10 resize-none group-hover:border-white/20"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="space-y-1.5 group">
                                    <label class="text-[9px] font-black text-white/30 uppercase tracking-[0.2em] ml-1 flex items-center gap-1.5 transition-colors duration-300">
                                        <i data-lucide="map-pin" class="size-3"></i>
                                        Location
                                    </label>
                                    <div class="relative">
                                        <i data-lucide="map-pin" class="absolute left-4 top-1/2 -translate-y-1/2 size-4 text-white/20"></i>
                                        <input type="text" name="address" placeholder="e.g. Mbale, Uganda"
                                               value="<?php echo htmlspecialchars($_POST['address'] ?? ''); ?>"
                                               class="w-full bg-white/5 border border-white/10 rounded-xl pl-11 pr-4 py-3.5 text-white text-sm font-semibold focus:outline-none focus:ring-4 focus:ring-emerald-500/15 focus:border-emerald-500/50 transition-all placeholder:text-white/10 group-hover:border-white/20">
                                    </div>
                                </div>
                                <div class="space-y-1.5 group">
                                    <label class="text-[9px] font-black text-white/30 uppercase tracking-[0.2em] ml-1 flex items-center gap-1.5 transition-colors duration-300">
                                        <i data-lucide="phone" class="size-3"></i>
                                        Contact Phone
                                    </label>
                                    <div class="relative">
                                        <i data-lucide="phone" class="absolute left-4 top-1/2 -translate-y-1/2 size-4 text-white/20"></i>
                                        <input type="text" name="phone" placeholder="e.g. +256..."
                                               value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>"
                                               class="w-full bg-white/5 border border-white/10 rounded-xl pl-11 pr-4 py-3.5 text-white text-sm font-semibold focus:outline-none focus:ring-4 focus:ring-emerald-500/15 focus:border-emerald-500/50 transition-all placeholder:text-white/10 group-hover:border-white/20">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Submit -->
                        <div class="pt-2">
                            <button type="submit"
                                    class="w-full bg-gradient-to-r from-emerald-500 to-emerald-600 text-white py-4 rounded-2xl font-black text-xs uppercase tracking-[0.2em] hover:from-emerald-400 hover:to-emerald-500 transition-all shadow-xl shadow-emerald-500/20 hover:shadow-emerald-500/30 active:scale-[0.98] group flex items-center justify-center gap-3 italic border border-emerald-400/20">
                                <span>Create Shopfront</span>
                                <i data-lucide="sparkles" class="size-4 group-hover:rotate-12 transition-transform"></i>
                            </button>
                            <p class="text-center text-[8px] font-bold text-white/15 uppercase tracking-[0.2em] mt-4">
                                Proceeding as <span class="text-emerald-400/60"><?php echo $user_role; ?></span>
                            </p>
                        </div>

                    </form>
                </div>
            </div>

            <!-- === LIVE PREVIEW CARD === -->
            <div class="lg:col-span-2 animate-[fadeIn_1s_ease-out_both] lg:sticky lg:top-10">
                <div class="bg-white/5 border border-white/10 backdrop-blur-2xl rounded-[2rem] shadow-2xl p-6 md:p-8">
                    <div class="flex items-center gap-2 mb-5">
                        <div class="size-2 bg-amber-400 rounded-full animate-pulse"></div>
                        <span class="text-[9px] font-black text-white/40 uppercase tracking-[0.25em]">Live Preview</span>
                    </div>

                    <!-- Store Card Preview -->
                    <div id="preview-card" class="bg-white/5 border border-white/10 rounded-2xl overflow-hidden transition-all duration-500">
                        <!-- Banner placeholder -->
                        <div class="h-20 bg-gradient-to-br from-emerald-900/40 via-stone-800/40 to-amber-900/40 flex items-center justify-center border-b border-white/5">
                            <div id="preview-banner-icon" class="text-white/20">
                                <i data-lucide="image-plus" class="size-6"></i>
                            </div>
                        </div>
                        <div class="px-5 pb-5 -mt-6 relative">
                            <!-- Logo placeholder -->
                            <div id="preview-logo" class="size-14 rounded-2xl bg-gradient-to-br from-emerald-500 to-emerald-600 border-2 border-stone-900 shadow-xl flex items-center justify-center text-white font-black text-lg">
                                <span id="preview-logo-letter"><?php echo $preview_name ? substr($preview_name, 0, 1) : '?'; ?></span>
                            </div>

                            <div class="mt-3 space-y-1.5">
                                <h3 id="preview-store-name" class="text-white font-black text-lg tracking-tight">
                                    <?php echo $preview_name ?: 'Your Store Name'; ?>
                                </h3>
                                <p id="preview-store-handle" class="text-white/30 text-xs font-medium">
                                    <span class="text-emerald-400/60">/</span><?php echo $preview_username ?: 'store-handle'; ?>
                                </p>
                                <p id="preview-store-desc" class="text-white/40 text-xs font-medium leading-relaxed mt-2 line-clamp-2">
                                    <?php echo $preview_desc ?: 'Your store description will appear here...'; ?>
                                </p>
                                <div class="flex items-center gap-4 pt-2 text-[10px] font-bold text-white/40">
                                    <?php if ($preview_address): ?>
                                        <span class="flex items-center gap-1"><i data-lucide="map-pin" class="size-3"></i><?php echo $preview_address; ?></span>
                                    <?php endif; ?>
                                    <?php if ($preview_phone): ?>
                                        <span class="flex items-center gap-1"><i data-lucide="phone" class="size-3"></i><?php echo $preview_phone; ?></span>
                                    <?php endif; ?>
                                    <?php if (!$preview_address && !$preview_phone): ?>
                                        <span class="italic text-white/20">No contact info yet</span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Status badge -->
                            <div class="mt-4 pt-3 border-t border-white/5 flex items-center justify-between">
                                <span class="text-[8px] font-black text-amber-400/60 uppercase tracking-[0.2em] flex items-center gap-1.5">
                                    <span class="size-1.5 bg-amber-400 rounded-full"></span>
                                    Pending Approval
                                </span>
                                <span class="text-[8px] font-bold text-white/20 uppercase tracking-[0.2em]">Coffee Connect</span>
                            </div>
                        </div>
                    </div>

                    <!-- Placeholder info -->
                    <div class="mt-4 space-y-2 text-white/20 text-[10px] text-center">
                        <p class="flex items-center justify-center gap-1.5">
                            <i data-lucide="eye" class="size-3"></i>
                            Preview updates as you type
                        </p>
                    </div>
                </div>

                <!-- Quick tips -->
                <div class="mt-4 bg-white/5 border border-white/10 backdrop-blur-2xl rounded-2xl p-5">
                    <h4 class="text-white/60 text-[9px] font-black uppercase tracking-[0.25em] mb-3 flex items-center gap-2">
                        <i data-lucide="lightbulb" class="size-3"></i>
                        Pro Tips
                    </h4>
                    <ul class="space-y-2.5">
                        <li class="flex items-start gap-2.5 text-white/30 text-[10px] font-medium">
                            <span class="size-4 bg-emerald-500/20 text-emerald-400 rounded-md flex items-center justify-center flex-shrink-0 mt-0.5"><i data-lucide="check" class="size-3"></i></span>
                            Choose a name that reflects your coffee's origin or unique flavor
                        </li>
                        <li class="flex items-start gap-2.5 text-white/30 text-[10px] font-medium">
                            <span class="size-4 bg-emerald-500/20 text-emerald-400 rounded-md flex items-center justify-center flex-shrink-0 mt-0.5"><i data-lucide="check" class="size-3"></i></span>
                            Keep your handle short and memorable — it becomes your store URL
                        </li>
                        <li class="flex items-start gap-2.5 text-white/30 text-[10px] font-medium">
                            <span class="size-4 bg-emerald-500/20 text-emerald-400 rounded-md flex items-center justify-center flex-shrink-0 mt-0.5"><i data-lucide="check" class="size-3"></i></span>
                            A compelling description helps customers connect with your story
                        </li>
                    </ul>
                </div>
            </div>

        </div>

        <!-- Footer Link -->
        <div class="mt-10 text-center animate-[fadeIn_1.2s_ease-out_both]">
            <a href="/logout" class="inline-flex items-center gap-2 text-[10px] font-black text-white/20 uppercase tracking-[0.3em] hover:text-red-400 transition-colors italic">
                <i data-lucide="log-out" class="size-3"></i>
                Discard &amp; Logout
            </a>
        </div>

    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (typeof lucide !== 'undefined') lucide.createIcons();
    });

    function updatePreview() {
        const name = document.querySelector('input[name="name"]').value || 'Your Store Name';
        const username = document.querySelector('input[name="username"]').value || 'store-handle';
        const desc = document.querySelector('textarea[name="description"]').value || 'Your store description will appear here...';
        const address = document.querySelector('input[name="address"]').value;
        const phone = document.querySelector('input[name="phone"]').value;

        document.getElementById('preview-store-name').textContent = name;
        document.getElementById('preview-logo-letter').textContent = name.charAt(0).toUpperCase() || '?';
        document.getElementById('preview-store-handle').innerHTML = '<span class="text-emerald-400/60">/</span>' + username;
        document.getElementById('preview-store-desc').textContent = desc;

        const contactHtml = [];
        if (address) contactHtml.push('<span class="flex items-center gap-1"><i data-lucide="map-pin" class="size-3"></i>' + address + '</span>');
        if (phone) contactHtml.push('<span class="flex items-center gap-1"><i data-lucide="phone" class="size-3"></i>' + phone + '</span>');
        if (contactHtml.length === 0) contactHtml.push('<span class="italic text-white/20">No contact info yet</span>');
        document.querySelector('#preview-card .flex.items-center.gap-4').innerHTML = contactHtml.join('');

        if (typeof lucide !== 'undefined') lucide.createIcons();
    }

    // Input focus label highlight
    document.querySelectorAll('.space-y-1\\.5 input, .space-y-1\\.5 textarea').forEach(input => {
        input.addEventListener('focus', () => {
            input.closest('.space-y-1\\.5').querySelector('label')?.classList.add('text-emerald-400', 'text-white/50');
            input.closest('.space-y-1\\.5').querySelector('label')?.classList.remove('text-white/30');
        });
        input.addEventListener('blur', () => {
            input.closest('.space-y-1\\.5').querySelector('label')?.classList.remove('text-emerald-400', 'text-white/50');
            input.closest('.space-y-1\\.5').querySelector('label')?.classList.add('text-white/30');
        });
    });
</script>

<style>
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(12px); }
        to { opacity: 1; transform: translateY(0); }
    }
</style>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
