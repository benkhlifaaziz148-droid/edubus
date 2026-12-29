<?php
$_SERVER['REQUEST_METHOD'] = 'GET';
$_GET['idEleve'] = 15;
require __DIR__ . '/api/quizzes.php';
?>