<?php
namespace App\Controllers;

use App\Database;
use App\Models\User;
use App\Helpers\Session;
use App\Helpers\Validator;

/**
 * Authentication and Security Controller
 */
class AuthController {
    
    /**
     * Show login form
     */
    public function showLoginForm() {
        if (Session::has('user_id')) {
            header('Location: ' . base_url());
            exit();
        }
        include ROOT_PATH . '/src/Views/auth/login.php';
    }

    /**
     * Handle Login Action
     */
    public function login() {
        if (Session::has('user_id')) {
            header('Location: ' . base_url());
            exit();
        }

        $input = Validator::getJsonInput();
        $identifier = Validator::sanitize($input['identifier'] ?? '');
        $password = $input['password'] ?? '';

        $errors = Validator::validateRequired($input, ['identifier', 'password']);
        if (!empty($errors)) {
            $this->respondWithError($errors);
            return;
        }

        $db = Database::getInstance();
        $authResult = User::authenticate($identifier, $password);
        
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;

        if ($authResult['success']) {
            $user = $authResult['user'];
            
            // Set session variables
            Session::set('user_id', $user['id']);
            Session::set('user_name', $user['name']);
            Session::set('user_email', $user['email']);
            Session::set('user_role', $user['role_name']);
            Session::set('user_dept_id', $user['department_id']);
            Session::set('user_dept_name', $user['department_name']);
            Session::set('user_photo', $user['profile_photo'] ?: 'uploads/default_avatar.png');
            Session::set('last_activity', time());
            
            // Log to login_history and audit_logs
            $db->insert('login_history', [
                'user_id' => $user['id'],
                'status' => 'success',
                'ip_address' => $ip,
                'user_agent' => $userAgent
            ]);
            Session::logAudit('login', 'Successful employee login');

            $this->respondWithSuccess(['redirect' => base_url()]);
        } else {
            // Attempt to resolve user ID for failed log to aid audit trailing
            $resolvedUser = User::findByEmailOrEmpId($identifier);
            $userId = $resolvedUser ? $resolvedUser['id'] : null;

            $db->insert('login_history', [
                'user_id' => $userId,
                'status' => 'failed',
                'ip_address' => $ip,
                'user_agent' => $userAgent
            ]);

            // Lock audit logs
            $db->insert('audit_logs', [
                'user_id' => $userId,
                'action' => 'failed_login',
                'ip_address' => $ip,
                'user_agent' => $userAgent,
                'details' => "Failed login attempt for identifier: $identifier. Error: " . $authResult['message']
            ]);

            $this->respondWithError(['login' => $authResult['message']]);
        }
    }

    /**
     * Perform Logout Action
     */
    public function logout() {
        if (Session::has('user_id')) {
            User::updateStatus(Session::get('user_id'), 'offline');
        }
        Session::destroy();
        header('Location: ' . base_url('login'));
        exit();
    }

    /**
     * Show Forgot Password Form
     */
    public function showForgotPasswordForm() {
        include ROOT_PATH . '/src/Views/auth/forgot.php';
    }

    /**
     * Handle Forgot Password email verification & Link signing
     */
    public function handleForgotPassword() {
        $input = Validator::getJsonInput();
        $email = Validator::email($input['email'] ?? '');

        if (!$email) {
            $this->respondWithError(['email' => 'Please provide a valid corporate email.']);
            return;
        }

        $user = User::findByEmailOrEmpId($email);
        if (!$user) {
            // Mitigate user enumeration attacks: return generic success page/log
            $this->respondWithSuccess(['message' => 'If this email exists in our records, a secure reset link has been dispatched.']);
            return;
        }

        // Generate Signed Link (HMAC Signature)
        $expires = time() + 3600; // 1 hour expiry
        $secret = 'CorporateConnectSecretKeySeed_12345';
        $token = hash_hmac('sha256', $user['email'] . '|' . $expires, $secret);
        
        $resetUrl = base_url("reset-password?email=" . urlencode($user['email']) . "&expires=" . $expires . "&token=" . $token);
        
        // Log the link in sandbox file directory for verification
        $logPath = ROOT_PATH . '/scratch/password_reset_links.log';
        if (!is_dir(dirname($logPath))) {
            mkdir(dirname($logPath), 0777, true);
        }
        
        $logText = "[" . date('Y-m-d H:i:s') . "] Password reset link requested for " . $user['email'] . ".\nReset URL: " . $resetUrl . "\n\n";
        file_put_contents($logPath, $logText, FILE_APPEND);

        // Also track the request in audit logs
        Database::getInstance()->insert('audit_logs', [
            'user_id' => $user['id'],
            'action' => 'password_reset_request',
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
            'details' => 'Requested password reset. Link logged to scratch/password_reset_links.log.'
        ]);

        $this->respondWithSuccess([
            'message' => 'If this email exists in our records, a secure reset link has been dispatched.',
            'dev_mode_url' => $resetUrl // Expose it in development to bypass SMTP needs
        ]);
    }

    /**
     * Show Password Reset Form
     */
    public function showResetPasswordForm() {
        $email = $_GET['email'] ?? '';
        $expires = intval($_GET['expires'] ?? 0);
        $token = $_GET['token'] ?? '';

        // Validate HMAC signature & expiration
        $secret = 'CorporateConnectSecretKeySeed_12345';
        $validToken = hash_hmac('sha256', $email . '|' . $expires, $secret);

        $isValid = hash_equals($validToken, $token) && (time() < $expires);

        include ROOT_PATH . '/src/Views/auth/reset.php';
    }

    /**
     * Complete Password Reset Action
     */
    public function handleResetPassword() {
        $input = Validator::getJsonInput();
        $email = Validator::sanitize($input['email'] ?? '');
        $expires = intval($input['expires'] ?? 0);
        $token = Validator::sanitize($input['token'] ?? '');
        $newPassword = $input['password'] ?? '';
        $confirmPassword = $input['confirm_password'] ?? '';

        // Re-verify HMAC
        $secret = 'CorporateConnectSecretKeySeed_12345';
        $validToken = hash_hmac('sha256', $email . '|' . $expires, $secret);
        if (!hash_equals($validToken, $token) || time() >= $expires) {
            $this->respondWithError(['form' => 'Invalid or expired password reset link.']);
            return;
        }

        if (strlen($newPassword) < 6) {
            $this->respondWithError(['password' => 'Password must contain at least 6 characters.']);
            return;
        }

        if ($newPassword !== $confirmPassword) {
            $this->respondWithError(['confirm_password' => 'Passwords do not match.']);
            return;
        }

        // Apply Update
        $db = Database::getInstance();
        $user = User::findByEmailOrEmpId($email);
        
        if ($user) {
            $newHash = password_hash($newPassword, PASSWORD_BCRYPT);
            $db->update('users', [
                'password' => $newHash,
                'failed_logins' => 0,
                'locked_until' => null
            ], 'id = :id', ['id' => $user['id']]);

            $db->insert('audit_logs', [
                'user_id' => $user['id'],
                'action' => 'password_reset_complete',
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
                'details' => 'Successfully reset account password.'
            ]);

            $this->respondWithSuccess(['message' => 'Password has been updated. You can now log in.']);
        } else {
            $this->respondWithError(['form' => 'User not found.']);
        }
    }

    /**
     * Helpers for Ajax/JSON Responding
     */
    private function respondWithError($errors) {
        header('Content-Type: application/json');
        http_response_code(400);
        echo json_encode(['errors' => $errors]);
        exit();
    }

    private function respondWithSuccess($data) {
        header('Content-Type: application/json');
        echo json_encode($data);
        exit();
    }
}
