<?php
$data = ['action' => 'simulate_gps', 'latitude' => 36.8524, 'longitude' => 10.3233];
$ch = curl_init('http://localhost/edubus-admin/handlers/geofencing-handler.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
echo curl_exec($ch);
