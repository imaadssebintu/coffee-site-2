<?php
// src/views/register.php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($name) || empty($username) || empty($email) || empty($password)) {
        $error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email address.';
    } else {
        try {
            $conn = db();
            
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
            $stmt->execute([$email, $username]);
            
            if ($stmt->fetch()) {
                $error = 'Email or Username already exists.';
            } else {
                $id = uuidv4();
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                
                $stmt = $conn->prepare("INSERT INTO users (id, name, username, email, password, role) VALUES (?, ?, ?, ?, ?, 'USER')");
                if ($stmt->execute([$id, $name, $username, $email, $hashedPassword])) {
                    $success = 'Account created successfully! Redirecting to login...';
                    header("Refresh: 2; url=" . url('/login'));
                } else {
                    $error = 'Something went wrong. Please try again.';
                }
            }
        } catch (PDOException $e) {
            $error = "Database Error: " . $e->getMessage();
        }
    }
}

$hide_nav = true;
$hide_footer = true;
require_once __DIR__ . '/../includes/header.php';
?>

<style>
    @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
    .fade-in { animation: fadeIn 0.5s ease-out both; }
    .fade-in-d1 { animation: fadeIn 0.5s ease-out 0.1s both; }
    .fade-in-d2 { animation: fadeIn 0.5s ease-out 0.2s both; }
    .fade-in-d3 { animation: fadeIn 0.5s ease-out 0.3s both; }
</style>

<div class="min-h-screen relative flex flex-col items-center justify-center overflow-hidden px-6 py-10"
     style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 40%, #0f172a 100%);">

    <!-- Animated Background Orbs -->
    <div class="absolute inset-0 overflow-hidden pointer-events-none">
        <div class="absolute -top-32 -left-32 size-[500px] bg-indigo-500/10 rounded-full blur-[160px] animate-pulse"></div>
        <div class="absolute top-1/3 -right-32 size-[400px] bg-emerald-500/8 rounded-full blur-[140px] animate-pulse" style="animation-delay: 2s"></div>
        <div class="absolute -bottom-32 left-1/3 size-[350px] bg-amber-500/8 rounded-full blur-[120px] animate-pulse" style="animation-delay: 4s"></div>
        <div class="absolute inset-0 opacity-[0.02]" style="background-image: radial-gradient(circle at 25% 25%, white 1px, transparent 1px); background-size: 40px 40px;"></div>
    </div>

    <div class="relative z-10 w-full max-w-sm">

        <!-- Logo -->
        <div class="fade-in text-center mb-6">
            <a href="/" class="inline-flex items-center gap-2.5 group">
                <div class="size-10 bg-gradient-to-br from-indigo-500 to-indigo-700 rounded-xl flex items-center justify-center shadow-xl shadow-indigo-900/30 group-hover:scale-105 transition-transform ring-1 ring-white/10">
                    <i data-lucide="coffee" class="size-5 text-white"></i>
                </div>
                <span class="text-2xl font-black text-white tracking-tight">Coffee Connect</span>
            </a>
        </div>

        <!-- Register Card -->
        <div class="fade-in-d1 bg-white/5 border border-white/10 backdrop-blur-2xl rounded-[1.5rem] shadow-2xl p-6">
            
            <div class="text-center mb-5">
                <h1 class="text-xl font-black text-white tracking-tight">Create Account</h1>
                <p class="text-white/40 text-[10px] font-bold uppercase tracking-widest mt-1">Join Coffee Connect today</p>
            </div>

            <!-- Messages -->
            <?php if ($error): ?>
                <div class="mb-4 p-3 bg-red-500/10 border border-red-500/20 rounded-xl flex items-center gap-2.5">
                    <div class="size-6 bg-red-500 text-white rounded-lg flex items-center justify-center flex-shrink-0"><i data-lucide="alert-circle" class="size-3.5"></i></div>
                    <p class="text-red-400 text-[10px] font-bold"><?php echo $error; ?></p>
                </div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="mb-4 p-3 bg-emerald-500/10 border border-emerald-500/20 rounded-xl flex items-center gap-2.5">
                    <div class="size-6 bg-emerald-500 text-white rounded-lg flex items-center justify-center flex-shrink-0"><i data-lucide="check-circle" class="size-3.5"></i></div>
                    <p class="text-emerald-400 text-[10px] font-bold"><?php echo $success; ?></p>
                </div>
            <?php endif; ?>

            <form action="/register" method="POST" class="space-y-3.5">

                <div class="grid grid-cols-2 gap-3">
                    <div class="space-y-1.5">
                        <label class="text-[8px] font-black text-white/30 uppercase tracking-widest ml-1 flex items-center gap-1">
                            <i data-lucide="user" class="size-2.5"></i> Name
                        </label>
                        <div class="relative group">
                            <i data-lucide="user" class="absolute left-3.5 top-1/2 -translate-y-1/2 size-3.5 text-white/20 group-focus-within:text-indigo-400 transition-colors"></i>
                            <input type="text" name="name" required
                                   value="<?php echo htmlspecialchars($name ?? ''); ?>"
                                   placeholder="John Doe"
                                   class="w-full bg-white/5 border border-white/10 rounded-xl pl-9 pr-3.5 py-2.5 text-xs font-semibold text-white placeholder:text-white/15 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500/50 transition-all group-hover:border-white/20">
                        </div>
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-[8px] font-black text-white/30 uppercase tracking-widest ml-1 flex items-center gap-1">
                            <i data-lucide="at-sign" class="size-2.5"></i> Username
                        </label>
                        <div class="relative group">
                            <i data-lucide="at-sign" class="absolute left-3.5 top-1/2 -translate-y-1/2 size-3.5 text-white/20 group-focus-within:text-indigo-400 transition-colors"></i>
                            <input type="text" name="username" required
                                   value="<?php echo htmlspecialchars($username ?? ''); ?>"
                                   placeholder="johndoe"
                                   class="w-full bg-white/5 border border-white/10 rounded-xl pl-9 pr-3.5 py-2.5 text-xs font-semibold text-white placeholder:text-white/15 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500/50 transition-all group-hover:border-white/20">
                        </div>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label class="text-[8px] font-black text-white/30 uppercase tracking-widest ml-1 flex items-center gap-1">
                        <i data-lucide="mail" class="size-2.5"></i> Email
                    </label>
                    <div class="relative group">
                        <i data-lucide="mail" class="absolute left-3.5 top-1/2 -translate-y-1/2 size-3.5 text-white/20 group-focus-within:text-indigo-400 transition-colors"></i>
                        <input type="email" name="email" required
                               value="<?php echo htmlspecialchars($email ?? ''); ?>"
                               placeholder="name@example.com"
                               class="w-full bg-white/5 border border-white/10 rounded-xl pl-9 pr-3.5 py-2.5 text-xs font-semibold text-white placeholder:text-white/15 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500/50 transition-all group-hover:border-white/20">
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label class="text-[8px] font-black text-white/30 uppercase tracking-widest ml-1 flex items-center gap-1">
                        <i data-lucide="lock" class="size-2.5"></i> Password
                    </label>
                    <div class="relative group">
                        <i data-lucide="lock" class="absolute left-3.5 top-1/2 -translate-y-1/2 size-3.5 text-white/20 group-focus-within:text-indigo-400 transition-colors"></i>
                        <input type="password" name="password" required
                               placeholder="••••••••"
                               class="w-full bg-white/5 border border-white/10 rounded-xl pl-9 pr-3.5 py-2.5 text-xs font-semibold text-white placeholder:text-white/15 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500/50 transition-all group-hover:border-white/20">
                    </div>
                </div>

                <div class="flex items-center gap-2 ml-0.5">
                    <input type="checkbox" id="terms" required
                           class="size-3.5 rounded border-white/20 bg-white/5 accent-indigo-500 focus:ring-indigo-500/30 focus:ring-offset-0">
                    <label for="terms" class="text-[10px] text-white/40 font-medium">
                        I agree to the <a href="#" class="text-indigo-400 hover:text-indigo-300 font-bold transition-colors">Terms</a>
                    </label>
                </div>

                <button type="submit"
                        class="w-full bg-gradient-to-r from-indigo-500 to-indigo-600 hover:from-indigo-400 hover:to-indigo-500 text-white py-3 rounded-xl text-[9px] font-black uppercase tracking-[0.2em] transition-all shadow-xl shadow-indigo-900/30 active:scale-[0.98] border border-indigo-400/20 flex items-center justify-center gap-2">
                    <i data-lucide="sparkles" class="size-3.5"></i>
                    Create Account
                </button>
            </form>

            <div class="mt-5 pt-4 border-t border-white/5 text-center space-y-3">
                <p class="text-white/30 text-[8px] font-bold uppercase tracking-wider">
                    Own a farm? <a href="/become-farmer" class="text-indigo-400 hover:text-indigo-300 transition-colors">Start selling</a>
                </p>
                <p class="text-white/30 text-[10px] font-medium">
                    Already registered?
                    <a href="/login" class="text-indigo-400 font-black uppercase tracking-wider text-[9px] hover:text-indigo-300 transition-colors ml-1.5">Sign In</a>
                </p>
            </div>
        </div>

        <!-- Back link -->
        <a href="/" class="fade-in-d3 mt-5 flex items-center justify-center gap-1.5 text-white/20 text-[9px] font-black uppercase tracking-[0.25em] hover:text-white/40 transition-colors">
            <i data-lucide="arrow-left" class="size-2.5"></i>
            Back to Home
        </a>

    </div>
</div>

<script>
    if (typeof lucide !== 'undefined') lucide.createIcons();
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
