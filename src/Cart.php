<?php

namespace App;

/**
 * Cart — manages the shopping cart stored in the session.
 */
class Cart
{
    /**
     * Initialize the cart session if not already set.
     */
    public static function init(): void
    {
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
    }

    /**
     * Add a product to the cart.
     */
    public static function add(string $productId, int $quantity = 1): void
    {
        self::init();

        if (isset($_SESSION['cart'][$productId])) {
            $_SESSION['cart'][$productId] += $quantity;
        } else {
            $_SESSION['cart'][$productId] = $quantity;
        }

        self::updateTotal();
    }

    /**
     * Update the quantity of a product in the cart.
     */
    public static function update(string $productId, int $quantity): void
    {
        self::init();

        if ($quantity > 0) {
            $_SESSION['cart'][$productId] = $quantity;
        } else {
            unset($_SESSION['cart'][$productId]);
        }

        self::updateTotal();
    }

    /**
     * Remove a product from the cart entirely.
     */
    public static function remove(string $productId): void
    {
        self::init();
        unset($_SESSION['cart'][$productId]);
        self::updateTotal();
    }

    /**
     * Get the raw cart data (product_id => quantity).
     */
    public static function getCart(): array
    {
        self::init();
        return $_SESSION['cart'];
    }

    /**
     * Get the total number of items in the cart.
     */
    public static function count(): int
    {
        self::init();
        return array_sum($_SESSION['cart']);
    }

    /**
     * Get the total price of all items in the cart.
     * Optionally pass pre-fetched product data to avoid extra queries.
     */
    public static function getTotal(?array $productData = null): float
    {
        $cart = self::getCart();
        if (empty($cart)) return 0.0;

        if ($productData === null) {
            $productData = self::fetchProductData(array_keys($cart));
        }

        $total = 0;
        foreach ($productData as $product) {
            $qty = $cart[$product['id']] ?? 0;
            $total += (float)$product['price'] * $qty;
        }

        return $total;
    }

    /**
     * Fetch full product details for the given IDs.
     */
    public static function fetchProductData(array $ids): array
    {
        if (empty($ids)) return [];

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = db()->prepare("SELECT p.*, c.name as category_name, s.name as store_name 
                               FROM products p 
                               LEFT JOIN categories c ON p.category_id = c.id 
                               LEFT JOIN stores s ON p.store_id = s.id
                               WHERE p.id IN ($placeholders)");
        $stmt->execute($ids);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Get detailed cart items with product info, ready for display.
     */
    public static function getItems(): array
    {
        $cart = self::getCart();
        if (empty($cart)) return [];

        $products = self::fetchProductData(array_keys($cart));
        $items = [];

        foreach ($products as $product) {
            $qty = $cart[$product['id']];
            $product['quantity'] = $qty;
            $product['images'] = json_decode($product['images'], true);
            $product['item_total'] = (float)$product['price'] * $qty;
            $items[] = $product;
        }

        return $items;
    }

    /**
     * Clear the entire cart.
     */
    public static function clear(): void
    {
        $_SESSION['cart'] = [];
        self::updateTotal();
    }

    /**
     * Check if the cart is empty.
     */
    public static function isEmpty(): bool
    {
        return self::count() === 0;
    }

    /**
     * Sync the cart total count stored in session.
     */
    private static function updateTotal(): void
    {
        $_SESSION['cart_total'] = self::count();
    }
}
