<?php
/**
 * Plugin Name: ImageToTextTool Contact Form
 * Description: A simple contact form that sends visitor messages to your chosen email address.
 * Version: 1.0.5
 * Author: The Image to Text Tool
 * Author URI: https://theimagetotexttool.com/
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: imagetotexttool-contact-form
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ImageToTextTool_Contact_Form {
	const VERSION = '1.0.5';
	const OPTION  = 'messagebridge_contact_form_settings';
	const NONCE   = 'messagebridge_contact_form_submit';

	public function __construct() {
		add_shortcode( 'imagetotexttool_contact_form', array( $this, 'render_form' ) );
		add_action( 'admin_menu', array( $this, 'admin_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_post_nopriv_mbcf_submit', array( $this, 'handle_submission' ) );
		add_action( 'admin_post_mbcf_submit', array( $this, 'handle_submission' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
		add_action( 'admin_init', array( $this, 'add_privacy_policy_content' ) );
	}

	private function defaults() {
		return array(
			'recipient'       => get_option( 'admin_email' ),
			'form_title'      => 'Get in touch',
			'success_message' => 'Thank you! Your message has been sent successfully.',
			'button_text'     => 'Send message',
			'color'           => '#2563eb',
		);
	}

	private function settings() {
		$saved = get_option( self::OPTION, false );
		if ( false === $saved ) {
			$legacy = get_option( 'fcf_settings', array() );
			$saved = is_array( $legacy ) ? $legacy : array();
			if ( ! empty( $saved ) ) {
				update_option( self::OPTION, $saved );
			}
		}
		return wp_parse_args( is_array( $saved ) ? $saved : array(), $this->defaults() );
	}

	public function register_assets() {
		wp_register_style( 'mbcf-contact-form', false, array(), self::VERSION );
		wp_enqueue_style( 'mbcf-contact-form' );
		$css = '
		.mbcf-wrap{max-width:680px;margin:24px auto;padding:28px;background:#fff;border:1px solid #e5e7eb;border-radius:14px;box-shadow:0 8px 28px rgba(15,23,42,.06);color:#172033}
		.mbcf-wrap *{box-sizing:border-box}.mbcf-title{margin:0 0 8px;font-size:26px;line-height:1.25;font-weight:700;color:#111827}
		.mbcf-description{margin:0 0 22px;color:#64748b;font-size:15px}.mbcf-field{margin:0 0 17px}
		.mbcf-field label{display:block;margin:0 0 7px;font-size:14px;font-weight:600;color:#263449}
		.mbcf-field input,.mbcf-field textarea{display:block;width:100%;padding:12px 14px;border:1px solid #cbd5e1;border-radius:8px;background:#fff;color:#111827;font:inherit;font-size:15px;line-height:1.5;box-shadow:none}
		.mbcf-field input:focus,.mbcf-field textarea:focus{outline:0;border-color:var(--mbcf-color,#2563eb);box-shadow:0 0 0 3px color-mix(in srgb,var(--mbcf-color,#2563eb) 15%,transparent)}
		.mbcf-field textarea{min-height:145px;resize:vertical}.mbcf-submit{display:inline-flex;align-items:center;justify-content:center;padding:12px 22px;border:0;border-radius:8px;background:var(--mbcf-color,#2563eb);color:#fff;font-size:15px;font-weight:650;cursor:pointer;transition:filter .15s ease}
		.mbcf-submit:hover{filter:brightness(.92)}.mbcf-submit:focus-visible{outline:3px solid #93c5fd;outline-offset:3px}
		.mbcf-notice{padding:12px 14px;margin:0 0 18px;border-radius:8px;font-size:14px}.mbcf-success{background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46}.mbcf-error{background:#fef2f2;border:1px solid #fecaca;color:#991b1b}
		.mbcf-hp{position:absolute!important;left:-9999px!important;width:1px!important;height:1px!important;overflow:hidden!important}
		@media(max-width:600px){.mbcf-wrap{padding:20px;margin:18px 0}.mbcf-title{font-size:23px}.mbcf-submit{width:100%}}
		';
		wp_add_inline_style( 'mbcf-contact-form', $css );
	}

	public function render_form( $atts = array() ) {
		$s = $this->settings();
		$atts = shortcode_atts( array( 'title' => $s['form_title'] ), $atts, 'imagetotexttool_contact_form' );
		// Display-only query flag; it does not perform an action or process submitted form data.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Non-sensitive status used only to display a notice.
		$status = isset( $_GET['mbcf_status'] ) ? sanitize_key( wp_unslash( $_GET['mbcf_status'] ) ) : '';
		$notice = '';
		if ( 'success' === $status ) {
			$notice = '<div class="mbcf-notice mbcf-success" role="status">' . esc_html( $s['success_message'] ) . '</div>';
		} elseif ( 'error' === $status ) {
			$notice = '<div class="mbcf-notice mbcf-error" role="alert">Sorry, your message could not be sent. Please check your details and try again.</div>';
		} elseif ( 'invalid' === $status ) {
			$notice = '<div class="mbcf-notice mbcf-error" role="alert">Please complete all required fields with valid information.</div>';
		} elseif ( 'spam' === $status ) {
			$notice = '<div class="mbcf-notice mbcf-error" role="alert">Your submission could not be accepted. Please try again later.</div>';
		}

		$action = admin_url( 'admin-post.php' );
		$form_id = function_exists( 'wp_unique_id' ) ? wp_unique_id( 'mbcf-form-' ) : 'mbcf-form-' . wp_rand( 1000, 999999 );
		$color  = sanitize_hex_color( $s['color'] );
		if ( ! $color ) {
			$color = '#2563eb';
		}

		ob_start();
		?>
		<div class="mbcf-wrap" style="--mbcf-color:<?php echo esc_attr( $color ); ?>">
			<?php echo $notice; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<h2 class="mbcf-title"><?php echo esc_html( $atts['title'] ); ?></h2>
			<p class="mbcf-description">Have a question or suggestion? Send us a message and we'll get back to you.</p>
			<form method="post" action="<?php echo esc_url( $action ); ?>">
				<input type="hidden" name="action" value="mbcf_submit">
				<input type="hidden" name="redirect_to" value="<?php echo esc_url( get_permalink() ? get_permalink() : home_url( '/' ) ); ?>">
				<?php wp_nonce_field( self::NONCE, 'mbcf_nonce' ); ?>
				<div class="mbcf-hp" aria-hidden="true"><label>Leave this field empty<input type="text" name="mbcf_website" tabindex="-1" autocomplete="off"></label></div>
				<div class="mbcf-field">
					<label for="<?php echo esc_attr( $form_id ); ?>-name">Your name <span aria-hidden="true">*</span></label>
					<input id="<?php echo esc_attr( $form_id ); ?>-name" name="mbcf_name" type="text" maxlength="100" autocomplete="name" required>
				</div>
				<div class="mbcf-field">
					<label for="<?php echo esc_attr( $form_id ); ?>-email">Email address <span aria-hidden="true">*</span></label>
					<input id="<?php echo esc_attr( $form_id ); ?>-email" name="mbcf_email" type="email" maxlength="254" autocomplete="email" required>
				</div>
				<div class="mbcf-field">
					<label for="<?php echo esc_attr( $form_id ); ?>-subject">Subject</label>
					<input id="<?php echo esc_attr( $form_id ); ?>-subject" name="mbcf_subject" type="text" maxlength="150">
				</div>
				<div class="mbcf-field">
					<label for="<?php echo esc_attr( $form_id ); ?>-message">Your message <span aria-hidden="true">*</span></label>
					<textarea id="<?php echo esc_attr( $form_id ); ?>-message" name="mbcf_message" maxlength="10000" required></textarea>
				</div>
				<button class="mbcf-submit" type="submit"><?php echo esc_html( $s['button_text'] ); ?></button>
			</form>
		</div>
		<?php
		return ob_get_clean();
	}

	private function redirect_with_status( $status ) {
		// Use the referring page rather than trusting a visitor-supplied redirect URL.
		$url = wp_get_referer();
		if ( ! $url ) {
			$url = home_url( '/' );
		}
		$url = remove_query_arg( 'mbcf_status', $url );
		$url = add_query_arg( 'mbcf_status', $status, $url );
		wp_safe_redirect( $url );
		exit;
	}

	public function handle_submission() {
		if ( ! isset( $_POST['mbcf_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mbcf_nonce'] ) ), self::NONCE ) ) {
			$this->redirect_with_status( 'spam' );
		}

		if ( ! empty( $_POST['mbcf_website'] ) ) {
			$this->redirect_with_status( 'spam' );
		}

		$name    = isset( $_POST['mbcf_name'] ) ? sanitize_text_field( wp_unslash( $_POST['mbcf_name'] ) ) : '';
		$email   = isset( $_POST['mbcf_email'] ) ? sanitize_email( wp_unslash( $_POST['mbcf_email'] ) ) : '';
		$subject = isset( $_POST['mbcf_subject'] ) ? sanitize_text_field( wp_unslash( $_POST['mbcf_subject'] ) ) : '';
		$message = isset( $_POST['mbcf_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['mbcf_message'] ) ) : '';

		if ( '' === $name || ! is_email( $email ) || '' === trim( $message ) || strlen( $message ) > 10000 ) {
			$this->redirect_with_status( 'invalid' );
		}

		// Rate-limit by IP and normalized email so visitors behind the same office or mobile network do not block one another.
		$ip       = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
		$rate_key = 'mbcf_rate_' . hash( 'sha256', $ip . '|' . strtolower( $email ) );
		if ( get_transient( $rate_key ) ) {
			$this->redirect_with_status( 'spam' );
		}
		set_transient( $rate_key, 1, 20 );

		$s = $this->settings();
		$recipient = sanitize_email( $s['recipient'] );
		if ( ! is_email( $recipient ) ) {
			$this->redirect_with_status( 'error' );
		}

		$mail_subject = $subject ? $subject : 'New contact form message';
		$mail_subject = '[Website Contact] ' . $mail_subject;
		$body  = "You have received a new message from your website contact form.\n\n";
		$body .= "Name: " . $name . "\n";
		$body .= "Email: " . $email . "\n";
		$body .= "Subject: " . ( $subject ? $subject : '(not provided)' ) . "\n\n";
		$body .= "Message:\n" . $message . "\n\n";
		$body .= "Website: " . home_url() . "\n";

		$host = wp_parse_url( home_url(), PHP_URL_HOST );
		$host = preg_replace( '/^www\./i', '', (string) $host );
		$from_email = 'wordpress@' . ( $host ? $host : 'localhost.local' );
		$headers = array(
			'Content-Type: text/plain; charset=UTF-8',
			'Reply-To: ' . $name . ' <' . $email . '>',
			'From: ' . wp_specialchars_decode( sanitize_text_field( get_bloginfo( 'name' ) ), ENT_QUOTES ) . ' <' . $from_email . '>',
		);

		$sent = wp_mail( $recipient, $mail_subject, $body, $headers );
		$this->redirect_with_status( $sent ? 'success' : 'error' );
	}

	public function admin_menu() {
		add_options_page(
			'ImageToTextTool Contact Form',
			'ImageToTextTool Contact Form',
			'manage_options',
			'messagebridge-contact-form',
			array( $this, 'settings_page' )
		);
	}

	public function register_settings() {
		register_setting( 'mbcf_settings_group', self::OPTION, array( $this, 'sanitize_settings' ) );
	}

	public function sanitize_settings( $input ) {
		$defaults = $this->defaults();
		$out = array();
		$out['recipient'] = isset( $input['recipient'] ) ? sanitize_email( $input['recipient'] ) : $defaults['recipient'];
		if ( ! is_email( $out['recipient'] ) ) {
			$out['recipient'] = $defaults['recipient'];
		}
		$out['form_title'] = isset( $input['form_title'] ) ? sanitize_text_field( $input['form_title'] ) : $defaults['form_title'];
		$out['success_message'] = isset( $input['success_message'] ) ? sanitize_text_field( $input['success_message'] ) : $defaults['success_message'];
		$out['button_text'] = isset( $input['button_text'] ) ? sanitize_text_field( $input['button_text'] ) : $defaults['button_text'];
		$out['color'] = isset( $input['color'] ) ? sanitize_hex_color( $input['color'] ) : $defaults['color'];
		if ( ! $out['color'] ) {
			$out['color'] = $defaults['color'];
		}
		return $out;
	}


	public function add_privacy_policy_content() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$content = '<p>When a visitor submits this contact form, the name, email address, optional subject, and message are sent by email to the recipient configured by the site administrator. This plugin does not save message contents or contact details in the WordPress database. For basic abuse prevention, it temporarily stores a hashed combination of the visitor IP address and email address in a WordPress transient for up to 20 seconds. The site owner should explain this processing in the site privacy policy.</p>';
		wp_add_privacy_policy_content( 'ImageToTextTool Contact Form', wp_kses_post( $content ) );
	}

	public function settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s = $this->settings();
		?>
		<div class="wrap">
			<h1>ImageToTextTool Contact Form</h1>
			<p>Choose where contact form messages should be delivered and customize the form's appearance.</p>
			<form method="post" action="options.php">
				<?php settings_fields( 'mbcf_settings_group' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="mbcf-recipient">Notification email</label></th>
						<td><input id="mbcf-recipient" class="regular-text" type="email" name="<?php echo esc_attr( self::OPTION ); ?>[recipient]" value="<?php echo esc_attr( $s['recipient'] ); ?>" required>
						<p class="description">Contact form submissions will be sent to this email address.</p></td>
					</tr>
					<tr>
						<th scope="row"><label for="mbcf-title">Form title</label></th>
						<td><input id="mbcf-title" class="regular-text" type="text" name="<?php echo esc_attr( self::OPTION ); ?>[form_title]" value="<?php echo esc_attr( $s['form_title'] ); ?>"></td>
					</tr>
					<tr>
						<th scope="row"><label for="mbcf-success">Success message</label></th>
						<td><input id="mbcf-success" class="regular-text" type="text" name="<?php echo esc_attr( self::OPTION ); ?>[success_message]" value="<?php echo esc_attr( $s['success_message'] ); ?>"></td>
					</tr>
					<tr>
						<th scope="row"><label for="mbcf-button">Button text</label></th>
						<td><input id="mbcf-button" class="regular-text" type="text" name="<?php echo esc_attr( self::OPTION ); ?>[button_text]" value="<?php echo esc_attr( $s['button_text'] ); ?>"></td>
					</tr>
					<tr>
						<th scope="row"><label for="mbcf-color">Button color</label></th>
						<td><input id="mbcf-color" type="color" name="<?php echo esc_attr( self::OPTION ); ?>[color]" value="<?php echo esc_attr( $s['color'] ); ?>"></td>
					</tr>
				</table>
				<?php submit_button( 'Save settings' ); ?>
			</form>
			<hr>
			<h2>How to use</h2>
			<p>Add this shortcode to any page, post, or shortcode-enabled widget:</p>
			<code>[imagetotexttool_contact_form]</code>
			<p>You can optionally override the title: <code>[imagetotexttool_contact_form title="Contact our team"]</code></p>
			<p><strong>Email delivery note:</strong> This plugin uses your WordPress site's mail service. If messages do not arrive, ask your hosting provider to check PHP mail or configure authenticated SMTP. SMTP setup is not included in this plugin.</p>
		</div>
		<?php
	}
}

new ImageToTextTool_Contact_Form();
