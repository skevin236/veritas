<?php
/**
 * ==============================================================================
 * VERITAS WEB (PHISHGUARD AI) - CONEXIÓN A BASE DE DATOS (PDO INNODB)
 * ==============================================================================
 */

require_once __DIR__ . '/config.php';

class Database {
    private static ?PDO $instance = null;
    private static bool $connectionError = false;
    private static string $errorMessage = '';

    /**
     * Retorna la instancia singleton de la conexión PDO
     * @return PDO
     * @throws Exception Si la conexión no puede ser establecida
     */
    public static function getConnection(): PDO {
        if (self::$instance === null) {
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                DB_HOST,
                DB_PORT,
                DB_NAME,
                DB_CHARSET
            );

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
            ];

            try {
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                self::$connectionError = true;
                self::$errorMessage = $e->getMessage();
                
                // Si la BD no existe, intentamos conectarnos sin dbname para reportar claro
                throw new Exception("Error de conexión a la Base de Datos (MySQL): " . $e->getMessage() . 
                    ". Por favor verifique que XAMPP o Laragon tengan el servicio MySQL iniciado y que el script 'sql/schema.sql' haya sido ejecutado.");
            }
        }

        return self::$instance;
    }

    /**
     * Verifica si la base de datos está actualmente disponible
     * @return bool
     */
    public static function isConnected(): bool {
        try {
            self::getConnection();
            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Retorna el último mensaje de error si existió fallo de conexión
     */
    public static function getErrorMessage(): string {
        return self::$errorMessage;
    }
}
