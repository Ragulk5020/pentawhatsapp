<?php
/**
 * Database Connection Configuration
 */

require_once __DIR__ . '/config.php';

try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    return $pdo;
    
} catch (PDOException $e) {
    // If the database doesn't exist, connect to MySQL host without dbname to create it
    try {
        $dsn_temp = "mysql:host=" . DB_HOST . ";charset=utf8mb4";
        $pdo_temp = new PDO($dsn_temp, DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        
        // Execute schema SQL to auto-create the DB if schema.sql exists
        $schema_file = dirname(__DIR__) . '/database/schema.sql';
        if (file_exists($schema_file)) {
            $sql = file_get_contents($schema_file);
            $pdo_temp->exec($sql);
            
            // Seed data if seed.sql exists
            $seed_file = dirname(__DIR__) . '/database/seed.sql';
            if (file_exists($seed_file)) {
                $seed_sql = file_get_contents($seed_file);
                $pdo_temp->exec($seed_sql);
            }
            
            // Connect to newly created database
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            return $pdo;
        }
        
    } catch (PDOException $ex) {
        die("Database connection failed: " . $ex->getMessage());
    }
    
    die("Database connection failed: " . $e->getMessage());
}
