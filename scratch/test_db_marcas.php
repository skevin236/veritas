<?php
require_once __DIR__ . '/../config/db.php';
try {
    $pdo = Database::getConnection();
    $rows = $pdo->query("SELECT nombre, dominio_oficial FROM marcas_blancas")->fetchAll(PDO::FETCH_ASSOC);
    var_dump($rows);
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
