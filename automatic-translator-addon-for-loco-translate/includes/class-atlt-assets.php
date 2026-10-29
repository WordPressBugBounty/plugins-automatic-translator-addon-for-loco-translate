<?php
declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

class ATLT_Assets {

    /**
     * Initialize class hooks and register asset loaders.
     *
     * @return void
     */
    public static function init() {
        $instance = new self();
        add_action('admin_enqueue_scripts', [$instance, 'atlt_enqueue_scripts']);
        add_action('admin_footer', [$instance, 'atlt_load_ytranslate_scripts'], 100);
        add_filter('admin_body_class', [$instance, 'atlt_add_custom_class']);
    }

    /**
     * Checks if the current request is for the Loco Translate file editor.
     *
     * @return bool
     */
    private function is_loco_file_editor(): bool
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Checking action parameter, no data processing
        $req_action = isset($_REQUEST['action']) ? sanitize_text_field(wp_unslash($_REQUEST['action'])) : '';
        return $req_action === 'file-edit';
    }

    /**
     * Injects block page translation disable script in the admin footer.
     *
     * @return void
     */
    public function atlt_load_ytranslate_scripts()
    {
        if ($this->is_loco_file_editor()) {
            // Secure inline script using WordPress best practices
            wp_add_inline_script(
                'loco-translate-admin',
                'document.getElementsByTagName("html")[0].setAttribute("translate", "no");'
            );
        }
    }

    /**
     * Adds the "notranslate" class to the admin body element to disable browser auto-translators.
     *
     * @param string $classes Current body classes.
     * @return string Updated body classes string.
     */
    public function atlt_add_custom_class($classes)
    {
        if ($this->is_loco_file_editor()) {
            return "$classes notranslate";
        }
        return $classes;
    }

    /**
     * Enqueues scripts, stylesheets, and localizes properties for admin dashboards and translation editors.
     *
     * @param string $hook The current admin page screen hook.
     * @return void
     */
    public function atlt_enqueue_scripts($hook)
    {
        // Load assets for the dashboard page
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Checking page parameter, no data processing
        $page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : '';

        if ($page === 'loco-atlt-dashboard') {
             wp_enqueue_style(
                'atlt-dashboard-style',
                ATLT_URL . 'admin/atlt-dashboard/css/admin-styles.css',
                [],
                ATLT_VERSION,
                'all'
            );
            wp_enqueue_script(
                'atlt-dashboard-script',
                ATLT_URL . 'admin/atlt-dashboard/js/atlt-data-share-setting.js',
                ['jquery'],
                ATLT_VERSION,
                true
            );

            wp_localize_script(
                'atlt-dashboard-script',
                'atltDashboard',
                [
                    'nonce'           => wp_create_nonce('atlt_dashboard_nonce'),
                    'ajax_url'        => admin_url('admin-ajax.php'),
                    'allowed_plugins' => ATLT_Plugin_Installer::get_allowed_plugins(),
                ]
            );
        }

        if ($page === 'loco-atlt-dashboard') {
                // Chrome AI Setup Framework
                wp_enqueue_style( 'cais-framework-style', ATLT_URL . 'admin/chrome-ai-setup/css/chrome-ai-setup-framework.css', array(), ATLT_VERSION );
                wp_enqueue_script( 'cais-framework-script', ATLT_URL . 'admin/chrome-ai-setup/js/chrome-ai-setup-framework.js', array(), ATLT_VERSION, true );
                wp_enqueue_script( 'cais-notice-script', ATLT_URL . 'admin/chrome-ai-setup/js/chrome-ai-setup-notice.js', array('jquery', 'cais-framework-script'), ATLT_VERSION, true );
                wp_enqueue_script( 'atlt-chrome-ai-notice', ATLT_URL . 'admin/atlt-dashboard/js/atlt-chrome-ai-notice.js', array( 'jquery', 'cais-framework-script', 'cais-notice-script' ), ATLT_VERSION, true );

                $atlt_provider_settings = get_option( 'atlt_dashboard_provider_toggles', array() );
                $atlt_provider_settings = is_array( $atlt_provider_settings ) ? $atlt_provider_settings : array();
                $cais_data = array(
                    'source_language' => 'en',
                    'all_languages' => array(
                        'es' => array('name' => 'Spanish'),
                        'fr' => array('name' => 'French'),
                        'de' => array('name' => 'German'),
                        'it' => array('name' => 'Italian')
                    ),
                    'chrome_icon_url' => esc_url( ATLT_URL . 'assets/images/chrome.png' ),
                    'edge_icon_url'   => esc_url( ATLT_URL . 'assets/images/edge.png' ),
                    'alternative_url' => esc_url( admin_url( 'admin.php?page=loco-atlt-dashboard' ) ),
                    'chrome_ai_bypass_api_check' => false,
                    'chrome_ai_bypass_language_check' => true,
                    'chrome_ai_bypass_browser_check' => false,
                    'chrome_ai_bypass_secure_check' => false,
                    'enabled_providers' => array(
                        ( !isset($atlt_provider_settings['chrome']) || $atlt_provider_settings['chrome'] ) ? 'chrome-built-in-ai' : '',
                        ( !isset($atlt_provider_settings['edge']) || $atlt_provider_settings['edge'] ) ? 'edge-built-in-ai' : ''
                    ),
                    'primary_btn_class' => 'atlt-dashboard-btn primary',
                    'secondary_btn_class' => 'atlt-dashboard-btn',
                    'chrome_setup_doc_url' => esc_url('https://locoaddon.com/docs/how-to-use-chrome-ai-auto-translations/?utm_source=atlt_plugin&utm_medium=inside&utm_campaign=docs&utm_content=chrome_setup'),
                    'edge_setup_doc_url' => esc_url('https://locoaddon.com/docs/auto-translate-via-microsoft-edge-ai/?utm_source=atlt_plugin&utm_medium=inside&utm_campaign=docs&utm_content=edge_ai_setup'),
                    'texts' => array(
                        'cardTitle' => esc_html__( 'Chrome AI Setup', 'automatic-translator-addon-for-loco-translate' ),
                        'cardDescription' => esc_html__( 'Free on-device translation.', 'automatic-translator-addon-for-loco-translate' ),
                        'statusChecking' => esc_html__( 'Checking your browser…', 'automatic-translator-addon-for-loco-translate' ),
                        'statusCheckingDesc' => esc_html__( 'Give us a second while we detect Chrome AI support.', 'automatic-translator-addon-for-loco-translate' ),
                        'statusReady' => esc_html__( 'Chrome AI is Ready', 'automatic-translator-addon-for-loco-translate' ),
                        'statusReadyDesc' => esc_html__( 'On-device translation is set up. No API key, no cost.', 'automatic-translator-addon-for-loco-translate' ),
                        'statusDownloadable' => esc_html__( 'Language pack required', 'automatic-translator-addon-for-loco-translate' ),
                        'statusDownloadableDesc' => esc_html__( 'Add the target translation language in your browser settings to download the translation model.', 'automatic-translator-addon-for-loco-translate' ),
                        'statusDownloading' => esc_html__( 'Downloading language model…', 'automatic-translator-addon-for-loco-translate' ),
                        'statusDownloadingDesc' => esc_html__( 'Keep this tab open. This happens once.', 'automatic-translator-addon-for-loco-translate' ),
                        'statusError' => esc_html__( 'Chrome AI is currently unavailable', 'automatic-translator-addon-for-loco-translate' ),
                        'statusErrorDesc' => esc_html__( 'Something blocked the check. See advanced steps or use alternative options.', 'automatic-translator-addon-for-loco-translate' ),
                        'statusHttpError' => esc_html__( 'Chrome AI needs a secure (HTTPS) connection', 'automatic-translator-addon-for-loco-translate' ),
                        'statusHttpErrorDesc' => esc_html__( 'Serving wp-admin over HTTP prevents Chrome AI from launching. Serve pages over HTTPS or use an alternative engine.', 'automatic-translator-addon-for-loco-translate' ),
                        'btnEnable' => esc_html__( 'Enable Chrome AI', 'automatic-translator-addon-for-loco-translate' ),
                        'btnRetry' => esc_html__( 'Retry', 'automatic-translator-addon-for-loco-translate' ),
                        'btnAlternative' => esc_html__( 'Use Another Provider', 'automatic-translator-addon-for-loco-translate' ),
                        'previewTitle' => esc_html__( 'Try a real translation', 'automatic-translator-addon-for-loco-translate' ),
                        'previewDesc' => esc_html__( 'Type anything and see the exact on-device result — no page needed.', 'automatic-translator-addon-for-loco-translate' ),
                        'previewInputLabel' => esc_html__( 'Your text', 'automatic-translator-addon-for-loco-translate' ),
                        'previewOutputLabel' => esc_html__( 'Translation', 'automatic-translator-addon-for-loco-translate' ),
                        'previewPlaceholder' => esc_html__( 'Type or paste text to translate…', 'automatic-translator-addon-for-loco-translate' ),
                        'previewOutPlaceholder' => esc_html__( 'Translation will appear here.', 'automatic-translator-addon-for-loco-translate' ),
                        'btnTranslate' => esc_html__( 'Translate preview', 'automatic-translator-addon-for-loco-translate' ),
                        'translatingText' => esc_html__( 'Translating…', 'automatic-translator-addon-for-loco-translate' ),
                        'translationDone' => esc_html__( 'Done in {ms} ms · on-device · no data left your browser', 'automatic-translator-addon-for-loco-translate' ),
                        'translationFailed' => esc_html__( '✗ Translation failed. This pair may need its own model, or see advanced steps below.', 'automatic-translator-addon-for-loco-translate' ),
                        'advancedTitle' => esc_html__( 'Still not working? Advanced steps', 'automatic-translator-addon-for-loco-translate' ),
                        'advancedBrowserRequirements' => esc_html__( 'Chrome AI translation needs Chrome or Edge on desktop (version 138+). It doesn’t run on mobile phones or tablets.', 'automatic-translator-addon-for-loco-translate' ),
                        'openSetupGuide' => esc_html__( 'Open Official Setup Guide →', 'automatic-translator-addon-for-loco-translate' )
                    )
                );
                wp_localize_script( 'atlt-chrome-ai-notice', 'caisNoticeData', $cais_data );
        }

        // Keep existing editor page scripts
        if ($this->is_loco_file_editor()) {
            $provider_toggles = get_option('atlt_dashboard_provider_toggles', []);
            $provider_toggles = is_array($provider_toggles) ? $provider_toggles : [];
            $yandex_enabled = ! isset($provider_toggles['yandex']) || $provider_toggles['yandex'] !== false;

            wp_register_script('loco-addon-custom', ATLT_URL . 'assets/js/custom.min.js', ['loco-translate-admin'], ATLT_VERSION, true);
            wp_register_style(
                'loco-addon-custom-css',
                ATLT_URL . 'assets/css/custom.min.css',
                null,
                ATLT_VERSION,
                'all'
            );

            wp_enqueue_script('loco-addon-custom');
            if ($yandex_enabled) {
                wp_register_script('atlt-yandex-widget', ATLT_URL . 'assets/js/widget.js', ['loco-addon-custom'], ATLT_VERSION, true);
                wp_localize_script(
                    'atlt-yandex-widget',
                    'atltYandexWidgetConfig',
                    [
                        'widgetId'    => 'ytWidget',
                        'pageLang'    => 'en',
                        'widgetTheme' => 'light',
                        'autoMode'    => 'false',
                    ]
                );
                wp_enqueue_script('atlt-yandex-widget');
            }

            if (($provider_toggles['chrome'] ?? true) !== false || ($provider_toggles['edge'] ?? true) !== false) {
                wp_enqueue_script('atlt-chrome-ai-translator-for-loco', ATLT_URL . 'assets/js/providers/chrome/chrome-ai-translator.js', ['loco-addon-custom', 'jquery-ui-dialog'], ATLT_VERSION . '.' . filemtime(ATLT_PATH . 'assets/js/providers/chrome/chrome-ai-translator.js'), true);
            }
            wp_enqueue_style('loco-addon-custom-css');


            $extraData['ajax_url']         = admin_url('admin-ajax.php');
            $extraData['nonce']            = wp_create_nonce('loco-addon-nonces');
            $extraData['ATLT_URL']         = ATLT_URL;
            $extraData['preloader_path']   = 'preloader.gif';
            $extraData['gt_preview']       = 'google.png';
            $extraData['dpl_preview']      = 'deepl.png';
            $extraData['yt_preview']       = 'yandex.png';
            $extraData['chatGPT_preview']  = 'chatgpt.png';
            $extraData['geminiAI_preview'] = 'gemini.png';
            $extraData['chromeAi_preview'] = 'chrome.png';
            $extraData['edgeAi_preview'] = 'edge.png';
            $extraData['document_preview'] = 'document.svg';
            $extraData['openai_preview']   = 'openai.png';
            $extraData['ollama_preview']   = 'ollama.svg';
            $extraData['error_preview']    = 'error-icon.svg';
            $extraData['extra_class']      = is_rtl() ? 'atlt-rtl' : '';
            $extraData['atlt_dashboard_provider_toggles'] = get_option('atlt_dashboard_provider_toggles', []);
            $extraData['loco_settings_url'] = admin_url('admin.php?page=loco-config&action=apis');
            wp_localize_script('loco-addon-custom', 'extradata', $extraData);

            // copy object
            wp_add_inline_script(
                'loco-translate-admin',
                'var returnedTarget = JSON.parse(JSON.stringify(window.loco));
                window.locoConf=returnedTarget;'
            );
        }
    }
}
