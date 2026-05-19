<?php
if (!defined('ABSPATH')) exit;

function ibradimcast_get_token() {
    $cached = get_transient('ibradimcast_token');
    if ($cached) return $cached;

    $client_id     = get_option('ibradimcast_client_id');
    $client_secret = get_option('ibradimcast_client_secret');

    $response = wp_remote_post('https://accounts.spotify.com/api/token', [
        'headers' => [
            'Authorization' => 'Basic ' . base64_encode("$client_id:$client_secret"),
            'Content-Type'  => 'application/x-www-form-urlencoded',
        ],
        'body' => ['grant_type' => 'client_credentials'],
    ]);

    if (is_wp_error($response)) return null;

    $body  = json_decode(wp_remote_retrieve_body($response), true);
    $token = $body['access_token'] ?? null;

    if ($token) {
        // Cache o token por 55 minutos (expira em 60)
        set_transient('ibradimcast_token', $token, 55 * MINUTE_IN_SECONDS);
    }

    return $token;
}

function ibradimcast_get_show($show_id, $token) {
    $response = wp_remote_get("https://api.spotify.com/v1/shows/{$show_id}?market=BR", [
        'headers' => ['Authorization' => "Bearer $token"],
    ]);
    return json_decode(wp_remote_retrieve_body($response), true);
}

function ibradimcast_get_episodes($show_id, $token, $offset = 0, $limit = 5) {
    $response = wp_remote_get(
        "https://api.spotify.com/v1/shows/{$show_id}/episodes?limit={$limit}&offset={$offset}&market=BR",
        ['headers' => ['Authorization' => "Bearer $token"]]
    );
    $data = json_decode(wp_remote_retrieve_body($response), true);
    
    // Detecta "video" ou "vídeo" em qualquer parte do título (case-insensitive)
    if (!empty($data['items'])) {
        foreach ($data['items'] as &$item) {
            $title = strtolower($item['name'] ?? '');
            $item['is_video'] = (strpos($title, 'video') !== false || strpos($title, 'vídeo') !== false);
        }
    }
    
    return $data;
}
