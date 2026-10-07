<?php
/**
 * Live translation test for a configured provider and model in Loco Translate Addon.
 *
 * Translates a short sample string with the provider, model and target language
 * the user picked, and reports either the translation or a usable error.
 *
 * @package automatic-translator-addon-for-loco-translate
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'ATLT_Test_Translation' ) ) {

	/**
	 * Handles the "Test Connection" request from the Settings tab.
	 */
	class ATLT_Test_Translation {

		/**
		 * Nonce action for the test request.
		 *
		 * @var string
		 */
		const NONCE_ACTION = 'atlt_test_translation';

		/**
		 * Seconds a user must wait between two tests for the same provider.
		 *
		 * @var int
		 */
		const COOLDOWN = 5;

		/**
		 * The default sample string sent to the provider.
		 *
		 * @var string
		 */
		const SAMPLE_TEXT = 'Hello world';

		/**
		 * Longest sample the user may submit, in characters.
		 *
		 * @var int
		 */
		const MAX_SAMPLE_LENGTH = 200;

		/**
		 * Request timeout in seconds.
		 *
		 * @var int
		 */
		const TIMEOUT = 30;

		/**
		 * Singleton instance.
		 *
		 * @var ATLT_Test_Translation|null
		 */
		private static $instance = null;

		/**
		 * Get the singleton instance.
		 *
		 * @return ATLT_Test_Translation
		 */
		public static function get_instance() {
			if ( null === self::$instance ) {
				self::$instance = new self();
			}

			return self::$instance;
		}

		/**
		 * Register the AJAX handler.
		 */
		private function __construct() {
			add_action( 'wp_ajax_atlt_test_translation', array( $this, 'handle_request' ) );
		}

		/**
		 * Providers that can be tested.
		 *
		 * @return string[]
		 */
		public static function supported_providers() {
			return array( 'openai' );
		}

		/**
		 * Target languages offered in the test popup.
		 *
		 * Loco Translate has no site-wide language list, so a fixed set of common
		 * languages is offered.
		 *
		 * @return array<int, array{slug:string,name:string}>
		 */
		public static function target_languages() {
			$languages = array(
				'es'    => __( 'Spanish', 'automatic-translator-addon-for-loco-translate' ),
				'fr'    => __( 'French', 'automatic-translator-addon-for-loco-translate' ),
				'de'    => __( 'German', 'automatic-translator-addon-for-loco-translate' ),
				'it'    => __( 'Italian', 'automatic-translator-addon-for-loco-translate' ),
			);

			$list = array();
			foreach ( $languages as $slug => $name ) {
				$list[] = array(
					'slug' => $slug,
					'name' => $name,
				);
			}

			return $list;
		}

		/**
		 * Validate the request, run the translation and send the JSON response.
		 *
		 * @return void
		 */
		public function handle_request() {
			if ( ! check_ajax_referer( self::NONCE_ACTION, 'nonce', false ) ) {
				wp_send_json_error( array( 'message' => __( 'Invalid security token sent.', 'automatic-translator-addon-for-loco-translate' ) ), 403 );
			}

			if ( ! current_user_can( 'manage_options' ) ) {
				wp_send_json_error( array( 'message' => __( 'Sorry, you are not allowed to do this action.', 'automatic-translator-addon-for-loco-translate' ) ), 403 );
			}

			$provider = isset( $_POST['provider'] ) ? sanitize_key( wp_unslash( $_POST['provider'] ) ) : '';
			$model    = isset( $_POST['model'] ) ? sanitize_text_field( wp_unslash( $_POST['model'] ) ) : '';
			$target   = isset( $_POST['target_language'] ) ? sanitize_text_field( wp_unslash( $_POST['target_language'] ) ) : '';
			$sample   = isset( $_POST['text'] ) ? sanitize_textarea_field( wp_unslash( $_POST['text'] ) ) : '';

			if ( '' === trim( $sample ) ) {
				wp_send_json_error( array( 'message' => __( 'Please enter sample text to test translation.', 'automatic-translator-addon-for-loco-translate' ) ), 400 );
			}
			$sample = trim( $sample );

			if ( mb_strlen( $sample ) > self::MAX_SAMPLE_LENGTH ) {
				$sample = trim( mb_substr( $sample, 0, self::MAX_SAMPLE_LENGTH ) );
			}

			if ( ! in_array( $provider, self::supported_providers(), true ) ) {
				wp_send_json_error( array( 'message' => __( 'This provider cannot be tested.', 'automatic-translator-addon-for-loco-translate' ) ), 400 );
			}

			$language_name = '';
			foreach ( self::target_languages() as $language ) {
				if ( $language['slug'] === $target ) {
					$language_name = $language['name'];
					break;
				}
			}

			if ( '' === $language_name ) {
				wp_send_json_error( array( 'message' => __( 'Select a target language from the list.', 'automatic-translator-addon-for-loco-translate' ) ), 400 );
			}

			$api_key = class_exists( 'ATLT_Settings_Service' ) ? trim( ATLT_Settings_Service::atlt_get_saved_openai_api_key() ) : '';

			if ( '' === $api_key ) {
				wp_send_json_error( array( 'message' => __( 'Save an API key for this provider first.', 'automatic-translator-addon-for-loco-translate' ) ), 400 );
			}

			$lock_key = 'atlt_test_translation_lock_' . md5( $provider );

			if ( get_transient( $lock_key ) ) {
				wp_send_json_error(
					array(
						'message' => sprintf(
							/* translators: %d: number of seconds to wait. */
							__( 'Please wait %d seconds before testing again.', 'automatic-translator-addon-for-loco-translate' ),
							self::COOLDOWN
						),
					),
					429
				);
			}

			set_transient( $lock_key, 1, self::COOLDOWN );

			$started = microtime( true );

			$result = $this->translate_with_ai_client( $provider, $this->resolve_model( $provider, $model ), $target, $language_name, $sample, $api_key );

			if ( isset( $result['error'] ) ) {
				wp_send_json_error( $result['error'], 400 );
			}

			wp_send_json_success(
				array(
					'translation' => $result['text'],
					'source'      => $sample,
					'language'    => $language_name,
					'model'       => $result['model'],
					'ms'          => (int) round( ( microtime( true ) - $started ) * 1000 ),
				)
			);
		}

		/**
		 * Resolve the model to test with.
		 *
		 * Falls back to the saved model, then to the same default the translator uses.
		 *
		 * @param string $provider  Provider slug.
		 * @param string $requested Model id from the request.
		 * @return string Model id.
		 */
		private function resolve_model( $provider, $requested ) {
			if ( '' !== $requested ) {
				return $requested;
			}

			$saved = get_option( 'atlt_selected_' . $provider . '_model', '' );
			if ( is_string( $saved ) && '' !== trim( $saved ) ) {
				return trim( $saved );
			}

			return 'gpt-4o-mini';
		}

		/**
		 * Translate the sample with the WP AI Client.
		 *
		 * @param string $provider      Provider slug.
		 * @param string $model         Model id.
		 * @param string $target        Language code.
		 * @param string $language_name Human readable language name.
		 * @param string $sample        Text to translate.
		 * @param string $api_key       Saved API key for the provider.
		 * @return array{text?:string,model?:string,error?:array}
		 */
		private function translate_with_ai_client( $provider, $model, $target, $language_name, $sample, $api_key ) {
			if ( ! class_exists( '\WordPress\AiClient\AiClient' ) ) {
				return array( 'error' => array( 'message' => __( 'AI client is not available.', 'automatic-translator-addon-for-loco-translate' ) ) );
			}

			$timeout = self::TIMEOUT;

			add_filter(
				'wp_ai_client_default_request_timeout',
				function () use ( $timeout ) {
					return $timeout;
				},
				10,
				1
			);

			try {
				$registry = \WordPress\AiClient\AiClient::defaultRegistry();

				if ( ! $registry->hasProvider( $provider ) ) {
					return array( 'error' => array( 'message' => __( 'This provider is not available on your site.', 'automatic-translator-addon-for-loco-translate' ) ) );
				}

				$auth_class = 'WordPress\AiClient\Providers\Http\DTO\ApiKeyRequestAuthentication';
				if ( class_exists( $auth_class ) ) {
					$registry->setProviderRequestAuthentication( $provider, new $auth_class( $api_key ) );
				}

				$provider_class = $registry->getProviderClassName( $provider );

				$builder = function_exists( 'wp_ai_client_prompt' )
					? wp_ai_client_prompt()
					: \WordPress\AI_Client\AI_Client::prompt();

				if ( '' !== $model ) {
					$builder->using_model( $provider_class::model( $model ) );
				}

				$prompt = sprintf(
					'Translate the text below into %1$s (language code: %2$s). Reply with the translation only - no quotes, no notes, no original text.%3$s%3$s%4$s',
					$language_name,
					$target,
					"\n",
					$sample
				);

				$text = $builder
					->using_provider( $provider )
					->with_text( $prompt )
					->generate_text();
			} catch ( \Throwable $e ) {
				return array( 'error' => $this->friendly_error( $e->getMessage(), $provider ) );
			}

			if ( is_wp_error( $text ) ) {
				return array( 'error' => $this->friendly_error( $text->get_error_message(), $provider ) );
			}

			if ( ! is_string( $text ) || '' === trim( $text ) ) {
				return array(
					'error' => array(
						'message' => __( 'The provider returned an empty translation. Try a different model.', 'automatic-translator-addon-for-loco-translate' ),
						'suggest' => 'model',
					),
				);
			}

			return array(
				'text'  => trim( $text ),
				'model' => $model,
			);
		}

		/**
		 * Reduce a provider error to its first useful sentence.
		 *
		 * @param string $raw Raw provider message.
		 * @return string Condensed message.
		 */
		private function condense_message( $raw ) {
			$text = wp_strip_all_tags( (string) $raw );

			$text = preg_replace( '#https?://\S+#', '', $text );

			$parts = preg_split( '/(?<=[.!?])\s+|\s*\*\s+|\R+/', (string) $text, -1, PREG_SPLIT_NO_EMPTY );

			if ( is_array( $parts ) && ! empty( $parts ) ) {
				$text = $parts[0];
			}

			$text = trim( (string) preg_replace( '/\s+/', ' ', (string) $text ) );

			if ( mb_strlen( $text ) > 160 ) {
				$text = rtrim( mb_substr( $text, 0, 160 ) ) . '...';
			}

			return $text;
		}

		/**
		 * Read the retry delay a provider suggests, when it gives one.
		 *
		 * @param string $raw Raw provider message.
		 * @return int Whole seconds to wait.
		 */
		private function retry_after_seconds( $raw ) {
			if ( preg_match( '/retry\D{0,12}?([0-9]+(?:\.[0-9]+)?)\s*s/i', (string) $raw, $found ) ) {
				return (int) ceil( (float) $found[1] );
			}

			return 0;
		}

		/**
		 * Turn a raw provider error into something the user can act on.
		 *
		 * @param string $raw      Provider or transport error message.
		 * @param string $provider Provider slug.
		 * @return array{message:string,suggest?:string,detail?:string}
		 */
		private function friendly_error( $raw, $provider ) {
			$raw   = (string) $raw;
			$stack = strtolower( $raw );

			$matches = function ( array $needles ) use ( $stack ) {
				foreach ( $needles as $needle ) {
					if ( false !== strpos( $stack, $needle ) ) {
						return true;
					}
				}

				return false;
			};

			$detail = $this->condense_message( $raw );

			if ( $matches( array( '429', 'rate limit', 'rate_limit', 'ratelimit', 'too many requests', 'quota', 'resource_exhausted', 'insufficient_quota', 'limit exceeded', 'billing' ) ) ) {
				$message = __( 'Rate limit or quota reached for this model. Try a different model, or wait and retry.', 'automatic-translator-addon-for-loco-translate' );

				$retry = $this->retry_after_seconds( $raw );

				if ( $retry > 0 ) {
					$message .= ' ' . sprintf(
						/* translators: %d: number of seconds to wait before retrying. */
						_n( 'You can retry in about %d second.', 'You can retry in about %d seconds.', $retry, 'automatic-translator-addon-for-loco-translate' ),
						$retry
					);
				}

				return array(
					'message' => $message,
					'suggest' => 'model',
					'detail'  => $detail,
				);
			}

			if ( $matches( array( '401', '403', 'unauthorized', 'unauthenticated', 'invalid api key', 'api key not valid', 'invalid_api_key', 'authentication', 'permission denied', 'incorrect api key' ) ) ) {
				return array(
					'message' => __( 'The provider rejected the API key. Check the key and save it again.', 'automatic-translator-addon-for-loco-translate' ),
					'detail'  => $detail,
				);
			}

			if ( $matches( array( '404', 'model not found', 'no such model', 'does not exist', 'unsupported model', 'not_found', 'model_not_found', 'unsupported_value' ) ) ) {
				return array(
					'message' => __( 'This model is not available for your account.', 'automatic-translator-addon-for-loco-translate' ),
					'suggest' => 'model',
					'detail'  => $detail,
				);
			}

			if ( $matches( array( 'timeout', 'timed out', 'could not resolve', 'connection', 'curl', 'ssl', 'network is unreachable' ) ) ) {
				return array(
					'message' => __( 'Could not reach the provider. Check the server\'s outbound connection and try again.', 'automatic-translator-addon-for-loco-translate' ),
					'detail'  => $detail,
				);
			}

			if ( $matches( array( 'no text content found' ) ) ) {
				return array(
					'message' => __( 'This model returned no usable text, which reasoning models can do on short prompts. Pick a different model.', 'automatic-translator-addon-for-loco-translate' ),
					'suggest' => 'model',
				);
			}

			if ( $matches( array( 'safety', 'blocked', 'content_filter', 'content policy' ) ) ) {
				return array(
					'message' => __( 'The provider blocked the request with a content filter. Try a different model.', 'automatic-translator-addon-for-loco-translate' ),
					'suggest' => 'model',
					'detail'  => $detail,
				);
			}

			return array(
				'message' => '' !== $detail
					? $detail
					: __( 'The translation test failed and the provider gave no reason.', 'automatic-translator-addon-for-loco-translate' ),
			);
		}
	}
}
