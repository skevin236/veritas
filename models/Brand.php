<?php
/**
 * ==============================================================================
 * VERITAS WEB (PHISHGUARD AI) - MODELO: Brand (Lista Blanca Institucional)
 * Gestión y auditoría de marcas oficiales para detección de suplantaciones
 * ==============================================================================
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

class Brand {

    /**
     * Retorna todas las marcas oficiales registradas
     */
    public static function getAll(): array {
        $pdo = Database::getConnection();
        $stmt = $pdo->query("SELECT * FROM marcas_blancas ORDER BY nombre ASC");
        return $stmt->fetchAll();
    }

    /**
     * Busca una marca por ID
     */
    public static function findById(int $id): ?array {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM marcas_blancas WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Registra una nueva marca oficial en la Lista Blanca
     */
    public static function create(string $nombre, string $dominioOficial, ?string $patronPhishing = null): int {
        $pdo = Database::getConnection();

        // Normalizar dominio
        $dominioLimpio = strtolower(trim(preg_replace('#^https?://#', '', $dominioOficial)));
        $dominioLimpio = rtrim($dominioLimpio, '/');

        // Si no se proporcionó patrón, generamos uno base a partir del nombre
        if (empty($patronPhishing)) {
            $base = preg_replace('/[^a-zA-Z0-9]/', '', strtolower($nombre));
            $patronPhishing = $base . '|' . str_replace('o', '0', $base);
        }

        $stmt = $pdo->prepare("INSERT INTO marcas_blancas (nombre, dominio_oficial, patron_phishing) VALUES (?, ?, ?)");
        $stmt->execute([trim($nombre), $dominioLimpio, trim($patronPhishing)]);

        return (int)$pdo->lastInsertId();
    }

    /**
     * Actualiza datos de una marca oficial
     */
    public static function update(int $id, string $nombre, string $dominioOficial, ?string $patronPhishing = null): bool {
        $pdo = Database::getConnection();
        $dominioLimpio = strtolower(trim(preg_replace('#^https?://#', '', $dominioOficial)));
        $dominioLimpio = rtrim($dominioLimpio, '/');

        $stmt = $pdo->prepare("UPDATE marcas_blancas SET nombre = ?, dominio_oficial = ?, patron_phishing = ? WHERE id = ?");
        return $stmt->execute([trim($nombre), $dominioLimpio, trim($patronPhishing), $id]);
    }

    /**
     * Elimina una marca de la lista blanca
     */
    public static function delete(int $id): bool {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("DELETE FROM marcas_blancas WHERE id = ?");
        return $stmt->execute([$id]);
    }

    /**
     * Total de marcas protegidas
     */
    public static function getCount(): int {
        $pdo = Database::getConnection();
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM marcas_blancas");
        $row = $stmt->fetch();
        return (int)($row['total'] ?? 0);
    }
}
