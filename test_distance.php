<?php
function haversine(float $lat1, float $lon1, float $lat2, float $lon2): float {
    $R = 6371; // km
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    $a = sin($dLat/2)**2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon/2)**2;
    return $R * 2 * asin(sqrt($a));
}

echo "Distance to Carthage: " . haversine(36.8524, 10.3233, 36.8524, 10.3233) . "\n";
echo "Distance to Carthage with slight offset: " . haversine(36.8525, 10.3234, 36.8524, 10.3233) . "\n";
