<?php
// src/views/cart.php
use App\Cart;

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// --- Handle Cart Actions ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action     = $_POST['action'] ?? '';
    $product_id = $_POST['product_id'] ?? '';
    
    try {
        if ($action === 'add' && $product_id) {
            $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;
            Cart::add($product_id, $quantity);
        } elseif ($action === 'update' && $product_id) {
            $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;
            Cart::update($product_id, $quantity);
        } elseif ($action === 'remove' && $product_id) {
            Cart::remove($product_id);
        }
    } catch (PDOException $e) {
        $error = "Error updating cart.";
    }
    
    header("Location: /cart");
    exit;
}

require_once __DIR__ . '/../includes/header.php';

// Cart Data
$cartArray = [];
$subtotal = 0;

try {
    $cartArray = Cart::getItems();
    $subtotal = Cart::getTotal();
} catch (PDOException $e) {
    $error = "Error fetching cart items.";
}

$total = $subtotal;
$item_count = count($cartArray);
?>

<style>
    .fade-up { animation: fadeUp 0.4s ease-out both; }
    .fade-up-d1 { animation: fadeUp 0.4s ease-out 0.08s both; }
    .fade-up-d2 { animation: fadeUp 0.4s ease-out 0.16s both; }
    @keyframes fadeUp { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: translateY(0); } }
</style>

<div class="min-h-[70vh] bg-gradient-to-b from-white via-stone-50/30 to-white pb-16">
    <div class="max-w-6xl mx-auto px-4 sm:px-6">

        <!-- Header -->
        <div class="fade-up flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-8 pb-6">
            <div>
                <nav class="flex items-center gap-1.5 mb-1">
                    <a href="/" class="text-[9px] font-bold text-slate-400 uppercase tracking-widest hover:text-indigo-600 transition-colors">Home</a>
                    <i data-lucide="chevron-right" class="size-2.5 text-slate-300"></i>
                    <span class="text-[9px] font-bold text-indigo-600 uppercase tracking-widest">Cart</span>
                </nav>
                <h1 class="text-2xl sm:text-3xl font-black text-slate-800 tracking-tight">Shopping Cart</h1>
                <p class="text-xs text-slate-400 font-medium mt-0.5"><?php echo $item_count; ?> item<?php echo $item_count !== 1 ? 's' : ''; ?> in your cart</p>
            </div>
            <a href="/shop" class="inline-flex items-center gap-1.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-600 px-4 py-2 rounded-xl text-[9px] font-black uppercase tracking-widest transition-all border border-indigo-100 self-start">
                <i data-lucide="plus" class="size-3"></i>
                Continue Shopping
            </a>
        </div>

        <?php if (empty($cartArray)): ?>
            <div class="fade-up flex flex-col items-center justify-center py-20 bg-white rounded-2xl border border-slate-200/60 shadow-sm">
                <div class="size-20 bg-slate-50 rounded-2xl flex items-center justify-center mb-5 border border-slate-100">
                    <i data-lucide="shopping-bag" class="size-8 text-slate-300"></i>
                </div>
                <h2 class="text-xl font-black text-slate-400 tracking-tight">Your cart is empty</h2>
                <p class="text-sm text-slate-300 font-medium mt-1 mb-6">Looks like you haven't added anything yet.</p>
                <a href="/shop" class="inline-flex items-center gap-2 bg-slate-900 hover:bg-slate-800 text-white px-8 py-3 rounded-xl text-[10px] font-black uppercase tracking-widest transition-all shadow-xl shadow-slate-200 hover:-translate-y-0.5 active:translate-y-0">
                    <i data-lucide="shopping-bag" class="size-3.5"></i>
                    Start Shopping
                </a>
            </div>
        <?php else: ?>
            <div class="flex flex-col lg:flex-row items-start gap-6 lg:gap-8">

                <!-- Cart Items -->
                <div class="flex-1 w-full space-y-3 fade-up">
                    <?php $d = 0; foreach ($cartArray as $item): 
                        $delay = $d++;
                    ?>
                    <div class="bg-white rounded-2xl border border-slate-200/60 shadow-sm hover:shadow-md transition-all p-4" style="animation: fadeUp 0.4s ease-out <?php echo $delay * 0.06; ?>s both;">
                        <div class="flex items-start gap-4">
                            <!-- Product Image -->
                            <div class="size-20 sm:size-24 bg-slate-50 rounded-xl flex items-center justify-center p-2 flex-shrink-0 border border-slate-100">
                                <img src="<?php echo !empty($item['images']) ? $item['images'][0] : '/assets/placeholder.png'; ?>" alt="" class="max-h-full w-auto object-contain" />
                            </div>

                            <!-- Product Info -->
                            <div class="flex-1 min-w-0">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="text-xs font-bold text-slate-400 uppercase tracking-wider"><?php echo htmlspecialchars($item['store_name'] ?? 'Store'); ?></p>
                                        <h3 class="text-sm font-black text-slate-800 leading-tight truncate mt-0.5"><?php echo htmlspecialchars($item['name']); ?></h3>
                                        <p class="text-xs font-bold text-slate-400 mt-0.5"><?php echo htmlspecialchars($item['category_name'] ?? 'General'); ?></p>
                                    </div>
                                    <p class="text-sm font-black text-slate-800 whitespace-nowrap ml-2">UGX <?php echo number_format($item['price'] * $item['quantity'], 0); ?></p>
                                </div>

                                <div class="flex items-center justify-between mt-3 pt-3 border-t border-slate-100">
                                    <!-- Quantity Controls -->
                                    <form method="POST" action="/cart" class="inline-flex items-center border border-slate-200 rounded-lg p-0.5 bg-slate-50">
                                        <input type="hidden" name="action" value="update">
                                        <input type="hidden" name="product_id" value="<?php echo htmlspecialchars($item['id']); ?>">
                                        <button type="submit" name="quantity" value="<?php echo $item['quantity'] - 1; ?>" class="size-7 flex items-center justify-center hover:bg-white rounded-md transition font-bold text-xs text-slate-500">−</button>
                                        <span class="w-8 text-center font-bold text-slate-700 text-xs"><?php echo $item['quantity']; ?></span>
                                        <button type="submit" name="quantity" value="<?php echo $item['quantity'] + 1; ?>" class="size-7 flex items-center justify-center hover:bg-white rounded-md transition font-bold text-xs text-slate-500">+</button>
                                    </form>

                                    <!-- Unit Price & Remove -->
                                    <div class="flex items-center gap-3">
                                        <span class="text-[10px] text-slate-400 font-bold">@ UGX <?php echo number_format($item['price'], 0); ?></span>
                                        <form method="POST" action="/cart" class="inline">
                                            <input type="hidden" name="action" value="remove">
                                            <input type="hidden" name="product_id" value="<?php echo htmlspecialchars($item['id']); ?>">
                                            <button type="submit" class="size-7 bg-white border border-slate-200 rounded-lg flex items-center justify-center text-slate-300 hover:text-red-500 hover:border-red-200 hover:bg-red-50 transition-all" title="Remove">
                                                <i data-lucide="trash-2" class="size-3"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Order Summary -->
                <div class="w-full lg:w-[340px] lg:sticky lg:top-24 fade-up-d1">
                    <div class="bg-gradient-to-br from-slate-900 via-slate-900 to-slate-800 rounded-2xl p-6 shadow-xl shadow-slate-200/50 border border-slate-700/50">
                        <!-- Header -->
                        <div class="flex items-center gap-3 mb-6 pb-5 border-b border-white/10">
                            <div class="size-10 bg-indigo-500/20 rounded-xl flex items-center justify-center border border-indigo-500/20">
                                <i data-lucide="receipt" class="size-4 text-indigo-400"></i>
                            </div>
                            <div>
                                <h2 class="text-sm font-black text-white tracking-tight">Order Summary</h2>
                                <p class="text-[9px] text-white/40 font-bold uppercase tracking-wider"><?php echo $item_count; ?> item<?php echo $item_count !== 1 ? 's' : ''; ?></p>
                            </div>
                        </div>

                        <!-- Items -->
                        <div class="space-y-3 mb-6 max-h-[240px] overflow-y-auto pr-1 custom-scrollbar">
                            <?php foreach ($cartArray as $item): ?>
                            <div class="flex items-center justify-between text-xs">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="size-1.5 bg-indigo-400 rounded-full flex-shrink-0"></span>
                                    <span class="text-white/70 font-medium truncate"><?php echo htmlspecialchars($item['name']); ?></span>
                                    <span class="text-white/30">×<?php echo $item['quantity']; ?></span>
                                </div>
                                <span class="text-white font-bold ml-2">UGX <?php echo number_format($item['price'] * $item['quantity'], 0); ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Totals -->
                        <div class="space-y-2.5 pt-5 border-t border-white/10">
                            <div class="flex justify-between text-xs font-medium">
                                <span class="text-white/50">Subtotal</span>
                                <span class="text-white font-bold">UGX <?php echo number_format($subtotal, 0); ?></span>
                            </div>
                            <div class="flex justify-between text-xs font-medium">
                                <span class="text-white/50">Shipping</span>
                                <span class="text-emerald-400 font-bold">Free</span>
                            </div>
                            <div class="flex justify-between text-lg font-black mt-3 pt-3 border-t border-white/10">
                                <span class="text-white">Total</span>
                                <span class="text-emerald-400">UGX <?php echo number_format($total, 0); ?></span>
                            </div>
                        </div>

                        <!-- Promo Code -->
                        <div class="mt-5 mb-5">
                            <div class="flex gap-2">
                                <input type="text" placeholder="Promo code" class="flex-1 bg-white/5 border border-white/10 rounded-xl px-3 py-2 text-xs font-bold text-white placeholder:text-white/20 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500/50 transition-all">
                                <button class="px-3 py-2 bg-white/10 hover:bg-white/20 text-white/70 hover:text-white rounded-xl text-[9px] font-black uppercase tracking-wider transition-all border border-white/5">Apply</button>
                            </div>
                        </div>

                        <!-- Checkout Button -->
                        <a href="/checkout" class="flex items-center justify-center gap-2 w-full bg-gradient-to-r from-indigo-500 to-indigo-600 hover:from-indigo-400 hover:to-indigo-500 text-white py-3.5 rounded-xl text-[10px] font-black uppercase tracking-widest transition-all hover:-translate-y-0.5 active:translate-y-0 shadow-xl shadow-indigo-900/30 border border-indigo-400/20">
                            <i data-lucide="lock" class="size-3.5"></i>
                            Proceed to Checkout
                        </a>

                        <!-- Trust badges -->
                        <div class="mt-4 flex items-center justify-center gap-4 text-[8px] font-bold text-white/30 uppercase tracking-wider">
                            <span class="flex items-center gap-1"><i data-lucide="shield-check" class="size-2.5"></i> Secure</span>
                            <span class="flex items-center gap-1"><i data-lucide="refresh-cw" class="size-2.5"></i> Free Returns</span>
                            <span class="flex items-center gap-1"><i data-lucide="truck" class="size-2.5"></i> Fast Delivery</span>
                        </div>
                    </div>
                </div>

            </div>
        <?php endif; ?>

    </div>
</div>

<style>
    .custom-scrollbar::-webkit-scrollbar { width: 3px; }
    .custom-scrollbar::-webkit-scrollbar-track { background: rgba(255,255,255,0.05); }
    .custom-scrollbar::-webkit-scrollbar-thumb { background: rgba(99,102,241,0.3); border-radius: 10px; }
</style>

<script>
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
