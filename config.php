<?php
// CONFIGURATION FILE - MIXOLOGY MASTER

// App configuration
define('APP_NAME', 'Mixology Master');
define('APP_VERSION', '2.2');
define('COCKTAIL_API_BASE', 'https://www.thecocktaildb.com/api/json/v1/1/');

// Session configuration
session_set_cookie_params([
    'lifetime' => 3600,
    'path' => '/',
    'domain' => $_SERVER['HTTP_HOST'] ?? 'localhost',
    'secure' => isset($_SERVER['HTTPS']),
    'httponly' => true,
    'samesite' => 'Strict'
]);

// Cache configuration
define('CACHE_DIR', 'cache/');
define('CACHE_TIME', 3600); // 1 hour

// User configuration
define('MIN_PASSWORD_LENGTH', 6);
define('MAX_USERNAME_LENGTH', 20);
define('MAX_EMAIL_LENGTH', 100);

// Security configuration
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_TIME', 900); // 15 minutes in seconds

// File paths
define('USERS_FILE', 'users.json');
define('BLOCKED_IPS_FILE', 'blocked_ips.json');
define('SECURITY_LOG', 'security.log');

// Database configuration (if using database in future)
define('DB_HOST', 'localhost');
define('DB_NAME', 'mixology_master');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Error reporting (development only)
if (isset($_SERVER['HTTP_HOST']) && $_SERVER['HTTP_HOST'] === 'localhost') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    define('APP_ENV', 'development');
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
    define('APP_ENV', 'production');
}

// Timezone configuration
date_default_timezone_set('UTC');

// API configuration
define('API_RATE_LIMIT', 100); // requests per hour
define('API_TIMEOUT', 30); // seconds

// Upload configuration
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_FILE_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);

// Feature flags
define('FEATURE_USER_REGISTRATION', true);
define('FEATURE_FAVORITES', true);
define('FEATURE_BAR_MANAGEMENT', true);
define('FEATURE_ADVANCED_SEARCH', true);

// Performance configuration
define('ENABLE_CACHE', true);
define('CACHE_EXPIRY', 3600); // 1 hour
define('COMPRESS_OUTPUT', true);

// Security headers configuration
define('ENABLE_SECURITY_HEADERS', true);
define('CSP_ENABLED', true);

// Debug mode
define('DEBUG_MODE', false);

// Logging configuration
define('LOG_LEVEL', 'ERROR'); // DEBUG, INFO, WARNING, ERROR
define('LOG_FILE', 'application.log');

// Email configuration (for future features)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', '');
define('SMTP_PASS', '');
define('SMTP_SECURE', 'tls');

// Social features (for future)
define('ENABLE_SOCIAL_SHARING', true);
define('ENABLE_USER_PROFILES', false);

// Notification settings
define('ENABLE_EMAIL_NOTIFICATIONS', false);
define('ENABLE_PUSH_NOTIFICATIONS', false);

// Analytics (for future)
define('ENABLE_ANALYTICS', false);
define('ANALYTICS_ID', '');

// Maintenance mode
define('MAINTENANCE_MODE', false);
define('MAINTENANCE_MESSAGE', 'Mixology Master is currently undergoing maintenance. Please check back later.');

// API Keys (store securely in environment variables in production)
define('COCKTAILDB_API_KEY', '1'); // TheCocktailDB uses 1 for demo

// Dark Theme Specific Configuration
define('DEFAULT_THEME', 'dark');
define('ENABLE_THEME_SWITCHER', true);

// Cocktail-specific settings
define('MAX_FAVORITES', 100);
define('MAX_RECENT_SEARCHES', 10);
define('COCKTAILS_PER_PAGE', 12);

// Cache settings for cocktail data
define('COCKTAIL_CACHE_DURATION', 3600); // 1 hour
define('INGREDIENT_CACHE_DURATION', 86400); // 24 hours

// Security settings
define('CSRF_TOKEN_LIFETIME', 3600); // 1 hour
define('SESSION_REGENERATION_INTERVAL', 300); // 5 minutes

// Rate limiting
define('RATE_LIMIT_REQUESTS', 100);
define('RATE_LIMIT_WINDOW', 900); // 15 minutes

// File upload settings
define('UPLOAD_DIR', 'uploads/');
define('MAX_AVATAR_SIZE', 2 * 1024 * 1024); // 2MB

// Performance optimization
define('ENABLE_GZIP_COMPRESSION', true);
define('ENABLE_BROWSER_CACHING', true);

// API endpoints
define('API_SEARCH_ENDPOINT', 'search.php?s=');
define('API_LOOKUP_ENDPOINT', 'lookup.php?i=');
define('API_RANDOM_ENDPOINT', 'random.php');
define('API_FILTER_ENDPOINT', 'filter.php?c=');
define('API_LIST_CATEGORIES', 'list.php?c=list');
define('API_LIST_INGREDIENTS', 'list.php?i=list');

// Application URLs
define('BASE_URL', (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]");
define('APP_URL', BASE_URL . $_SERVER['SCRIPT_NAME']);

// Default meta information
define('META_DESCRIPTION', 'Discover and create amazing cocktails with Mixology Master. Your ultimate cocktail recipe database and mixology companion.');
define('META_KEYWORDS', 'cocktails, recipes, mixology, drinks, bartending, alcohol, spirits');

// Social media links
define('SOCIAL_FACEBOOK', '#');
define('SOCIAL_TWITTER', '#');
define('SOCIAL_INSTAGRAM', '#');
define('SOCIAL_PINTEREST', '#');

// Contact information
define('CONTACT_EMAIL', 'support@mixologymaster.com');
define('CONTACT_PHONE', '+1 (555) 123-4567');
define('CONTACT_ADDRESS', '123 Mixology Street, Beverage City, BC 12345');

// Legal information
define('PRIVACY_POLICY_URL', '#');
define('TERMS_OF_SERVICE_URL', '#');
define('COOKIE_POLICY_URL', '#');

// Application constants
define('MIN_INGREDIENTS', 1);
define('MAX_INGREDIENTS', 15);
define('MIN_INSTRUCTIONS_LENGTH', 10);
define('MAX_INSTRUCTIONS_LENGTH', 2000);

// Backup and recovery
define('ENABLE_AUTO_BACKUP', false);
define('BACKUP_INTERVAL', 86400); // 24 hours
define('MAX_BACKUP_FILES', 30);

// Monitoring and alerts
define('ENABLE_ERROR_MONITORING', false);
define('ENABLE_PERFORMANCE_MONITORING', false);

// Third-party integrations
define('ENABLE_GOOGLE_ANALYTICS', false);
define('ENABLE_FACEBOOK_PIXEL', false);
define('ENABLE_GOOGLE_ADS', false);

// Localization
define('DEFAULT_LANGUAGE', 'en');
define('SUPPORTED_LANGUAGES', ['en', 'es', 'fr', 'de']);

// Currency and pricing (for future e-commerce features)
define('DEFAULT_CURRENCY', 'USD');
define('CURRENCY_SYMBOL', '$');

// Recipe difficulty levels
define('DIFFICULTY_EASY', 'Easy');
define('DIFFICULTY_MEDIUM', 'Medium');
define('DIFFICULTY_HARD', 'Hard');

// Drink types
define('DRINK_TYPE_ALCOHOLIC', 'Alcoholic');
define('DRINK_TYPE_NON_ALCOHOLIC', 'Non alcoholic');
define('DRINK_TYPE_OPTIONAL_ALCOHOL', 'Optional alcohol');

// Glass types (common ones)
define('GLASS_TYPES', [
    'Highball glass',
    'Cocktail glass',
    'Old-fashioned glass',
    'Collins glass',
    'Pousse cafe glass',
    'Champagne flute',
    'Whiskey sour glass',
    'Brandy snifter',
    'White wine glass',
    'Nick and Nora Glass',
    'Hurricane glass',
    'Coffee mug',
    'Shot glass',
    'Jar',
    'Irish coffee cup',
    'Punch bowl',
    'Pitcher',
    'Pint glass',
    'Copper Mug',
    'Wine Glass',
    'Beer mug',
    'Margarita/Coupette glass',
    'Beer pilsner',
    'Beer Glass',
    'Parfait glass',
    'Mason jar',
    'Margarita glass',
    'Martini Glass',
    'Balloon Glass',
    'Coupe Glass'
]);

// Common ingredients categories
define('INGREDIENT_CATEGORIES', [
    'Spirits',
    'Liqueurs',
    'Wines',
    'Beers',
    'Mixers',
    'Juices',
    'Syrups',
    'Bitters',
    'Fruits',
    'Herbs',
    'Spices',
    'Dairy',
    'Sweeteners',
    'Sodas',
    'Garnishes'
]);

// Application environment checks
if (MAINTENANCE_MODE && !(isset($_SESSION['user']) && $_SESSION['user'] === 'admin')) {
    http_response_code(503);
    header('Retry-After: 3600');
    die(MAINTENANCE_MESSAGE);
}

// Security headers
if (ENABLE_SECURITY_HEADERS) {
    header("X-Frame-Options: DENY");
    header("X-XSS-Protection: 1; mode=block");
    header("X-Content-Type-Options: nosniff");
    header("Referrer-Policy: strict-origin-when-cross-origin");
    
    if (CSP_ENABLED) {
        $csp = "default-src 'self'; " .
               "script-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com https://fonts.googleapis.com; " .
               "style-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com https://fonts.googleapis.com; " .
               "img-src 'self' data: https:; " .
               "font-src 'self' https://cdnjs.cloudflare.com https://fonts.gstatic.com; " .
               "connect-src 'self' https://www.thecocktaildb.com;";
        header("Content-Security-Policy: " . $csp);
    }
    
    if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
        header("Strict-Transport-Security: max-age=31536000; includeSubDomains");
    }
}

// Compression
if (COMPRESS_OUTPUT && ENABLE_GZIP_COMPRESSION) {
    if (substr_count($_SERVER['HTTP_ACCEPT_ENCODING'], 'gzip')) {
        ob_start("ob_gzhandler");
    }
}

// Browser caching
if (ENABLE_BROWSER_CACHING) {
    header("Cache-Control: max-age=3600, public");
    header("Pragma: cache");
}

// Error handling setup
function logError($message, $level = 'ERROR') {
    if (!in_array($level, ['DEBUG', 'INFO', 'WARNING', 'ERROR'])) {
        $level = 'ERROR';
    }
    
    $timestamp = date('Y-m-d H:i:s');
    $logEntry = "[$timestamp] [$level] $message\n";
    
    if (defined('LOG_FILE') && is_writable(dirname(LOG_FILE))) {
        file_put_contents(LOG_FILE, $logEntry, FILE_APPEND | LOCK_EX);
    }
    
    // Also log to PHP error log for serious errors
    if ($level === 'ERROR') {
        error_log($message);
    }
}

// Auto-load classes
spl_autoload_register(function ($class_name) {
    $file = __DIR__ . '/classes/' . $class_name . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

// Initialize application
function initializeApplication() {
    // Create necessary directories
    $directories = [CACHE_DIR, UPLOAD_DIR, 'backups/'];
    
    foreach ($directories as $directory) {
        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }
    }
    
    // Initialize users file if it doesn't exist
    if (!file_exists(USERS_FILE)) {
        file_put_contents(USERS_FILE, json_encode([], JSON_PRETTY_PRINT));
    }
    
    // Set default timezone
    date_default_timezone_set('UTC');
}

// Call initialization
initializeApplication();

// Cleanup old cache files
function cleanupOldCache() {
    if (!is_dir(CACHE_DIR)) return;
    
    $files = glob(CACHE_DIR . '*.json');
    $now = time();
    
    foreach ($files as $file) {
        if (is_file($file)) {
            if ($now - filemtime($file) >= CACHE_TIME) {
                unlink($file);
            }
        }
    }
}

// Run cleanup on occasional requests (1% chance)
if (rand(1, 100) === 1) {
    cleanupOldCache();
}
?>