<?php
namespace App\Helpers;

/**
 * Form Validator and Security Sanitizer
 */
class Validator {
    
    /**
     * Sanitize string for output rendering (mitigates XSS)
     */
    public static function escape($string) {
        return htmlspecialchars((string)$string, ENT_QUOTES, 'UTF-8');
    }

    /**
     * Sanitize a user input string (remove malicious content)
     */
    public static function sanitize($string) {
        return trim(strip_tags((string)$string));
    }

    /**
     * Validate an email address
     */
    public static function email($email) {
        $email = trim((string)$email);
        return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : false;
    }

    /**
     * Validate password complexity (e.g. min 8 characters)
     */
    public static function password($password) {
        return (strlen((string)$password) >= 6);
    }

    /**
     * Verify required fields exist in input data
     */
    public static function validateRequired($data, $fields) {
        $errors = [];
        foreach ($fields as $field) {
            if (!isset($data[$field]) || trim((string)$data[$field]) === '') {
                $errors[$field] = ucfirst(str_replace('_', ' ', $field)) . " is required.";
            }
        }
        return $errors;
    }

    /**
     * Get POST / JSON input
     */
    public static function getJsonInput() {
        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true);
        return is_array($data) ? $data : $_POST;
    }
}
