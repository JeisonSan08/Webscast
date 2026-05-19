<?php if (!defined('ABSPATH')) exit; ?>

<div class="ibc-wrapper" data-show="<?= esc_attr($atts['show_id']) ?>">

    <!-- Header do show -->
    <?php if (!empty($show)): ?>
    <div class="ibc-show-header">
        <div class="ibc-show-info">
            <img src="<?= esc_url($show['images'][0]['url']) ?>" alt="<?= esc_attr($show['name']) ?>">
            <div>
                <h2><?= esc_html($show['name']) ?></h2>
                <p><?= esc_html($show['publisher']) ?> · <?= $total ?> episódios</p>
            </div>
        </div>
        
        <!-- Chamada do Spotify no canto direito -->
        <a href="<?= esc_url($show['external_urls']['spotify']) ?>" target="_blank" class="ibc-spotify-call-header" title="Acompanhe no Spotify">
            <svg class="ibc-spotify-icon" viewBox="0 0 63 63" xmlns="http://www.w3.org/2000/svg">
                <circle cx="31.5" cy="31.5" r="31.5" fill="#1DB954"/>
                <path d="M46.5 24.5c-5.5-3.3-14.6-4.1-20.1-2.3-1.3.4-2.1-.3-2.1-1.5 0-1.1.8-2 2.1-2.4 6.7-2.1 17.4-1.1 23.8 2.7 1.1.7 1.5 1.6 1.5 2.8 0 1.4-.9 2.3-2.2 1.7zm-1.8 7.2c-.9 1.4-2.8 1.9-4.3 1.1-4.8-3-12.1-3.8-17.8-2.1-1.7.5-3.4-.3-3.9-2-.5-1.7.3-3.4 2-3.9 6.6-2 15.3-1 21.1 2.4 1.5.9 2 2.8 1 4.5zm-4.1 6.9c-.7 1.1-2.2 1.5-3.3.8-4.1-2.5-10.4-3.2-15.3-1.7-1.2.4-2.4-.2-2.8-1.3-.4-1.1.2-2.4 1.4-2.8 5.8-1.8 13-1 17.9 2 1.1.7 1.5 2.2.8 3.3z" fill="white"/>
            </svg>
            <span>Acompanhe no Spotify</span>
        </a>
    </div>
    <?php endif; ?>

    <!-- Episódios -->
    <div class="ibc-lista">
        <?php foreach ($episodes['items'] as $ep):
            // Extrai o ID do episódio da URL
            $ep_url = $ep['external_urls']['spotify'];
            preg_match('/episode\/([a-zA-Z0-9]+)/', $ep_url, $matches);
            $ep_id = $matches[1] ?? '';
        ?>
        <div class="ibc-card">
            <div class="ibc-img">
                <img src="<?= esc_url($ep['images'][0]['url'] ?? '') ?>" alt="<?= esc_attr($ep['name']) ?>">
            </div>
            <div class="ibc-info">
                <div class="ibc-titulo"><?= esc_html($ep['name']) ?></div>
                <div class="ibc-meta">
                    <?= date('d/m/Y', strtotime($ep['release_date'])) ?> ·
                    <?= round($ep['duration_ms'] / 60000) ?> min
                </div>
                <div class="ibc-desc"><?= esc_html($ep['description']) ?></div>
                <div class="ibc-buttons">
                    <!-- Botão Ouça Agora (Sempre presente) -->
                    <button class="ibc-btn ibc-open-modal" data-episode="<?= esc_attr($ep_id) ?>" data-is-video="0">
                        OUÇA AGORA ›
                    </button>
                    
                    <!-- Botão Assista no Spotify (Apenas para vídeos) -->
                    <?php if ($ep['is_video']): ?>
                    <a href="<?= esc_url($ep['external_urls']['spotify']) ?>" target="_blank" class="ibc-btn ibc-btn-video" title="Assistir no Spotify">
                        📺 ASSISTA NO SPOTIFY
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <p class="ibc-loading" style="display:none;">Carregando...</p>

    <?php if ($total > $per_page): ?>
    <button class="ibc-btn-more" data-offset="<?= $per_page ?>" data-total="<?= $total ?>">
        CARREGAR MAIS
    </button>
    <?php endif; ?>

</div>

<!-- MODAL -->
<div class="ibc-modal-overlay" id="ibc-modal" style="display:none;">
    <div class="ibc-modal-box">
        <button class="ibc-modal-close">✕</button>
        <div id="ibc-embed-container"></div>
    </div>
</div>
