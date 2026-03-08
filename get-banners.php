<?php

header('Content-Type: application/json');
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header('Access-Control-Allow-Origin: *');


// ---------------------------------------------------
// 1. FUNKCE
// ---------------------------------------------------

function super_clean($dom) {

    $dom = strtolower(trim($dom));
    $dom = str_replace(['http://','https://','www.'], '', $dom);
    $parts = explode('/', $dom);

    return preg_replace('/[^a-z0-9.-]/', '', $parts[0]);

}

function load_stats() {

    $file = __DIR__ . '/stats.json';

    if (!file_exists($file)) {
        return [];
    }

    return json_decode(file_get_contents($file), true);

}

function save_stats($stats) {

    $file = __DIR__ . '/stats.json';

    file_put_contents($file, json_encode($stats));

}

function update_given($domain) {

    $stats = load_stats();

    if (!isset($stats[$domain])) {

        $stats[$domain] = [
            "views_given" => 0,
            "views_received" => 0
        ];

    }

    $stats[$domain]["views_given"]++;

    save_stats($stats);

}

function update_received($domain) {

    $stats = load_stats();

    if (!isset($stats[$domain])) {

        $stats[$domain] = [
            "views_given" => 0,
            "views_received" => 0
        ];

    }

    $stats[$domain]["views_received"]++;

    save_stats($stats);

}

function get_debt($domain) {

    $stats = load_stats();

    if (!isset($stats[$domain])) {
        return 0;
    }

    return $stats[$domain]["views_given"] - $stats[$domain]["views_received"];

}


// ---------------------------------------------------
// 2. DOMÉNA KTERÁ VOLÁ API
// ---------------------------------------------------

$raw_domain = $_GET['domain'] ?? '';

$request_domain = super_clean($raw_domain);


// ---------------------------------------------------
// 3. TVÉ BANNERY
// ---------------------------------------------------

$my_banners = [

    [
        "owner"=>"aktivace.online",
        "desktop"=>"https://aktivace.online/api/uploads/moje-online-desktop3.png",
        "url"=>"https://aktivace.online"
    ]

];


// ---------------------------------------------------
// 4. PARTNER BANNERY
// ---------------------------------------------------

$partner_banners = [

[
"owner"=>"platba.online",
"desktop"=>"https://aktivace.online/api/uploads/partner1-desktop.png",
"url"=>"https://platba.online"
],

[
"owner"=>"aktivace.online",
"desktop"=>"https://aktivace.online/api/uploads/partner2-desktop.png",
"url"=>"https://aktivace.online"
]

];


// ---------------------------------------------------
// 5. FILTRACE
// ---------------------------------------------------

$available = [];

foreach ($partner_banners as $b) {

    if ($b["owner"] == $request_domain) {
        continue;
    }

    $available[] = $b;

}


// ---------------------------------------------------
// 6. ZAPOČTENÍ ZOBRAZENÍ SÍTĚ
// ---------------------------------------------------

if ($request_domain) {
    update_given($request_domain);
}


// ---------------------------------------------------
// 7. FAIR SHARE VÝBĚR
// ---------------------------------------------------

$selected = null;

if (!empty($available)) {

    $best_partner = null;
    $highest_debt = -999999;

    foreach ($available as $p) {

        $debt = get_debt($p["owner"]);

        if ($debt > $highest_debt) {

            $highest_debt = $debt;
            $best_partner = $p;

        }

    }

    $selected = $best_partner;

}


// ---------------------------------------------------
// 8. 10% PRO TVÉ BANNERY
// ---------------------------------------------------

$dice = rand(1,100);

if ($dice <= 10) {

    $selected = $my_banners[array_rand($my_banners)];

}


// ---------------------------------------------------
// 9. FALLBACK
// ---------------------------------------------------

if (!$selected) {

    $selected = $my_banners[0];

}


// ---------------------------------------------------
// 10. ZAPOČTENÍ ZÍSKANÉHO ZOBRAZENÍ
// ---------------------------------------------------

if (isset($selected["owner"])) {

    update_received($selected["owner"]);

}


// ---------------------------------------------------
// 11. ODPOVĚĎ
// ---------------------------------------------------

$selected["status"]="ok";

echo json_encode($selected);

exit;