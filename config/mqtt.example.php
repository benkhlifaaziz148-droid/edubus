<?php
// Copy this file to config/mqtt.php (DO NOT commit mqtt.php)
// Then fill in your real broker credentials.

return [
    // Broker settings (chat). Must be the SAME broker as the mobile app (lib/mqtt_service.dart)
    'host' => '',

    // TCP ports (for native MQTT clients like Flutter mqtt_client)
    'tcpPort' => 1883,
    'tlsPort' => 8883,

    // WebSocket settings (for browser clients using Paho)
    'websocketPort' => 8884,
    'websocketPath' => '/mqtt',
    'useSSL' => true,

    // Legacy key kept for backward compatibility (used as websocketPort if present)
    'port' => 8884,

    // Chat topic
    'topic' => 'edubus/chat',

    // Credentials (leave empty if your broker allows anonymous connections)
    'username' => '',
    'password' => '',

    // GPS topic settings for the dashboard map
    'gps' => [
        'host' => '',
        'websocketPort' => 8884,
        'websocketPath' => '/mqtt',
        'useSSL' => true,
        'port' => 8884,
        'topic' => 'edubus/location',
        'username' => '',
        'password' => '',
    ],

    // Drowsiness alerts published by the bus camera
    'alerts' => [
        'host' => '',
        'websocketPort' => 8884,
        'websocketPath' => '/mqtt',
        'useSSL' => true,
        'port' => 8884,
        'topic' => 'driver/alert',
        'username' => '',
        'password' => '',
    ],
];
