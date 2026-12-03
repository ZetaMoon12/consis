<?php
/**
 * Lleva los avisos de Fluent Forms al destinatario de "Leads y correo".
 *
 * En cada notificación por email cuyo destinatario contiene
 * `{wp.admin_email}` se pone el email configurado y se añaden la copia (CC) y
 * la copia oculta (CCO). Las notificaciones con otro destinatario escrito a
 * mano no se tocan. No modifica la base de datos del formulario.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Mail;

use Consis\Core\Contracts\Service;

defined( 'ABSPATH' ) || exit;

final class Lead_Routing implements Service {

	private const ADMIN_TOKEN = '{wp.admin_email}';

	public function register(): void {
		add_filter( 'fluentform/integration_feed_before_parse', [ $this, 'route' ], 10, 1 );
	}

	/**
	 * @param mixed $feed Feed de Fluent Forms (meta_key, settings…).
	 * @return mixed
	 */
	public function route( $feed ) {
		if ( ! is_array( $feed ) || 'notifications' !== ( $feed['meta_key'] ?? '' ) || ! is_array( $feed['settings'] ?? null ) ) {
			return $feed;
		}

		$settings = $feed['settings'];
		$send_to  = $settings['sendTo'] ?? [];
		if ( 'email' !== ( $send_to['type'] ?? '' ) || ! str_contains( (string) ( $send_to['email'] ?? '' ), self::ADMIN_TOKEN ) ) {
			return $feed;
		}

		$to = Settings::get( 'to_email' );
		if ( is_email( $to ) ) {
			$settings['sendTo']['email'] = str_replace( self::ADMIN_TOKEN, $to, (string) $send_to['email'] );
		}

		$settings['cc']  = self::merge( (string) ( $settings['cc'] ?? '' ), Settings::cc() );
		$settings['bcc'] = self::merge( (string) ( $settings['bcc'] ?? '' ), Settings::bcc() );

		$feed['settings'] = $settings;

		return $feed;
	}

	/**
	 * @param string   $current Lista actual (texto).
	 * @param string[] $extra   Emails a añadir.
	 */
	private static function merge( string $current, array $extra ): string {
		// Lo que ya tenía el formulario (puede llevar shortcodes) se conserva tal cual.
		$current = trim( $current, " ,\t\n" );
		$extra   = array_filter( $extra, static fn( string $e ): bool => false === stripos( $current, $e ) );

		return implode( ', ', array_filter( array_merge( '' === $current ? [] : [ $current ], $extra ) ) );
	}
}
