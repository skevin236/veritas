<?php
/**
 * ==============================================================================
 * VERITAS WEB (PHISHGUARD AI) - MODELO: ScanResult
 * Gestión de auditorías, radicado pericial y almacenamiento de telemetría
 * ==============================================================================
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

class ScanResult {

    /**
     * Genera un código de radicado pericial único e irrepetible
     * Formato: VW-YYYY-XXXX (Ej: VW-2026-8341)
     */
    public static function generateRadicado(): string {
        $year = date('Y');
        $random = strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
        return "VW-{$year}-{$random}";
    }

    /**
     * Guarda el resultado del análisis en la base de datos
     */
    public static function save(array $data, ?int $userId = null): ?array {
        $pdo = Database::getConnection();

        // Asegurar columna usuario_id si aún no existe
        try {
            $pdo->exec("ALTER TABLE `analisis_sitios` ADD COLUMN `usuario_id` INT NULL, ADD INDEX `idx_analisis_usuario` (`usuario_id`)");
        } catch (Exception $e) {}

        if ($userId === null && session_status() === PHP_SESSION_ACTIVE) {
            $userId = $_SESSION['veritas_user_id'] ?? null;
        }

        $radicado = self::generateRadicado();
        $url = $data['url'] ?? '';
        $dominio = $data['dominio'] ?? '';
        
        // Telemetría privada
        $telemetria = $data['telemetria_forense'] ?? [];
        $ipHost = $telemetria['ip_host'] ?? ($data['ip_host'] ?? null);
        $pais = $telemetria['pais'] ?? ($data['pais'] ?? 'Desconocido');
        $hosting = $telemetria['hosting'] ?? ($data['hosting'] ?? 'Desconocido');

        $score = (int)($data['score'] ?? 0);
        $estado = $data['estado'] ?? 'seguro';

        // Detalles complementarios (DOM, vulnerabilidades, alertas)
        $detalles = [
            'vulnerabilidades' => $data['vulnerabilidades'] ?? [],
            'alertas'          => $data['alertas'] ?? [],
            'dom_audit'        => $data['dom_audit'] ?? null,
            'brand_check'      => $data['brand_check'] ?? null,
            'ciudad'           => $telemetria['ciudad'] ?? null,
            'asn'              => $telemetria['asn'] ?? null,
            'servidor'         => $telemetria['servidor'] ?? null
        ];
        $detallesJson = json_encode($detalles, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        $sql = "INSERT INTO analisis_sitios (radicado, url, dominio, ip_host, pais, hosting, score, estado, detalles_json, usuario_id)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $radicado,
            $url,
            $dominio,
            $ipHost,
            $pais,
            $hosting,
            $score,
            $estado,
            $detallesJson,
            $userId
        ]);

        $insertedId = (int)$pdo->lastInsertId();
        return self::findById($insertedId);
    }

    /**
     * Obtiene un registro por ID
     */
    public static function findById(int $id): ?array {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM analisis_sitios WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if ($row && !empty($row['detalles_json'])) {
            $row['detalles'] = json_decode($row['detalles_json'], true);
        }
        return $row ?: null;
    }

    /**
     * Obtiene un registro por su radicado pericial
     */
    public static function findByRadicado(string $radicado): ?array {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM analisis_sitios WHERE radicado = ? LIMIT 1");
        $stmt->execute([trim($radicado)]);
        $row = $stmt->fetch();
        if ($row && !empty($row['detalles_json'])) {
            $row['detalles'] = json_decode($row['detalles_json'], true);
        }
        return $row ?: null;
    }

    /**
     * Retorna los análisis más recientes con opción de enmascaramiento para público
     */
    public static function getRecent(int $limit = 10, bool $maskPrivate = true): array {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM analisis_sitios ORDER BY id DESC LIMIT ?");
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();

        foreach ($rows as &$row) {
            if ($maskPrivate) {
                $row['ip_host'] = '[RESERVADO]';
                $row['hosting'] = '[DICTAMEN PERICIAL]';
            }
            if (!empty($row['detalles_json'])) {
                $row['detalles'] = json_decode($row['detalles_json'], true);
            }
        }
        return $rows;
    }

    /**
     * Retorna las amenazas detectadas con telemetría completa para la consola del Analista Forense
     */
    public static function getThreats(int $limit = 50): array {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT a.*, 
                                      (SELECT COUNT(*) FROM dominios_bloqueados b WHERE b.dominio = a.dominio) as esta_bloqueado
                               FROM analisis_sitios a 
                               WHERE a.estado IN ('sospechoso', 'critico') 
                               ORDER BY a.id DESC 
                               LIMIT ?");
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();

        foreach ($rows as &$row) {
            if (!empty($row['detalles_json'])) {
                $row['detalles'] = json_decode($row['detalles_json'], true);
            }
        }
        return $rows;
    }

    /**
     * Estadísticas ejecutivas de amenazas neutralizadas para el panel de Administrador
     */
    public static function getDashboardStats(): array {
        $pdo = Database::getConnection();

        $stats = [
            'total_analisis'    => 0,
            'seguros'           => 0,
            'sospechosos'       => 0,
            'criticos'          => 0,
            'amenazas_totales'  => 0,
            'bloqueados_total'  => 0,
            'promedio_riesgo'   => 0
        ];

        $stmt = $pdo->query("SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN estado = 'seguro' THEN 1 ELSE 0 END) as seguros,
            SUM(CASE WHEN estado = 'sospechoso' THEN 1 ELSE 0 END) as sospechosos,
            SUM(CASE WHEN estado = 'critico' THEN 1 ELSE 0 END) as criticos,
            AVG(score) as avg_score
            FROM analisis_sitios");
        
        $row = $stmt->fetch();
        if ($row) {
            $stats['total_analisis']   = (int)($row['total'] ?? 0);
            $stats['seguros']          = (int)($row['seguros'] ?? 0);
            $stats['sospechosos']      = (int)($row['sospechosos'] ?? 0);
            $stats['criticos']         = (int)($row['criticos'] ?? 0);
            $stats['amenazas_totales'] = $stats['sospechosos'] + $stats['criticos'];
            $stats['promedio_riesgo']  = round((float)($row['avg_score'] ?? 0), 1);
        }

        // Conteo de dominios bloqueados
        $stmtB = $pdo->query("SELECT COUNT(*) as total_bloqueados FROM dominios_bloqueados");
        $rowB = $stmtB->fetch();
        $stats['bloqueados_total'] = (int)($rowB['total_bloqueados'] ?? 0);

        return $stats;
    }

    /**
     * Eliminar registro de análisis
     */
    public static function delete(int $id): bool {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("DELETE FROM analisis_sitios WHERE id = ?");
        return $stmt->execute([$id]);
    }
}
