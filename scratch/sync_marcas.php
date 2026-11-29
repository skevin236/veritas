<?php
require_once __DIR__ . '/../config/db.php';
try {
    $pdo = Database::getConnection();
    $brands = [
        ["Bancolombia", "bancolombia.com", "bancolombia|banc0lombia|sucursalpersonas|bcolombia"],
        ["Nequi", "nequi.com.co", "nequi|recarganequi|billeteranequi"],
        ["Davivienda", "davivienda.com", "davivienda|daviplata|portalpersonasdavivienda"],
        ["DIAN Colombia", "dian.gov.co", "dian|muisca|declaracion-dian"],
        ["PSE", "pse.com.co", "pse|pagosseguros|enlace-pse"],
        ["Banco de Bogotá", "bancodebogota.com", "bancodebogota|bogota-seguridad"],
        ["Falabella", "falabella.com", "falabella|tiendasfalabella"],
        ["Amazon", "amazon.com", "amazon|amazonprime"]
    ];
    $stmt = $pdo->prepare("INSERT INTO marcas_blancas (nombre, dominio_oficial, patron_phishing) VALUES (?, ?, ?)");
    foreach ($brands as $b) {
        $check = $pdo->prepare("SELECT id FROM marcas_blancas WHERE dominio_oficial = ?");
        $check->execute([$b[1]]);
        if (!$check->fetch()) {
            $stmt->execute($b);
            echo "Insertado: {$b[0]} ({$b[1]})\n";
        }
    }
    echo "Sincronizacion completada con exito.\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
