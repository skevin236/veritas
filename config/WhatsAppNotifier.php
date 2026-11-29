<?php
/**
 * ==============================================================================
 * VERITAS WEB - SERVICIO DE ALERTAS WHATSAPP CON MICRO-SERVICIO NODE.JS Y COLA MYSQL
 * Archivo: config/WhatsAppNotifier.php
 * Integración con microservicio Node.js (Baileys/whats-app-web.js) en http://127.0.0.1:3001/send-alert
 * Respaldo seguro en tabla alertas_whats_cola de MySQL si el bot está apagado
 * ==============================================================================
 */

if (!defined('VERITAS_CONFIG_LOADED')) {
    require_once __DIR__ . '/config.php';
}

class WhatsAppNotifier {

    private static function ensureTable(PDO $pdo): void {
        try {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `alertas_whats_cola` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `usuario_id` INT NULL,
                    `telefono` VARCHAR(30) NOT NULL,
                    `mensaje` TEXT NOT NULL,
                    `creado_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `enviado` TINYINT(1) NOT NULL DEFAULT 0,
                    `enviado_en` TIMESTAMP NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ");
        } catch (Exception $e) {}
    }

    public static function normalizePhone(string $telefono): string {
        $clean = preg_replace('/[^\d+]/', '', trim($telefono));
        if ($clean === '') return '';
        if (!str_starts_with($clean, '+')) {
            if (strlen($clean) === 10 && str_starts_with($clean, '3')) {
                $clean = '+57' . $clean;
            } else {
                $clean = '+' . $clean;
            }
        }
        return $clean;
    }

    public static function sendAlert(int $userId, string $telefono, string $mensaje, ?PDO $pdo = null): bool {
        $telefono = self::normalizePhone($telefono);
        $phonePattern = '/^\+[1-9]\d{6,14}$/';
        if (!preg_match($phonePattern, $telefono)) {
            error_log("WhatsAppNotifier: Formato de teléfono inválido para usuario #{$userId}: {$telefono}");
            return false;
        }

        // Paso 1: Intentar enviar al microservicio Node.js
        $nodeResult = self::enviarViaNodeJs($telefono, $mensaje);
        if ($nodeResult === true) {
            return true;
        }

        // Paso 2: Respaldo en cola MySQL para entrega automática en cuanto el bot esté conectado
        if ($pdo !== null) {
            try {
                self::registrarEnColaMySQL($pdo, $userId, $telefono, $mensaje);
            } catch (Exception $e) {
                error_log("WhatsAppNotifier: Error registrando en cola MySQL: " . $e->getMessage());
            }
            return true;
        }

        return false;
    }

    /**
     * Enviar mensaje al microservicio Node.js en http://127.0.0.1:3001/send-alert
     *
     * @param string $telefono Teléfono con código de país
     * @param string $mensaje Mensaje a enviar
     * @return bool|string true si éxito, string con error si falla
     */
    private static function enviarViaNodeJs(string $telefono, string $mensaje): bool {
        $url = 'http://127.0.0.1:3001/send-alert';

        $data = json_encode([
            'phone' => $telefono,
            'message' => $mensaje
        ]);

        $options = [
            'http' => [
                'method'  => 'POST',
                'header'  => "Content-Type: application/json\r\n" .
                             "Content-Length: " . strlen($data) . "\r\n",
                'content' => $data,
                'timeout' => 5,
            ],
            'ssl' => [
                'verify_peer'      => false,
                'verify_peer_name' => false
            ]
        ];

        $context = stream_context_create($options);
        $result = @file_get_contents($url, false, $context);

        if ($result === false) {
            return false; // Bot fuera de línea o no alcanzable
        }

        $response = json_decode($result, true);
        if ($response && isset($response['success']) && $response['success'] === true) {
            return true;
        }

        return false;
    }

    /**
     * Registrar alerta en la tabla alertas_whats_cola de MySQL (cola de respaldo)
     *
     * @param PDO $pdo Conexión a base de datos
     * @param int $userId ID del usuario
     * @param string $telefono Teléfono con código de país
     * @param string $mensaje Mensaje a enviar
     * @return void
     */
    private static function registrarEnColaMySQL(PDO $pdo, int $userId, string $telefono, string $mensaje): void {
        self::ensureTable($pdo);
        $stmt = $pdo->prepare(
            "INSERT INTO alertas_whats_cola (usuario_id, telefono, mensaje, creado_en, enviado) 
             VALUES (?, ?, ?, NOW(), 0)"
        );
        $stmt->execute([$userId, $telefono, $mensaje]);
    }

    /**
     * Procesar la cola de alertas pendientes de WhatsApp (para ejecutar cuando el bot vuelva a encenderse)
     * Inserta registros pendientes en un queue de procesamiento o puede ser llamado por un job cron
     *
     * @param PDO $pdo Conexión a base de datos
     * @return int Número de registros procesados/pendientes
     */
    public static function procesarColaPendiente(PDO $pdo): int {
        // Marcar mensajes ya intentados o traer los no enviados
        $stmt = $pdo->prepare(
            "SELECT id, usuario_id, telefono, mensaje FROM alertas_whats_cola WHERE enviado = 0 LIMIT 10"
        );
        $stmt->execute();
        $pendientes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $procesados = 0;
        foreach ($pendientes as $fila) {
            $nodeResult = self::enviarViaNodeJs($fila['telefono'], $fila['mensaje']);

            if ($nodeResult === true) {
                // Marcar como enviado
                $upd = $pdo->prepare(
                    "UPDATE alertas_whats_cola SET enviado = 1, enviado_en = NOW() WHERE id = ?"
                );
                $upd->execute([$fila['id']]);
                $procesados++;
            } else {
                // Dejar pendiente para el próximo ciclo - no bloquear
                break;
            }
        }

        return $procesados;
    }
}