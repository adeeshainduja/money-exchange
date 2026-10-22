<?php
namespace Core;

use PDO;

class Auth {
    public static function check(): bool {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        return isset($_SESSION['customer_id']) && !empty($_SESSION['customer_id']);
    }

    public static function id(): ?int {
        return self::check() ? (int)$_SESSION['customer_id'] : null;
    }

    public static function user(): ?array {
        if (!self::check()) {
            return null;
        }

        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM reg_customers WHERE customer_id = ? LIMIT 1");
        $stmt->execute([$_SESSION['customer_id']]);
        return $stmt->fetch() ?: null;
    }

    public static function login(array $customer): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        session_regenerate_id(true);
        $_SESSION['customer_id'] = $customer['customer_id'];
        $_SESSION['email'] = $customer['email'];
        $_SESSION['fname'] = $customer['fname'];
        $_SESSION['lname'] = $customer['lname'];

        // Check if customer is registered as an affiliate manager
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT refer_mgt_id FROM refer_managers WHERE customer_id = ? LIMIT 1");
        $stmt->execute([$customer['customer_id']]);
        $aff = $stmt->fetch();
        $_SESSION['is_affiliate'] = (bool)$aff;
        $_SESSION['refer_mgt_id'] = $aff ? $aff['refer_mgt_id'] : null;
    }

    public static function logout(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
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

    /**
     * Middleware handler guarding protected pages and enforcing the 4-stage pipeline
     */
    public function handle(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!self::check()) {
            header('Location: /auth/login');
            exit;
        }

        $user = self::user();

        if (!$user || !empty($user['is_block'])) {
            self::logout();
            header('Location: /auth/login?error=blocked');
            exit;
        }

        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $path = rtrim($path, '/') ?: '/';

        // Stage enforcement
        switch ((int)$user['registration_stage']) {
            case 1:
                $allowed = ['/auth/email-confirmation', '/auth/resend-code', '/auth/logout'];
                if (!in_array($path, $allowed, true)) {
                    header('Location: /auth/email-confirmation');
                    exit;
                }
                break;

            case 2:
                $allowed = ['/auth/kyc-process', '/auth/logout'];
                if (!in_array($path, $allowed, true)) {
                    header('Location: /auth/kyc-process');
                    exit;
                }
                break;

            case 3:
                $allowed = ['/auth/upload-documents', '/auth/logout'];
                if (!in_array($path, $allowed, true)) {
                    header('Location: /auth/upload-documents');
                    exit;
                }
                break;

            case 4:
                // If stage 4 and customerPosition != 2 (Pending approval), restrict to pending page
                if ((int)$user['customer_position'] !== 2) {
                    $allowed = ['/home/pending', '/auth/check-approval', '/auth/logout'];
                    if (!in_array($path, $allowed, true)) {
                        header('Location: /home/pending');
                        exit;
                    }
                }
                break;
        }
    }
}
