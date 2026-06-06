<?php
// src/views/checkout.php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';

// Guard: Cart must not be empty
$cart = isset($_SESSION['cart']) ? $_SESSION['cart'] : [];
if (empty($cart)) {
    header("Location: /cart");
    exit;
}

$user_id = $_SESSION['user_id'] ?? null;
$message = '';
$error   = '';

// 1. Fetch Cart Items
try {
    $cartItems = [];
    $total = 0;

    if (!empty($cart)) {
        $productIds = array_keys($cart);
        $placeholders = implode(',', array_fill(0, count($productIds), '?'));
        $stmt = db()->prepare("SELECT p.*, c.name as category_name, s.name as store_name 
                               FROM products p 
                               LEFT JOIN categories c ON p.category_id = c.id 
                               LEFT JOIN stores s ON p.store_id = s.id
                               WHERE p.id IN ($placeholders)");
        $stmt->execute($productIds);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($products as $product) {
            $qty = $cart[$product['id']];
            $itemTotal = $product['price'] * $qty;
            $total += $itemTotal;
            $cartItems[] = array_merge($product, ['qty' => $qty, 'item_total' => $itemTotal]);
        }
    }
} catch (PDOException $e) {
    $error = "Failed to load cart items.";
}

// 2. Handle Order Placement
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'place_order') {
    $name    = trim($_POST['full_name'] ?? '');
    $email   = trim($_POST['email'] ?? ($_SESSION['user_email'] ?? ''));
    $phone   = trim($_POST['phone'] ?? '');
    $street  = trim($_POST['street'] ?? '');
    $city    = trim($_POST['city'] ?? '');
    $payment = $_POST['payment_method'] ?? 'COD';

    if (empty($name) || empty($phone) || empty($street) || empty($email)) {
        $error = "Please fill in all delivery details, including your email.";
    } else {
        try {
            db()->beginTransaction();

            // A. Create Address
            $address_id = uuidv4();
            $stmt_addr = db()->prepare("INSERT INTO addresses (id, user_id, name, email, street, city, state, zip, country, phone) 
                                       VALUES (?, ?, ?, ?, ?, ?, 'Central', '0000', 'Uganda', ?)");
            $stmt_addr->execute([$address_id, $user_id, $name, $email, $street, $city, $phone]);

            // B. Group cart items by store (Multi-vendor)
            $storeOrders = [];
            foreach ($cartItems as $item) {
                $storeOrders[$item['store_id']][] = $item;
            }

            // C. Create an order for each store
            $transaction_id = uuidv4(); // Master ID for all orders in this checkout
            $placedOrderIds = [];
            foreach ($storeOrders as $store_id => $items) {
                $order_id = uuidv4();
                $placedOrderIds[] = $order_id;
                $orderTotal = array_reduce($items, fn($carry, $item) => $carry + $item['item_total'], 0);

                $stmt_order = db()->prepare("INSERT INTO orders (id, transaction_id, total, status, user_id, store_id, address_id, payment_method) 
                                            VALUES (?, ?, ?, 'ORDER_PLACED', ?, ?, ?, ?)");
                $stmt_order->execute([$order_id, $transaction_id, $orderTotal, $user_id, $store_id, $address_id, $payment]);

                // D. Create Order Items & Update Stock
                foreach ($items as $item) {
                    // Check Stock Availability Again
                    $stock_check = db()->prepare("SELECT stock_count, name FROM products WHERE id = ? FOR UPDATE");
                    $stock_check->execute([$item['id']]);
                    $product_row = $stock_check->fetch(PDO::FETCH_ASSOC);

                    if (!$product_row || $product_row['stock_count'] < $item['qty']) {
                        throw new Exception("Oops! '{$product_row['name']}' just went out of stock or does not have enough quantity.");
                    }

                    // Insert Order Item
                    $stmt_item = db()->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
                    $stmt_item->execute([$order_id, $item['id'], $item['qty'], $item['price']]);

                    // Deduct Stock
                    $stmt_stock = db()->prepare("UPDATE products SET stock_count = stock_count - ? WHERE id = ?");
                    $stmt_stock->execute([$item['qty'], $item['id']]);
                }
            }

            db()->commit();
            
            // Clear Cart
            $_SESSION['cart'] = [];
            // If guest, store order IDs in session so they can view them briefly if needed
            if (!$user_id) {
                $_SESSION['last_orders'] = $placedOrderIds;
            }
            
            header("Location: /order-success");
            exit;

        } catch (Exception $e) {
            db()->rollBack();
            $error = "Order failed: " . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<style>
    .fade-in { animation: fadeInUp 0.4s ease-out both; }
    .fade-in-d1 { animation: fadeInUp 0.4s ease-out 0.06s both; }
    .fade-in-d2 { animation: fadeInUp 0.4s ease-out 0.12s both; }
    .fade-in-d3 { animation: fadeInUp 0.4s ease-out 0.18s both; }
    @keyframes fadeInUp { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
    .custom-scrollbar::-webkit-scrollbar { width: 4px; }
    .custom-scrollbar::-webkit-scrollbar-track { background: rgba(0,0,0,0.1); border-radius: 10px; }
    .custom-scrollbar::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.08); border-radius: 10px; }
    .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: rgba(255,255,255,0.15); }
</style>

<!-- Hero -->
<section class="relative overflow-hidden bg-gradient-to-br from-stone-950 via-slate-900 to-stone-950">
    <div class="absolute inset-0 pointer-events-none">
        <div class="absolute -top-32 -left-32 size-[500px] bg-indigo-500/10 rounded-full blur-[180px] animate-pulse"></div>
        <div class="absolute top-1/3 -right-32 size-[400px] bg-emerald-500/8 rounded-full blur-[160px] animate-pulse" style="animation-delay: 2s"></div>
        <div class="absolute -bottom-32 left-1/3 size-[300px] bg-amber-500/8 rounded-full blur-[140px] animate-pulse" style="animation-delay: 4s"></div>
        <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 25% 25%, white 1px, transparent 1px); background-size: 40px 40px;"></div>
    </div>
    <div class="relative z-10 max-w-5xl mx-auto px-6 py-16 md:py-20">
        <div class="fade-in">
            <div class="inline-flex items-center gap-2 px-4 py-1.5 bg-white/5 border border-white/10 rounded-full backdrop-blur-md mb-5">
                <span class="size-1.5 bg-emerald-400 rounded-full animate-ping"></span>
                <span class="text-[9px] font-black text-white/50 uppercase tracking-[0.25em]">Secure Checkout</span>
            </div>
            <h1 class="text-3xl md:text-5xl font-black text-white tracking-tight leading-tight">
                Complete Your<br>
                <span class="text-transparent bg-clip-text bg-gradient-to-r from-emerald-400 to-indigo-400">Purchase</span>
            </h1>

            <!-- Step Indicator -->
            <div class="flex items-center gap-4 mt-8">
                <div class="flex items-center gap-2">
                    <div class="size-7 bg-white/10 border border-white/10 rounded-full flex items-center justify-center">
                        <i data-lucide="shopping-cart" class="size-3 text-white/50"></i>
                    </div>
                    <span class="text-[9px] font-bold text-white/40 uppercase tracking-widest">Cart</span>
                </div>
                <div class="w-8 h-px bg-white/10"></div>
                <div class="flex items-center gap-2">
                    <div class="size-7 bg-emerald-500 border border-emerald-400 rounded-full flex items-center justify-center shadow-lg shadow-emerald-900/40">
                        <i data-lucide="check" class="size-3 text-white"></i>
                    </div>
                    <span class="text-[9px] font-bold text-emerald-400 uppercase tracking-widest">Checkout</span>
                </div>
                <div class="w-8 h-px bg-white/10"></div>
                <div class="flex items-center gap-2">
                    <div class="size-7 bg-white/5 border border-white/10 rounded-full flex items-center justify-center">
                        <i data-lucide="check-circle" class="size-3 text-white/30"></i>
                    </div>
                    <span class="text-[9px] font-bold text-white/30 uppercase tracking-widest">Confirmation</span>
                </div>
            </div>
        </div>
    </div>
    <div class="relative z-10 -mb-1">
        <svg viewBox="0 0 1440 60" preserveAspectRatio="none" class="w-full h-auto">
            <path d="M0,30 C360,60 1080,0 1440,30 L1440,60 L0,60 Z" fill="#f8fafc"></path>
        </svg>
    </div>
</section>

<section class="bg-slate-50 pb-16">
    <div class="max-w-5xl mx-auto px-6 -mt-6 relative z-20">

        <div class="flex items-center gap-3 mb-6 fade-in">
            <a href="/cart" class="size-8 bg-white border border-slate-200 rounded-full flex items-center justify-center text-slate-400 hover:text-indigo-500 hover:border-indigo-200 hover:bg-indigo-50 transition-all shadow-sm">
                <i data-lucide="move-left" class="size-4"></i>
            </a>
            <span class="text-[9px] font-black text-slate-400 uppercase tracking-widest">Back to Cart</span>
        </div>

        <?php if ($error): ?>
            <div class="fade-in mb-6 p-3.5 bg-red-50 border border-red-200 rounded-xl text-red-700 text-[10px] font-black uppercase tracking-widest shadow-sm flex items-center gap-2.5">
                <div class="size-6 bg-red-100 rounded-lg flex items-center justify-center shrink-0"><i data-lucide="alert-triangle" class="size-3 text-red-500"></i></div>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <input type="hidden" name="action" value="place_order">
            
            <!-- Left: Delivery & Payment Details -->
            <div class="lg:col-span-7 space-y-6">
                
                <!-- 1. Delivery Address -->
                <div class="fade-in bg-white rounded-2xl border border-slate-200/60 p-6 shadow-sm">
                    <div class="flex items-center gap-3 mb-6 pb-4 border-b border-slate-100">
                        <div class="size-7 bg-gradient-to-br from-indigo-500 to-indigo-600 rounded-lg flex items-center justify-center text-white text-[10px] font-black shadow-md shadow-indigo-200/40">1</div>
                        <div>
                            <h2 class="text-sm font-black text-slate-800 tracking-tight">Delivery Address</h2>
                            <p class="text-[7px] text-slate-400 uppercase tracking-widest">Where should we send your order?</p>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="relative group">
                            <label class="text-[8px] font-black text-slate-400 uppercase tracking-widest mb-1 ml-1">Recipient Name</label>
                            <div class="relative">
                                <i data-lucide="user" class="size-3.5 absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-300 group-focus-within:text-indigo-400 transition-colors pointer-events-none"></i>
                                <input type="text" name="full_name" value="<?php echo htmlspecialchars($_SESSION['user_name'] ?? ''); ?>" required class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-4 py-2.5 text-xs font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/10 focus:border-indigo-400/30 transition-all">
                            </div>
                        </div>
                        <div class="relative group">
                            <label class="text-[8px] font-black text-slate-400 uppercase tracking-widest mb-1 ml-1">Email Address</label>
                            <div class="relative">
                                <i data-lucide="mail" class="size-3.5 absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-300 group-focus-within:text-indigo-400 transition-colors pointer-events-none"></i>
                                <input type="email" name="email" value="<?php echo htmlspecialchars($_SESSION['user_email'] ?? ''); ?>" required placeholder="your@email.com" class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-4 py-2.5 text-xs font-bold text-slate-700 placeholder:text-slate-300 focus:outline-none focus:ring-2 focus:ring-indigo-500/10 focus:border-indigo-400/30 transition-all">
                            </div>
                        </div>
                        <div class="relative group">
                            <label class="text-[8px] font-black text-slate-400 uppercase tracking-widest mb-1 ml-1">Phone Number</label>
                            <div class="relative">
                                <i data-lucide="phone" class="size-3.5 absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-300 group-focus-within:text-indigo-400 transition-colors pointer-events-none"></i>
                                <input type="text" name="phone" placeholder="+256..." required class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-4 py-2.5 text-xs font-bold text-slate-700 placeholder:text-slate-300 focus:outline-none focus:ring-2 focus:ring-indigo-500/10 focus:border-indigo-400/30 transition-all">
                            </div>
                        </div>
                        <div class="relative group">
                            <label class="text-[8px] font-black text-slate-400 uppercase tracking-widest mb-1 ml-1">City</label>
                            <div class="relative">
                                <i data-lucide="map-pin" class="size-3.5 absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-300 group-focus-within:text-indigo-400 transition-colors pointer-events-none"></i>
                                <select name="city" class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-4 py-2.5 text-xs font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/10 focus:border-indigo-400/30 transition-all appearance-none">
                                    <option value="Kampala">Kampala</option>
                                    <option value="Entebbe">Entebbe</option>
                                    <option value="Jinja">Jinja</option>
                                    <option value="Mbarara">Mbarara</option>
                                    <option value="Gulu">Gulu</option>
                                </select>
                            </div>
                        </div>
                        <div class="md:col-span-2 relative group">
                            <label class="text-[8px] font-black text-slate-400 uppercase tracking-widest mb-1 ml-1">Street Address / Landmark</label>
                            <div class="relative">
                                <i data-lucide="map-pinned" class="size-3.5 absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-300 group-focus-within:text-indigo-400 transition-colors pointer-events-none"></i>
                                <input type="text" name="street" placeholder="Building, Street Name, Plot No." required class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-4 py-2.5 text-xs font-bold text-slate-700 placeholder:text-slate-300 focus:outline-none focus:ring-2 focus:ring-indigo-500/10 focus:border-indigo-400/30 transition-all">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. Payment Method -->
                <div class="fade-in-d1 bg-white rounded-2xl border border-slate-200/60 p-6 shadow-sm">
                    <div class="flex items-center gap-3 mb-6 pb-4 border-b border-slate-100">
                        <div class="size-7 bg-gradient-to-br from-emerald-500 to-emerald-600 rounded-lg flex items-center justify-center text-white text-[10px] font-black shadow-md shadow-emerald-200/40">2</div>
                        <div>
                            <h2 class="text-sm font-black text-slate-800 tracking-tight">Payment Method</h2>
                            <p class="text-[7px] text-slate-400 uppercase tracking-widest">Choose how to pay</p>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <label class="relative group cursor-pointer">
                            <input type="radio" name="payment_method" value="COD" checked class="peer sr-only">
                            <div class="p-4 border border-slate-200 rounded-xl bg-slate-50/50 peer-checked:border-emerald-500 peer-checked:bg-emerald-50/50 peer-checked:shadow-sm transition-all group-hover:border-slate-300">
                                <div class="flex items-center justify-between mb-3">
                                    <div class="size-9 bg-white rounded-xl border border-slate-100 flex items-center justify-center text-slate-400 peer-checked:text-emerald-600 peer-checked:border-emerald-200 peer-checked:bg-emerald-50 transition-all shadow-sm">
                                        <i data-lucide="banknote" class="size-4"></i>
                                    </div>
                                    <div class="size-4 rounded-full border-2 border-slate-300 peer-checked:border-emerald-500 flex items-center justify-center">
                                        <div class="size-2 rounded-full bg-emerald-500 scale-0 peer-checked:scale-100 transition-transform"></div>
                                    </div>
                                </div>
                                <h3 class="text-xs font-black text-slate-800 uppercase tracking-widest">Cash on Delivery</h3>
                                <p class="text-[9px] text-slate-400 mt-0.5 font-bold">Pay when you receive items.</p>
                            </div>
                        </label>

                        <label class="relative group cursor-not-allowed">
                            <input type="radio" name="payment_method" value="STRIPE" class="peer sr-only" disabled>
                            <div class="p-4 border border-slate-200 rounded-xl bg-slate-50/50 peer-checked:border-emerald-500 peer-checked:bg-emerald-50/50 transition-all opacity-50">
                                <div class="flex items-center justify-between mb-3">
                                    <div class="size-9 bg-white rounded-xl border border-slate-100 flex items-center justify-center text-slate-400 shadow-sm">
                                        <i data-lucide="smartphone" class="size-4"></i>
                                    </div>
                                    <span class="text-[7px] font-black bg-slate-100 text-slate-500 px-2 py-0.5 rounded-lg uppercase tracking-widest border border-slate-200">Soon</span>
                                </div>
                                <h3 class="text-xs font-black text-slate-800 uppercase tracking-widest">Mobile Money</h3>
                                <p class="text-[9px] text-slate-400 mt-0.5 font-bold">Direct MTN/Airtel payment.</p>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Place Order Button (Mobile) -->
                <button type="submit" class="fade-in-d2 w-full bg-gradient-to-r from-emerald-500 to-emerald-600 text-white py-3.5 rounded-2xl font-black text-sm uppercase tracking-widest transition-all hover:-translate-y-0.5 active:translate-y-0 shadow-lg shadow-emerald-200/40 lg:hidden flex items-center justify-center gap-2">
                    <i data-lucide="lock" class="size-4"></i>
                    Confirm Purchase
                </button>

            </div>

            <!-- Right: Order Summary -->
            <div class="lg:col-span-5 fade-in-d1">
                <div class="bg-gradient-to-br from-slate-900 to-slate-800 rounded-2xl p-6 text-white shadow-xl shadow-slate-200/40 sticky top-24 overflow-hidden border border-white/5">
                    <div class="absolute top-0 right-0 size-40 bg-emerald-500/5 rounded-full blur-[80px]"></div>
                    
                    <div class="relative z-10">
                        <div class="flex items-center gap-3 mb-6 pb-4 border-b border-white/5">
                            <div class="size-8 bg-white/5 rounded-xl flex items-center justify-center border border-white/10">
                                <i data-lucide="shopping-bag" class="size-4 text-emerald-400"></i>
                            </div>
                            <div>
                                <h2 class="text-sm font-black tracking-tight">Order Summary</h2>
                                <p class="text-[7px] text-white/30 uppercase tracking-widest"><?php echo count($cartItems); ?> item(s)</p>
                            </div>
                        </div>
                        
                        <div class="space-y-3 mb-6 max-h-[280px] overflow-y-auto pr-2 custom-scrollbar">
                            <?php foreach ($cartItems as $item): ?>
                            <div class="flex gap-3 group bg-white/[0.02] hover:bg-white/[0.05] rounded-xl p-2.5 transition-all border border-white/[0.02]">
                                <div class="size-12 bg-white/5 border border-white/10 rounded-lg overflow-hidden flex-shrink-0">
                                    <?php 
                                        $img = json_decode($item['images'], true);
                                        $mainImg = !empty($img) ? $img[0] : '/assets/placeholder.png';
                                    ?>
                                    <img src="<?php echo htmlspecialchars($mainImg); ?>" alt="" class="size-full object-cover opacity-75 group-hover:opacity-100 transition-all">
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-[7px] font-black text-emerald-400/70 uppercase tracking-widest leading-none mb-1"><?php echo htmlspecialchars($item['store_name']); ?></p>
                                    <h4 class="text-[11px] font-bold leading-tight truncate"><?php echo htmlspecialchars($item['name']); ?></h4>
                                    <p class="text-[9px] text-white/40 mt-0.5">Qty: <?php echo $item['qty']; ?> × UGX <?php echo number_format($item['price'], 0); ?></p>
                                </div>
                                <div class="text-right shrink-0">
                                    <p class="text-xs font-black text-white">UGX <?php echo number_format($item['item_total'], 0); ?></p>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="space-y-2.5 pt-4 border-t border-white/5 mb-6">
                            <div class="flex justify-between text-[10px] font-bold text-white/50">
                                <span>Subtotal</span>
                                <span>UGX <?php echo number_format($total, 0); ?></span>
                            </div>
                            <div class="flex justify-between text-[10px] font-bold text-white/30">
                                <span>Delivery</span>
                                <span class="text-emerald-400">Free</span>
                            </div>
                            <div class="flex justify-between text-base font-black mt-3 pt-3 border-t border-white/5">
                                <span>Total</span>
                                <span class="text-transparent bg-clip-text bg-gradient-to-r from-emerald-400 to-emerald-300">UGX <?php echo number_format($total, 0); ?></span>
                            </div>
                        </div>

                        <button type="submit" class="hidden lg:flex w-full bg-gradient-to-r from-emerald-500 to-emerald-600 text-white py-3.5 rounded-2xl font-black text-sm uppercase tracking-widest transition-all hover:-translate-y-0.5 active:translate-y-0 shadow-lg shadow-emerald-900/30 items-center justify-center gap-2">
                            <i data-lucide="lock" class="size-4"></i>
                            Confirm Purchase
                        </button>
                        
                        <p class="text-center text-[8px] font-black uppercase text-white/20 tracking-widest mt-4 flex items-center justify-center gap-2">
                            <i data-lucide="shield" class="size-3"></i>
                            Encrypted &amp; Secure
                        </p>
                    </div>
                </div>
            </div>

        </form>

    </div>
</section>

<script>
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
