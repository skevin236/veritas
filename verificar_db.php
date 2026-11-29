<?php
require 'config/db.php';
$pdo = Database::getConnection();

// Verificar columnas existentes
$stmt = $pdo->query('SHOW COLUMNS FROM usuarios');
$columnas = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "Columnas existentes en 'usuarios':\n";
foreach ($columnas as $col) {
    echo " - " . $col['Field'] . " (" . $col['Type'] . ")\n";
}

// Verificar si 'telefono' ya existe
$tieneTelefono = false;
foreach ($columnas as $col) {
    if ($col['Field'] === 'telefono') {
        $tieneTelefono = true;
        echo "\nLa columna 'telefono' ya existe: TYPE=" . $col['Type'];
    }
}

if (!$tieneTelefono) {
    echo "\n\nEjecutando ALTER TABLE para agregar columna 'telefono'...\n";
    try {
        $pdo->exec("ALTER TABLE usuarios ADD COLUMN telefono VARCHAR(30) NULL");
        echo "Columna agregada exitosamente.\n";
    } catch (Exception $e) {
        echo "Error al agregar columna: " . $e->getMessage() . "\n";
    }
} else {
    echo "\nLa columna ya existia, no es necesario modificar.\n";
}

// Verificar tabla alertas_whats_cola
echo "\nVerificando tabla 'alertas_whats_cola'...\n";
try {
    $stmt2 = $pdo->query("SHOW TABLES LIKE 'alertas_whats_cola'");
    if ($stmt2->fetch()) {
        echo "La tabla 'alertas_whats_cola' ya existe.\n";
    } else {
        echo "La tabla 'alertas_whats_cola' no existe, creando...\n";
        $pdo->exec("CREATE TABLE alertas_whats_cola (
            id INT AUTO_INCREMENT PRIMARY KEY,
            usuario_id INT,
            telefono VARCHAR(30),
            mensaje TEXT,
            creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            enviado TINYINT(1) DEFAULT 0,
            FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
        )");
        echo "Tabla creada exitosamente.\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>