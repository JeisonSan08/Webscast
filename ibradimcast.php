<?php
/**
 * Plugin Name: WebsCast - Spotify Episodes
 * Description: Exibe episódios de um podcast do Spotify via shortcode
 * Version: 1.0.0
 * Author: Jeison L. Ferreira
 */

if (!defined('ABSPATH')) exit;

define('IBRADIMCAST_PATH', plugin_dir_path(__FILE__));
define('IBRADIMCAST_URL',  plugin_dir_url(__FILE__));

require_once IBRADIMCAST_PATH . 'includes/spotify-api.php';

// ============================================
// MENU DE CONFIGURAÇÕES NO ADMIN
// ============================================
add_action('admin_menu', function () {
    add_options_page(
        'WebsCast Spotify',
        'WebsCast',
        'manage_options',
        'ibradimcast-settings',
        'ibradimcast_settings_page'
    );
});

function ibradimcast_settings_page() { ?>
    <div class="wrap">
        <h1>🎙️ WebsCast — Configurações Spotify</h1>
        <form method="post" action="options.php">
            <?php settings_fields('ibradimcast_group'); ?>
            <?php do_settings_sections('ibradimcast-settings'); ?>
            <table class="form-table">
                <tr>
                    <th>Client ID</th>
                    <td><input type="text" name="ibradimcast_client_id"
                        value="<?= esc_attr(get_option('ibradimcast_client_id')) ?>"
                        class="regular-text"></td>
                </tr>
                <tr>
                    <th>Client Secret</th>
                    <td><input type="password" name="ibradimcast_client_secret"
                        value="<?= esc_attr(get_option('ibradimcast_client_secret')) ?>"
                        class="regular-text"></td>
                </tr>
                <tr>
                    <th>Show ID</th>
                    <td><input type="text" name="ibradimcast_show_id"
                        value="<?= esc_attr(get_option('ibradimcast_show_id', '')) ?>"
                        class="regular-text">
                        <p class="description">ID do podcast no Spotify (após /show/ na URL)</p>
                    </td>
                </tr>
                <tr>
                    <th>Episódios por página</th>
                    <td><input type="number" name="ibradimcast_per_page"
                        value="<?= esc_attr(get_option('ibradimcast_per_page', 5)) ?>"
                        min="1" max="20" class="small-text"></td>
                </tr>
            </table>
            <?php submit_button('Salvar Configurações'); ?>
        </form>
    </div>
<?php }

add_action('admin_init', function () {
    register_setting('ibradimcast_group', 'ibradimcast_client_id');
    register_setting('ibradimcast_group', 'ibradimcast_client_secret');
    register_setting('ibradimcast_group', 'ibradimcast_show_id');
    register_setting('ibradimcast_group', 'ibradimcast_per_page');
});

// ============================================
// ENQUEUE ASSETS
// ============================================
add_action('wp_enqueue_scripts', function () {
    wp_enqueue_style(
        'ibradimcast-style',
        IBRADIMCAST_URL . 'assets/style.css',
        [], '1.0.0'
    );
    wp_enqueue_script(
        'ibradimcast-script',
        IBRADIMCAST_URL . 'assets/script.js',
        ['jquery'], '1.0.0', true
    );
    wp_localize_script('ibradimcast-script', 'ibradimcastAjax', [
        'url'      => admin_url('admin-ajax.php'),
        'nonce'    => wp_create_nonce('ibradimcast_nonce'),
        'per_page' => get_option('ibradimcast_per_page', 5),
    ]);
});

// ============================================
// SHORTCODE [ibradimcast]
// ============================================
add_shortcode('ibradimcast', function ($atts) {
    $atts = shortcode_atts([
        'show_id'  => get_option('ibradimcast_show_id', '19hnSE8dDp6yxxHDctU7s7'),
        'per_page' => get_option('ibradimcast_per_page', 5),
    ], $atts);

    $token    = ibradimcast_get_token();
    if (!$token) return '<p>Erro ao conectar com o Spotify. Verifique as credenciais.</p>';

    $show     = ibradimcast_get_show($atts['show_id'], $token);
    $episodes = ibradimcast_get_episodes($atts['show_id'], $token, 0, $atts['per_page']);

    if (empty($episodes['items'])) return '<p>Nenhum episódio encontrado.</p>';

    $total    = $episodes['total'];
    $per_page = intval($atts['per_page']);

    ob_start();
    include IBRADIMCAST_PATH . 'templates/card.php';
    return ob_get_clean();
});

// ============================================
// AJAX — CARREGAR MAIS (logado e não logado)
// ============================================
add_action('wp_ajax_ibradimcast_load_more',        'ibradimcast_ajax_load_more');
add_action('wp_ajax_nopriv_ibradimcast_load_more', 'ibradimcast_ajax_load_more');

function ibradimcast_ajax_load_more() {
    check_ajax_referer('ibradimcast_nonce', 'nonce');

    $offset   = intval($_POST['offset'] ?? 0);
    $show_id  = sanitize_text_field($_POST['show_id'] ?? get_option('ibradimcast_show_id'));
    $per_page = intval($_POST['per_page'] ?? get_option('ibradimcast_per_page', 5));

    $token    = ibradimcast_get_token();
    $data     = ibradimcast_get_episodes($show_id, $token, $offset, $per_page);

    $items = [];
    foreach ($data['items'] as $ep) {
        $items[] = [
            'name'        => esc_html($ep['name']),
            'description' => esc_html($ep['description']),
            'duration'    => round($ep['duration_ms'] / 60000) . ' min',
            'date'        => date('d/m/Y', strtotime($ep['release_date'])),
            'image'       => esc_url($ep['images'][0]['url'] ?? ''),
            'url'         => esc_url($ep['external_urls']['spotify']),
            'is_video'    => $ep['is_video'] ? 1 : 0,
        ];
    }

    wp_send_json_success([
        'items' => $items,
        'next'  => $offset + $per_page,
        'total' => $data['total'],
    ]);
}