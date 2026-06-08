<?php
// index.php - Front Controller & Router

session_start();

// Load Composer autoloader (if available)
$autoload = __DIR__ . '/vendor/autoload.php';
if (file_exists($autoload)) {
    require_once $autoload;
}

// Basic Error Reporting
if (($env = getenv('APP_ENV')) === false) {
    $env = 'production';
}

if ($env === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
}

// Autoloading & Includes
require_once __DIR__ . '/src/includes/helpers.php';
loadEnv(__DIR__ . '/.env');
require_once __DIR__ . '/src/includes/db.php';

// Load new service classes (manual fallback when Composer autoloader is unavailable)
require_once __DIR__ . '/src/Router.php';
require_once __DIR__ . '/src/Auth.php';
require_once __DIR__ . '/src/Cart.php';

use App\Router;

// -------------------------------------------------------
// Route Configuration
// -------------------------------------------------------
$router = new Router();

// Static Routes
$router->get('/',                  __DIR__ . '/src/views/home.php')
       ->get('/shop',              __DIR__ . '/src/views/shop.php')
       ->get('/about',             __DIR__ . '/src/views/about.php')
       ->get('/contacts',          __DIR__ . '/src/views/contacts.php')
       ->get('/checkout',          __DIR__ . '/src/views/checkout.php')
       ->get('/order-success',     __DIR__ . '/src/views/order-success.php')
       ->get('/cart',              __DIR__ . '/src/views/cart.php')
       ->get('/account',           __DIR__ . '/src/views/account.php')
       ->get('/dashboard',         __DIR__ . '/src/views/dashboard.php')
       ->get('/login',             __DIR__ . '/src/views/login.php')
       ->get('/register',          __DIR__ . '/src/views/register.php')
       ->get('/forgot-password',   __DIR__ . '/src/views/forgot-password.php')
       ->get('/reset-password',    __DIR__ . '/src/views/reset-password.php')
       ->get('/logout',            __DIR__ . '/src/views/logout.php')
       ->get('/admin',             __DIR__ . '/src/views/admin/dashboard.php')
       ->get('/admin/products',    __DIR__ . '/src/views/admin/products.php')
       ->get('/admin/categories',  __DIR__ . '/src/views/admin/categories.php')
       ->get('/admin/orders',      __DIR__ . '/src/views/admin/orders.php')
       ->get('/admin/users',       __DIR__ . '/src/views/admin/users.php')
       ->get('/admin/stores',      __DIR__ . '/src/views/admin/stores.php')
       ->get('/admin/settings',    __DIR__ . '/src/views/admin/settings.php')
       ->get('/admin/store',       __DIR__ . '/src/views/admin/store.php')
       ->get('/farmer',            __DIR__ . '/src/views/farmer/dashboard.php')
       ->get('/farmer/products',   __DIR__ . '/src/views/farmer/products.php')
       ->get('/farmer/orders',     __DIR__ . '/src/views/farmer/orders.php')
       ->get('/farmer/store',      __DIR__ . '/src/views/farmer/store.php')
       ->get('/farmer/settings',   __DIR__ . '/src/views/farmer/settings.php')
       ->get('/become-farmer',     __DIR__ . '/src/views/become-farmer.php')
       ->get('/onboarding',        __DIR__ . '/src/views/onboarding.php');

// Parameterized Routes
$router->getWithParam('/shop/{username}', 'store_username', __DIR__ . '/src/views/shop.php');
$router->getWithParam('/product/{id}',    'id',             __DIR__ . '/src/views/product.php');
$router->getWithParam('/order/{id}',      'id',             __DIR__ . '/src/views/order.php');

// -------------------------------------------------------
// Resolve Route
// -------------------------------------------------------
$request_uri = $_SERVER['REQUEST_URI'];

// Strip base path to support subdirectory deployments (e.g. XAMPP with /coffee-site/)
$base_path = dirname($_SERVER['SCRIPT_NAME']);
if ($base_path !== '/' && $base_path !== '\\') {
    $path = parse_url($request_uri, PHP_URL_PATH);
    if (strpos($path, $base_path) === 0) {
        $path = substr($path, strlen($base_path)) ?: '/';
    }
    $request_uri = $path;
}

$view = $router->resolve($request_uri);

if ($view !== null) {
    require $view;
} else {
    // Handle /product or /product/ without ID → redirect to shop
    $path = parse_url($request_uri, PHP_URL_PATH);
    $path = rtrim($path, '/');
    if ($path === '/product' || $path === '/farmer/categories') {
        // /farmer/categories route doesn't exist yet; redirect to farmer dashboard
        redirect('/shop');
    }

    http_response_code(404);
    echo "404 - Page Not Found";
}
