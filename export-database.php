<?php
/**
 * Database Export Script for edubus database
 * Usage: Access via browser or run via command line
 */

// Configuration (matches your db.php)
$host = '127.0.0.1';
$db = 'edubus';
$user = 'root';
$pass = '';

try {
    // Connect to database
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);

    // Set headers for download
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="edubus-database-' . date('Y-m-d-His') . '.sql"');

    // Start output buffer
    $output = fopen('php://output', 'w');

    // Write SQL file header
    fwrite($output, "-- edubus Database Export\n");
    fwrite($output, "-- Generated: " . date('Y-m-d H:i:s') . "\n");
    fwrite($output, "-- Host: $host\n");
    fwrite($output, "-- Database: $db\n\n");
    fwrite($output, "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n");
    fwrite($output, "START TRANSACTION;\n");
    fwrite($output, "SET time_zone = \"+00:00\";\n\n");

    // Get all tables
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);

    foreach ($tables as $table) {
        fwrite($output, "--\n");
        fwrite($output, "-- Table structure for table `$table`\n");
        fwrite($output, "--\n\n");

        // Drop table if exists
        fwrite($output, "DROP TABLE IF EXISTS `$table`;\n");

        // Get create table statement
        $createTable = $pdo->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_ASSOC);
        fwrite($output, $createTable['Create Table'] . ";\n\n");

        fwrite($output, "--\n");
        fwrite($output, "-- Dumping data for table `$table`\n");
        fwrite($output, "--\n\n");

        // Get all data
        $rows = $pdo->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
        
        if (count($rows) > 0) {
            // Get column names
            $columns = array_keys($rows[0]);
            $columnList = '`' . implode('`, `', $columns) . '`';
            
            foreach ($rows as $row) {
                $values = [];
                foreach ($row as $value) {
                    if ($value === null) {
                        $values[] = 'NULL';
                    } else {
                        $values[] = $pdo->quote($value);
                    }
                }
                fwrite($output, "INSERT INTO `$table` ($columnList) VALUES (" . implode(', ', $values) . ");\n");
            }
        }
        fwrite($output, "\n");
    }

    fwrite($output, "COMMIT;\n");
    fclose($output);

} catch (PDOException $e) {
    die("Database export failed: " . $e->getMessage());
}
