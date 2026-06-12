<?php
require 'c:/xampp/htdocs/edubus-admin/db.php';
$stmt = $pdo->query('SELECT * FROM eleve');
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
