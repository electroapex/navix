<?php

require_once __DIR__ . '/Request.php';

class Response {
    /**
     * Send a JSON response and stop the request.
     */
    public static function json($payload, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');

        echo json_encode($payload);
        exit;
    }

    /**
     * Redirect to another URL and stop the request.
     */
    public static function redirect($url) {
        header('Location: ' . $url);
        exit;
    }
}
