<?php
/**
 * Connection to an AI provider (Claude or OpenAI) with the customer's own key.
 *
 * Nothing is sent without a key in wp-config.php, the written consent of an administrator and a monthly limit.
 * The class only talks to the provider. What happens with the answer is decided in AI_Suggestions.
 *
 * @package MomentumLab\SEO
 */

namespace MomentumLab\SEO;

defined( 'ABSPATH' ) || exit;

/**
 * Provider settings, limit, log and the HTTP request.
 */
final class AI {

	/**
	 * Option with the characters sent per month (UTC): array( 'Y-m' => int ).
	 */
	const USAGE = 'mlab_seo_ai_usage';

	/**
	 * Option with the last requests: time, provider, kind, characters and result. No texts.
	 */
	const LOG = 'mlab_seo_ai_log';

	/**
	 * Option with the keys entered in the backend, encrypted with the salts of the website, without autoload.
	 */
	const KEYS = 'mlab_seo_ai_keys';

	/** Site-wide lease serialises quota reservations, including other PHP workers. */
	const LOCK = 'mlab_seo_ai_request_lock';

	/** Transient prefix with the requests of a user in the current hour. */
	const USER_COUNT = 'mlab_seo_ai_user_';

	/** Requests per user and hour, so a single account cannot use up the monthly allowance. */
	const USER_LIMIT = 60;

	/** AEO/GEO cooldown; existing translation batches must remain able to run sequentially. */
	const COOLDOWN = 'mlab_seo_ai_cooldown';

	/**
	 * Default models. Both are settings, because model names change.
	 * OpenAI: GET /v1/models/{model} reports a shutdown_date, for gpt-4o-mini 2027-01-14 (checked on 2027-01-01).
	 */
	const MODELS = array(
		'claude' => 'claude-haiku-5-5',
		'openai' => 'gpt-6-luna',
	);

	/**
	 * Providers with label and the constant in wp-config.php that holds the key.
	 *
	 * @return array<string,array{label:string,constant:string}>
	 */
	public static function providers() {
		return array(
			'claude' => array(
				'label'    => 'Claude (Anthropic)',
				'constant' => 'MLAB_SEO_ANTHROPIC_KEY',
			),
			'openai' => array(
				'label'    => 'GPT (OpenAI)',
				'constant' => 'MLAB_SEO_OPENAI_KEY',
			),
		);
	}

	/**
	 * Chosen provider, or an empty string when off.
	 *
	 * @return string
	 */
	public static function provider() {
		$provider = (string) Settings::get( 'ai_provider' );
		return isset( self::providers()[ $provider ] ) ? $provider : '';
	}

	/**
	 * Registers the route that saves a key.
	 */
	public function hooks() {
		add_action( 'rest_api_init', array( $this, 'routes' ) );
	}

	/**
	 * Route: save or remove the key of a provider. Administrators only.
	 */
	public function routes() {
		register_rest_route(
			Rest::NS,
			'/ai/key',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'rest_key' ),
				'permission_callback' => fn () => current_user_can( Admin::admin_capability() ),
				'args'                => array(
					'provider' => array(
						'type'     => 'string',
						'required' => true,
					),
					'key'      => array( 'type' => 'string' ),
				),
			)
		);
	}

	/**
	 * REST: saves a key, or removes it when the key is empty.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array|\WP_Error
	 */
	public function rest_key( $request ) {
		$provider = (string) $request['provider'];
		$key      = trim( (string) $request['key'] );
		if ( ! isset( self::providers()[ $provider ] ) ) {
			return new \WP_Error( 'mlab_seo_ai_provider', __( 'Unknown provider.', 'mlab-seo' ), array( 'status' => 400 ) );
		}
		if ( '' === $key ) {
			self::save_keys( array_diff_key( self::stored(), array( $provider => 1 ) ) );
			return array( 'saved' => false );
		}
		if ( ! preg_match( '/^[\x21-\x7e]{20,400}$/', $key ) ) {
			return new \WP_Error( 'mlab_seo_ai_key_format', __( 'This does not look like a key. Paste only the key, without spaces.', 'mlab-seo' ), array( 'status' => 400 ) );
		}
		if ( ! function_exists( 'sodium_crypto_secretbox' ) ) {
			return new \WP_Error( 'mlab_seo_ai_sodium', __( 'This server cannot encrypt the key. Ask your host to enable the sodium extension, or define the key in wp-config.php.', 'mlab-seo' ), array( 'status' => 501 ) );
		}
		$state = self::check_key( $provider, $key );
		if ( 'refused' === $state ) {
			/* translators: %s: name of the provider. */
			return new \WP_Error( 'mlab_seo_ai_key_refused', sprintf( __( '%s does not accept this key. Create an API key in your account there, copy it completely and paste it here.', 'mlab-seo' ), self::providers()[ $provider ]['label'] ), array( 'status' => 422 ) );
		}
		self::save_keys( array_merge( self::stored(), array( $provider => self::encrypt( $key ) ) ) );
		return array(
			'saved'   => true,
			'checked' => 'accepted' === $state,
		);
	}

	/**
	 * Asks the provider for its model list, which is free of charge, to find out whether it knows the key.
	 *
	 * @param string $provider Provider key.
	 * @param string $key      Key as entered.
	 * @return string accepted, refused or unknown (network, provider problem, key with restricted permissions).
	 */
	private static function check_key( $provider, $key ) {
		$response = wp_remote_get(
			'claude' === $provider ? 'https://api.anthropic.com/v1/models' : 'https://api.openai.com/v1/models',
			array(
				'timeout'     => 15,
				'redirection' => 0,
				'headers'     => self::auth_headers( $provider, $key ),
			)
		);
		$code     = (int) wp_remote_retrieve_response_code( $response );
		if ( 200 === $code ) {
			return 'accepted';
		}
		$data  = json_decode( wp_remote_retrieve_body( $response ), true );
		$error = is_array( $data['error'] ?? null ) ? $data['error'] : array();
		$wrong = 'claude' === $provider ? 'authentication_error' === ( $error['type'] ?? '' ) : 'invalid_api_key' === ( $error['code'] ?? '' );
		return 401 === $code && $wrong ? 'refused' : 'unknown';
	}

	/**
	 * Headers that identify the account at the provider.
	 *
	 * @param string $provider Provider key.
	 * @param string $key      Key.
	 * @return array<string,string>
	 */
	private static function auth_headers( $provider, $key ) {
		if ( 'claude' === $provider ) {
			return array(
				'x-api-key'         => $key,
				'anthropic-version' => '2023-06-01',
			);
		}
		return array( 'Authorization' => 'Bearer ' . $key );
	}

	/**
	 * Keys saved in the backend: provider => encrypted key.
	 *
	 * @return array<string,string>
	 */
	private static function stored() {
		$keys = get_option( self::KEYS, array() );
		return is_array( $keys ) ? $keys : array();
	}

	/**
	 * Stores the encrypted keys without autoload.
	 *
	 * @param array $keys Provider => encrypted key.
	 */
	private static function save_keys( array $keys ) {
		update_option( self::KEYS, $keys, false );
	}

	/**
	 * Encrypts a key with the salts of this website.
	 *
	 * @param string $plain Key.
	 * @return string
	 */
	private static function encrypt( $plain ) {
		$nonce = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
		return base64_encode( $nonce . sodium_crypto_secretbox( $plain, $nonce, self::secret() ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Encoding of the encrypted bytes for the database.
	}

	/**
	 * Decrypts a key. Empty when the salts changed or the data is damaged.
	 *
	 * @param string $stored Encrypted key.
	 * @return string
	 */
	private static function decrypt( $stored ) {
		$raw = base64_decode( (string) $stored, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Decoding of the encrypted bytes from the database.
		if ( ! function_exists( 'sodium_crypto_secretbox_open' ) || false === $raw || strlen( $raw ) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ) {
			return '';
		}
		$plain = sodium_crypto_secretbox_open( substr( $raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ), substr( $raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ), self::secret() );
		return false === $plain ? '' : $plain;
	}

	/**
	 * Encryption key derived from the salts of the website.
	 *
	 * @return string
	 */
	private static function secret() {
		return sodium_crypto_generichash( wp_salt( 'auth' ) . wp_salt( 'secure_auth' ), '', SODIUM_CRYPTO_SECRETBOX_KEYBYTES );
	}

	/**
	 * Key of a provider: the constant in wp-config.php wins over the key saved in the backend.
	 *
	 * @param string $provider Provider key.
	 * @return string
	 */
	private static function key_of( $provider ) {
		$constant = self::providers()[ $provider ]['constant'] ?? '';
		if ( '' !== $constant && defined( $constant ) && '' !== (string) constant( $constant ) ) {
			return (string) constant( $constant );
		}
		return self::decrypt( self::stored()[ $provider ] ?? '' );
	}

	/**
	 * Where the key of a provider comes from: constant, saved or none.
	 *
	 * @param string $provider Provider key.
	 * @return string
	 */
	public static function key_source( $provider ) {
		$constant = self::providers()[ $provider ]['constant'] ?? '';
		if ( '' !== $constant && defined( $constant ) && '' !== (string) constant( $constant ) ) {
			return 'constant';
		}
		return '' !== self::decrypt( self::stored()[ $provider ] ?? '' ) ? 'saved' : 'none';
	}

	/**
	 * The end of a key for the display: ••••1234. Empty without a key.
	 *
	 * @param string $provider Provider key.
	 * @return string
	 */
	public static function key_hint( $provider ) {
		$key = self::key_of( $provider );
		return '' !== $key ? '••••' . substr( $key, -4 ) : '';
	}

	/**
	 * Key of the chosen provider.
	 *
	 * @return string
	 */
	private static function key() {
		return self::key_of( self::provider() );
	}

	/**
	 * Whether the key of the chosen provider exists.
	 *
	 * @return bool
	 */
	public static function has_key() {
		return '' !== self::key();
	}

	/**
	 * Model name: the setting, or the default of the provider.
	 *
	 * @return string
	 */
	public static function model() {
		$model = trim( (string) Settings::get( 'ai_model' ) );
		return '' !== $model ? $model : ( self::MODELS[ self::provider() ] ?? '' );
	}

	/**
	 * Whether AI writing can be used: Pro, a provider, its key and the confirmation.
	 *
	 * @return bool
	 */
	public static function enabled() {
		return License::is_pro() && '' !== self::provider() && self::has_key() && (bool) Settings::get( 'ai_consent' );
	}

	/**
	 * Monthly limit in characters sent to the provider.
	 *
	 * @return int
	 */
	public static function limit() {
		return max( 0, (int) Settings::get( 'ai_limit' ) );
	}

	/**
	 * Characters sent this month.
	 *
	 * @return int
	 */
	public static function used() {
		$usage = get_option( self::USAGE, array() );
		return (int) ( is_array( $usage ) ? ( $usage[ gmdate( 'Y-m' ) ] ?? 0 ) : 0 );
	}

	/**
	 * Sends one request and returns the answer text, or an error with a message that says what to do.
	 *
	 * @param string $kind   write or translate, for the log.
	 * @param string $system Instructions.
	 * @param string $user   Data.
	 * @return string|\WP_Error
	 */
	public static function ask( $kind, $system, $user ) {
		if ( ! self::enabled() ) {
			return new \WP_Error( 'mlab_seo_ai_off', __( 'AI writing is not set up. An administrator can do this under Settings › AI writing.', 'mlab-seo' ), array( 'status' => 403 ) );
		}
		$lease = self::acquire();
		if ( is_wp_error( $lease ) ) {
			return $lease;
		}
		try {
			wp_cache_delete( self::USAGE, 'options' );
			wp_cache_delete( 'notoptions', 'options' );
			$chars   = mb_strlen( $system ) + mb_strlen( $user );
			$refusal = self::refusal( $kind, $chars );
			if ( $refusal ) {
				return $refusal;
			}
			self::count( $chars ); // Reserve before the paid request; failed requests also consume the allowance.
			if ( 'visibility' === $kind ) {
				set_transient( self::COOLDOWN, 1, 10 );
			}
			$response = wp_remote_post( ...self::request( $system, $user ) );
			$result   = self::answer( $response );
			self::log( $kind, $chars, is_wp_error( $result ) ? $result->get_error_code() : 'ok' );
			return $result;
		} finally {
			self::release( $lease );
		}
	}

	/**
	 * Atomic database lease, with compare-and-delete recovery after a terminated worker.
	 *
	 * @return string|\WP_Error Lease value or busy error.
	 */
	private static function acquire() {
		$lease = ( time() + 120 ) . ':' . wp_generate_uuid4();
		$old   = get_option( self::LOCK );
		if ( is_string( $old ) && (int) $old < time() ) {
			self::release( $old );
		}
		if ( ! add_option( self::LOCK, $lease, '', false ) ) {
			return new \WP_Error( 'mlab_seo_ai_busy', __( 'An AI request is already running. Please try again shortly.', 'mlab-seo' ), array( 'status' => 429 ) );
		}
		return $lease;
	}

	/**
	 * Releases only the matching lease; a late request must never delete a new worker's lock.
	 *
	 * @param string $lease Acquired value.
	 */
	private static function release( $lease ) {
		global $wpdb;
		$wpdb->delete( $wpdb->options, array( 'option_name' => self::LOCK, 'option_value' => $lease ), array( '%s', '%s' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Atomic compare-and-delete cannot be expressed with delete_option().
		wp_cache_delete( self::LOCK, 'options' );
	}

	/**
	 * URL and arguments of the request for the chosen provider.
	 *
	 * @param string $system Instructions.
	 * @param string $user   Data.
	 * @return array{0:string,1:array}
	 */
	private static function request( $system, $user ) {
		$model = self::model();
		if ( 'claude' === self::provider() ) {
			$body = array(
				'model'      => $model,
				'max_tokens' => 2000,
				'system'     => $system,
				'messages'   => array(
					array(
						'role'    => 'user',
						'content' => $user,
					),
				),
			);
			if ( preg_match( '/^claude-(haiku|sonnet|opus|fable|mythos)-5/', $model ) ) {
				$body['output_config'] = array( 'effort' => 'low' ); // Short answers: little thinking is needed.
			}
			return array(
				'https://api.anthropic.com/v1/messages',
				array(
					'timeout'             => 45,
					'redirection'         => 0,
					'limit_response_size' => 65536,
					'headers'             => self::auth_headers( 'claude', self::key() ) + array( 'content-type' => 'application/json' ),
					'body'                => wp_json_encode( $body ),
				),
			);
		}
		return array(
			'https://api.openai.com/v1/chat/completions',
			array(
				'timeout'             => 45,
				'redirection'         => 0,
				'limit_response_size' => 65536,
				'headers'             => self::auth_headers( 'openai', self::key() ) + array( 'content-type' => 'application/json' ),
				'body'                => wp_json_encode( self::openai_body( $model, $system, $user ) ),
			),
		);
	}

	/**
	 * Body of a Chat Completions request.
	 *
	 * @param string $model  Model name.
	 * @param string $system Instructions.
	 * @param string $user   Data.
	 * @return array
	 */
	private static function openai_body( $model, $system, $user ) {
		$body = array(
			'model'                 => $model,
			'max_completion_tokens' => 2000, // Includes the tokens for thinking.
			'response_format'       => array( 'type' => 'json_object' ),
			'messages'              => array(
				array(
					'role'    => 'system',
					'content' => $system,
				),
				array(
					'role'    => 'user',
					'content' => $user,
				),
			),
		);
		if ( 'gpt-6-luna' === $model ) {
			$body['reasoning_effort'] = 'low'; // Short answers: little thinking is needed. Tested for this model only, gpt-4o-mini rejects the parameter.
		}
		return $body;
	}

	/**
	 * Answer text of a response, or an error.
	 *
	 * @param array|\WP_Error $response HTTP response.
	 * @return string|\WP_Error
	 */
	private static function answer( $response ) {
		if ( is_wp_error( $response ) ) {
			return new \WP_Error( 'mlab_seo_ai_network', __( 'The AI provider could not be reached. Please try again in a moment.', 'mlab-seo' ), array( 'status' => 502 ) );
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( $code >= 400 || ! is_array( $data ) ) {
			return self::http_error( $code, $data );
		}
		if ( 'claude' === self::provider() ) {
			if ( 'max_tokens' === ( $data['stop_reason'] ?? '' ) ) {
				return new \WP_Error( 'mlab_seo_ai_truncated', __( 'The AI draft was cut short. Try a shorter page or write the answer manually.', 'mlab-seo' ), array( 'status' => 502 ) );
			}
			if ( 'refusal' === ( $data['stop_reason'] ?? '' ) ) {
				return new \WP_Error( 'mlab_seo_ai_refused', __( 'The AI provider declined this page. Write the texts yourself or try another page.', 'mlab-seo' ), array( 'status' => 422 ) );
			}
			$texts = array_column( array_filter( (array) ( $data['content'] ?? array() ), fn ( $block ) => 'text' === ( $block['type'] ?? '' ) ), 'text' );
			$text  = implode( "\n", $texts );
		} else {
			if ( 'length' === ( $data['choices'][0]['finish_reason'] ?? '' ) ) {
				return new \WP_Error( 'mlab_seo_ai_truncated', __( 'The AI draft was cut short. Try a shorter page or write the answer manually.', 'mlab-seo' ), array( 'status' => 502 ) );
			}
			$text = (string) ( $data['choices'][0]['message']['content'] ?? '' );
		}
		return '' !== trim( $text ) ? $text : new \WP_Error( 'mlab_seo_ai_empty', __( 'The AI provider returned no text. Please try again.', 'mlab-seo' ), array( 'status' => 502 ) );
	}

	/**
	 * Error for an HTTP status, with a message that says what to do.
	 *
	 * @param int   $code HTTP status.
	 * @param mixed $data Decoded answer of the provider, never shown to the user.
	 * @return \WP_Error
	 */
	private static function http_error( $code, $data = null ) {
		// The addresses are fixed, so a 404 can only mean the model. The error code of OpenAI counts with any status.
		if ( 404 === $code || 'model_not_found' === ( $data['error']['code'] ?? '' ) ) {
			/* translators: %s: model name. */
			$message = sprintf( __( 'The AI provider does not offer the model “%s” (any more), or your account has no access to it. An administrator can enter another model under Settings › AI writing, or leave the field empty for the default.', 'mlab-seo' ), self::model() );
			return new \WP_Error( 'mlab_seo_ai_model', $message, array( 'status' => 502 ) );
		}
		if ( 401 === $code ) {
			$message = self::refused_message();
		} elseif ( 403 === $code ) {
			/* translators: %s: name of the provider. */
			$message = sprintf( __( '%s knows the key, but it has no permission for this request. An administrator should check the permissions of the key in the account there.', 'mlab-seo' ), self::providers()[ self::provider() ]['label'] );
		} elseif ( 429 === $code ) {
			$message = __( 'The AI provider asks to slow down. Please try again in a minute.', 'mlab-seo' );
		} elseif ( 404 === $code || 400 === $code ) {
			$message = __( 'The AI provider did not accept the request. Check the model name under Settings › AI writing.', 'mlab-seo' );
		} else {
			$message = __( 'The AI provider has a problem right now. Please try again later.', 'mlab-seo' );
		}
		return new \WP_Error( 'mlab_seo_ai_http_' . $code, $message, array( 'status' => 502 ) );
	}

	/**
	 * Message for a key the provider does not accept: it leads to the place where the key is stored.
	 *
	 * @return string
	 */
	private static function refused_message() {
		$provider = self::providers()[ self::provider() ];
		if ( 'constant' === self::key_source( self::provider() ) ) {
			/* translators: 1: name of the provider, 2: name of the constant. */
			return sprintf( __( '%1$s does not accept the key. An administrator should check the key %2$s in wp-config.php.', 'mlab-seo' ), $provider['label'], $provider['constant'] );
		}
		/* translators: %s: name of the provider. */
		return sprintf( __( '%s does not accept the saved key. An administrator can save a new key under Settings › AI writing.', 'mlab-seo' ), $provider['label'] );
	}

	/**
	 * Adds characters to the count of this month.
	 *
	 * @param int $chars Characters.
	 */
	private static function count( $chars ) {
		update_option( self::USAGE, array( gmdate( 'Y-m' ) => self::used() + $chars ), false );
	}

	/**
	 * Why a request must not be sent now: cooldown, size, monthly allowance or hourly limit.
	 *
	 * @param string $kind  Kind of request.
	 * @param int    $chars Characters to send.
	 * @return \WP_Error|null
	 */
	private static function refusal( $kind, $chars ) {
		if ( 'visibility' === $kind && get_transient( self::COOLDOWN ) ) {
			return new \WP_Error( 'mlab_seo_ai_busy', __( 'Another AI request just started. Please wait a few seconds.', 'mlab-seo' ), array( 'status' => 429 ) );
		}
		if ( $chars > 30000 ) {
			return new \WP_Error( 'mlab_seo_ai_size', __( 'This AI request is too large. Shorten the input and try again.', 'mlab-seo' ), array( 'status' => 400 ) );
		}
		if ( self::used() + $chars > self::limit() ) {
			return new \WP_Error( 'mlab_seo_ai_limit', __( 'The monthly limit for AI writing is reached. An administrator can raise it under Settings › AI writing.', 'mlab-seo' ), array( 'status' => 429 ) );
		}
		if ( ! self::may_ask() ) {
			return new \WP_Error( 'mlab_seo_ai_user_limit', __( 'You have sent many AI requests in the last hour. Please try again later.', 'mlab-seo' ), array( 'status' => 429 ) );
		}
		return null;
	}

	/**
	 * Counts a request of the current user and tells whether it is within the hourly limit.
	 * Administrators set the monthly allowance themselves and are not limited.
	 *
	 * @return bool
	 */
	private static function may_ask() {
		if ( current_user_can( Admin::admin_capability() ) ) {
			return true;
		}
		$limit = (int) apply_filters( 'mlab_seo_ai_user_limit', self::USER_LIMIT );
		$key   = self::USER_COUNT . get_current_user_id() . '_' . gmdate( 'YmdH' );
		$count = (int) get_transient( $key );
		if ( $count >= $limit ) {
			return false;
		}
		set_transient( $key, $count + 1, HOUR_IN_SECONDS );
		return true;
	}

	/**
	 * Keeps the last 100 requests: when, who, what kind, how many characters, result. No texts and no keys.
	 *
	 * @param string $kind   write or translate.
	 * @param int    $chars  Characters sent.
	 * @param string $result ok or error code.
	 */
	private static function log( $kind, $chars, $result ) {
		$log   = (array) get_option( self::LOG, array() );
		$log[] = array(
			'time'     => time(),
			'user'     => get_current_user_id(),
			'provider' => self::provider(),
			'kind'     => $kind,
			'chars'    => $chars,
			'result'   => $result,
		);
		update_option( self::LOG, array_slice( $log, -100 ), false );
	}

	/**
	 * Extracts the JSON object from an answer, also when it comes in a code block.
	 *
	 * @param string $text Answer text.
	 * @return array
	 */
	public static function json( $text ) {
		$start = strpos( $text, '{' );
		$end   = strrpos( $text, '}' );
		$data  = false !== $start && false !== $end ? json_decode( substr( $text, $start, $end - $start + 1 ), true ) : null;
		return is_array( $data ) ? $data : array();
	}
}
