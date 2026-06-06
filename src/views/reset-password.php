<?php
// src/views/reset-password.php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';

$token = $_GET['token'] ?? '';
$message = '';
$error = '';
$success = false;

if (empty($token)) {
    header("Location: /login");
    exit;
}

try {
    // Verify token
    $stmt = db()->prepare("SELECT id, reset_token_expires_at FROM users WHERE reset_token = ?");
    $stmt->execute([$token]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        $error = "Link invalid.";
    } elseif (strtotime($user['reset_token_expires_at']) < time()) {
        $error = "Link expired.";
    } else {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $password = $_POST['password'] ?? '';
            $confirm_password = $_POST['confirm_password'] ?? '';

            if (strlen($password) < 6) {
                $error = "Min 6 characters.";
            } elseif ($password !== $confirm_password) {
                $error = "No match.";
            } else {
                // Update Password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt_update = db()->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_token_expires_at = NULL WHERE id = ?");
                $stmt_update->execute([$hashed_password, $user['id']]);
                
                $success = true;
                $message = "Password updated!";
            }
        }
    }
} catch (PDOException $e) {
    $error = "Error occurred.";
}

$hide_nav = true;
$hide_footer = true;
require_once __DIR__ . '/../includes/header.php';
?>

<div class="min-h-screen flex flex-col items-center justify-center bg-slate-50 px-6 py-10">
    
    <!-- Centered Logo -->
    <div class="mb-4 text-center">
        <a href="/" class="relative flex items-center justify-center gap-1 group">
            <div class="size-8 bg-amber-900 rounded-lg flex items-center justify-center shadow-lg shadow-amber-100 group-hover:rotate-12 transition-transform duration-300">
                <i data-lucide="coffee" class="size-5 text-white"></i>
            </div>
            <span class="text-3xl font-black text-slate-800 tracking-tighter italic uppercase">Coffee Connect</span>
            <div class="absolute -top-3 -right-6 px-1.5 py-0.5 bg-amber-100 text-amber-800 text-[8px] font-black uppercase tracking-widest rounded-full border border-amber-200">
                Premium
            </div>
        </a>
    </div>

    <!-- Compact Auth Card -->
    <div class="bg-white px-6 py-5 rounded-2xl shadow-xl shadow-slate-200 w-full max-w-sm border border-slate-100">
        
        <div class="text-center mb-4">
            <h1 class="text-2xl font-black text-slate-800 tracking-tighter italic uppercase leading-none">New Pass</h1>
            <p class="text-slate-400 mt-1 text-[9px] font-black uppercase tracking-widest pl-1">Secure your account now</p>
        </div>

        <!-- Feedback Messages -->
        <?php if ($error && !$success): ?>
            <div class="mb-3 p-2.5 bg-red-50 border border-red-100 text-red-600 rounded-xl text-[10px] font-bold flex items-center gap-2">
                <i data-lucide="alert-circle" class="size-3.5"></i>
                <?php echo $error; ?>
            </div>
            <?php if (strpos($error, 'invalid') !== false || strpos($error, 'expired') !== false): ?>
                <a href="/forgot-password" class="block w-full text-center bg-stone-800 text-white py-3 rounded-xl font-black text-[10px] uppercase tracking-[0.2em] hover:bg-stone-900 transition-all active:scale-[0.98] italic">
                    Request New Link
                </a>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="mb-3 p-2.5 bg-green-50 border border-green-100 text-green-600 rounded-xl text-[10px] font-bold flex items-center gap-2">
                <i data-lucide="check-circle" class="size-3.5"></i>
                <?php echo $message; ?>
            </div>
            <a href="/login" class="block w-full text-center bg-stone-800 text-white py-3 rounded-xl font-black text-[10px] uppercase tracking-[0.2em] hover:bg-stone-900 transition-all active:scale-[0.98] italic">
                Sign In Now
            </a>
        <?php elseif (!$error || (isset($password))): ?>
            <form method="POST" class="space-y-3">
                <div>
                    <label class="block text-[9px] font-black text-slate-400 uppercase tracking-widest mb-1 ml-1">New Password</label>
                    <div class="relative group">
                        <i data-lucide="lock-keyhole" class="absolute left-4 top-1/2 -translate-y-1/2 size-4 text-slate-300 group-focus-within:text-amber-900 transition-colors"></i>
                        <input type="password" name="password" required 
                               class="w-full pl-11 pr-4 py-2.5 bg-slate-50 border border-slate-100 rounded-xl outline-none focus:bg-white focus:ring-2 ring-amber-50 focus:border-amber-900 transition-all font-medium text-slate-700 text-xs" 
                               placeholder="••••••••" />
                    </div>
                </div>

                <div>
                    <label class="block text-[9px] font-black text-slate-400 uppercase tracking-widest mb-1 ml-1">Confirm Password</label>
                    <div class="relative group">
                        <i data-lucide="shield-check" class="absolute left-4 top-1/2 -translate-y-1/2 size-4 text-slate-300 group-focus-within:text-amber-900 transition-colors"></i>
                        <input type="password" name="confirm_password" required 
                               class="w-full pl-11 pr-4 py-2.5 bg-slate-50 border border-slate-100 rounded-xl outline-none focus:bg-white focus:ring-2 ring-amber-50 focus:border-amber-900 transition-all font-medium text-slate-700 text-xs" 
                               placeholder="••••••••" />
                    </div>
                </div>

                <button type="submit" 
                        class="w-full bg-stone-800 text-white py-3 rounded-xl font-black text-[10px] uppercase tracking-[0.2em] hover:bg-stone-900 transition-all active:scale-[0.98] shadow-lg shadow-slate-100 mt-2 italic">
                    Update Password
                </button>
            </form>
        <?php endif; ?>

        <div class="mt-6 text-center border-t border-slate-50 pt-5">
            <p class="text-xs font-medium text-slate-500">
                Cancel? 
                <a href="/login" class="text-amber-900 font-black uppercase tracking-widest text-[9px] hover:underline ml-2">Sign In</a>
            </p>
        </div>
    </div>

    <a href="/" class="text-[10px] font-black text-slate-400 uppercase tracking-[0.2em] hover:text-slate-600 transition-colors flex items-center gap-2 mt-4 italic">
        <i data-lucide="arrow-left" class="size-3"></i>
        Back to Coffee Connect
    </a>
</div>

<script>
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
