<?php
require "c:/xampp/htdocs/edubus-admin/db.php";
// Get table structure
$stmt = $pdo->query("DESCRIBE chauffeur");
$columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "Columns in chauffeur table:\n";
print_r($columns);
