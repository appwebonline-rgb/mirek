<?php
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");

// 1. Důkladné čištění domény (odstranění www a mezer)
$domain = $_GET['domain'] ?? '';
$domain = strtolower(trim(str_replace('www.', '', $domain)));
$domain = preg_replace('/[^a-z0-9.-]/', '', $domain);

if (empty($domain)) {
    echo json_encode(["error" => "No domain provided"]);
    exit;
}

$file = __DIR__ . "/stats/stats_" . $domain . ".json";

if (file_exists($file)) {
    $data = json_decode(file_get_contents($file), true);
    
    // Zajistíme výchozí hodnoty, aby plugin "nespadl"
    if (!isset($data['paid_limit'])) $data['paid_limit'] = 10000; // Změněno na 10k pro tvůj balíček
    if (!isset($data['views'])) $data['views'] = 0;
    if (!isset($data['earned_views'])) $data['earned_views'] = 0;
    if (!isset($data['clicks'])) $data['clicks'] = 0;
    if (!isset($data['history'])) $data['history'] = [];
    
    echo json_encode($data);
} else {
    // Pokud soubor neexistuje, vrátíme čistou nulu
    echo json_encode([
        "views" => 0, 
        "clicks" => 0, 
        "earned_views" => 0, 
        "paid_limit" => 10000,
        "history" => []
    ]);
}