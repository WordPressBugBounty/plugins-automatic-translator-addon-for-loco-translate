<?php

if(!defined('ABSPATH')){
    exit;
}

if(!class_exists('Atlt_Dashboard')){
    class Atlt_Dashboard{

        /**
         * Init
         * @var object
         */
        private static $init;

        private static $cpt_dashboard_data = null;

        private static function get_cpt_dashboard_data() {
            if (self::$cpt_dashboard_data === null) {
                self::$cpt_dashboard_data = get_option('cpt_dashboard_data', array());
            }
            return self::$cpt_dashboard_data;
        }

        private static function update_cpt_dashboard_data($data) {
            self::$cpt_dashboard_data = $data;
            update_option('cpt_dashboard_data', $data, false);
        }

        /**
         * Instance
         * @return object
         */
        public static function instance(){
            if(!isset(self::$init)){
                self::$init = new self();
            }
            return self::$init;
        }

        public function __construct(){
        }

        /**
         * Store options
         * @param string $plugin_name
         * @param string $prefix
         * @param array $data
         * @return void
         */
        public static function store_options($prefix='', $unique_key='', $old_data='update', array $data = array()){
            if(!empty($prefix) && isset($data['string_count']) && isset($data['character_count'])){
                $prefix = sanitize_key($prefix);
                $atlt_all_data = self::get_cpt_dashboard_data();
                
                if(isset($atlt_all_data[$prefix])){
                    $data_update = false;
                    foreach($atlt_all_data[$prefix] as $key => $translate_data){
                        if(!empty($unique_key) && isset($translate_data[$unique_key]) && 
                        sanitize_text_field($translate_data[$unique_key]) === sanitize_text_field($data[$unique_key]) && 
                        sanitize_text_field($translate_data['service_provider']) === sanitize_text_field($data['service_provider']) &&
                        sanitize_text_field($translate_data['target_language']) === sanitize_text_field($data['target_language']) &&
                        sanitize_text_field($translate_data['source_language']) === sanitize_text_field($data['source_language'])
                        ){
                            
                            if($old_data=='update'){
                                $data['string_count'] = absint($data['string_count']) + absint($translate_data['string_count']);
                                $data['character_count'] = absint($data['character_count']) + absint($translate_data['character_count']);
                                $data['time_taken'] = absint($data['time_taken']) + absint($translate_data['time_taken']);
                            }
                            
                            foreach($data as $id => $value){
                                $atlt_all_data[$prefix][$key][sanitize_key($id)] = sanitize_text_field($value);
                            }
                            $data_update = true;
                        }
                    }

                    if(!$data_update){
                        $atlt_all_data[$prefix][] = array_map('sanitize_text_field', $data);
                    }
                }else{
                    $atlt_all_data[$prefix][] = array_map('sanitize_text_field', $data);
                }

                self::update_cpt_dashboard_data($atlt_all_data);
            }
        }

        /**
         * Get translation data
         * @param string $prefix
         * @return array
         */
        public static function get_translation_data($prefix, $key_exists=array()){
            $prefix = sanitize_key($prefix);
            $atlt_all_data = self::get_cpt_dashboard_data();
            $data = array();

            if(isset($atlt_all_data[$prefix])){
                $total_string_count = 0;
                $total_character_count = 0;

                foreach($atlt_all_data[$prefix] as $key => $value){

                    $continue=false;
                    foreach($key_exists as $key_exists_key => $key_exists_value){
                        if(!isset($value[$key_exists_key]) || (isset($value[$key_exists_key]) && $value[$key_exists_key] !== $key_exists_value)){
                            $continue=true;
                            break;
                        }
                    }

                    if($continue){
                        continue;
                    }

                    $total_string_count += isset($value['string_count']) ? absint($value['string_count']) : 0;
                    $total_character_count += isset($value['character_count']) ? absint($value['character_count']) : 0;
                }

                $data = array(
                    'prefix' => $prefix,
                    'data' => array_map(function($item) {
                        return array_map('sanitize_text_field', $item);
                    }, $atlt_all_data[$prefix]),
                    'total_string_count' => $total_string_count,
                    'total_character_count' => $total_character_count,
                );
            }else{
                $data = array(
                    'prefix' => $prefix,
                    'total_string_count' => 0,
                    'total_character_count' => 0,
                );
            }

            return $data;
        }

        /**
         * Render the dashboard footer on all admin tabs.
         */
        public static function render_footer() {
            $file_prefix  = 'admin/atlt-dashboard/views/';
            $footer_file  = ATLT_PATH . $file_prefix . 'footer.php';
            $real_footer_path   = realpath($footer_file);
            $expected_base_path = realpath(ATLT_PATH . $file_prefix);

            if (
                $real_footer_path &&
                $expected_base_path &&
                strpos($real_footer_path, $expected_base_path) === 0 &&
                file_exists($footer_file)
            ) {
                require_once $footer_file;
            }
        }

        /**
         * Deprecated: the review ask now lives in the shared CPFM framework
         * (admin/cpfm-feedback). Kept as a no-op so an older sibling copy that
         * still calls it never fatals.
         *
         * @deprecated Use CPFM_Review::cpfm_register() instead.
         * @param string $prefix      Unused.
         * @param string $plugin_name Unused.
         * @param string $url         Unused.
         * @return void
         */
        public static function review_notice($prefix = '', $plugin_name = '', $url = ''){
        }
    }
}
