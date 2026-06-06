<?php
// src/views/forgot-password.php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/PHPMailer/Exception.php';
require_once __DIR__ . '/../includes/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/../includes/PHPMailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$message = '';
$error = '';
$debug_reset_link = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if (empty($email)) {
        $error = "Please enter your email address.";
    } else {
        try {
            $stmt = db()->prepare("SELECT id, name FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                // Generate Token
                $token = bin2hex(random_bytes(32));
                $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

                $stmt_update = db()->prepare("UPDATE users SET reset_token = ?, reset_token_expires_at = ? WHERE id = ?");
                $stmt_update->execute([$token, $expires, $user['id']]);

                // Build reset link (Automatically detects current server address)
                $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https://' : 'http://';
                $siteUrl = $protocol . $_SERVER['HTTP_HOST'];
                $resetLink = rtrim($siteUrl, '/') . "/reset-password?token=" . $token;

                // Prepare Email using PHPMailer
                $mail = new PHPMailer(true);

                try {
                    // Server settings
                    $mail->isSMTP();
                    $mail->Host       = $_ENV['SMTP_HOST'] ?? 'smtp.gmail.com';
                    $mail->SMTPAuth   = true;
                    $mail->Username   = $_ENV['SMTP_USER'] ?? 'flexduka@gmail.com';
                    $mail->Password   = $_ENV['SMTP_PASS'] ?? 'ftnr yvel yvcn svcj';
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                    $mail->Port       = $_ENV['SMTP_PORT'] ?? 587;

                    // Recipients
                    $mail->setFrom($mail->Username, 'The Coffee Connect Team');
                    $mail->addAddress($email, $user['name']);

                    // Content
                    $mail->isHTML(false);
                    $mail->Subject = 'Password Reset Request - Coffee Connect';
                    
                    $messageBody = "Hello " . htmlspecialchars($user['name']) . ",\n\n";
                    $messageBody .= "You recently requested to reset your password for your Coffee Connect account. Click the link below to reset it:\n\n";
                    $messageBody .= $resetLink . "\n\n";
                    $messageBody .= "If you did not request a password reset, please ignore this email or contact support. This password reset link is only valid for the next hour.\n\n";
                    $messageBody .= "Thanks,\nThe Coffee Connect Team";

                    $mail->Body = $messageBody;

                    $mail->send();
                    $message = "A password reset link has been sent to your email address.";
                } catch (Exception $e) {
                    $error = "Failed to send the password reset email. Mailer Error: {$mail->ErrorInfo}";
                    // Optionally for local dev if mail fails, we can display the link
                    $debug_reset_link = $resetLink; 
                }
            } else {
                $error = "No account found with that email.";
            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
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
            <h1 class="text-2xl font-black text-slate-800 tracking-tighter italic uppercase leading-none">Recover</h1>
            <p class="text-slate-400 mt-1 text-[9px] font-black uppercase tracking-widest pl-1">Reset your Coffee Connect account password</p>
        </div>

        <!-- Feedback Messages -->
        <?php if ($error): ?>
            <div class="mb-3 p-2.5 bg-red-50 border border-red-100 text-red-600 rounded-xl text-[10px] font-bold flex items-center gap-2">
                <i data-lucide="alert-circle" class="size-3.5"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <?php if ($message): ?>
            <div class="mb-3 p-2.5 bg-green-50 border border-green-100 text-green-600 rounded-xl text-[10px] font-bold flex items-center gap-2">
                <i data-lucide="check-circle" class="size-3.5"></i>
                <?php echo $message; ?>
            </div>
            
            <?php if ($debug_reset_link): ?>
                <div class="mb-4 p-3 bg-amber-50 border border-amber-100 rounded-xl text-[9px]">
                    <p class="font-black text-amber-600 uppercase tracking-widest mb-1">Reset Link:</p>
                    <a href="<?php echo $debug_reset_link; ?>" class="text-slate-800 font-bold break-all hover:underline">
                        <?php echo $debug_reset_link; ?>
                    </a>
                </div>
            <?php endif; ?>

            <a href="/login" class="block w-full text-center bg-stone-800 text-white py-3 rounded-xl font-black text-[10px] uppercase tracking-[0.2em] hover:bg-stone-900 transition-all active:scale-[0.98] italic">
                Back to Login
            </a>
        <?php else: ?>
            <form method="POST" class="space-y-3">
                <div>
                    <label class="block text-[9px] font-black text-slate-400 uppercase tracking-widest mb-1 ml-1">Email Address</label>
                    <div class="relative group">
                        <i data-lucide="mail" class="absolute left-4 top-1/2 -translate-y-1/2 size-4 text-slate-300 group-focus-within:text-amber-900 transition-colors"></i>
                        <input type="email" name="email" required 
                               class="w-full pl-11 pr-4 py-2.5 bg-slate-50 border border-slate-100 rounded-xl outline-none focus:bg-white focus:ring-2 ring-amber-50 focus:border-amber-900 transition-all font-medium text-slate-700 text-xs" 
                               placeholder="name@company.com" />
                    </div>
                </div>

                <button type="submit" 
                        class="w-full bg-stone-800 text-white py-3 rounded-xl font-black text-[10px] uppercase tracking-[0.2em] hover:bg-stone-900 transition-all active:scale-[0.98] shadow-lg shadow-slate-100 mt-2 italic">
                    Send Link
                </button>
            </form>
        <?php endif; ?>

        <div class="mt-6 text-center border-t border-slate-50 pt-5">
            <p class="text-xs font-medium text-slate-500">
                Remembered? 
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
