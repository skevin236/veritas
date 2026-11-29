<?php
/**
 * ==============================================================================
 * VERITAS WEB (PHISHGUARD AI) - MODELO: Report
 * Solicitudes de dictámenes periciales PDF y Lista de Bloqueo Forense
 * ==============================================================================
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

class Report {

    /**
     * Registra una nueva solicitud formal de dictamen pericial en PDF
     */
    public static function createRequest(int $analisisId, string $clienteNombre, string $whatsapp): int {
        $pdo = Database::getConnection();

        // Limpiar número de whatsapp (mantener números)
        $cleanWhatsapp = preg_replace('/[^0-9+]/', '', $whatsapp);

        $sql = "INSERT INTO solicitudes_informes (analisis_id, cliente_nombre, whatsapp, estado)
                VALUES (?, ?, ?, 'pendiente')";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $analisisId,
            trim($clienteNombre),
            $cleanWhatsapp
        ]);

        return (int)$pdo->lastInsertId();
    }

    /**
     * Actualiza el estado de la solicitud de dictamen ('pendiente', 'generado', 'entregado')
     */
    public static function updateRequestStatus(int $id, string $estado, ?string $pdfRuta = null): bool {
        $pdo = Database::getConnection();

        $estadosValidos = ['pendiente', 'generado', 'entregado'];
        if (!in_array($estado, $estadosValidos)) {
            return false;
        }

        $sql = "UPDATE solicitudes_informes 
                SET estado = ?, pdf_ruta = COALESCE(?, pdf_ruta)
                WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        return $stmt->execute([$estado, $pdfRuta, $id]);
    }

    /**
     * Obtiene una solicitud de dictamen por ID
     */
    public static function getRequestById(int $id): ?array {
        $pdo = Database::getConnection();
        $sql = "SELECT s.*, a.radicado, a.url, a.dominio, a.score, a.estado as estado_analisis, a.ip_host, a.pais, a.hosting, a.detalles_json
                FROM solicitudes_informes s
                JOIN analisis_sitios a ON s.analisis_id = a.id
                WHERE s.id = ? LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if ($row && !empty($row['detalles_json'])) {
            $row['detalles'] = json_decode($row['detalles_json'], true);
        }
        return $row ?: null;
    }

    /**
     * Retorna todas las solicitudes de dictámenes periciales
     */
    public static function getAllRequests(int $limit = 50): array {
        $pdo = Database::getConnection();
        $sql = "SELECT s.*, a.radicado, a.url, a.dominio, a.score, a.estado as estado_analisis
                FROM solicitudes_informes s
                JOIN analisis_sitios a ON s.analisis_id = a.id
                ORDER BY s.id DESC LIMIT ?";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Registra un dominio en la lista de dominios bloqueados (Perfil B: Analista Forense)
     */
    public static function blockDomain(?int $analisisId, ?int $analistaId, string $dominio, string $motivo): bool {
        $pdo = Database::getConnection();

        $dominioLimpio = strtolower(trim(preg_replace('#^https?://#', '', $dominio)));
        $dominioLimpio = rtrim($dominioLimpio, '/');

        // Evitar duplicados con INSERT IGNORE o ON DUPLICATE KEY UPDATE
        $sql = "INSERT INTO dominios_bloqueados (analisis_id, analista_id, dominio, motivo)
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE motivo = VALUES(motivo), fecha_bloqueo = CURRENT_TIMESTAMP";
        $stmt = $pdo->prepare($sql);
        return $stmt->execute([
            $analisisId,
            $analistaId,
            $dominioLimpio,
            trim($motivo)
        ]);
    }

    /**
     * Remueve un dominio de la lista de bloqueo
     */
    public static function unblockDomain(string $dominio): bool {
        $pdo = Database::getConnection();
        $dominioLimpio = strtolower(trim(preg_replace('#^https?://#', '', $dominio)));
        $stmt = $pdo->prepare("DELETE FROM dominios_bloqueados WHERE dominio = ?");
        return $stmt->execute([$dominioLimpio]);
    }

    /**
     * Retorna el listado de dominios bloqueados
     */
    public static function getBlockedDomains(int $limit = 100): array {
        $pdo = Database::getConnection();
        $sql = "SELECT b.*, u.nombre as analista_nombre, a.radicado, a.score, a.ip_host, a.pais
                FROM dominios_bloqueados b
                LEFT JOIN usuarios u ON b.analista_id = u.id
                LEFT JOIN analisis_sitios a ON b.analisis_id = a.id
                ORDER BY b.id DESC LIMIT ?";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Verifica si un dominio específico está en la lista de bloqueo
     */
    public static function isDomainBlocked(string $dominio): bool {
        $pdo = Database::getConnection();
        $dominioLimpio = strtolower(trim(preg_replace('#^https?://#', '', $dominio)));
        $stmt = $pdo->prepare("SELECT id FROM dominios_bloqueados WHERE dominio = ? LIMIT 1");
        $stmt->execute([$dominioLimpio]);
        return (bool)$stmt->fetch();
    }

    /**
     * Estadísticas consolidadas de solicitudes de informes
     */
    public static function getRequestStats(): array {
        $pdo = Database::getConnection();
        $stmt = $pdo->query("SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN estado = 'pendiente' THEN 1 ELSE 0 END) as pendientes,
            SUM(CASE WHEN estado = 'generado' THEN 1 ELSE 0 END) as generados,
            SUM(CASE WHEN estado = 'entregado' THEN 1 ELSE 0 END) as entregados
            FROM solicitudes_informes");
        $row = $stmt->fetch();
        return [
            'total'      => (int)($row['total'] ?? 0),
            'pendientes' => (int)($row['pendientes'] ?? 0),
            'generados'  => (int)($row['generados'] ?? 0),
            'entregados' => (int)($row['entregados'] ?? 0)
        ];
    }
}
