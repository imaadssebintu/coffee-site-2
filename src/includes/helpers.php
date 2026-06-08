<?php
/**
 * src/includes/helpers.php
 * General helper functions for the Coffee Connect project.
 */

/**
 * Generates a UUID v4.
 * 
 * @return string
 */
function uuidv4() {
    $data = random_bytes(16);
    $data[6] = chr(ord($data[6]) & 0x0f | 0x40); // set version to 0100
    $data[8] = chr(ord($data[8]) & 0x3f | 0x80); // set bits 6-7 to 10
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}
/**
 * Get the base URL path for subdirectory deployments (e.g. XAMPP with /coffee-site/).
 * Returns '' when running at the document root.
 */
function base_path(): string {
    static $base = null;
    if ($base === null) {
        $base = dirname($_SERVER['SCRIPT_NAME']);
        $base = ($base === '/' || $base === '\\') ? '' : $base;
    }
    return $base;
}

/**
 * Prepend the base path to a URL, for use in server-side redirects.
 */
 function url(string $path): string {
    if ($path === '') return $path;
    return base_path() . $path;
}

/**
 * Redirect to a path, accounting for the subdirectory base path.
 * Calls exit after setting the Location header.
 */
function redirect(string $path): void {
    header('Location: ' . url($path));
    exit;
}

/**
 * Simple .env loader.
 */
function loadEnv($path) {
    if (!file_exists($path)) return;
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        list($name, $value) = explode('=', $line, 2);
        $name = trim($name);
        $value = trim($value);
        $value = trim($value, '"\''); // Strip quotes
        putenv(sprintf('%s=%s', $name, $value));
        $_ENV[$name] = $value;
        $_SERVER[$name] = $value;
    }
}
