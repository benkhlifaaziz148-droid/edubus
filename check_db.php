<?php
require 'db.php';
$schema = [];
$res = $pdo->query('SHOW TABLES');
while ($row = $res->fetch(PDO::FETCH_NUM)) {
    $table = $row[0];
    $cols = [];
    $cr = $pdo->query("DESCRIBE $table");
    while ($c = $cr->fetch(PDO::FETCH_ASSOC)) {
        $cols[] = $c['Field'];
    }
    $schema[$table] = $cols;
}
echo json_encode($schema);
?>
