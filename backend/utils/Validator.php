<?php

require_once(__DIR__ . "/../helpers/response.php");

class Validator {
    public static function validateEmail($email) {
        $emailRegex = '/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/';
        if (!preg_match($emailRegex, $email)) {
            sendResponse(false, "Email is invalid");
        }
        return true;
    }

    public static function validatePassword($password) {
        if (strlen($password) < 6) {
            sendResponse(false, "Password should be at least 6 characters");
        }
        return true;
    }

    public static function validateRequired($field, $value) {
        if (empty($value)) {
            sendResponse(false, "$field is required");
        }
        return true;
    }

    public static function validateMatch($val1, $val2, $message) {
        if ($val1 !== $val2) {
            sendResponse(false, $message);
        }
        return true;
    }
}
