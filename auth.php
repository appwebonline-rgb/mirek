<?php
/**
 * Partner Network - Auth System (Server Side)
 * Model: 10 000 Free v základu + Striktní limit + Motivace 1:1
 */

// 1. Načtení statistik z JSONu
function get_domain_stats_internal($domain) {
    $clean_domain = preg_replace('/[^a-z0-9.-]/', '', strtolower($domain));
    $file = __DIR__ . "/stats/stats_" . $clean_domain . ".json";
    
    if (file_exists($file)) {
        $data = json_decode(file_get_contents($file), true);
        return [
            'views' => (int)($data['views'] ?? 0),           // Kolikrát on ukázal reklamu jiným
            'earned_views' => (int)($data['earned_views'] ?? 0), // Kolikrát byl on vidět v síti
            'paid_limit' => (int)($data['paid_limit'] ?? 10000)  // Jeho celkový koupený/free limit
        ];
    }
    
    // Default pro úplně nové domény
    return ['views' => 0, 'earned_views' => 0, 'paid_limit' => 10000];
}

// 2. Hlavní rozhodovací funkce pro výdej banneru
function has_remaining_credits($domain) {
    $clean_domain = strtolower(trim($domain));

    // Tvůj web aktivace.online běží vždy bez omezení
    if ($clean_domain === 'aktivace.online') {
        return true;
    }

    $stats = get_domain_stats_internal($clean_domain);

    // --- PODMÍNKA A: CELKOVÝ LIMIT (Kredit) ---
    // Pokud už byl v síti vidět vícekrát, než je jeho limit (10k nebo zakoupený), konec.
    if ($stats['earned_views'] >= $stats['paid_limit']) {
        return false;
    }

    // --- PODMÍNKA B: AKTIVITA PLOCHY (Motivace 1:1) ---
    // Aby systém fungoval, musí uživatel reklamu i u sebe zobrazovat.
    // Povolíme mu "dluh" 100 zobrazení pro začátek nebo drobné výkyvy.
    $is_contributing = ($stats['earned_views'] < ($stats['views'] + 100));

    // Banner se vydá jen pokud má kredit I aktivní plochu
    return $is_contributing;
}

// 3. Pomocná funkce pro API (co uvidí uživatel v dashboardu)
function get_license_limit($domain) {
    $stats = get_domain_stats_internal($domain);
    return (int)$stats['paid_limit'];
}

/** * POZNÁMKA PRO TEBE:
 * Až někdo zaplatí, v jeho JSONu ve složce /stats/ jen přepiš 
 * hodnotu "paid_limit" na 20000, 50000 atd. 
 * Systém ho pak automaticky pustí dál.
 */