<?php

class Request
{
    /**
     * Return the current HTTP method in upper case.
     */
    public static function method()
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    /**
     * Decode a JSON request body into an array.
     */
    public static function jsonBody()
    {
        $data = json_decode(file_get_contents('php://input'), true);

        return is_array($data) ? $data : null;
    }

    /**
     * Return a filtered query-string value.
     */
    public static function get($key, $default = '')
    {
        if (!isset($_GET[$key])) {
            return $default;
        }

        return trim((string) filter_var($_GET[$key], FILTER_SANITIZE_SPECIAL_CHARS));
    }
}
