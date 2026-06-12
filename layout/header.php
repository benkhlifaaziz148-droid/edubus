<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduBus Admin — Système de Bus Scolaire Intelligent</title>

    <!-- external resources -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:ital,wght@0,300;0,400;0,500;1,300&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
    <?php if (isset($page) && ($page === 'gps' || $page === 'dashboard' || $page === 'trajets')): ?>
    <!-- Leaflet for GPS map -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <?php endif; ?>

    <!-- Paho MQTT client for messaging -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/paho-mqtt/1.0.1/mqttws31.min.js"></script>

    <?php
    // Optional local MQTT config (keep secrets out of the public repo)
    $mqttConfig = [
        'host' => 'mqtt-dashboard.com',
        'tcpPort' => 1883,
        'tlsPort' => 8883,
        'websocketPort' => 8884,
        'websocketPath' => '/mqtt',
        'useSSL' => true,
        'port' => 8884,
        'topic' => 'edubus/chat',
        'username' => '',
        'password' => '',
    ];
    $gpsMqttConfig = [
        'host' => '',
        'websocketPort' => 8884,
        'websocketPath' => '/mqtt',
        'useSSL' => true,
        'port' => 8884,
        'topic' => 'edubus/location',
        'username' => '',
        'password' => '',
    ];
    $mqttConfigFile = __DIR__ . '/../config/mqtt.php';
    $mqttFallbackFile = __DIR__ . '/../config/mqtt.example.php';
    $configFileToUse = null;
    if (file_exists($mqttConfigFile)) {
        $configFileToUse = $mqttConfigFile;
    } elseif (file_exists($mqttFallbackFile)) {
        $configFileToUse = $mqttFallbackFile;
    }
    if ($configFileToUse) {
        $local = require $configFileToUse;
        if (is_array($local)) {
            $mqttConfig = array_merge($mqttConfig, $local);
            if (isset($local['gps']) && is_array($local['gps'])) {
                $gpsMqttConfig = array_merge($gpsMqttConfig, $local['gps']);
            }
        }
    }
    ?>
    <script>
      window.EDUBUS_MQTT_CONFIG = <?php echo json_encode($mqttConfig, JSON_UNESCAPED_SLASHES); ?>;
            window.EDUBUS_GPS_MQTT_CONFIG = <?php echo json_encode($gpsMqttConfig, JSON_UNESCAPED_SLASHES); ?>;
    </script>

    <!-- local styles -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>
