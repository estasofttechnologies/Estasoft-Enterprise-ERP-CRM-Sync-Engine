<?php
/**
 * Lets a test make SecretBox behave as it does on a host without the PHP sodium extension.
 *
 * WordPress ships a pure PHP stand-in (sodium_compat) for those hosts. It differs from the extension in two ways that matter
 * here: `sodium_memzero` throws, and `sodium_crypto_secretbox_open` throws instead of returning false for a wrong key.
 * SecretBox calls these functions without a leading backslash, so the two functions below, defined in its namespace, are the
 * ones it reaches. Unless a test turns the simulation on they hand straight over to the real functions.
 *
 * @package Estasoft\SyncEngine\Tests
 */

declare(strict_types=1);

namespace Estasoft\SyncEngine\Tests\Support {

	final class SodiumPolyfillSimulation {

		/** @var bool Whether the functions behave like the stand-in. */
		public static bool $active = false;

		/**
		 * Run a callback as if the host had no sodium extension, then go back to normal.
		 *
		 * @param callable $callback What to run.
		 * @return mixed What the callback returned.
		 */
		public static function during( callable $callback ) {
			self::$active = true;
			try {
				return $callback();
			} finally {
				self::$active = false;
			}
		}
	}
}

namespace Estasoft\SyncEngine\Core\Crypto {

	use Estasoft\SyncEngine\Tests\Support\SodiumPolyfillSimulation;

	if ( ! function_exists( __NAMESPACE__ . '\\sodium_memzero' ) ) {
		/**
		 * Stand-in for sodium_memzero.
		 *
		 * @param string $string Value to wipe.
		 */
		function sodium_memzero( string &$string ): void { // phpcs:ignore
			if ( SodiumPolyfillSimulation::$active ) {
				throw new \SodiumException( 'This is not implemented in sodium_compat, as it is not possible to securely wipe memory from PHP.' );
			}
			\sodium_memzero( $string );
		}
	}

	if ( ! function_exists( __NAMESPACE__ . '\\sodium_crypto_secretbox_open' ) ) {
		/**
		 * Stand-in for sodium_crypto_secretbox_open.
		 *
		 * @param string $ciphertext Encrypted bytes.
		 * @param string $nonce      Nonce.
		 * @param string $key        Key.
		 * @return string|false
		 * @throws \SodiumException When simulating the polyfill and the text does not open.
		 */
		function sodium_crypto_secretbox_open( string $ciphertext, string $nonce, string $key ) { // phpcs:ignore
			$plain = \sodium_crypto_secretbox_open( $ciphertext, $nonce, $key );
			if ( false === $plain && SodiumPolyfillSimulation::$active ) {
				throw new \SodiumException( 'Invalid MAC' );
			}
			return $plain;
		}
	}
}
