<?php
/*
Plugin Name: Partner Network - Universal v62.7.3 MEGA RED
Description: FIXED: Oprava překrytí menu (Z-INDEX FIX) a automatické skrývání banneru při otevřeném menu. Červené statistiky.
Version: 62.7.3
Author: Aktivace.online
*/

if (!defined('ABSPATH')) exit;

// 1. ADMIN MEDIA UPLOADER
add_action('admin_enqueue_scripts', function($hook) {
    if ('toplevel_page_pn-stats' !== $hook) return;
    wp_enqueue_media();
});

// 2. FRONT-END: BANNER S FIXEM PRO MENU A MĚŘENÍM KLIKŮ
add_action('wp_footer', 'pn_render_v62_7_3', 999);
function pn_render_v62_7_3() {
    if (get_option('pn_active', 1) == 0) return;
    $license = get_option('pn_license_key', 'FREE_MODE');
    $clean_domain = strtolower(str_replace('www.', '', parse_url(home_url(), PHP_URL_HOST)));
    $api_url = 'https://aktivace.online/api/get-banners.php?' . http_build_query(array('domain' => $clean_domain, 'license' => $license, 't' => time()));
    $res = wp_remote_get($api_url, array('timeout' => 5, 'sslverify' => false));
    if (is_wp_error($res)) return;
    $data = json_decode(wp_remote_retrieve_body($res), true);
    if (!$data || !isset($data['url'])) return;
    
    $track_url = "https://aktivace.online/api/track.php?from=".$clean_domain."&owner=".urlencode($data['owner'] ?? '');
    ?>
    <style>
        #_pn_h8 { 
            display:none; 
            position:fixed !important; 
            top:0 !important; 
            left:0 !important; 
            width:100% !important; 
            height:100px !important; 
            /* SNÍŽENO: Aby menu šablony (obvykle z-index 1000+) bylo NAD bannerem */
            z-index: 999 !important; 
            background:#fff !important; 
            box-shadow:0 4px 15px rgba(0,0,0,0.2) !important; 
            text-align:center !important; 
        }
        ._pn_box { position:relative; width:300px; height:100px; margin:0 auto; }
        ._pn_close { position:absolute; top:5px; right:-45px; cursor:pointer; background:#ff0000 !important; color:#fff !important; border-radius:50%; width:35px; height:35px; line-height:32px; font-weight:bold; border:2px solid #fff; display:block !important; text-align:center; font-family: Arial; font-size: 24px; }
        
        body.pn-active { padding-top:100px !important; transition: padding 0.1s; }

        /* CSS POJISTKA: Pokud body obsahuje třídy typické pro otevřené menu, banner se skryje */
        body[class*="menu-open"] #_pn_h8, 
        body[class*="nav-open"] #_pn_h8, 
        body.kadence-menu-overlay-visible #_pn_h8,
        body.is-menu-open #_pn_h8 { 
            display: none !important; 
        }
        
        body[class*="menu-open"].pn-active, 
        body.kadence-menu-overlay-visible.pn-active { 
            padding-top: 0 !important; 
        }

        .admin-bar #_pn_h8 { top: 32px !important; }
        @media screen and (max-width: 782px) { .admin-bar #_pn_h8 { top: 46px !important; } ._pn_close { right: 5px !important; } }
    </style>
    <div id="_pn_h8">
        <div class="_pn_box">
            <div class="_pn_close" id="_pn_close_btn">&times;</div>
            <a href="<?php echo esc_url($data['url']); ?>" target="_blank" id="_pn_main_link">
                <img src="<?php echo esc_url($data['desktop']); ?>" style="width:300px;height:100px;object-fit:cover;border:none;">
            </a>
        </div>
    </div>
    <script>
        (function() {
            var banner = document.getElementById('_pn_h8'), 
                mainLink = document.getElementById('_pn_main_link'),
                trackedView = false, 
                closed = false;

            function isConsentGiven() {
                var cookies = document.cookie;
                var matches = ['cmplz_marketing=allow', 'cookielawinfo-checkbox-advertisement=yes', 'cookie_notice_accepted=true', 'viewed_cookie_policy=yes'];
                var ok = false;
                matches.forEach(function(m) { if (cookies.indexOf(m) !== -1) ok = true; });
                if (typeof cmplz_has_consent === "function" && cmplz_has_consent('marketing')) ok = true;
                return ok;
            }

            function updateUI() {
                if (closed) return;
                
                // Detekce otevřeného menu (Kadence, Astra, Elementor atd.)
                var menuSelectors = '.mobile-menu-open, .is-menu-open, .nav-open, .toggled-on, .mmenu-opened, .kadence-menu-overlay-visible';
                var isMenuOpen = document.querySelector(menuSelectors) || document.body.className.match(/menu-open|nav-open/);

                if (!isConsentGiven()) { 
                    banner.style.display = 'none'; 
                    document.body.classList.remove('pn-active'); 
                    return; 
                }

                if (isMenuOpen) {
                    banner.style.display = 'none';
                    document.body.classList.remove('pn-active');
                } else {
                    banner.style.display = 'block';
                    document.body.classList.add('pn-active');
                    
                    if (!trackedView) { 
                        navigator.sendBeacon('<?php echo $track_url; ?>&type=view'); 
                        trackedView = true; 
                    }
                }
            }

            mainLink.onclick = function() {
                navigator.sendBeacon('<?php echo $track_url; ?>&type=click');
                return true;
            };

            setInterval(updateUI, 300); // Rychlejší kontrola pro okamžitou reakci na menu
            document.getElementById('_pn_close_btn').onclick = function() { 
                closed = true; 
                banner.style.display = 'none'; 
                document.body.classList.remove('pn-active'); 
            };
        })();
    </script>
    <?php
}

// 3. ADMIN DASHBOARD
add_action('admin_menu', function() {
    add_menu_page('REKLAMA ZDARMA', 'REKLAMA ZDARMA 🎁', 'manage_options', 'pn-stats', 'pn_admin_page_v62_7_3', 'dashicons-megaphone', 85);
});

function pn_admin_page_v62_7_3() {
    $domain = strtolower(str_replace('www.', '', parse_url(home_url(), PHP_URL_HOST)));
    
    if (isset($_POST['pn_save'])) {
        update_option('pn_license_key', sanitize_text_field($_POST['pn_license_key']));
        update_option('pn_banner_desktop', esc_url($_POST['pn_banner_desktop']));
        update_option('pn_target_url', esc_url($_POST['pn_target_url']));
        update_option('pn_active', isset($_POST['pn_on']) ? 1 : 0);
        echo '<div class="updated notice" style="border-left-color:#3498db; padding:15px;"><strong style="font-size:20px; color:#2980b9;">💾 NASTAVENÍ ULOŽENO!</strong></div>';
    }

    if (isset($_POST['pn_send_approve'])) {
        $msg = "ŽÁDOST O AKTIVACI BALÍČKU 10k\n\nDOMÉNA: $domain\nCÍLOVÁ URL: ".get_option('pn_target_url')."\nURL BANNERU: ".get_option('pn_banner_desktop')."\n\nPo prověření přidejte doménu do systému.";
        wp_mail('info@aktivace.online', '🎁 ŽÁDOST O AKTIVACI: ' . $domain, $msg);
        echo '<div class="updated notice" style="background:#fff3cd; border-left-color:#f1c40f; padding:15px;"><strong style="font-size:20px; color:#856404;">⏳ ŽÁDOST ODESLÁNA! Po prověření ji aktivujeme.</strong></div>';
    }

    $stats_url = "https://aktivace.online/api/get-my-stats.php?domain=".urlencode($domain)."&t=".time();
    $res = wp_remote_get($stats_url, array('timeout' => 10, 'sslverify' => false));
    $stats = json_decode(wp_remote_retrieve_body($res), true) ?: array();

    $earned = (int)($stats['earned_views'] ?? 0);
    $limit = (int)($stats['paid_limit'] ?? 10000);
    $perc = $limit > 0 ? round(($earned / $limit) * 100) : 0;
    $history = isset($stats['history']) ? array_reverse($stats['history'], true) : array();
    ?>
    <style>
        .pn-mega-wrap { max-width: 1100px; margin: 40px auto; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; color: #2c3e50; }
        .pn-header { text-align: center; margin-bottom: 30px; }
        .pn-header h1 { font-size: 45px; font-weight: 900; margin: 0; color: #1a2a3a; text-transform: uppercase; letter-spacing: -1px; }
        .pn-header .badge { background: #2ecc71; color: #fff; padding: 5px 15px; border-radius: 8px; font-size: 18px; vertical-align: middle; }
        .pn-progress-card { background: #fff; border-radius: 30px; padding: 40px; box-shadow: 0 15px 35px rgba(0,0,0,0.05); border: 2px solid #3498db; margin-bottom: 25px; text-align: center; }
        .pn-progress-card h2 { font-size: 32px; font-weight: 900; margin-bottom: 20px; text-transform: uppercase; color: #3498db; }
        .pn-bar-outer { background: #ebf0f3; height: 75px; border-radius: 40px; position: relative; overflow: hidden; border: 4px solid #fff; box-shadow: inset 0 2px 10px rgba(0,0,0,0.1); }
        .pn-bar-inner { background: linear-gradient(90deg, #3498db, #5dade2); height: 100%; width: <?php echo min($perc, 100); ?>%; transition: width 1.5s cubic-bezier(0.1, 0, 0.3, 1); }
        .pn-bar-label { position: absolute; width: 100%; top: 0; line-height: 67px; font-size: 30px; font-weight: 900; color: #ff0000 !important; text-shadow: 1px 1px 0px #fff; }
        .pn-divider-buy { margin-bottom: 30px; text-align: center; }
        .pn-btn-buy-mega { display: inline-block; width: 100%; max-width: 600px; background: #e74c3c; color: #fff !important; font-size: 24px; font-weight: 900; text-transform: uppercase; padding: 22px; border-radius: 20px; text-decoration: none; border-bottom: 6px solid #c0392b; transition: 0.2s; box-shadow: 0 10px 20px rgba(231, 76, 60, 0.2); }
        .pn-stats-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 40px; }
        .pn-stat-item { background: #fff; padding: 25px; border-radius: 20px; text-align: center; border-bottom: 5px solid #eee; }
        .pn-stat-item.blue { border-color: #3498db; }
        .pn-stat-item.network-blue { border-color: #3498db; background: #f0f7ff; }
        .pn-stat-item.orange { border-color: #f39c12; }
        .pn-stat-value { font-size: 40px; font-weight: 900; display: block; margin-top: 5px; }
        .text-blue { color: #3498db !important; }
        .pn-main-grid { display: grid; grid-template-columns: 1.2fr 1fr; gap: 30px; }
        .pn-card { background: #fff; padding: 35px; border-radius: 25px; box-shadow: 0 10px 30px rgba(0,0,0,0.03); }
        .pn-steps { margin-bottom: 30px; background: #f8fbff; padding: 25px; border-radius: 20px; border: 2px dashed #3498db; }
        .pn-step { font-size: 17px; font-weight: 800; margin-bottom: 10px; display: flex; align-items: center; }
        .pn-step span { background: #3498db; color: #fff; width: 26px; height: 26px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; margin-right: 12px; font-size: 13px; }
        .pn-field { width: 100%; padding: 15px 20px; border-radius: 12px; border: 2px solid #edf2f7; font-size: 16px; font-weight: 600; background: #f9fbfe; margin-top: 5px; }
        .pn-btn { width: 100%; padding: 20px; border-radius: 15px; border: none; font-size: 20px; font-weight: 900; text-transform: uppercase; cursor: pointer; transition: 0.2s; margin-bottom: 15px; text-decoration: none; display: block; text-align: center; }
        .pn-btn-save { background: #3498db; color: #fff; border-bottom: 5px solid #2980b9; }
        .pn-btn-approve { background: #2ecc71; color: #fff; border-bottom: 5px solid #27ae60; line-height: 1.2; }
        .pn-btn-approve small { display: block; font-size: 15px; font-weight: 900; color: #ff0000; background: #fff; padding: 5px; margin-top: 5px; border-radius: 5px; }
        .pn-history-table { width: 100%; border-collapse: collapse; }
        .pn-history-table td { padding: 15px 10px; border-bottom: 1px solid #f1f1f1; font-weight: 700; font-size: 16px; }
        .pn-scroll { max-height: 450px; overflow-y: auto; }
    </style>

    <div class="pn-mega-wrap">
        <div class="pn-header"><h1>Partner Network <span class="badge">PRO PARTNERY</span></h1></div>
        <div class="pn-progress-card">
            <h2>BALÍČEK: 10 000 ZOBRAZENÍ ZDARMA</h2>
            <div class="pn-bar-outer">
                <div class="pn-bar-inner"></div>
                <div class="pn-bar-label">
                    <?php echo number_format($earned); ?> / <?php echo number_format($limit); ?> zobrazení
                </div>
            </div>
        </div>
        <div class="pn-divider-buy">
            <a href="https://platba.online" target="_blank" class="pn-btn-buy-mega">
                🛒 KOUPIT DALŠÍCH 10 000 ZOBRAZENÍ REKLAMY
            </a>
        </div>
        <div class="pn-stats-grid">
            <div class="pn-stat-item blue">
                <span style="font-size:14px; font-weight:700; color:#7f8c8d; text-transform:uppercase;">U vás zobrazeno</span>
                <span class="pn-stat-value"><?php echo number_format((int)($stats['views'] ?? 0)); ?></span>
            </div>
            <div class="pn-stat-item network-blue">
                <span class="pn-stat-label text-blue" style="font-size:14px; font-weight:700; text-transform:uppercase;">Váš banner v síti</span>
                <span class="pn-stat-value text-blue"><?php echo number_format($earned); ?></span>
            </div>
            <div class="pn-stat-item orange">
                <span style="font-size:14px; font-weight:700; color:#7f8c8d; text-transform:uppercase;">Kliknutí na vás</span>
                <span class="pn-stat-value" style="color:#f39c12;"><?php echo number_format((int)($stats['clicks'] ?? 0)); ?></span>
            </div>
        </div>
        <div class="pn-main-grid">
            <div class="pn-card">
                <div class="pn-steps">
                    <div class="pn-step"><span>1</span> Nahrajte banner a nastavte URL</div>
                    <div class="pn-step"><span>2</span> Uložte nastavení</div>
                    <div class="pn-step"><span>3</span> Požádejte o schválení</div>
                </div>
                <form method="post">
                    <div style="margin-bottom:15px;"><label style="font-weight:800;">Cílová URL:</label><input type="url" name="pn_target_url" class="pn-field" value="<?php echo esc_attr(get_option('pn_target_url')); ?>" required></div>
                    <div style="margin-bottom:15px;"><label style="font-weight:800;">Váš banner (300x100):</label><div style="display:flex; gap:10px;"><input type="text" name="pn_banner_desktop" id="pn_banner_desktop" class="pn-field" value="<?php echo esc_attr(get_option('pn_banner_desktop')); ?>"><button type="button" class="button media-select" style="height:54px; margin-top:5px; font-weight:700;" data-target="pn_banner_desktop">NAHRÁT</button></div></div>
                    <div style="margin-bottom:20px;"><label style="font-weight:800;">Licenční klíč:</label><input type="text" name="pn_license_key" class="pn-field" value="<?php echo esc_attr(get_option('pn_license_key')); ?>"></div>
                    <label style="display:flex; align-items:center; margin-bottom:20px; cursor:pointer; font-weight:800;"><input type="checkbox" name="pn_on" style="margin-right:10px;" <?php checked(get_option('pn_active', 1), 1); ?>> Aktivovat reklamy u mě na webu</label>
                    <button type="submit" name="pn_save" class="pn-btn pn-btn-save">💾 1. ULOŽIT NASTAVENÍ</button>
                    <button type="submit" name="pn_send_approve" class="pn-btn pn-btn-approve">
                        🚀 2. ODESLAT ŽÁDOST
                        <small>RUČNĚ PROVĚŘÍME A AKTIVUJEME REKLAMU.</small>
                    </button>
                </form>
            </div>
            <div class="pn-card">
                <h2 style="margin-top:0; font-size:24px; border-bottom:2px solid #f1f1f1; padding-bottom:15px; text-transform:uppercase;">📅 Historie výkonu</h2>
                <div class="pn-scroll">
                    <table class="pn-history-table">
                        <?php if(!empty($history)): foreach($history as $date => $d): ?>
                        <tr><td><?php echo date("j. n. Y", strtotime($date)); ?></td><td class="text-blue" style="text-align:right;">👁️ <?php echo number_format($d['earned_views'] ?? 0); ?></td><td style="color:#f39c12; text-align:right;">🖱️ <?php echo number_format($d['clicks'] ?? 0); ?></td></tr>
                        <?php endforeach; else: ?>
                        <tr><td colspan="3" style="text-align:center; padding:50px; color:#ccc;">Zatím žádná data</td></tr>
                        <?php endif; ?>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <script>
    jQuery(document).ready(function($){
        $('.media-select').click(function(e) { e.preventDefault(); var target = $('#' + $(this).data('target')); var frame = wp.media({ title: 'VYBRAT BANNER', button: { text: 'POUŽÍT' }, multiple: false }).on('select', function() { target.val(frame.state().get('selection').first().toJSON().url); }).open(); });
    });
    </script>
    <?php
}