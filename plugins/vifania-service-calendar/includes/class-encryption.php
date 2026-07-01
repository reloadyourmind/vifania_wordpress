<?php
/**
 * Encrypt sensitive plugin settings at rest using WordPress salts.
 *
 * @package vifania
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Vifania_Google_Calendar_Encryption {

	private const PREFIX = 'vifania:enc:v1:';
	private const CIPHER = 'aes-256-gcm';
	private const IV_LEN = 12;
	private const TAG_LEN = 16;

	/**
	 * @var array<int, string>
	 */
	public const SENSITIVE_KEYS = array(
		'client_id',
		'client_secret',
		'access_token',
		'refresh_token',
	);

	private static function key(): string {
		return hash_hmac( 'sha256', 'vifania-gcal-secrets', wp_salt( 'secure_auth' ), true );
	}

	public static function encrypt( string $value ): string {
		if ( '' === $value ) {
			return '';
		}

		$iv = random_bytes( self::IV_LEN );
		$tag = '';
		$ciphertext = openssl_encrypt( $value, self::CIPHER, self::key(), OPENSSL_RAW_DATA, $iv, $tag );

		if ( false === $ciphertext ) {
			return '';
		}

		return self::PREFIX . base64_encode( $iv . $tag . $ciphertext );
	}

	public static function decrypt( string $value ): string {
		if ( '' === $value ) {
			return '';
		}

		if ( ! self::is_encrypted( $value ) ) {
			return $value;
		}

		$encoded = substr( $value, strlen( self::PREFIX ) );
		$raw     = base64_decode( $encoded, true );

		if ( false === $raw || strlen( $raw ) < self::IV_LEN + self::TAG_LEN ) {
			return '';
		}

		$iv         = substr( $raw, 0, self::IV_LEN );
		$tag        = substr( $raw, self::IV_LEN, self::TAG_LEN );
		$ciphertext = substr( $raw, self::IV_LEN + self::TAG_LEN );

		$plaintext = openssl_decrypt( $ciphertext, self::CIPHER, self::key(), OPENSSL_RAW_DATA, $iv, $tag );

		return false === $plaintext ? '' : $plaintext;
	}

	public static function is_encrypted( string $value ): bool {
		return str_starts_with( $value, self::PREFIX );
	}

	/**
	 * @param array<string, mixed> $settings
	 * @return array<string, mixed>
	 */
	public static function decrypt_settings( array $settings ): array {
		foreach ( self::SENSITIVE_KEYS as $key ) {
			if ( isset( $settings[ $key ] ) && is_string( $settings[ $key ] ) ) {
				$settings[ $key ] = self::decrypt( $settings[ $key ] );
			}
		}

		return $settings;
	}

	/**
	 * @param array<string, mixed> $settings
	 * @return array<string, mixed>
	 */
	public static function encrypt_settings( array $settings ): array {
		foreach ( self::SENSITIVE_KEYS as $key ) {
			if ( ! isset( $settings[ $key ] ) || ! is_string( $settings[ $key ] ) ) {
				continue;
			}

			if ( '' === $settings[ $key ] ) {
				$settings[ $key ] = '';
				continue;
			}

			$settings[ $key ] = self::encrypt( $settings[ $key ] );
		}

		return $settings;
	}
}
