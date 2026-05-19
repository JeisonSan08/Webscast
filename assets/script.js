jQuery(function ($) {

    // ── ABRIR MODAL (Sempre Áudio) ────────────────────────────────────────
    $(document).on('click', '.ibc-open-modal', function () {
        const ep_id   = $(this).data('episode');
        const modal   = $('#ibc-modal');
        const container = $('#ibc-embed-container');

        // Limpa container
        container.empty();

        // Abre modal e carrega iframe
        modal.fadeIn(200, function () {
            const src = 'https://open.spotify.com/embed/episode/' + ep_id
                + '?utm_source=generator';

            const iframe = $('<iframe>', {
                src:   src,
                width: '100%',
                height: '232',
                frameborder:       '0',
                allowtransparency: 'true',
                allow: 'autoplay; clipboard-write; encrypted-media; fullscreen; picture-in-picture',
            });

            container.append(iframe);
        });
    });

    // ── FECHAR MODAL ──────────────────────────────────────────────────────
    $(document).on('click', '.ibc-modal-close, .ibc-modal-overlay', function (e) {
        if ($(e.target).hasClass('ibc-modal-overlay') || $(e.target).hasClass('ibc-modal-close')) {
            $('#ibc-modal').fadeOut(200, function () {
                $('#ibc-embed-container').empty();
            });
        }
    });

    // ── CARREGAR MAIS ─────────────────────────────────────────────────────
    $(document).on('click', '.ibc-btn-more', function () {
        const btn      = $(this);
        const wrapper  = btn.closest('.ibc-wrapper');
        const lista    = wrapper.find('.ibc-lista');
        const loader   = wrapper.find('.ibc-loading');
        const offset   = parseInt(btn.data('offset'));
        const total    = parseInt(btn.data('total'));
        const show_id  = wrapper.data('show');
        const per_page = ibradimcastAjax.per_page;

        btn.prop('disabled', true);
        loader.show();

        $.post(ibradimcastAjax.url, {
            action:   'ibradimcast_load_more',
            nonce:    ibradimcastAjax.nonce,
            offset:   offset,
            show_id:  show_id,
            per_page: per_page,
        }, function (response) {
            if (!response.success) return;

            response.data.items.forEach(function (ep) {
                const match   = ep.url.match(/episode\/([a-zA-Z0-9]+)/);
                const ep_id   = match ? match[1] : '';
                const isVideo = ep.is_video ? 1 : 0;
                
                let buttonsHtml = `
                    <button class="ibc-btn ibc-open-modal" data-episode="${ep_id}" data-is-video="0">
                        OUÇA AGORA ›
                    </button>
                `;

                if (isVideo) {
                    buttonsHtml += `
                        <a href="${ep.url}" target="_blank" class="ibc-btn ibc-btn-video" title="Assistir no Spotify">
                            📺 ASSISTA NO SPOTIFY
                        </a>
                    `;
                }

                lista.append(`
                    <div class="ibc-card">
                        <div class="ibc-img"><img src="${ep.image}" alt="${ep.name}"></div>
                        <div class="ibc-info">
                            <div class="ibc-titulo">${ep.name}</div>
                            <div class="ibc-meta">${ep.date} · ${ep.duration}</div>
                            <div class="ibc-desc">${ep.description}</div>
                            <div class="ibc-buttons">
                                ${buttonsHtml}
                            </div>
                        </div>
                    </div>
                `);
            });

            loader.hide();
            btn.data('offset', response.data.next);

            if (response.data.next >= total) {
                btn.fadeOut();
            } else {
                btn.prop('disabled', false);
            }
        });
    });

});
