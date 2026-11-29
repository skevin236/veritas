<?php
/**
 * ==============================================================================
 * VERITAS WEB (PHISHGUARD AI) - MODELO: User
 * Manejo de cuentas de usuario, roles ('admin', 'analista', 'cliente') y BCRYPT
 * ==============================================================================
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

class User {

    /**
     * Busca un usuario por correo electrónico
     */
    public static function findByEmail(string $email): ?array {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE email = ? LIMIT 1");
        $stmt->execute([trim(strtolower($email))]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    /**
     * Busca un usuario por ID
     */
    public static function findById(int $id): ?array {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT id, nombre, email, rol, creado_en FROM usuarios WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    /**
     * Autentica credenciales con BCRYPT
     */
    public static function authenticate(string $email, string $password): ?array {
        $user = self::findByEmail($email);
        if (!$user) {
            return null;
        }

        // Validación con BCRYPT
        if (password_verify($password, $user['password'])) {
            unset($user['password']);
            return $user;
        }

        // Compatibilidad para inicialización en caso de texto plano semilla de contingencia
        if ($password === $user['password']) {
            // Auto-actualizar a BCRYPT
            self::updatePassword($user['id'], $password);
            unset($user['password']);
            return $user;
        }

        return null;
    }

    /**
     * Registra un nuevo usuario
     */
    public static function create(string $nombre, string $email, string $password, string $rol = 'cliente'): int {
        $pdo = Database::getConnection();

        // Validar rol permitido
        $rolesPermitidos = ['admin', 'analista', 'cliente'];
        if (!in_array($rol, $rolesPermitidos)) {
            $rol = 'cliente';
        }

        $hashPassword = password_hash($password, PASSWORD_BCRYPT);

        $stmt = $pdo->prepare("INSERT INTO usuarios (nombre, email, password, rol) VALUES (?, ?, ?, ?)");
        $stmt->execute([
            trim($nombre),
            trim(strtolower($email)),
            $hashPassword,
            $rol
        ]);

        return (int)$pdo->lastInsertId();
    }

    /**
     * Actualiza la contraseña con BCRYPT
     */
    public static function updatePassword(int $id, string $newPassword): bool {
        $pdo = Database::getConnection();
        $hashPassword = password_hash($newPassword, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("UPDATE usuarios SET password = ? WHERE id = ?");
        return $stmt->execute([$hashPassword, $id]);
    }

    /**
     * Actualiza el rol de un usuario (Solo Administrador)
     */
    public static function updateRole(int $id, string $newRole): bool {
        $rolesPermitidos = ['admin', 'analista', 'cliente'];
        if (!in_array($newRole, $rolesPermitidos)) {
            return false;
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("UPDATE usuarios SET rol = ? WHERE id = ?");
        return $stmt->execute([$newRole, $id]);
    }

    /**
     * Retorna todos los usuarios del sistema
     */
    public static function getAll(): array {
        $pdo = Database::getConnection();
        $stmt = $pdo->query("SELECT id, nombre, email, rol, creado_en FROM usuarios ORDER BY id DESC");
        return $stmt->fetchAll();
    }

    /**
     * Elimina un usuario por ID
     */
    public static function delete(int $id): bool {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("DELETE FROM usuarios WHERE id = ?");
        return $stmt->execute([$id]);
    }

    /**
     * Conteo consolidado por roles para dashboard de administración
     */
    public static function getStats(): array {
        $pdo = Database::getConnection();
        $stmt = $pdo->query("SELECT rol, COUNT(*) as total FROM usuarios GROUP BY rol");
        $counts = ['admin' => 0, 'analista' => 0, 'cliente' => 0, 'total' => 0];
        
        while ($row = $stmt->fetch()) {
            $counts[$row['rol']] = (int)$row['total'];
            $counts['total'] += (int)$row['total'];
        }
        return $counts;
    }
}
