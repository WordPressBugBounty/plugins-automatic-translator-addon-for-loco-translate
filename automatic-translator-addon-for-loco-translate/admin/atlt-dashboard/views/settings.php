<?php
    if ( ! defined( 'ABSPATH' ) ) {
        exit;
    }

    $atlt_text_domain = 'automatic-translator-addon-for-loco-translate';
    $atlt_settings_error_message   = '';
    $atlt_settings_success_message = '';


    // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce is checked in guarded POST branch below.
    $atlt_post_action = isset($_POST['action']) ? sanitize_key(wp_unslash($_POST['action'])) : '';
    $atlt_request_method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper(sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD']))) : '';
    if ($atlt_request_method === 'POST' && $atlt_post_action === 'atlt_save_dashboard_settings') {
        if (! current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to manage settings.', 'automatic-translator-addon-for-loco-translate'));
        }

        check_admin_referer('atlt_save_dashboard_settings', 'atlt_settings_nonce');

        $atlt_did_save_any_setting      = false;

        if (get_option('cpfm_opt_in_choice_cool_translations')) {
            $atlt_feedback_previous = get_option('atlt_feedback_opt_in', 'no');
            $atlt_feedback_opt_in   = isset($_POST['atlt-dashboard-feedback-checkbox']) ? 'yes' : 'no';
            update_option('atlt_feedback_opt_in', $atlt_feedback_opt_in);
            if ($atlt_feedback_previous !== $atlt_feedback_opt_in) {
                $atlt_did_save_any_setting = true;
            }

            if ($atlt_feedback_opt_in === 'no' && wp_next_scheduled('atlt_extra_data_update')) {
                wp_clear_scheduled_hook('atlt_extra_data_update');
            }

            if ($atlt_feedback_opt_in === 'yes' && ! wp_next_scheduled('atlt_extra_data_update')) {
                wp_schedule_event(time(), 'every_30_days', 'atlt_extra_data_update');
                if (class_exists('ATLT_cronjob')) {
                    ATLT_cronjob::atlt_send_data();
                }
            }
        }

        if ($atlt_settings_error_message === '' && $atlt_settings_success_message === '' && $atlt_did_save_any_setting) {
            $atlt_settings_success_message = __('Settings saved successfully.', 'automatic-translator-addon-for-loco-translate');
        }

    }
?>
    
    <div class="atlt-dashboard-settings">
        <div class="atlt-dashboard-settings-container">
            <?php
            if ( $atlt_settings_error_message !== '' ) {
                ?>
                <div class="notice notice-error is-dismissible">
                    <p><?php echo esc_html($atlt_settings_error_message); ?></p>
                </div>
                <?php
            }
            if ( $atlt_settings_success_message !== '' ) {
                ?>
                <div class="notice notice-success is-dismissible">
                    <p><?php echo esc_html($atlt_settings_success_message); ?></p>
                </div>
                <?php
            }
            ?>
            <div class="header">
                
                <h1><?php 
                esc_html_e('LocoAI Settings', 'automatic-translator-addon-for-loco-translate'); ?></h1>
            </div>

            <?php $atlt_browser_toggles = get_option('atlt_dashboard_provider_toggles', []); ?>
            <?php $atlt_browser_toggles = is_array($atlt_browser_toggles) ? $atlt_browser_toggles : []; ?>
            <?php if (($atlt_browser_toggles['chrome'] ?? true) !== false || ($atlt_browser_toggles['edge'] ?? true) !== false) : ?>
                <div class="atlt-dashboard-chrome-ai-settings"><div id="cais-chrome-setup-container"></div></div>
            <?php endif; ?>
            <div class="atlt-dashboard-api-settings-container">
                <div class="atlt-dashboard-api-settings">
                    <form method="post" action="">
                        <div class="atlt-dashboard-api-settings-form">
                        <?php wp_nonce_field('atlt_save_dashboard_settings', 'atlt_settings_nonce'); ?>
                        <input type="hidden" name="action" value="atlt_save_dashboard_settings">

                        <?php
                             // Define all API-related settings in a single configuration array
                            $atlt_api_settings = [
                                'openai' => [
                                    'name' => 'OpenAI',
                                    'doc_url' => 'https://locoaddon.com/docs/how-to-generate-open-api-key/?utm_source=atlt_plugin&utm_medium=inside&utm_campaign=docs&utm_content=open_api_key',
                                    'placeholder' => 'xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx',
                                    'is_pro' => true,
                                    'enabled' => true
                                ],
                                'gemini' => [
                                    'name' => 'Gemini AI',
                                    'doc_url' => 'https://locoaddon.com/docs/how-to-generate-google-gemini-api-key/?utm_source=atlt_plugin&utm_medium=inside&utm_campaign=docs&utm_content=gemini_api_key',
                                    'placeholder' => 'xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx',
                                    'is_pro' => true,
                                    'enabled' => true
                                ],
                                'ollama' => [
                                    'name' => 'Ollama Cloud',
                                    'doc_url' => 'https://locoaddon.com/docs/how-to-generate-ollama-cloud-api-key/?utm_source=atlt_plugin&utm_medium=inside&utm_campaign=docs&utm_content=ollama_api_key',
                                    'placeholder' => 'xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx',
                                    'is_pro' => true,
                                    'enabled' => true
                                ],
                                'deepl' => [
                                    'name' => 'DeepL',
                                    'doc_url' => 'https://locoaddon.com/docs/generate-deepl-api-key-loco-ai/?utm_source=atlt_plugin&utm_medium=inside&utm_campaign=docs&utm_content=deepl_api_key',
                                    'placeholder' => 'xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx',
                                    'is_pro' => true,
                                    'enabled' => true
                                ],
                            ];

                        foreach ($atlt_api_settings as $atlt_key => $atlt_settings):
                            $atlt_disable_api_input = ! empty($atlt_settings['is_pro']);
                        ?>
                            <label for="<?php echo esc_attr($atlt_key); ?>-api">
                                <?php 
                                
                                
                                echo wp_kses(
                                    sprintf(
                                        /* translators: %1$s: API provider name like OpenAI or Gemini, %2$s: Pro link */
                                        __( 'Add %1$s API key %2$s', 'automatic-translator-addon-for-loco-translate' ),
                                        esc_html( $atlt_settings['name'] ),
                                        ! empty( $atlt_settings['is_pro'] )
                                            ? '(<a href="' . esc_url( 'https://locoaddon.com/pricing/?utm_source=atlt_plugin&utm_medium=inside&utm_campaign=get_pro&utm_content=api_key' ) . '" target="_blank" rel="noopener noreferrer">' .
                                                esc_html__( 'Pro', 'automatic-translator-addon-for-loco-translate' ) .
                                              '</a>)'
                                            : ''
                                    ),
                                    array(
                                        'a' => array(
                                            'href'   => array(),
                                            'target' => array(),
                                            'rel'    => array(),
                                        ),
                                    )
                                );
                                ?>
                            </label>
                            <div class="input-group">
                                <input 
                                    type="text" 
                                    id="<?php echo esc_attr($atlt_key); ?>-api" 
                                    name="<?php echo isset($atlt_settings['input_name']) ? esc_attr($atlt_settings['input_name']) : ''; ?>"
                                    value="<?php echo isset($atlt_settings['value']) ? esc_attr($atlt_settings['value']) : ''; ?>"
                                    placeholder="<?php echo esc_attr($atlt_settings['placeholder']); ?>" 
                                    <?php if ( $atlt_disable_api_input ) { ?>
                                        disabled
                                    <?php } ?>
                                >
                            </div>
                            <?php
                            echo wp_kses(
                                sprintf(
                                     /* translators: %1$s: Click Here link, %2$s: API provider name like OpenAI or Gemini */  __('%1$s to See How to Generate %2$s API Key', 'automatic-translator-addon-for-loco-translate'),
                                    '<a href="' . esc_url($atlt_settings['doc_url']) . '" target="_blank" rel="noopener noreferrer">' . 
                                    esc_html__('Click Here', 'automatic-translator-addon-for-loco-translate') . '</a>',
                                    esc_html($atlt_settings['name'])
                                ),
                                array(
                                    'a' => array(
                                        'href' => array(),
                                        'target' => array(),
                                        'rel' => array(),
                                    ),
                                )
                            );
                        endforeach; ?>
                            <label for="atlt_context_aware" class="api-settings-label">
                                <?php
                                echo wp_kses(
                                    sprintf(
                                        /* translators: %s: Pro link */
                                        __( 'Translation Context & Tone (%s)', 'automatic-translator-addon-for-loco-translate' ),
                                        '<a href="' . esc_url( 'https://locoaddon.com/pricing/?utm_source=atlt_plugin&utm_medium=inside&utm_campaign=get_pro&utm_content=context_aware' ) . '" target="_blank" rel="noopener noreferrer">' .
                                        esc_html__( 'Pro', 'automatic-translator-addon-for-loco-translate' ) .
                                        '</a>'
                                    ),
                                    array(
                                        'a' => array(
                                            'href'   => array(),
                                            'target' => array(),
                                            'rel'    => array(),
                                        ),
                                    )
                                );
                                ?>
                            </label>
                            <textarea
                                id="atlt_context_aware"
                                name="atlt_context_aware"
                                class="atlt-context-aware-textarea"
                                placeholder="<?php
                                echo esc_attr__('Add your business context, tone, and audience details so translations match your brand voice and improve accuracy.', 'automatic-translator-addon-for-loco-translate');
                                ?>"
                                rows="6"
                                disabled
                            ></textarea>
                            <p class="api-settings-description" style="margin-block: 5px;">
                            <?php
                                esc_html_e('Example: We run a business website. Keep the tone simple and professional. Audience includes customers and business users. Focus on keywords like services, pricing, and solutions.', 'automatic-translator-addon-for-loco-translate');
                                ?>
                            </p>
                        </div>
                        <!-- Feedback Opt-In -->
                        <?php if (get_option('cpfm_opt_in_choice_cool_translations')) : ?>
                              
                              <div class="atlt-dashboard-feedback-container">
                                  <div class="feedback-row">
                                      <input type="checkbox" 
                                          id="atlt-dashboard-feedback-checkbox" 
                                          name="atlt-dashboard-feedback-checkbox"
                                          <?php checked(get_option('atlt_feedback_opt_in'), 'yes'); ?>>
                                      <p><?php 
                                      esc_html_e('Help us make this plugin more compatible with your site by sharing non-sensitive site data.', 'automatic-translator-addon-for-loco-translate'); ?></p><a href="#" class="atlt-see-terms">[See terms]</a>
                                      
                                  </div>
                                  <div id="termsBox" style="display: none;padding-left: 20px; margin-top: 10px; font-size: 12px; color: #999;">
                                          <p><?php 
                                          echo esc_html__("Opt in to receive email updates about security improvements, new features, helpful tutorials, and occasional special offers. We'll collect: ", 'automatic-translator-addon-for-loco-translate'); ?><a href="<?php echo esc_url('https://my.coolplugins.net/terms/usage-tracking/'); ?>" target="_blank" rel="noopener noreferrer"><?php 
                                          esc_html_e('Click here', 'automatic-translator-addon-for-loco-translate'); ?></a></p>
                                          <ul style="list-style-type:auto;">
                                              <li><?php 
                                              esc_html_e('Your website home URL and WordPress admin email.', 'automatic-translator-addon-for-loco-translate'); ?></li>
                                              <li><?php 
                                              esc_html_e('To check plugin compatibility, we will collect the following: list of active plugins and themes, server type, MySQL version, WordPress version, memory limit, site language and database prefix.', 'automatic-translator-addon-for-loco-translate'); ?></li>
                                          </ul>
                                  </div>
                              </div>
                        <?php endif; ?>
                        <div class="atlt-dashboard-save-btn-container">
                        <button type="submit" class="button button-primary"><?php 
                        esc_html_e('Save', 'automatic-translator-addon-for-loco-translate'); ?></button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
