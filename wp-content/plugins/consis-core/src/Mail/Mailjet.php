<?php
/**
 * Transporte de correo por la API v3.1 de Mailjet.
 *
 * Se engancha a `pre_wp_mail` (que respetan WordPress y FluentSMTP): cuando
 * Mailjet está activo y configurado en "Leads y correo", todo `wp_mail()` del
 * sitio sale por HTTPS (puerto 443) en vez de SMTP. Sin configuración no hace
 * nada y el correo sigue su camino habitual.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Mail;

use Consis\Core\Contracts\Service;

defined( 'ABSPATH' ) || exit;

final class Mailjet implements Service {

	private const ENDPOINT = 'https://api.mailjet.com/v3.1/send';

	/** Límite total de adjuntos de Mailjet (15 MB), con margen por base64. */
	private const MAX_ATTACH_BYTES = 10 * MB_IN_BYTES;

	public function register(): void {
		add_filter( 'pre_wp_mail', [ $this, 'send' ], 10, 2 );
	}

	/**
	 * @param null|bool            $short_circuit Resultado previo de otro filtro.
	 * @param array<string, mixed> $atts          to, subject, message, headers, attachments.
	 * @return null|bool
	 */
	public function send( $short_circuit, $atts ) {
		if ( null !== $short_circuit || ! Settings::mailjet_ready() || ! is_array( $atts ) ) {
			return $short_circuit;
		}

		$mail_data = [
			'to'          => $atts['to'] ?? '',
			'subject'     => (string) ( $atts['subject'] ?? '' ),
			'message'     => (string) ( $atts['message'] ?? '' ),
			'headers'     => $atts['headers'] ?? [],
			'attachments' => $atts['attachments'] ?? [],
		];

		$headers      = self::parse_headers( $mail_data['headers'] );
		$content_type = (string) apply_filters( 'wp_mail_content_type', $headers['content_type'] ?: 'text/plain' );
		$is_html      = str_contains( strtolower( $content_type ), 'text/html' );

		$to = self::addresses( $mail_data['to'] );
		if ( ! $to ) {
			return self::fail( __( 'Mailjet: no hay destinatarios válidos.', 'consis-core' ), $mail_data );
		}

		$message = [
			'From'     => array_filter(
				[
					'Email' => Settings::get( 'from_email' ),
					'Name'  => Settings::get( 'from_name' ) ?: ( $headers['from']['Name'] ?? '' ),
				]
			),
			'To'       => $to,
			'Subject'  => $mail_data['subject'],
			'CustomID' => 'wp-' . substr( md5( home_url() ), 0, 8 ),
		];

		if ( $headers['cc'] ) {
			$message['Cc'] = self::dedupe( $headers['cc'], $to );
		}
		if ( $headers['bcc'] ) {
			$message['Bcc'] = self::dedupe( $headers['bcc'], array_merge( $to, $message['Cc'] ?? [] ) );
		}
		$message = array_filter( $message );

		// Reply-To explícito; si no, el From original cuando no es el remitente (p. ej. el visitante).
		$reply = $headers['reply_to'][0] ?? null;
		if ( ! $reply && ! empty( $headers['from']['Email'] ) && strcasecmp( $headers['from']['Email'], Settings::get( 'from_email' ) ) !== 0 ) {
			$reply = $headers['from'];
		}
		if ( $reply ) {
			$message['ReplyTo'] = $reply;
		}

		if ( $is_html ) {
			$message['HTMLPart'] = $mail_data['message'];
			$message['TextPart'] = trim( html_entity_decode( wp_strip_all_tags( preg_replace( '#<br\s*/?>|</p>|</tr>#i', "\n", $mail_data['message'] ) ?? '' ), ENT_QUOTES, 'UTF-8' ) );
		} else {
			$message['TextPart'] = $mail_data['message'];
		}

		$attachments = self::attachments( $mail_data['attachments'] );
		if ( $attachments ) {
			$message['Attachments'] = $attachments;
		}

		$response = wp_remote_post(
			self::ENDPOINT,
			[
				'timeout' => 20,
				'headers' => [
					'Authorization' => 'Basic ' . base64_encode( Settings::api_key() . ':' . Settings::api_secret() ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
					'Content-Type'  => 'application/json',
				],
				'body'    => wp_json_encode( [ 'Messages' => [ $message ] ] ),
			]
		);

		if ( is_wp_error( $response ) ) {
			return self::fail( 'Mailjet: ' . $response->get_error_message(), $mail_data );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		$item = is_array( $body ) ? ( $body['Messages'][0] ?? [] ) : [];

		if ( 200 === $code && 'success' === ( $item['Status'] ?? '' ) ) {
			do_action( 'wp_mail_succeeded', $mail_data );
			return true;
		}

		$reason = $item['Errors'][0]['ErrorMessage']
			?? ( is_array( $body ) ? ( $body['ErrorMessage'] ?? '' ) : '' )
			?: ( 401 === $code ? __( 'credenciales no válidas (API Key / Secret Key).', 'consis-core' ) : 'HTTP ' . $code );

		return self::fail( 'Mailjet: ' . $reason, $mail_data );
	}

	/**
	 * @param array<string, mixed> $mail_data Datos del correo.
	 */
	private static function fail( string $message, array $mail_data ): bool {
		error_log( '[consis-core] ' . $message . ' | Asunto: ' . $mail_data['subject'] ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		do_action( 'wp_mail_failed', new \WP_Error( 'wp_mail_failed', $message, $mail_data ) );

		return false;
	}

	/**
	 * Cabeceras de wp_mail (cadena o lista) → partes que usa Mailjet.
	 *
	 * @param string|string[] $raw Cabeceras.
	 * @return array{content_type:string, from:array<string,string>, reply_to:array<int,array<string,string>>, cc:array<int,array<string,string>>, bcc:array<int,array<string,string>>}
	 */
	private static function parse_headers( $raw ): array {
		$out   = [ 'content_type' => '', 'from' => [], 'reply_to' => [], 'cc' => [], 'bcc' => [] ];
		$lines = is_array( $raw ) ? $raw : explode( "\n", str_replace( "\r\n", "\n", (string) $raw ) );

		foreach ( $lines as $line ) {
			if ( ! str_contains( (string) $line, ':' ) ) {
				continue;
			}
			[ $name, $value ] = array_map( 'trim', explode( ':', (string) $line, 2 ) );
			switch ( strtolower( $name ) ) {
				case 'content-type':
					$out['content_type'] = $value;
					break;
				case 'from':
					$out['from'] = self::addresses( $value )[0] ?? [];
					break;
				case 'reply-to':
					$out['reply_to'] = array_merge( $out['reply_to'], self::addresses( $value ) );
					break;
				case 'cc':
					$out['cc'] = array_merge( $out['cc'], self::addresses( $value ) );
					break;
				case 'bcc':
					$out['bcc'] = array_merge( $out['bcc'], self::addresses( $value ) );
					break;
			}
		}

		return $out;
	}

	/**
	 * "Nombre <email>, otro@x.com" o lista → [ ['Email'=>…, 'Name'=>…], … ].
	 * Al destinatario de leads se le pone su nombre de "Leads y correo".
	 *
	 * @param string|string[] $raw Direcciones.
	 * @return array<int, array<string, string>>
	 */
	private static function addresses( $raw ): array {
		$parts   = is_array( $raw ) ? $raw : explode( ',', (string) $raw );
		$to_mail = strtolower( Settings::get( 'to_email' ) );
		$to_name = Settings::get( 'to_name' );
		$out     = [];

		foreach ( $parts as $part ) {
			$part = trim( (string) $part );
			$name = '';
			if ( preg_match( '/^(.*)<(.+)>$/', $part, $m ) ) {
				$name = trim( $m[1], " \t\"'" );
				$part = trim( $m[2] );
			}
			$email = sanitize_email( $part );
			if ( ! is_email( $email ) ) {
				continue;
			}
			if ( '' === $name && '' !== $to_name && strtolower( $email ) === $to_mail ) {
				$name = $to_name;
			}
			$out[ strtolower( $email ) ] = array_filter( [ 'Email' => $email, 'Name' => $name ] );
		}

		return array_values( $out );
	}

	/**
	 * Quita de $list las direcciones que ya están en $seen (Mailjet rechaza duplicados).
	 *
	 * @param array<int, array<string, string>> $list Direcciones.
	 * @param array<int, array<string, string>> $seen Ya usadas.
	 * @return array<int, array<string, string>>
	 */
	private static function dedupe( array $list, array $seen ): array {
		$used = array_map( static fn( array $a ): string => strtolower( $a['Email'] ), $seen );
		$out  = [];
		foreach ( $list as $addr ) {
			$key = strtolower( $addr['Email'] );
			if ( ! in_array( $key, $used, true ) ) {
				$used[] = $key;
				$out[]  = $addr;
			}
		}

		return $out;
	}

	/**
	 * @param string|string[] $files Rutas de archivos.
	 * @return array<int, array<string, string>>
	 */
	private static function attachments( $files ): array {
		$files = is_array( $files ) ? $files : array_filter( explode( "\n", str_replace( "\r\n", "\n", (string) $files ) ) );
		$out   = [];
		$total = 0;

		foreach ( $files as $file ) {
			$file = (string) $file;
			if ( ! is_readable( $file ) || ! is_file( $file ) ) {
				continue;
			}
			$size = (int) filesize( $file );
			if ( $total + $size > self::MAX_ATTACH_BYTES ) {
				error_log( '[consis-core] Mailjet: adjunto omitido por tamaño: ' . basename( $file ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
				continue;
			}
			$total += $size;
			$type   = wp_check_filetype( $file )['type'] ?: 'application/octet-stream';
			$out[]  = [
				'ContentType'   => $type,
				'Filename'      => basename( $file ),
				'Base64Content' => base64_encode( (string) file_get_contents( $file ) ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode, WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			];
		}

		return $out;
	}
}
