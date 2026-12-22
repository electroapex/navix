<?php

require_once __DIR__ . '/../config/database.php';

class Database {
    private static $connection = null;

    public static function connect()
    {
        if (self::$connection === null) {
            try {
                $options = [];
                if (DB_SSL) {
                    $options[PDO::MYSQL_ATTR_SSL_CA] = '/etc/ssl/certs/ca-certificates.crt';
                    $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
                }

                self::$connection = new PDO(
                    "mysql:host=" . DB_HOST .
                    ";port=" . DB_PORT .
                    ";dbname=" . DB_NAME .
                    ";charset=utf8mb4",
                    DB_USER,
                    DB_PASS,
                    $options
                );

                self::$connection->setAttribute(
                    PDO::ATTR_ERRMODE,
                    PDO::ERRMODE_EXCEPTION
                );

                self::$connection->setAttribute(
                    PDO::ATTR_DEFAULT_FETCH_MODE,
                    PDO::FETCH_ASSOC
                );

                // Keep MySQL NOW() in the same timezone as PHP date().
                self::$connection->exec("SET time_zone = '" . date('P') . "'");

            } catch (PDOException $e) {
                error_log('[Navix] Database connection failed: ' . $e->getMessage());
                http_response_code(503);
                die("Navix cannot reach the database. Check app/config/database.php and import database/routewise.sql.");
            }
        }

        return self::$connection;
    }
}