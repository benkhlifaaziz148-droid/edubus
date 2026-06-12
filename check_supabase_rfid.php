<?php
// Supabase credentials
$supabaseUrl = 'https://your-project.supabase.co';
$apiKey = 'your-anon-key';

// Table from the screenshot
$tableName = 'rfid'; 

// Build the request URL
$url = $supabaseUrl . '/rest/v1/' . $tableName . '?select=*';

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, array(
    'apikey: ' . $apiKey,
    'Authorization: Bearer ' . $apiKey,
    'Content-Type: application/json',
));

$response = curl_exec($ch);

if (curl_errno($ch)) {
    echo 'Curl error: ' . curl_error($ch);
} else {
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($httpCode >= 200 && $httpCode < 300) {
        $data = json_decode($response, true);
        echo "Successfully fetched records from 'rfid' table:\n\n";
        print_r($data);
    } else {
        echo "HTTP Error: $httpCode\n";
        echo "Response: $response\n";
    }
}
curl_close($ch);
?>
