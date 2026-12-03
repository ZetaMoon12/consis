<?php
/**
 * Menú "Leads y correo": destinatario de los leads, copia, y conexión con
 * Mailjet. Los valores viven en la opción `consis_mail_settings`, que NO viaja
 * con el sync de contenido (cada entorno tiene la suya y las claves no llegan a
 * git). Las claves también pueden fijarse con las constantes
 * CONSIS_MAILJET_API_KEY y CONSIS_MAILJET_SECRET_KEY en wp-config.php, que
 * tienen prioridad sobre lo guardado aquí.
 *
 * @package Consis\Core
 */

declare(strict_types=1);

namespace Consis\Core\Mail;

use Consis\Core\Contracts\Service;

defined( 'ABSPATH' ) || exit;

final class Settings implements Service {

	public const OPTION = 'consis_mail_settings';
	public const PAGE   = 'consis-leads';

	private const TEST_ACTION = 'consis_mail_test';

	/** Valores por defecto. */
	private const DEFAULTS = [
		'mailjet_enabled' => 0,
		'api_key'         => '',
		'api_secret'      => '',
		'from_email'      => '',
		'from_name'       => 'Consis International',
		'to_name'         => '',
		'to_email'        => '',
		'to_role'         => '',
		'to_phone'        => '',
		'cc_enabled'      => 0,
		'cc_emails'       => '',
		'bcc_emails'      => '',
	];

	public function register(): void {
		add_action( 'admin_menu', [ $this, 'menu' ] );
		add_action( 'admin_init', [ $this, 'register_setting' ] );
		add_action( 'admin_post_' . self::TEST_ACTION, [ $this, 'send_test' ] );
	}

	/**
	 * Ajustes guardados mezclados con los valores por defecto.
	 *
	 * @return array<string, mixed>
	 */
	public static function all(): array {
		$saved = get_option( self::OPTION, [] );

		return array_merge( self::DEFAULTS, is_array( $saved ) ? $saved : [] );
	}

	public static function get( string $key ): string {
		return (string) ( self::all()[ $key ] ?? '' );
	}

	public static function api_key(): string {
		return defined( 'CONSIS_MAILJET_API_KEY' ) ? (string) CONSIS_MAILJET_API_KEY : self::get( 'api_key' );
	}

	public static function api_secret(): string {
		return defined( 'CONSIS_MAILJET_SECRET_KEY' ) ? (string) CONSIS_MAILJET_SECRET_KEY : self::get( 'api_secret' );
	}

	/** ¿Mailjet está activo y con todo lo necesario para enviar? */
	public static function mailjet_ready(): bool {
		return (bool) self::get( 'mailjet_enabled' )
			&& '' !== self::api_key()
			&& '' !== self::api_secret()
			&& is_email( self::get( 'from_email' ) );
	}

	/**
	 * Lista de emails válidos a partir de un texto separado por comas, punto y
	 * coma o saltos de línea.
	 *
	 * @return string[]
	 */
	public static function email_list( string $raw ): array {
		$out = [];
		foreach ( preg_split( '/[\s,;]+/', $raw ) ?: [] as $email ) {
			$email = sanitize_email( $email );
			if ( is_email( $email ) ) {
				$out[ strtolower( $email ) ] = $email;
			}
		}

		return array_values( $out );
	}

	/** Correos en copia, solo si la copia está activada. @return string[] */
	public static function cc(): array {
		return self::get( 'cc_enabled' ) ? self::email_list( self::get( 'cc_emails' ) ) : [];
	}

	/** @return string[] */
	public static function bcc(): array {
		return self::email_list( self::get( 'bcc_emails' ) );
	}

	public function menu(): void {
		add_menu_page(
			esc_html__( 'Leads y correo', 'consis-core' ),
			esc_html__( 'Leads y correo', 'consis-core' ),
			'manage_options',
			self::PAGE,
			[ $this, 'render' ],
			'dashicons-email-alt',
			58
		);
	}

	public function register_setting(): void {
		register_setting(
			self::PAGE,
			self::OPTION,
			[
				'type'              => 'array',
				'sanitize_callback' => [ $this, 'sanitize' ],
				'default'           => self::DEFAULTS,
				'show_in_rest'      => false,
			]
		);
	}

	/**
	 * @param mixed $input Datos enviados.
	 * @return array<string, mixed>
	 */
	public function sanitize( $input ): array {
		$input = is_array( $input ) ? wp_unslash( $input ) : [];
		$old   = self::all();
		$out   = [];

		$out['mailjet_enabled'] = empty( $input['mailjet_enabled'] ) ? 0 : 1;
		$out['cc_enabled']      = empty( $input['cc_enabled'] ) ? 0 : 1;

		$out['api_key'] = sanitize_text_field( (string) ( $input['api_key'] ?? '' ) );
		// El secreto no se reimprime en el formulario: vacío = conservar el actual.
		$secret            = trim( (string) ( $input['api_secret'] ?? '' ) );
		$out['api_secret'] = '' === $secret ? (string) $old['api_secret'] : sanitize_text_field( $secret );
		if ( ! empty( $input['api_secret_clear'] ) ) {
			$out['api_secret'] = '';
		}

		foreach ( [ 'from_name', 'to_name', 'to_role', 'to_phone' ] as $key ) {
			$out[ $key ] = sanitize_text_field( (string) ( $input[ $key ] ?? '' ) );
		}

		foreach ( [ 'from_email', 'to_email' ] as $key ) {
			$email       = sanitize_email( (string) ( $input[ $key ] ?? '' ) );
			$out[ $key ] = is_email( $email ) ? $email : '';
			if ( '' !== trim( (string) ( $input[ $key ] ?? '' ) ) && '' === $out[ $key ] ) {
				add_settings_error( self::OPTION, $key, sprintf( /* translators: %s: campo */ esc_html__( 'El email de "%s" no es válido.', 'consis-core' ), 'from_email' === $key ? 'Remitente' : 'Destinatario' ) );
			}
		}

		$out['cc_emails']  = implode( ', ', self::email_list( (string) ( $input['cc_emails'] ?? '' ) ) );
		$out['bcc_emails'] = implode( ', ', self::email_list( (string) ( $input['bcc_emails'] ?? '' ) ) );

		if ( $out['mailjet_enabled'] && ( '' === $out['from_email'] || ( '' === $out['api_key'] && ! defined( 'CONSIS_MAILJET_API_KEY' ) ) || ( '' === $out['api_secret'] && ! defined( 'CONSIS_MAILJET_SECRET_KEY' ) ) ) ) {
			add_settings_error( self::OPTION, 'mailjet_incomplete', esc_html__( 'Mailjet está activado pero faltan la API Key, la Secret Key o el remitente: los correos seguirán saliendo por el método anterior.', 'consis-core' ), 'warning' );
		}

		return $out;
	}

	/** Envía un correo de prueba al destinatario (con copia) y vuelve con el resultado. */
	public function send_test(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'No tienes permiso.', 'consis-core' ), 403 );
		}
		check_admin_referer( self::TEST_ACTION );

		$to = self::get( 'to_email' ) ?: (string) get_option( 'admin_email' );

		$error = '';
		$catch = static function ( \WP_Error $e ) use ( &$error ): void {
			$error = $e->get_error_message();
		};
		add_action( 'wp_mail_failed', $catch );

		$headers = [ 'Content-Type: text/html; charset=UTF-8' ];
		foreach ( self::cc() as $cc ) {
			$headers[] = 'Cc: ' . $cc;
		}
		$body = sprintf(
			'<p>%s</p><p>%s: %s<br>%s: %s</p>',
			esc_html__( 'Este es un correo de prueba de "Leads y correo". Si lo recibes, los avisos de los formularios llegarán a este buzón.', 'consis-core' ),
			esc_html__( 'Enviado con', 'consis-core' ),
			self::mailjet_ready() ? 'Mailjet' : esc_html__( 'el método de correo por defecto de WordPress', 'consis-core' ),
			esc_html__( 'Sitio', 'consis-core' ),
			esc_html( home_url( '/' ) )
		);

		$ok = wp_mail( $to, sprintf( '[%s] %s', wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ), __( 'Correo de prueba de leads', 'consis-core' ) ), $body, $headers );
		remove_action( 'wp_mail_failed', $catch );

		set_transient(
			'consis_mail_test_' . get_current_user_id(),
			[
				'ok'  => (bool) $ok,
				'msg' => $ok
					/* translators: %s: email */
					? sprintf( __( 'Correo de prueba enviado a %s.', 'consis-core' ), $to . ( self::cc() ? ' (copia: ' . implode( ', ', self::cc() ) . ')' : '' ) )
					/* translators: %s: error */
					: sprintf( __( 'No se pudo enviar: %s', 'consis-core' ), $error ?: __( 'error desconocido.', 'consis-core' ) ),
			],
			60
		);

		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE ) );
		exit;
	}

	public function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s    = self::all();
		$name = self::OPTION;

		$test = get_transient( 'consis_mail_test_' . get_current_user_id() );
		if ( is_array( $test ) ) {
			delete_transient( 'consis_mail_test_' . get_current_user_id() );
		}

		$text = static function ( string $key, string $label, string $type = 'text', string $help = '', string $placeholder = '' ) use ( $s, $name ): void {
			printf(
				'<tr><th scope="row"><label for="cm-%1$s">%2$s</label></th><td><input type="%3$s" id="cm-%1$s" name="%4$s[%1$s]" value="%5$s" class="regular-text" placeholder="%6$s" autocomplete="off">%7$s</td></tr>',
				esc_attr( $key ),
				esc_html( $label ),
				esc_attr( $type ),
				esc_attr( $name ),
				esc_attr( (string) $s[ $key ] ),
				esc_attr( $placeholder ),
				$help ? '<p class="description">' . wp_kses_post( $help ) . '</p>' : ''
			);
		};
		$check = static function ( string $key, string $label, string $help = '' ) use ( $s, $name ): void {
			printf(
				'<label><input type="checkbox" name="%1$s[%2$s]" value="1" %3$s> %4$s</label>%5$s',
				esc_attr( $name ),
				esc_attr( $key ),
				checked( ! empty( $s[ $key ] ), true, false ),
				esc_html( $label ),
				$help ? '<p class="description">' . wp_kses_post( $help ) . '</p>' : ''
			);
		};

		$ready = self::mailjet_ready();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Leads y correo', 'consis-core' ); ?></h1>
			<p><?php esc_html_e( 'Quién recibe los leads de los formularios del sitio y con qué servicio se envían los correos.', 'consis-core' ); ?></p>

			<?php if ( is_array( $test ) ) : ?>
				<div class="notice notice-<?php echo $test['ok'] ? 'success' : 'error'; ?> is-dismissible"><p><?php echo esc_html( (string) $test['msg'] ); ?></p></div>
			<?php endif; ?>
			<?php settings_errors( self::OPTION ); ?>

			<div class="notice notice-<?php echo $ready ? 'success' : 'warning'; ?> inline"><p>
				<?php
				echo $ready
					? esc_html__( 'Mailjet está activo: todos los correos del sitio (incluidos los avisos de formularios) salen por Mailjet.', 'consis-core' )
					: esc_html__( 'Mailjet no está activo o le falta configuración: los correos salen por el método por defecto (FluentSMTP o el correo del servidor).', 'consis-core' );
				?>
			</p></div>

			<form method="post" action="options.php">
				<?php settings_fields( self::PAGE ); ?>

				<h2><?php esc_html_e( 'Destinatario de los leads', 'consis-core' ); ?></h2>
				<p class="description"><?php esc_html_e( 'Reemplaza al email del administrador en los avisos de Fluent Forms. Si un formulario tiene otro destinatario escrito a mano, se respeta.', 'consis-core' ); ?></p>
				<table class="form-table" role="presentation">
					<?php
					$text( 'to_name', __( 'Nombre', 'consis-core' ), 'text', '', 'Ej.: Equipo comercial' );
					$text( 'to_email', __( 'Email', 'consis-core' ), 'email', esc_html__( 'Vacío = se usa el email del administrador del sitio.', 'consis-core' ), (string) get_option( 'admin_email' ) );
					$text( 'to_role', __( 'Cargo o área', 'consis-core' ) );
					$text( 'to_phone', __( 'Teléfono', 'consis-core' ), 'tel' );
					?>
					<tr><th scope="row"><?php esc_html_e( 'Copia', 'consis-core' ); ?></th><td>
						<?php $check( 'cc_enabled', __( 'Enviar copia de cada lead', 'consis-core' ) ); ?>
						<p><textarea name="<?php echo esc_attr( $name ); ?>[cc_emails]" rows="2" class="large-text" placeholder="persona@consis.com, otra@consis.com"><?php echo esc_textarea( (string) $s['cc_emails'] ); ?></textarea></p>
						<p class="description"><?php esc_html_e( 'Emails en copia (CC), separados por comas. Solo se usan si la casilla está marcada.', 'consis-core' ); ?></p>
					</td></tr>
					<tr><th scope="row"><label for="cm-bcc"><?php esc_html_e( 'Copia oculta (opcional)', 'consis-core' ); ?></label></th><td>
						<textarea id="cm-bcc" name="<?php echo esc_attr( $name ); ?>[bcc_emails]" rows="2" class="large-text"><?php echo esc_textarea( (string) $s['bcc_emails'] ); ?></textarea>
						<p class="description"><?php esc_html_e( 'Emails en copia oculta (CCO), separados por comas.', 'consis-core' ); ?></p>
					</td></tr>
				</table>

				<h2><?php esc_html_e( 'Mailjet', 'consis-core' ); ?></h2>
				<p class="description">
					<?php
					echo wp_kses_post(
						__( 'Las claves están en Mailjet → <em>Account settings → API Key Management</em>. El remitente debe estar validado en Mailjet (<em>Senders & Domains</em>), idealmente con SPF y DKIM del dominio.', 'consis-core' )
					);
					?>
				</p>
				<table class="form-table" role="presentation">
					<tr><th scope="row"><?php esc_html_e( 'Envío', 'consis-core' ); ?></th><td>
						<?php $check( 'mailjet_enabled', __( 'Enviar los correos del sitio con Mailjet', 'consis-core' ) ); ?>
					</td></tr>
					<?php
					if ( defined( 'CONSIS_MAILJET_API_KEY' ) ) {
						echo '<tr><th scope="row">' . esc_html__( 'API Key', 'consis-core' ) . '</th><td><code>CONSIS_MAILJET_API_KEY</code> ' . esc_html__( '(definida en wp-config.php)', 'consis-core' ) . '</td></tr>';
					} else {
						$text( 'api_key', __( 'API Key', 'consis-core' ) );
					}
					if ( defined( 'CONSIS_MAILJET_SECRET_KEY' ) ) {
						echo '<tr><th scope="row">' . esc_html__( 'Secret Key', 'consis-core' ) . '</th><td><code>CONSIS_MAILJET_SECRET_KEY</code> ' . esc_html__( '(definida en wp-config.php)', 'consis-core' ) . '</td></tr>';
					} else {
						$has_secret = '' !== (string) $s['api_secret'];
						?>
						<tr><th scope="row"><label for="cm-api_secret"><?php esc_html_e( 'Secret Key', 'consis-core' ); ?></label></th><td>
							<input type="password" id="cm-api_secret" name="<?php echo esc_attr( $name ); ?>[api_secret]" value="" class="regular-text" autocomplete="new-password" placeholder="<?php echo $has_secret ? esc_attr__( '•••••••• (guardada; vacío = no cambiar)', 'consis-core' ) : ''; ?>">
							<?php if ( $has_secret ) : ?>
								<p><label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[api_secret_clear]" value="1"> <?php esc_html_e( 'Borrar la Secret Key guardada', 'consis-core' ); ?></label></p>
							<?php endif; ?>
						</td></tr>
						<?php
					}
					$text( 'from_email', __( 'Email del remitente', 'consis-core' ), 'email', esc_html__( 'Debe estar validado en Mailjet. Ej.: no-reply@consis.com', 'consis-core' ) );
					$text( 'from_name', __( 'Nombre del remitente', 'consis-core' ) );
					?>
				</table>

				<p class="description"><?php esc_html_e( 'Estos ajustes son propios de cada entorno (local, producción): no viajan con el sync de contenido ni se guardan en git.', 'consis-core' ); ?></p>

				<?php submit_button(); ?>
			</form>

			<hr>
			<h2><?php esc_html_e( 'Probar', 'consis-core' ); ?></h2>
			<p><?php esc_html_e( 'Guarda primero los cambios. La prueba se envía al destinatario y a las copias configuradas.', 'consis-core' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="<?php echo esc_attr( self::TEST_ACTION ); ?>">
				<?php wp_nonce_field( self::TEST_ACTION ); ?>
				<?php submit_button( __( 'Enviar correo de prueba', 'consis-core' ), 'secondary', 'submit', false ); ?>
			</form>
		</div>
		<?php
	}
}
