<?php
namespace App\Core;

class Request {
    public static function method(): string {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    public static function isPost(): bool {
        return self::method() === 'POST';
    }

    public static function isGet(): bool {
        return self::method() === 'GET';
    }

    public static function isAjax(): bool {
        return (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
            || (strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false);
    }

    public static function get(string $key, $default = null) {
        return isset($_GET[$key]) ? trim((string)$_GET[$key]) : $default;
    }

    public static function post(string $key, $default = null) {
        if (!isset($_POST[$key])) {
            return $default;
        }
        if (is_array($_POST[$key])) {
            return $_POST[$key];
        }
        return trim((string)$_POST[$key]);
    }

    public static function postArray(string $key): array {
        if (isset($_POST[$key]) && is_array($_POST[$key])) {
            return $_POST[$key];
        }
        return [];
    }

    public static function all(): array {
        return array_merge($_GET, $_POST);
    }

    public static function ip(): string {
        return $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    }
}
