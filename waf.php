<?php
// WEB APPLICATION FIREWALL (WAF) SECURITY - NON-BLOCKING VERSION

class WAF {
    private $requestLog = [];
    private $maxRequestsPerMinute = 100; // Increased for development
    
    public function __construct() {
        $this->logRequest();
        $this->checkSecurity();
    }
    
    // Main security check function (logging only, no blocking)
    public function checkSecurity() {
        $this->checkRateLimit();
        $this->checkSQLInjection();
        $this->checkXSS();
        $this->checkFileInclusion();
        $this->checkCSRF();
        $this->checkMaliciousFiles();
        $this->checkBotsAndCrawlers();
        $this->checkSuspiciousHeaders();
    }
    
    // Rate limiting (logging only)
    private function checkRateLimit() {
        $clientIP = $this->getClientIP();
        $currentTime = time();
        
        // Clean old entries
        $this->requestLog = array_filter($this->requestLog, function($log) use ($currentTime) {
            return ($currentTime - $log['time']) < 60;
        });
        
        // Count requests from this IP in the last minute
        $requestCount = 0;
        foreach ($this->requestLog as $log) {
            if ($log['ip'] === $clientIP) {
                $requestCount++;
            }
        }
        
        if ($requestCount > $this->maxRequestsPerMinute) {
            // Log but don't block in development
            $this->logSecurityEvent('RATE_LIMIT_EXCEEDED', $clientIP, "Requests: $requestCount");
            // Just log, don't block the request
        }
    }
    
    // SQL Injection detection (logging only)
    private function checkSQLInjection() {
        $patterns = [
            '/union\s+select/i',
            '/insert\s+into/i',
            '/update\s+.+set/i',
            '/delete\s+from/i',
            '/drop\s+table/i',
            '/truncate\s+table/i',
            '/create\s+table/i',
            '/alter\s+table/i',
            '/or\s+1=1/i',
            '/or\s+2=2/i',
            '/\'\s+or\s+\'\'=\'/i',
            '/"\s+or\s+""="/i',
            '/exec(\s|\()+/i',
            '/execute(\s|\()+/i',
            '/xp_cmdshell/i',
            '/sp_configure/i',
            '/sysobjects/i',
            '/syscolumns/i',
            '/waitfor\s+delay/i',
            '/benchmark\(/i',
            '/sleep\(/i',
            '/load_file\(/i',
            '/into\s+outfile/i',
            '/into\s+dumpfile/i'
        ];
        
        $input = array_merge($_GET, $_POST, $_COOKIE);
        
        foreach ($input as $key => $value) {
            if (is_array($value)) {
                foreach ($value as $subValue) {
                    $this->checkValueForPatterns($subValue, $patterns, $key, 'SQL_INJECTION_ATTEMPT');
                }
            } else {
                $this->checkValueForPatterns($value, $patterns, $key, 'SQL_INJECTION_ATTEMPT');
            }
        }
    }
    
    // XSS detection (logging only)
    private function checkXSS() {
        $xssPatterns = [
            '/<script/i',
            '/javascript:/i',
            '/vbscript:/i',
            '/onload=/i',
            '/onerror=/i',
            '/onclick=/i',
            '/onmouseover=/i',
            '/onmouseout=/i',
            '/onkeypress=/i',
            '/onkeydown=/i',
            '/onkeyup=/i',
            '/onfocus=/i',
            '/onblur=/i',
            '/onchange=/i',
            '/onsubmit=/i',
            '/<iframe/i',
            '/<object/i',
            '/<embed/i',
            '/<applet/i',
            '/<meta/i',
            '/<link/i',
            '/data:/i',
            '/jar:/i'
        ];
        
        $input = array_merge($_GET, $_POST);
        
        foreach ($input as $key => $value) {
            if (is_array($value)) {
                foreach ($value as $subValue) {
                    $this->checkValueForPatterns($subValue, $xssPatterns, $key, 'XSS_ATTEMPT');
                }
            } else {
                $this->checkValueForPatterns($value, $xssPatterns, $key, 'XSS_ATTEMPT');
            }
        }
    }
    
    // File inclusion attacks (logging only)
    private function checkFileInclusion() {
        $lfiPatterns = [
            '/\.\.\//',
            '/\.\.\\\\/',
            '/\/etc\/passwd/',
            '/\/etc\/shadow/',
            '/\/etc\/hosts/',
            '/\/proc\/self/',
            '/\/proc\/version/',
            '/\/proc\/cmdline/',
            '/php:\/\/filter/',
            '/phar:\/\//',
            '/zip:\/\//',
            '/expect:\/\//',
            '/\/windows\/win\.ini/',
            '/\/windows\/system32/',
            '/\/boot\.ini/',
            '/\/autoexec\.bat/',
            '/\/config\.sys/'
        ];
        
        $input = array_merge($_GET, $_POST);
        
        foreach ($input as $key => $value) {
            if (is_array($value)) {
                foreach ($value as $subValue) {
                    $this->checkValueForPatterns($subValue, $lfiPatterns, $key, 'LFI_ATTEMPT');
                }
            } else {
                $this->checkValueForPatterns($value, $lfiPatterns, $key, 'LFI_ATTEMPT');
            }
        }
    }
    
    private function checkValueForPatterns($value, $patterns, $key, $eventType) {
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $value)) {
                // Log but don't block in development
                $this->logSecurityEvent($eventType, $this->getClientIP(), "Pattern: $pattern, Key: $key, Value: " . substr($value, 0, 100));
                // Don't exit, just log for development
                return;
            }
        }
    }
    
    // CSRF protection (logging only)
    private function checkCSRF() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!isset($_SERVER['HTTP_REFERER'])) {
                $this->logSecurityEvent('POSSIBLE_CSRF', $this->getClientIP(), 'Missing referer');
                return;
            }
            
            $refererHost = parse_url($_SERVER['HTTP_REFERER'], PHP_URL_HOST);
            $serverHost = $_SERVER['HTTP_HOST'];
            
            if ($refererHost !== $serverHost) {
                $this->logSecurityEvent('POSSIBLE_CSRF', $this->getClientIP(), "Referer mismatch: $refererHost vs $serverHost");
            }
        }
    }
    
    // Malicious file upload detection (logging only)
    private function checkMaliciousFiles() {
        if (!empty($_FILES)) {
            $dangerousExtensions = ['php', 'phtml', 'php3', 'php4', 'php5', 'php7', 'phar', 'htaccess', 'htpasswd', 'ini', 'log', 'sh', 'bash', 'cmd', 'bat', 'exe', 'dll', 'so'];
            $dangerousMimeTypes = ['application/x-php', 'text/x-php', 'application/x-httpd-php'];
            
            foreach ($_FILES as $file) {
                if (is_array($file['name'])) {
                    foreach ($file['name'] as $index => $fileName) {
                        $this->checkSingleFile($fileName, $file['type'][$index], $dangerousExtensions, $dangerousMimeTypes);
                    }
                } else {
                    $this->checkSingleFile($file['name'], $file['type'], $dangerousExtensions, $dangerousMimeTypes);
                }
            }
        }
    }
    
    private function checkSingleFile($fileName, $fileType, $dangerousExtensions, $dangerousMimeTypes) {
        $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        
        if (in_array($extension, $dangerousExtensions) || in_array($fileType, $dangerousMimeTypes)) {
            // Log but don't block in development
            $this->logSecurityEvent('MALICIOUS_FILE_UPLOAD', $this->getClientIP(), "File: $fileName, Type: $fileType");
            // Don't exit, just log for development
        }
    }
    
    // Bot and crawler detection
    private function checkBotsAndCrawlers() {
        $suspiciousUserAgents = [
            '/bot/i',
            '/crawler/i',
            '/spider/i',
            '/scanner/i',
            '/nmap/i',
            '/sqlmap/i',
            '/nikto/i',
            '/metasploit/i',
            '/burp/i',
            '/wpscan/i',
            '/acunetix/i',
            '/nessus/i',
            '/openvas/i',
            '/zap/i'
        ];
        
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        foreach ($suspiciousUserAgents as $pattern) {
            if (preg_match($pattern, $userAgent)) {
                $this->logSecurityEvent('SUSPICIOUS_USER_AGENT', $this->getClientIP(), "User-Agent: $userAgent");
                break;
            }
        }
    }
    
    // Suspicious headers detection
    private function checkSuspiciousHeaders() {
        $suspiciousHeaders = [
            'HTTP_X_FORWARDED_FOR' => 'Possible IP spoofing',
            'HTTP_X_REAL_IP' => 'Possible IP spoofing',
            'HTTP_X_CLIENT_IP' => 'Possible IP spoofing',
            'HTTP_X_ORIGINAL_URL' => 'Possible URL manipulation',
            'HTTP_X_REWRITE_URL' => 'Possible URL manipulation',
            'HTTP_X_FORWARDED_HOST' => 'Possible host spoofing'
        ];
        
        foreach ($suspiciousHeaders as $header => $reason) {
            if (isset($_SERVER[$header])) {
                $this->logSecurityEvent('SUSPICIOUS_HEADER', $this->getClientIP(), "$header: {$_SERVER[$header]} - $reason");
            }
        }
    }
    
    // Utility functions
    private function getClientIP() {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        
        // Check for forwarded IP (behind proxy)
        if (isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
            $ip = trim($ips[0]);
        } elseif (isset($_SERVER['HTTP_X_REAL_IP'])) {
            $ip = $_SERVER['HTTP_X_REAL_IP'];
        } elseif (isset($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        }
        
        // Validate IP format
        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            $ip = '127.0.0.1';
        }
        
        return $ip;
    }
    
    private function logRequest() {
        $this->requestLog[] = [
            'ip' => $this->getClientIP(),
            'time' => time(),
            'method' => $_SERVER['REQUEST_METHOD'],
            'uri' => $_SERVER['REQUEST_URI'] ?? '',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
        ];
        
        // Keep only last 1000 entries
        if (count($this->requestLog) > 1000) {
            $this->requestLog = array_slice($this->requestLog, -1000);
        }
    }
    
    private function logSecurityEvent($type, $ip, $details = '') {
        $logFile = __DIR__ . '/security.log';
        $timestamp = date('Y-m-d H:i:s');
        $logEntry = "$timestamp | $type | IP: $ip | Details: $details\n";
        
        // Only log if file exists and is writable
        if (is_writable(dirname($logFile))) {
            file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
        }
        
        // Also log to PHP error log for visibility
        error_log("Security Event: $type - $details");
    }
    
    public function sendSecurityHeaders() {
        if (!defined('ENABLE_SECURITY_HEADERS') || !ENABLE_SECURITY_HEADERS) {
            return;
        }
        
        // Send security headers but don't enforce strict policies in development
        header("X-Frame-Options: DENY");
        header("X-XSS-Protection: 1; mode=block");
        header("X-Content-Type-Options: nosniff");
        header("Referrer-Policy: strict-origin-when-cross-origin");
        header("X-Permitted-Cross-Domain-Policies: none");
        
        // More relaxed CSP for development
        if (defined('CSP_ENABLED') && CSP_ENABLED) {
            $csp = "default-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com https://fonts.googleapis.com https://www.thecocktaildb.com https://images.unsplash.com; " .
                   "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdnjs.cloudflare.com; " .
                   "style-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com https://fonts.googleapis.com; " .
                   "img-src 'self' data: https:; " .
                   "font-src 'self' https://cdnjs.cloudflare.com https://fonts.gstatic.com; " .
                   "connect-src 'self' https://www.thecocktaildb.com;";
            header("Content-Security-Policy: $csp");
        }
        
        // HSTS header (only over HTTPS)
        if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
            header("Strict-Transport-Security: max-age=31536000; includeSubDomains");
        }
    }
    
    // Input sanitization
    public static function sanitizeInput($input) {
        if (is_array($input)) {
            return array_map([self::class, 'sanitizeInput'], $input);
        }
        
        if ($input === null) {
            return '';
        }
        
        $input = trim($input);
        $input = stripslashes($input);
        $input = htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
        
        return $input;
    }
    
    // Output encoding
    public static function encodeOutput($output) {
        if ($output === null) {
            return '';
        }
        
        return htmlspecialchars($output, ENT_QUOTES, 'UTF-8');
    }
    
    // Password validation
    public static function validatePassword($password) {
        if (strlen($password) < MIN_PASSWORD_LENGTH) {
            return "Password must be at least " . MIN_PASSWORD_LENGTH . " characters long";
        }
        
        if (!preg_match('/[A-Z]/', $password)) {
            return "Password must contain at least one uppercase letter";
        }
        
        if (!preg_match('/[a-z]/', $password)) {
            return "Password must contain at least one lowercase letter";
        }
        
        if (!preg_match('/[0-9]/', $password)) {
            return "Password must contain at least one number";
        }
        
        // Optional: Check for special characters
        // if (!preg_match('/[^A-Za-z0-9]/', $password)) {
        //     return "Password must contain at least one special character";
        // }
        
        return true;
    }
    
    // Username validation
    public static function validateUsername($username) {
        if (strlen($username) < 3) {
            return "Username must be at least 3 characters long";
        }
        
        if (strlen($username) > MAX_USERNAME_LENGTH) {
            return "Username must be less than " . MAX_USERNAME_LENGTH . " characters";
        }
        
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            return "Username can only contain letters, numbers, and underscores";
        }
        
        // Check for reserved usernames
        $reservedUsernames = ['admin', 'administrator', 'root', 'system', 'support', 'help', 'info', 'contact'];
        if (in_array(strtolower($username), $reservedUsernames)) {
            return "This username is reserved";
        }
        
        return true;
    }
    
    // Email validation
    public static function validateEmail($email) {
        if (strlen($email) > MAX_EMAIL_LENGTH) {
            return "Email address is too long";
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return "Invalid email address format";
        }
        
        // Check for disposable email domains
        $disposableDomains = [
            'tempmail.com', 'guerrillamail.com', 'mailinator.com', '10minutemail.com',
            'throwawaymail.com', 'fakeinbox.com', 'yopmail.com', 'trashmail.com'
        ];
        
        $domain = strtolower(substr($email, strpos($email, '@') + 1));
        if (in_array($domain, $disposableDomains)) {
            return "Disposable email addresses are not allowed";
        }
        
        return true;
    }
    
    // Check if email already exists in users data
    public static function emailExists($email, $users) {
        foreach ($users as $userData) {
            if (isset($userData['email']) && strtolower($userData['email']) === strtolower($email)) {
                return true;
            }
        }
        return false;
    }
    
    // Generate secure random token
    public static function generateToken($length = 32) {
        if (function_exists('random_bytes')) {
            return bin2hex(random_bytes($length));
        } elseif (function_exists('openssl_random_pseudo_bytes')) {
            return bin2hex(openssl_random_pseudo_bytes($length));
        } else {
            // Fallback (less secure)
            $token = '';
            for ($i = 0; $i < $length; $i++) {
                $token .= chr(mt_rand(0, 255));
            }
            return bin2hex($token);
        }
    }
    
    // Validate CSRF token
    public static function validateCSRF($token) {
        if (!isset($_SESSION['csrf_token']) || $token !== $_SESSION['csrf_token']) {
            return false;
        }
        return true;
    }
    
    // File upload validation
    public static function validateFileUpload($file, $maxSize = MAX_FILE_SIZE, $allowedTypes = ALLOWED_FILE_TYPES) {
        $errors = [];
        
        // Check for upload errors
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = "File upload error: " . $file['error'];
            return $errors;
        }
        
        // Check file size
        if ($file['size'] > $maxSize) {
            $errors[] = "File size exceeds maximum allowed size";
        }
        
        // Check file type
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        if (!in_array($mimeType, $allowedTypes)) {
            $errors[] = "File type not allowed";
        }
        
        // Check file extension
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (!in_array($extension, $allowedExtensions)) {
            $errors[] = "File extension not allowed";
        }
        
        return empty($errors) ? true : $errors;
    }
    
    // Sanitize filename
    public static function sanitizeFilename($filename) {
        // Remove path information
        $filename = basename($filename);
        
        // Replace spaces and special characters
        $filename = preg_replace('/[^a-zA-Z0-9\._-]/', '_', $filename);
        
        // Remove multiple underscores
        $filename = preg_replace('/_{2,}/', '_', $filename);
        
        // Limit length
        if (strlen($filename) > 255) {
            $filename = substr($filename, 0, 255);
        }
        
        return $filename;
    }
    
    // Check if IP is blocked
    public static function isIPBlocked($ip) {
        $blockedFile = BLOCKED_IPS_FILE;
        if (!file_exists($blockedFile)) {
            return false;
        }
        
        $blockedIPs = json_decode(file_get_contents($blockedFile), true) ?: [];
        return in_array($ip, $blockedIPs);
    }
    
    // Add IP to blocked list
    public static function blockIP($ip, $reason = '') {
        $blockedFile = BLOCKED_IPS_FILE;
        $blockedIPs = [];
        
        if (file_exists($blockedFile)) {
            $blockedIPs = json_decode(file_get_contents($blockedFile), true) ?: [];
        }
        
        if (!in_array($ip, $blockedIPs)) {
            $blockedIPs[] = $ip;
            file_put_contents($blockedFile, json_encode($blockedIPs, JSON_PRETTY_PRINT));
            
            // Log the blocking
            $waf = new self();
            $waf->logSecurityEvent('IP_BLOCKED', $ip, "Reason: $reason");
        }
        
        return true;
    }
    
    // Remove IP from blocked list
    public static function unblockIP($ip) {
        $blockedFile = BLOCKED_IPS_FILE;
        if (!file_exists($blockedFile)) {
            return false;
        }
        
        $blockedIPs = json_decode(file_get_contents($blockedFile), true) ?: [];
        $blockedIPs = array_diff($blockedIPs, [$ip]);
        file_put_contents($blockedFile, json_encode($blockedIPs, JSON_PRETTY_PRINT));
        
        return true;
    }
    
    // Get security statistics
    public static function getSecurityStats() {
        $logFile = SECURITY_LOG;
        $stats = [
            'total_events' => 0,
            'events_by_type' => [],
            'recent_events' => []
        ];
        
        if (!file_exists($logFile)) {
            return $stats;
        }
        
        $lines = file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $stats['total_events'] = count($lines);
        
        // Count events by type
        foreach ($lines as $line) {
            if (preg_match('/\|\s*(\w+)\s*\|/', $line, $matches)) {
                $eventType = $matches[1];
                $stats['events_by_type'][$eventType] = ($stats['events_by_type'][$eventType] ?? 0) + 1;
            }
        }
        
        // Get recent events (last 10)
        $stats['recent_events'] = array_slice($lines, -10);
        
        return $stats;
    }
}

// Initialize WAF (non-blocking)
if (!defined('MAINTENANCE_MODE') || !MAINTENANCE_MODE) {
    $waf = new WAF();
    $waf->sendSecurityHeaders();
}

// Maintenance mode handler
if (defined('MAINTENANCE_MODE') && MAINTENANCE_MODE) {
    if (!isset($_SESSION['user']) || $_SESSION['user'] !== 'admin') {
        http_response_code(503);
        header('Retry-After: 3600'); // 1 hour
        echo MAINTENANCE_MESSAGE;
        exit;
    }
}

// Error handler
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    if (!(error_reporting() & $errno)) {
        return false;
    }
    
    $errorTypes = [
        E_ERROR => 'Error',
        E_WARNING => 'Warning',
        E_PARSE => 'Parse Error',
        E_NOTICE => 'Notice',
        E_CORE_ERROR => 'Core Error',
        E_CORE_WARNING => 'Core Warning',
        E_COMPILE_ERROR => 'Compile Error',
        E_COMPILE_WARNING => 'Compile Warning',
        E_USER_ERROR => 'User Error',
        E_USER_WARNING => 'User Warning',
        E_USER_NOTICE => 'User Notice',
        E_STRICT => 'Strict Notice',
        E_RECOVERABLE_ERROR => 'Recoverable Error',
        E_DEPRECATED => 'Deprecated',
        E_USER_DEPRECATED => 'User Deprecated'
    ];
    
    $errorType = $errorTypes[$errno] ?? 'Unknown Error';
    $message = "$errorType: $errstr in $errfile on line $errline";
    
    // Log error
    error_log($message);
    
    // Log to security log for serious errors
    if (in_array($errno, [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR])) {
        $waf = new WAF();
        $waf->logSecurityEvent('PHP_ERROR', $_SERVER['REMOTE_ADDR'] ?? 'unknown', $message);
    }
    
    // Don't execute PHP internal error handler
    return true;
});

// Exception handler
set_exception_handler(function($exception) {
    $message = "Uncaught Exception: " . $exception->getMessage() . " in " . $exception->getFile() . " on line " . $exception->getLine();
    
    // Log exception
    error_log($message);
    
    // Log to security log
    $waf = new WAF();
    $waf->logSecurityEvent('PHP_EXCEPTION', $_SERVER['REMOTE_ADDR'] ?? 'unknown', $message);
    
    // Show user-friendly error in production
    if (!defined('APP_ENV') || APP_ENV === 'production') {
        http_response_code(500);
        echo "An unexpected error occurred. Please try again later.";
    } else {
        // Show detailed error in development
        echo "<pre>$message</pre>";
        echo "<pre>" . $exception->getTraceAsString() . "</pre>";
    }
});

// Shutdown function for fatal errors
register_shutdown_function(function() {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        $message = "Fatal Error: {$error['message']} in {$error['file']} on line {$error['line']}";
        
        // Log fatal error
        error_log($message);
        
        // Log to security log
        $waf = new WAF();
        $waf->logSecurityEvent('PHP_FATAL_ERROR', $_SERVER['REMOTE_ADDR'] ?? 'unknown', $message);
        
        // Show user-friendly error in production
        if (!defined('APP_ENV') || APP_ENV === 'production') {
            http_response_code(500);
            echo "A serious error occurred. Please try again later.";
        }
    }
});
?>