<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') exit;

// 1. Získání dat
$owner = $_GET['owner'] ?? ''; 
$from  = $_GET['from'] ?? '';  
$type  = $_GET['type'] ?? 'view';

function clean_dom($dom) {
    $dom = strtolower(trim($dom));
    $dom = str_replace(['http://', 'https://', 'www.'], '', $dom);
    $parts = explode('/', $dom);
    return preg_replace('/[^a-z0-9.-]/', '', $parts[0]);
}

$owner = clean_dom($owner);
$from = clean_dom($from);

if (empty($owner) || empty($from)) {
    die(json_encode(["status" => "error", "msg" => "Missing data"]));
}

function update_stats_final($domain, $key) {
    $stats_dir = __DIR__ . "/stats";
    if (!file_exists($stats_dir)) mkdir($stats_dir, 0777, true);
    
    $file = $stats_dir . "/stats_" . $domain . ".json";
    
    if (file_exists($file)) {
        $data = json_decode(file_get_contents($file), true);
    } else {
        $data = ["views" => 0, "clicks" => 0, "earned_views" => 0, "paid_limit" => 10000, "history" => []];
    }

    // Hlavní počítadlo
    $data[$key] = ($data[$key] ?? 0) + 1;
    
    // Historie podle dní
    $today = date('Y-m-d');
    if (!isset($data['history'][$today])) {
        $data['history'][$today] = ["views" => 0, "earned_views" => 0, "clicks" => 0];
    }
    $data['history'][$today][$key] = ($data['history'][$today][$key] ?? 0) + 1;

    file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT));
}

// LOGIKA TRACKOVÁNÍ
if ($type === 'view') {
    update_stats_final($from, 'views');         // Web, kde se to ukázalo
    update_stats_final($owner, 'earned_views');  // Majitel obrázku (přičteme mu zobrazení v síti)
    echo json_encode(["status" => "success", "type" => "view"]);
} elseif ($type === 'click') {
    // KLÍČOVÁ OPRAVA: Proklik se přičítá MAJITELI banneru (owner)
    update_stats_final($owner, 'clicks');
    echo json_encode(["status" => "success", "type" => "click", "for" => $owner]);
} else {
    echo json_encode(["status" => "error", "msg" => "Unknown type"]);
}