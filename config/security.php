<?php
// Security configuration for Content Calendar CMS

// Session security settings
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', isset($_SERVER['HTTPS']) ? 1 : 0);
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_samesite', 'Strict');

// Set session timeout (30 minutes)
ini_set('session.gc_maxlifetime', 1800);
ini_set('session.cookie_lifetime', 1800);

// Security headers
function setSecurityHeaders() {
    // Prevent clickjacking
    header('X-Frame-Options: DENY');
    
    // Prevent MIME type sniffing
    header('X-Content-Type-Options: nosniff');
    
    // Enable XSS protection
    header('X-XSS-Protection: 1; mode=block');
    
    // Referrer policy
    header('Referrer-Policy: strict-origin-when-cross-origin');
    
    // Content Security Policy
    $csp = "default-src 'self'; " .
           "script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; " .
           "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; " .
           "font-src 'self' https://cdnjs.cloudflare.com; " .
           "img-src 'self' data: https:; " .
           "connect-src 'self'; " .
           "frame-ancestors 'none';";
    header("Content-Security-Policy: $csp");
    
    // Remove server information
    header_remove('X-Powered-By');
    header_remove('Server');
}

// Rate limiting for login attempts
class RateLimiter {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    public function isRateLimited($identifier, $maxAttempts = 5, $timeWindow = 900) {
        try {
            // Clean old attempts
            $stmt = $this->pdo->prepare("DELETE FROM login_attempts WHERE attempt_time < ?");
            $stmt->execute([time() - $timeWindow]);
            
            // Count recent attempts
            $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM login_attempts WHERE identifier = ? AND attempt_time > ?");
            $stmt->execute([$identifier, time() - $timeWindow]);
            $attempts = $stmt->fetchColumn();
            
            return $attempts >= $maxAttempts;
        } catch (Exception $e) {
            error_log("Rate limiter error: " . $e->getMessage());
            return false;
        }
    }
    
    public function recordAttempt($identifier, $success = false) {
        try {
            if ($success) {
                // Clear attempts on successful login
                $stmt = $this->pdo->prepare("DELETE FROM login_attempts WHERE identifier = ?");
                $stmt->execute([$identifier]);
            } else {
                // Record failed attempt
                $stmt = $this->pdo->prepare("INSERT INTO login_attempts (identifier, attempt_time, ip_address, user_agent) VALUES (?, ?, ?, ?)");
                $stmt->execute([
                    $identifier,
                    time(),
                    $_SERVER['REMOTE_ADDR'] ?? '',
                    $_SERVER['HTTP_USER_AGENT'] ?? ''
                ]);
            }
        } catch (Exception $e) {
            error_log("Rate limiter record error: " . $e->getMessage());
        }
    }
    
    public function getRemainingTime($identifier, $timeWindow = 900) {
        try {
            $stmt = $this->pdo->prepare("SELECT MAX(attempt_time) FROM login_attempts WHERE identifier = ?");
            $stmt->execute([$identifier]);
            $lastAttempt = $stmt->fetchColumn();
            
            if ($lastAttempt) {
                $remaining = ($lastAttempt + $timeWindow) - time();
                return max(0, $remaining);
            }
            
            return 0;
        } catch (Exception $e) {
            error_log("Rate limiter time error: " . $e->getMessage());
            return 0;
        }
    }
}

// Input validation and sanitization
class InputValidator {
    public static function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }
    
    public static function validateUrl($url) {
        return filter_var($url, FILTER_VALIDATE_URL) !== false;
    }
    
    public static function validateDate($date, $format = 'Y-m-d') {
        $d = DateTime::createFromFormat($format, $date);
        return $d && $d->format($format) === $date;
    }
    
    public static function validateTime($time, $format = 'H:i') {
        $t = DateTime::createFromFormat($format, $time);
        return $t && $t->format($format) === $time;
    }
    
    public static function sanitizeString($input, $maxLength = null) {
        $sanitized = htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
        
        if ($maxLength && strlen($sanitized) > $maxLength) {
            $sanitized = substr($sanitized, 0, $maxLength);
        }
        
        return $sanitized;
    }
    
    public static function sanitizeInteger($input, $min = null, $max = null) {
        $int = filter_var($input, FILTER_VALIDATE_INT);
        
        if ($int === false) {
            return null;
        }
        
        if ($min !== null && $int < $min) {
            return $min;
        }
        
        if ($max !== null && $int > $max) {
            return $max;
        }
        
        return $int;
    }
    
    public static function validatePassword($password) {
        // At least 8 characters, one uppercase, one lowercase, one number
        return preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)[a-zA-Z\d@$!%*?&]{8,}$/', $password);
    }
    
    public static function validateUsername($username) {
        // 3-50 characters, alphanumeric and underscore only
        return preg_match('/^[a-zA-Z0-9_]{3,50}$/', $username);
    }
}

// File upload security
class FileUploadValidator {
    private static $allowedTypes = [
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/webp',
        'application/pdf',
        'text/plain',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
    ];
    
    private static $allowedExtensions = [
        'jpg', 'jpeg', 'png', 'gif', 'webp',
        'pdf', 'txt', 'doc', 'docx'
    ];
    
    private static $maxFileSize = 5242880; // 5MB
    
    public static function validateFile($file) {
        $errors = [];
        
        // Check if file was uploaded
        if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            $errors[] = 'No file uploaded or upload error.';
            return $errors;
        }
        
        // Check file size
        if ($file['size'] > self::$maxFileSize) {
            $errors[] = 'File size exceeds maximum allowed size (5MB).';
        }
        
        // Check MIME type
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        if (!in_array($mimeType, self::$allowedTypes)) {
            $errors[] = 'File type not allowed.';
        }
        
        // Check file extension
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, self::$allowedExtensions)) {
            $errors[] = 'File extension not allowed.';
        }
        
        // Check for malicious content
        $content = file_get_contents($file['tmp_name'], false, null, 0, 1024);
        if (strpos($content, '<?php') !== false || strpos($content, '<script') !== false) {
            $errors[] = 'File contains potentially malicious content.';
        }
        
        return $errors;
    }
    
    public static function generateSecureFilename($originalName) {
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $basename = pathinfo($originalName, PATHINFO_FILENAME);
        
        // Sanitize basename
        $basename = preg_replace('/[^a-zA-Z0-9_-]/', '', $basename);
        $basename = substr($basename, 0, 50);
        
        // Generate unique filename
        $uniqueId = uniqid('', true);
        $timestamp = time();
        
        return $basename . '_' . $timestamp . '_' . $uniqueId . '.' . $extension;
    }
}

// SQL injection prevention helpers
class DatabaseSecurity {
    public static function preparePlaceholders($count) {
        return str_repeat('?,', $count - 1) . '?';
    }
    
    public static function validateTableName($tableName) {
        // Only allow alphanumeric characters and underscores
        return preg_match('/^[a-zA-Z0-9_]+$/', $tableName);
    }
    
    public static function validateColumnName($columnName) {
        // Only allow alphanumeric characters and underscores
        return preg_match('/^[a-zA-Z0-9_]+$/', $columnName);
    }
    
    public static function validateOrderDirection($direction) {
        return in_array(strtoupper($direction), ['ASC', 'DESC']);
    }
}

// Password security
class PasswordSecurity {
    public static function hashPassword($password) {
        return password_hash($password, PASSWORD_ARGON2ID, [
            'memory_cost' => 65536, // 64 MB
            'time_cost' => 4,       // 4 iterations
            'threads' => 3          // 3 threads
        ]);
    }
    
    public static function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }
    
    public static function needsRehash($hash) {
        return password_needs_rehash($hash, PASSWORD_ARGON2ID, [
            'memory_cost' => 65536,
            'time_cost' => 4,
            'threads' => 3
        ]);
    }
    
    public static function generateSecureToken($length = 32) {
        return bin2hex(random_bytes($length));
    }
}

// Session security
class SessionSecurity {
    public static function regenerateId() {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }
    
    public static function validateSession() {
        if (!isset($_SESSION['created_at'])) {
            $_SESSION['created_at'] = time();
        }
        
        // Regenerate session ID every 30 minutes
        if (isset($_SESSION['last_regeneration'])) {
            if (time() - $_SESSION['last_regeneration'] > 1800) {
                self::regenerateId();
                $_SESSION['last_regeneration'] = time();
            }
        } else {
            $_SESSION['last_regeneration'] = time();
        }
        
        // Check for session timeout
        if (isset($_SESSION['last_activity'])) {
            if (time() - $_SESSION['last_activity'] > 1800) {
                session_destroy();
                return false;
            }
        }
        
        $_SESSION['last_activity'] = time();
        
        // Validate user agent and IP (basic fingerprinting)
        $currentFingerprint = md5($_SERVER['HTTP_USER_AGENT'] ?? '' . $_SERVER['REMOTE_ADDR'] ?? '');
        
        if (isset($_SESSION['fingerprint'])) {
            if ($_SESSION['fingerprint'] !== $currentFingerprint) {
                session_destroy();
                return false;
            }
        } else {
            $_SESSION['fingerprint'] = $currentFingerprint;
        }
        
        return true;
    }
    
    public static function destroySession() {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION = [];
            
            if (ini_get("session.use_cookies")) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000,
                    $params["path"], $params["domain"],
                    $params["secure"], $params["httponly"]
                );
            }
            
            session_destroy();
        }
    }
}

// Initialize security headers
setSecurityHeaders();
?>

