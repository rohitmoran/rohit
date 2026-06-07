<?php
// ─────────────────────────────────────────────
//  PHP Session Polyfill (Stateless Signed Cookie Storage)
// ─────────────────────────────────────────────

if (!function_exists('session_start')) {
    global $_SESSION;
    $_SESSION = [];
    
    function session_start() {
        global $_SESSION;
        
        $secret = getenv('SESSION_SECRET') ?: 'taskflow-default-secret-key-123';
        $cookieName = 'TF_SESSION';
        
        if (isset($_COOKIE[$cookieName])) {
            $cookieValue = $_COOKIE[$cookieName];
            $parts = explode('.', $cookieValue, 2);
            if (count($parts) === 2) {
                list($payload, $signature) = $parts;
                if (hash_hmac('sha256', $payload, $secret) === $signature) {
                    $decoded = base64_decode($payload);
                    if ($decoded !== false) {
                        $data = json_decode($decoded, true);
                        if (is_array($data)) {
                            $_SESSION = $data;
                            error_log("SessionPolyfill (Non-native): Session loaded.");
                        }
                    }
                }
            }
        }
        
        register_shutdown_function('session_write_close');
        return true;
    }
    
    function session_write_close() {
        global $_SESSION;
        $secret = getenv('SESSION_SECRET') ?: 'taskflow-default-secret-key-123';
        $cookieName = 'TF_SESSION';
        
        $data = json_encode($_SESSION);
        $payload = base64_encode($data);
        $signature = hash_hmac('sha256', $payload, $secret);
        $cookieValue = $payload . '.' . $signature;
        
        $secure = isset($_SERVER['HTTPS']) || (getenv('VERCEL') === '1') || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
        
        if (!headers_sent()) {
            setcookie($cookieName, $cookieValue, [
                'expires' => time() + 86400 * 30, // 30 days
                'path' => '/',
                'httponly' => true,
                'secure' => $secure,
                'samesite' => 'Lax'
            ]);
        }
    }
    
    function session_destroy() {
        global $_SESSION;
        $_SESSION = [];
        $cookieName = 'TF_SESSION';
        if (!headers_sent()) {
            setcookie($cookieName, '', time() - 3600, '/');
        }
        error_log("SessionPolyfill (Non-native): Session destroyed.");
        return true;
    }
} else {
    // Standard PHP Session environment exists (Vercel)
    class CookieSessionHandler implements SessionHandlerInterface {
        private $cookieName;
        private $secret;
        
        public function __construct($cookieName = 'TF_SESSION', $secret = 'taskflow-default-secret-key-123') {
            $this->cookieName = $cookieName;
            $this->secret = getenv('SESSION_SECRET') ?: $secret;
        }
        
        public function open($savePath, $sessionName): bool {
            return true;
        }
        
        public function close(): bool {
            return true;
        }
        
        public function read($id): string {
            if (!isset($_COOKIE[$this->cookieName])) {
                return '';
            }
            $cookieValue = $_COOKIE[$this->cookieName];
            $parts = explode('.', $cookieValue, 2);
            if (count($parts) !== 2) {
                return '';
            }
            list($payload, $signature) = $parts;
            if (hash_hmac('sha256', $payload, $this->secret) !== $signature) {
                return '';
            }
            $decoded = base64_decode($payload);
            return $decoded !== false ? $decoded : '';
        }
        
        public function write($id, $data): bool {
            $payload = base64_encode($data);
            $signature = hash_hmac('sha256', $payload, $this->secret);
            $cookieValue = $payload . '.' . $signature;
            
            $secure = isset($_SERVER['HTTPS']) || (getenv('VERCEL') === '1') || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
            
            if (!headers_sent()) {
                setcookie($this->cookieName, $cookieValue, [
                    'expires' => time() + 86400 * 30, // 30 days
                    'path' => '/',
                    'httponly' => true,
                    'secure' => $secure,
                    'samesite' => 'Lax'
                ]);
            }
            return true;
        }
        
        public function destroy($id): bool {
            if (!headers_sent()) {
                setcookie($this->cookieName, '', time() - 3600, '/');
            }
            return true;
        }
        
        public function gc($maxlifetime): int {
            return true;
        }
    }
    
    // Register the custom session handler before any session starts
    if (session_status() === PHP_SESSION_NONE) {
        $handler = new CookieSessionHandler();
        session_set_save_handler($handler, true);
    }
}
