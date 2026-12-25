<?php
/**
 * Подключение к БД через PDO (Singleton) с обработкой исключений.
 */

class Database
{
    private static ?PDO $instance = null;

    private function __construct() {}
    private function __clone() {}

    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            try {
                self::$instance = new PDO(
                    'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                    DB_USER,
                    DB_PASS,
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES => false,
                    ]
                );
            } catch (PDOException $e) {
                ErrorHandler::log('DB Connection Error: ' . $e->getMessage());
                http_response_code(500);
                exit('Ошибка подключения к базе данных. Подробности в logs/error.log.');
            }
        }
        return self::$instance;
    }
}
