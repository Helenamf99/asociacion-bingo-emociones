<?php

$url = rtrim(getenv('SUPABASE_URL'), '/') . '/rest/v1/canciones?select=*&limit=1';

$curl = curl_init($url);

curl_setopt_array($curl, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => [
        'apikey: ' . getenv('SUPABASE_PUBLISHABLE_KEY'),
        'Authorization: Bearer ' . getenv('SUPABASE_PUBLISHABLE_KEY')
    ]
]);

$respuesta = curl_exec($curl);

echo 'HTTP: ' . curl_getinfo($curl, CURLINFO_HTTP_CODE) . PHP_EOL;

if ($respuesta === false) {
    echo 'Error: ' . curl_error($curl) . PHP_EOL;
} else {
    $canciones = json_decode($respuesta, true);

    echo json_encode(
        $canciones,
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
    );
}