jQuery(document).ready(function($) {
    // Add specific classes to Loco's dashboard cards so the framework can target them
    if ($('.atlt-provider-toggle').length) {
        $('.atlt-provider-toggle[data-provider="chrome"]').closest('.atlt-dashboard-translation-card').addClass('atlt-card-chrome-built-in-ai');
        $('.atlt-provider-toggle[data-provider="edge"]').closest('.atlt-dashboard-translation-card').addClass('atlt-card-edge-built-in-ai');
    }

    // Initialize the new framework
    if (typeof ChromeAINoticeFramework !== 'undefined' && typeof caisNoticeData !== 'undefined') {
        new ChromeAINoticeFramework({
            container: '#cais-chrome-setup-container',
            dataVar: 'caisNoticeData',
            providerTypes: ['chrome', 'edge'],
            cardSelectorPattern: '.atlt-card-{type}-built-in-ai',
            toggleSelectorPattern: '.atlt-card-{type}-built-in-ai .atlt-provider-toggle',
            configureBtnSelectorPattern: '.atlt-{type}-configure-button',
            noticeClassPattern: 'atlt-{type}-configure-notice'
        });
    }

    // Inject CSS to hide the notice text (like autopoly) and hide the Configure button if the toggle is unchecked
    $('<style>')
        .text(`
            .atlt-chrome-configure-notice, .atlt-edge-configure-notice { display: none !important; }
            .atlt-dashboard-translation-card:has(.atlt-provider-toggle:not(:checked)) .atlt-chrome-configure-button,
            .atlt-dashboard-translation-card:has(.atlt-provider-toggle:not(:checked)) .atlt-edge-configure-button { display: none !important; }
        `)
        .appendTo('head');
});
