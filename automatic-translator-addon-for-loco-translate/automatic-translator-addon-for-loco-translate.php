<?php
/*
Plugin Name: LocoAI – Auto Translate for Loco Translate
Description: Auto translation addon for Loco Translate – translate plugin & theme strings using Yandex Translate and Chrome/Edge built-in AI.
Version: 2.8.1
License: GPL2
Text Domain: automatic-translator-addon-for-loco-translate
Author: Cool Plugins
Requires Plugins: loco-translate
Domain Path: /languages
Author URI: https://coolplugins.net/?utm_source=atlt_plugin&utm_medium=inside&utm_campaign=author_page&utm_content=plugins_list
*/

    if (! defined('ABSPATH')) {
    exit; // Exit if accessed directly
    }

    define('ATLT_FILE', __FILE__);
    define('ATLT_URL', plugin_dir_url(ATLT_FILE));
    define('ATLT_PATH', plugin_dir_path(ATLT_FILE));
    define('ATLT_VERSION', '2.8.1');
    ! defined('ATLT_FEEDBACK_API') && define('ATLT_FEEDBACK_API', "https://feedback.coolplugins.net/");

    /**
     * @package LocoAI – Auto Translate for Loco Translate
     * @version 2.5.1
     */

    if (! class_exists('LocoAutoTranslateAddon')) {

    /** Singleton ************************************/
    final class LocoAutoTranslateAddon
    {

        /**
         * @var LocoAutoTranslateAddon The one true LocoAutoTranslateAddon
         */
        private static $instance;

        /**
         * Main LocoAutoTranslateAddon Instance.
         *
         * Insures that only one instance of LocoAutoTranslateAddon exists in memory at any one
         * time. Also prevents needing to define globals all over the place.
         */
        public static function get_instance()
        {
            if (null === self::$instance) {
                self::$instance = new self();

                // register activation/deactivation hooks
                self::$instance->register();
            }

            return self::$instance;
        }

        /**
         * Constructor.
         */
        public function __construct()
        {

            // Register CPFM review ask, deactivation feedback and opt-in notice.
            add_action('init', [$this, 'register_cpfm_notices'], 999);

            // Boot the CPFM usage cron (unconditional so wp-cron.php can run it).
            $this->init_cpfm_cron();

            // Add CPT Dashboard initialization
            if (! class_exists('Atlt_Dashboard')) {
                require_once ATLT_PATH . 'admin/cpt_dashboard/cpt_dashboard.php';
                Atlt_Dashboard::instance();
            }

            add_action('plugins_loaded', [$this, 'atlt_include_files']);
        }

        /**
         * Registers our plugin lifecycle hooks.
         */
        public static function register()
        {
            $thisPlugin = self::$instance;
            register_activation_hook(ATLT_FILE, [$thisPlugin, 'atlt_activate']);
            register_deactivation_hook(ATLT_FILE, [$thisPlugin, 'atlt_deactivate']);
        }

        /**
         * Register CPFM review ask, deactivation feedback and usage-data opt-in notice.
         *
         * @since 2.8.1
         * @return void
         */
        public function register_cpfm_notices()
        {
            if (! is_admin() || ! function_exists('loco_plugin_self')) {
                return;
            }

            static $registered = false;
            if ($registered) {
                return;
            }
            $registered = true;

            $loader = ATLT_PATH . 'admin/cpfm-feedback/class-cpfm-loader.php';
            if (! file_exists($loader)) {
                return;
            }

            require_once $loader;
            if (class_exists('CPFM_Loader')) {
                CPFM_Loader::load();
            }

            $name = 'LocoAI – Auto Translate for Loco Translate';
            $page = 'loco-atlt-dashboard';

            $dashboard_screens = [
                'loco-translate_page_' . $page,
                'loco_page_' . $page,
            ];

            // Same conditions as the legacy review notice (Pro owns it while active).
            if (class_exists('CPFM_Review') && ! defined('ATLT_PRO_VERSION') && $this->atlt_review_is_eligible()) {
                CPFM_Review::cpfm_register(
                    [
                        'id'          => 'atlt',
                        'plugin_file' => ATLT_FILE,
                        'plugin_name' => $name,
                        'review_url'  => 'https://wordpress.org/support/plugin/automatic-translator-addon-for-loco-translate/reviews/#new-post',
                        'capability'  => 'activate_plugins',
                        'quiet_days'  => 0,
                        'own_screens' => $dashboard_screens,
                        // Eligibility (50K translated characters) is checked before registering.
                        'trigger'     => [
                            'type'  => 'install_age',
                            'hours' => 0,
                        ],
                        'notice'      => [
                            'enabled'        => true,
                            'template'       => 'two_step',
                            'screens'        => ['plugins'],
                            'inline_screens' => [],
                            'defer_screens'  => [],
                        ],
                        'row'         => ['enabled' => true],
                        'legacy'      => [
                            'done_options'  => [
                                'atlt-already-rated'          => ['yes', 'done', 'dismissed'],
                                'atlt-ratingDiv'              => ['yes', 'done', 'dismissed'],
                                'cpt_review_notice_dismissed' => ['in_key' => 'atlt'],
                            ],
                            'install_dates' => ['atlt-install-date', 'atlt-installDate'],
                        ],
                        'i18n'        => [
                            'like_question' => sprintf(
                                /* translators: %s: plugin name. */
                                __('Do you like the %s plugin?', 'automatic-translator-addon-for-loco-translate'),
                                $name
                            ),
                            'yes_button'    => __('Yes, I like it', 'automatic-translator-addon-for-loco-translate'),
                            'dismiss_link'  => __('Not good, dismiss', 'automatic-translator-addon-for-loco-translate'),
                            'later_link'    => __('Ask me later', 'automatic-translator-addon-for-loco-translate'),
                            'thanks_line'   => __('That is great to hear! A quick review on WordPress.org would really help us.', 'automatic-translator-addon-for-loco-translate'),
                            'submit_button' => __('Submit review', 'automatic-translator-addon-for-loco-translate'),
                            'no_link'       => __('I do not like it, dismiss', 'automatic-translator-addon-for-loco-translate'),
                            'row_question'  => __('Do you like this plugin?', 'automatic-translator-addon-for-loco-translate'),
                            'inline_title'  => sprintf(
                                /* translators: %s: plugin name. */
                                __('Enjoying %s?', 'automatic-translator-addon-for-loco-translate'),
                                $name
                            ),
                            'inline_text'   => __('A short review helps other site owners find it.', 'automatic-translator-addon-for-loco-translate'),
                            'close_label'   => __('Close', 'automatic-translator-addon-for-loco-translate'),
                        ],
                    ]
                );
            }

            if (class_exists('CPFM_Deactivation_Feedback')) {
                CPFM_Deactivation_Feedback::cpfm_register(
                    [
                        'id'                     => 'atlt',
                        'slug'                   => 'automatic-translator-addon-for-loco-translate',
                        'plugin_name'            => $name,
                        'version'                => ATLT_VERSION,
                        'api'                    => ATLT_FEEDBACK_API,
                        // Keep the legacy key + install-date option so site_id stays stable on the feedback server.
                        'site_key'               => '8',
                        'install_date_option'    => 'atlt-install-date',
                        'initial_version_option' => 'atlt_initial_save_version',
                        'reasons'                => [
                            'not_working'  => [
                                'title'       => __("The plugin isn't working", 'automatic-translator-addon-for-loco-translate'),
                                'placeholder' => __('Which problem did you run into? We read every reply.', 'automatic-translator-addon-for-loco-translate'),
                            ],
                            'not_expected' => [
                                'title'       => __("It didn't do what I expected", 'automatic-translator-addon-for-loco-translate'),
                                'placeholder' => __('What were you hoping it would do?', 'automatic-translator-addon-for-loco-translate'),
                            ],
                            'found_better' => [
                                'title'       => __('I found a better plugin', 'automatic-translator-addon-for-loco-translate'),
                                'placeholder' => __('Mind sharing which one?', 'automatic-translator-addon-for-loco-translate'),
                            ],
                            'temporary'    => [
                                'title'       => __("It's a temporary deactivation", 'automatic-translator-addon-for-loco-translate'),
                                'placeholder' => '',
                            ],
                            'other'        => [
                                'title'       => __('Another reason', 'automatic-translator-addon-for-loco-translate'),
                                'placeholder' => __('Please tell us more', 'automatic-translator-addon-for-loco-translate'),
                            ],
                        ],
                        'i18n'                   => [
                            'title'        => __('Before you go…', 'automatic-translator-addon-for-loco-translate'),
                            /* translators: %s: plugin name (bold). */
                            'intro'        => __('What made you deactivate %s? Your answer helps us fix it.', 'automatic-translator-addon-for-loco-translate'),
                            'submit'       => __('Submit & Deactivate', 'automatic-translator-addon-for-loco-translate'),
                            'skip'         => __('Skip & Deactivate', 'automatic-translator-addon-for-loco-translate'),
                            'deactivating' => __('Deactivating…', 'automatic-translator-addon-for-loco-translate'),
                            'pick_reason'  => __('Please choose a reason.', 'automatic-translator-addon-for-loco-translate'),
                            'close_label'  => __('Close', 'automatic-translator-addon-for-loco-translate'),
                            /* translators: %s: company name. */
                            'byline'       => __('A plugin by %s', 'automatic-translator-addon-for-loco-translate'),
                            'consent'      => __('Submitting shares your reason plus your site URL, admin email and basic environment details (PHP, WordPress, active plugins). Skip & Deactivate sends nothing.', 'automatic-translator-addon-for-loco-translate'),
                        ],
                    ]
                );
            }

            // Register the "Help Improve Plugins" opt-in popup.
            if (class_exists('CPFM_Feedback_Notice')) {
                CPFM_Feedback_Notice::cpfm_register_notice(
                    'cool_translations',
                    [
                        'title'          => __('Translation Plugins by Cool Plugins', 'automatic-translator-addon-for-loco-translate'),
                        'message'        => __('Help us make this plugin more compatible with your site by sharing non-sensitive site data.', 'automatic-translator-addon-for-loco-translate'),
                        'plugin_name'    => 'atlt',
                        'pages'          => [$page],
                        'always_show_on' => [$page],
                        'i18n'           => [
                            'panel_title' => __('Help Improve Plugins', 'automatic-translator-addon-for-loco-translate'),
                            'yes_label'   => __("Yes, it's OK", 'automatic-translator-addon-for-loco-translate'),
                            'no_label'    => __('No, Thanks', 'automatic-translator-addon-for-loco-translate'),
                            'more_info'   => __('More info', 'automatic-translator-addon-for-loco-translate'),
                        ],
                    ]
                );

                add_action('cpfm_after_opt_in_atlt', [$this, 'atlt_cpfm_after_opt_in'], 10, 0);
                add_action('cpfm_after_opt_out_atlt', [$this, 'atlt_cpfm_after_opt_out'], 10, 0);
            }

            // Keep the review ask off the plugin's own dashboard.
            add_action('admin_notices', [$this, 'atlt_cpfm_hide_review_on_dashboard'], 0);
        }

        /**
         * Legacy review-notice conditions: not rated, not dismissed, 50K+ characters translated.
         *
         * @since 2.8.1
         * @return bool
         */
        private function atlt_review_is_eligible()
        {
            if ('yes' === get_option('atlt-already-rated', 'no')) {
                return false;
            }

            $dismissed = get_option('cpt_review_notice_dismissed', []);
            if (is_array($dismissed) && ! empty($dismissed['atlt'])) {
                return false;
            }

            if (! class_exists('Atlt_Dashboard')) {
                return false;
            }

            $data = Atlt_Dashboard::get_translation_data('atlt');
            $chars = is_array($data) && isset($data['total_character_count']) ? absint($data['total_character_count']) : 0;

            return $chars >= 50000;
        }

        /**
         * Schedule the usage cron once the user opts in.
         *
         * @since 2.8.1
         * @return void
         */
        public function atlt_cpfm_after_opt_in()
        {
            update_option('atlt_feedback_opt_in', 'yes');
            if (class_exists('CPFM_Usage_Cron')) {
                CPFM_Usage_Cron::cpfm_schedule_event('atlt_extra_data_update');
            }
        }

        /**
         * Clear the usage cron once the user opts out.
         *
         * @since 2.8.1
         * @return void
         */
        public function atlt_cpfm_after_opt_out()
        {
            update_option('atlt_feedback_opt_in', 'no');
            wp_clear_scheduled_hook('atlt_extra_data_update');
        }

        /**
         * Remove the CPFM review notice on the plugin's own dashboard screen.
         *
         * @since 2.8.1
         * @return void
         */
        public function atlt_cpfm_hide_review_on_dashboard()
        {
            $screen = function_exists('get_current_screen') ? get_current_screen() : null;
            if (! $screen || empty($screen->id)) {
                return;
            }
            if (false === strpos((string) $screen->id, 'loco-atlt-dashboard')) {
                return;
            }
            if (class_exists('CPFM_Review_Notice')) {
                remove_action('admin_notices', ['CPFM_Review_Notice', 'cpfm_maybe_render'], 10);
            }
        }

        /**
         * Boot and register the CPFM usage cron.
         *
         * @since 2.8.1
         * @return void
         */
        public function init_cpfm_cron()
        {
            $cron_file = ATLT_PATH . 'admin/cpfm-feedback/cron/class-cron.php';
            if (file_exists($cron_file)) {
                require_once $cron_file;
            }
            $env_file = ATLT_PATH . 'admin/cpfm-feedback/class-cpfm-environment.php';
            if (file_exists($env_file)) {
                require_once $env_file;
            }

            if (! class_exists('CPFM_Usage_Cron')) {
                return;
            }

            CPFM_Usage_Cron::cpfm_register(
                [
                    'id'                      => 'atlt',
                    'plugin_name'             => 'Loco Automatic Translate Addon',
                    'version'                 => ATLT_VERSION,
                    'api'                     => ATLT_FEEDBACK_API,
                    'cron_hook'               => 'atlt_extra_data_update',
                    'consent_override_option' => 'atlt_feedback_opt_in',
                    'consent_master_option'   => 'cpfm_opt_in_choice_cool_translations',
                    // Keep the legacy key + install-date option so site_id stays stable on the feedback server.
                    'install_date_option'     => 'atlt-install-date',
                    'initial_version_option'  => 'atlt_initial_save_version',
                    'site_key'                => '8',
                ]
            );
        }

        /**
         * Include all modular service files.
         *
         * @return void
         */
        public function atlt_include_files()
        {
            // Load and initialize service classes
            require_once ATLT_PATH . 'includes/class-atlt-installer.php';
            ATLT_Plugin_Installer::init();

            require_once ATLT_PATH . 'includes/class-atlt-provider-settings.php';
            ATLT_Provider_Settings::init();

            require_once ATLT_PATH . 'includes/class-atlt-admin-notices.php';
            ATLT_Admin_Notices::init();

            require_once ATLT_PATH . 'includes/class-atlt-assets.php';
            ATLT_Assets::init();

            require_once ATLT_PATH . 'includes/class-atlt-loco-translator.php';
            ATLT_Loco_Translator::init();

            require_once ATLT_PATH . 'includes/class-atlt-admin-dashboard.php';
            ATLT_Admin_Dashboard::init();

            require_once ATLT_PATH . 'includes/class-atlt-addons-helper.php';
        }

        /**
         * Fire actions when the plugin is activated.
         *
         * @return void
         */
        public function atlt_activate()
        {

            $active_plugins = get_option('active_plugins', []);
            if (! in_array("loco-automatic-translate-addon-pro/loco-automatic-translate-addon-pro.php", $active_plugins)) {
                add_option('atlt_do_activation_redirect', true);
            }

            update_option('atlt-version', ATLT_VERSION);
            update_option('atlt-installDate', gmdate('Y-m-d H:i:s'));
            update_option('atlt-type', 'free');

            if (! get_option('atlt-install-date')) {
                add_option('atlt-install-date', gmdate('Y-m-d h:i:s'));
            }

            if (! get_option('atlt_initial_save_version')) {
                add_option('atlt_initial_save_version', ATLT_VERSION);
            }

            if ('yes' === get_option('atlt_feedback_opt_in') && class_exists('CPFM_Usage_Cron')) {
                CPFM_Usage_Cron::cpfm_schedule_event('atlt_extra_data_update');
            }
        }

        /**
         * Clean up schedule hooks and properties on plugin deactivation.
         *
         * @return void
         */
        public function atlt_deactivate()
        {
            delete_option('atlt-version');
            delete_option('atlt-installDate');
            delete_option('atlt-type');

            wp_clear_scheduled_hook('atlt_extra_data_update');
        }

        /**
         * Throw error on object clone.
         */
        public function __clone()
        {
            _doing_it_wrong(__FUNCTION__, esc_html__('Cheatin&#8217; huh?', 'automatic-translator-addon-for-loco-translate'), '2.3');
        }

        /**
         * Disable unserializing of the class.
         */
        public function __wakeup()
        {
            _doing_it_wrong(__FUNCTION__, esc_html__('Cheatin&#8217; huh?', 'automatic-translator-addon-for-loco-translate'), '2.3');
        }

    }

    /**
     * Main instance helper to access plugin's singleton logic.
     *
     * @return LocoAutoTranslateAddon
     */
    function ATLT()
    {
        return LocoAutoTranslateAddon::get_instance();
    }
    ATLT();

}