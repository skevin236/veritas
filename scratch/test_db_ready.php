<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

try {
    $pdo = Database::getConnection();
    echo "CONNECTED TO DB SUCCESSFULLY!\n";
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    echo "Tables: " . implode(', ', $tables) . "\n";
    
    // Check users
    $userCount = $pdo->query("SELECT COUNT(*) FROM usuarios")->fetchColumn();
    echo "Users count: $userCount\n";
    if ($userCount == 0) {
        $hash = password_hash('Admin123*', PASSWORD_BCRYPT);
        $pdo->prepare("INSERT INTO usuarios (nombre, email, password, rol) VALUES (?, ?, ?, ?)")
            ->execute(['Administrador Principal', 'admin@veritasweb.co', $hash, 'admin']);
        echo "Default admin user inserted!\n";
    }
    
    // Check marcas_blancas
    $brandCount = $pdo->query("SELECT COUNT(*) FROM marcas_blancas")->fetchColumn();
    echo "Brands count: $brandCount\n";
    if ($brandCount == 0) {
        $pdo->exec("INSERT INTO marcas_blancas (nombre, dominio_oficial, patron_phishing) VALUES 
            ('Bancolombia', 'bancolombia.com', 'bancolombia|banc0lombia'),
            ('Nequi', 'nequi.com.co', 'nequi|recarganequi'),
            ('Davivienda', 'davivienda.com', 'davivienda|daviplata'),
            ('DIAN Colombia', 'dian.gov.co', 'dian|muisca'),
            ('PSE Colombia', 'pse.com.co', 'pse|pagosseguros')");
        echo "Default brands inserted!\n";
    }
    
    // Check analisis_sitios
    $scanCount = $pdo->query("SELECT COUNT(*) FROM analisis_sitios")->fetchColumn();
    echo "Scans count: $scanCount\n";
    if ($scanCount == 0) {
        $pdo->exec("INSERT INTO analisis_sitios (radicado, url, dominio, ip_host, pais, score, estado, detalles_json) VALUES 
            ('VW-2026-0001', 'https://banc0lombia-seguridad-login.xyz/ingreso', 'banc0lombia-seguridad-login.xyz', '185.220.101.5', 'Rusia (RU)', 94, 'critico', '{\"ssl\":false,\"typosquatting\":true}'),
            ('VW-2026-0002', 'https://www.bancolombia.com/personas', 'bancolombia.com', '104.18.25.120', 'Estados Unidos (US)', 5, 'seguro', '{\"ssl\":true,\"typosquatting\":false}'),
            ('VW-2026-0003', 'https://actualizacion-dian-rut.co/formulario', 'actualizacion-dian-rut.co', '194.26.29.112', 'Países Bajos (NL)', 88, 'critico', '{\"ssl\":false,\"motivo\":\"Suplantación DIAN\"}')");
        echo "Default scans inserted!\n";
    }
    
    // Check dominios_bloqueados
    $blockCount = $pdo->query("SELECT COUNT(*) FROM dominios_bloqueados")->fetchColumn();
    echo "Blocked count: $blockCount\n";
    if ($blockCount == 0) {
        $pdo->exec("INSERT INTO dominios_bloqueados (analisis_id, analista_id, dominio, motivo) VALUES 
            (1, 1, 'banc0lombia-seguridad-login.xyz', 'Clon bancario detectado'),
            (3, 1, 'actualizacion-dian-rut.co', 'Phishing tributario')");
        echo "Default blocked domains inserted!\n";
    }
} catch (Exception $e) {
    echo "DB Error: " . $e->getMessage() . "\n";
}
