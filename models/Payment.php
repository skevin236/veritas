<?php
/**
 * ==============================================================================
 * VERITAS WEB (PHISHGUARD AI) - MODELO: Payment
 * Pasarelas Wompi (Bancolombia) y Nequi Negocios con transacciones seguras PDO
 * ==============================================================================
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

class Payment {

    /**
     * Obtiene los planes de suscripción activos
     */
    public static function getPlans(): array {
        $pdo = Database::getConnection();
        $stmt = $pdo->query("SELECT * FROM planes_suscripcion WHERE activo = 1 ORDER BY precio ASC");
        return $stmt->fetchAll();
    }

    /**
     * Obtiene un plan por ID
     */
    public static function getPlanById(int $id): ?array {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM planes_suscripcion WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $plan = $stmt->fetch();
        return $plan ?: null;
    }

    /**
     * Genera una referencia única de pago
     * Formato: VW-PAY-TIMESTAMP-XXXX
     */
    public static function generateReference(string $pasarela): string {
        $prefix = strtoupper(substr($pasarela, 0, 3));
        $timestamp = time();
        $rand = strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        return "VW-{$prefix}-{$timestamp}-{$rand}";
    }

    /**
     * Genera la firma de integridad SHA-256 requerida por el widget de Wompi
     * Fórmula oficial Wompi: sha256(Referencia + MontoEnCentavos + Moneda + SecretoIntegridad)
     */
    public static function generateWompiIntegritySignature(string $referencia, float $monto): string {
        $montoEnCentavos = (int)round($monto * 100);
        $cadena = $referencia . $montoEnCentavos . 'COP' . WOMPI_INTEGRITY_SECRET;
        return hash('sha256', $cadena);
    }

    /**
     * Registra una nueva transacción en estado PENDIENTE usando transacciones PDO
     */
    public static function createTransaction(int $planId, ?int $userId, string $pasarela, float $monto): ?array {
        $pdo = Database::getConnection();

        try {
            $pdo->beginTransaction();

            $referencia = self::generateReference($pasarela);
            $tokenFirma = ($pasarela === 'wompi') ? self::generateWompiIntegritySignature($referencia, $monto) : null;

            $sql = "INSERT INTO pagos_transacciones (usuario_id, plan_id, referencia_pasarela, pasarela, monto, estado, token_firma)
                    VALUES (?, ?, ?, ?, ?, 'PENDIENTE', ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $userId,
                $planId,
                $referencia,
                $pasarela,
                $monto,
                $tokenFirma
            ]);

            $trxId = (int)$pdo->lastInsertId();
            $pdo->commit();

            return self::findById($trxId);
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log("Error al crear transacción: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Actualiza el estado de la transacción mediante transacción PDO y validación estricta
     */
    public static function updateTransactionStatus(string $referencia, string $nuevoEstado, ?string $tokenFirma = null, ?array $datosPasarela = null): bool {
        $pdo = Database::getConnection();

        $estadosValidos = ['PENDIENTE', 'APROBADO', 'DECLINADO', 'ERROR'];
        if (!in_array(strtoupper($nuevoEstado), $estadosValidos)) {
            return false;
        }

        try {
            $pdo->beginTransaction();

            $datosJson = $datosPasarela ? json_encode($datosPasarela, JSON_UNESCAPED_UNICODE) : null;

            $sql = "UPDATE pagos_transacciones 
                    SET estado = ?, token_firma = COALESCE(?, token_firma), datos_pasarela = ?
                    WHERE referencia_pasarela = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                strtoupper($nuevoEstado),
                $tokenFirma,
                $datosJson,
                $referencia
            ]);

            $pdo->commit();
            return true;
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log("Error al actualizar transacción PDO: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Busca transacción por ID
     */
    public static function findById(int $id): ?array {
        $pdo = Database::getConnection();
        $sql = "SELECT t.*, p.nombre_plan, p.vigencia_dias, p.solicitudes_incluidas, u.nombre as usuario_nombre, u.email as usuario_email
                FROM pagos_transacciones t
                JOIN planes_suscripcion p ON t.plan_id = p.id
                LEFT JOIN usuarios u ON t.usuario_id = u.id
                WHERE t.id = ? LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Busca transacción por referencia de pasarela
     */
    public static function findByReference(string $referencia): ?array {
        $pdo = Database::getConnection();
        $sql = "SELECT t.*, p.nombre_plan, p.vigencia_dias, p.solicitudes_incluidas, u.nombre as usuario_nombre, u.email as usuario_email
                FROM pagos_transacciones t
                JOIN planes_suscripcion p ON t.plan_id = p.id
                LEFT JOIN usuarios u ON t.usuario_id = u.id
                WHERE t.referencia_pasarela = ? LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([trim($referencia)]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Valida firma criptográfica SHA-256 recibida en Webhook de Wompi
     * Según Wompi: sha256(properties + timestamp + secret)
     */
    public static function verifyWompiWebhook(array $payload): bool {
        if (!isset($payload['signature']['checksum']) || !isset($payload['signature']['properties'])) {
            return false;
        }

        $receivedChecksum = $payload['signature']['checksum'];
        $properties = $payload['signature']['properties'];
        $timestamp = $payload['timestamp'] ?? '';

        // Concatenar valores en el orden exacto especificado en properties
        $concatenated = '';
        foreach ($properties as $propPath) {
            $parts = explode('.', $propPath);
            $val = $payload['data'] ?? [];
            foreach ($parts as $p) {
                if (isset($val[$p])) {
                    $val = $val[$p];
                } else {
                    $val = null;
                    break;
                }
            }
            if ($val !== null) {
                $concatenated .= $val;
            }
        }
        $concatenated .= $timestamp . WOMPI_INTEGRITY_SECRET;

        $calculatedChecksum = hash('sha256', $concatenated);
        return hash_equals($calculatedChecksum, $receivedChecksum);
    }

    /**
     * Valida firma criptográfica SHA-256 de Nequi Negocios
     */
    public static function verifyNequiWebhook(string $rawBody, string $headerSignature): bool {
        if (empty($headerSignature) || empty($rawBody)) {
            return false;
        }
        $expected = hash_hmac('sha256', $rawBody, NEQUI_WEBHOOK_SECRET);
        return hash_equals($expected, $headerSignature);
    }

    /**
     * Retorna el histórico completo de transacciones para el administrador
     */
    public static function getAll(int $limit = 50): array {
        $pdo = Database::getConnection();
        $sql = "SELECT t.*, p.nombre_plan, u.nombre as usuario_nombre, u.email as usuario_email
                FROM pagos_transacciones t
                JOIN planes_suscripcion p ON t.plan_id = p.id
                LEFT JOIN usuarios u ON t.usuario_id = u.id
                ORDER BY t.id DESC LIMIT ?";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Estadísticas de ventas e ingresos para el panel ejecutivo
     */
    public static function getSalesStats(): array {
        $pdo = Database::getConnection();

        $stats = [
            'total_recaudado'   => 0.0,
            'total_ventas'      => 0,
            'aprobadas'         => 0,
            'pendientes'        => 0,
            'declinadas'        => 0,
            'wompi_total'       => 0.0,
            'nequi_total'       => 0.0
        ];

        $stmt = $pdo->query("SELECT 
            COUNT(*) as total_count,
            SUM(CASE WHEN estado = 'APROBADO' THEN monto ELSE 0 END) as total_recaudo,
            SUM(CASE WHEN estado = 'APROBADO' THEN 1 ELSE 0 END) as aprobadas,
            SUM(CASE WHEN estado = 'PENDIENTE' THEN 1 ELSE 0 END) as pendientes,
            SUM(CASE WHEN estado = 'DECLINADO' OR estado = 'ERROR' THEN 1 ELSE 0 END) as declinadas,
            SUM(CASE WHEN pasarela = 'wompi' AND estado = 'APROBADO' THEN monto ELSE 0 END) as wompi_sum,
            SUM(CASE WHEN pasarela = 'nequi' AND estado = 'APROBADO' THEN monto ELSE 0 END) as nequi_sum
            FROM pagos_transacciones");

        $row = $stmt->fetch();
        if ($row) {
            $stats['total_ventas']    = (int)($row['total_count'] ?? 0);
            $stats['total_recaudado'] = (float)($row['total_recaudo'] ?? 0);
            $stats['aprobadas']       = (int)($row['aprobadas'] ?? 0);
            $stats['pendientes']      = (int)($row['pendientes'] ?? 0);
            $stats['declinadas']      = (int)($row['declinadas'] ?? 0);
            $stats['wompi_total']     = (float)($row['wompi_sum'] ?? 0);
            $stats['nequi_total']     = (float)($row['nequi_sum'] ?? 0);
        }

        return $stats;
    }
}
