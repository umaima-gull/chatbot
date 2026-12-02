<?php
/**
 * Plugin Name: Replio Connector
 * Description: Connects your website to Replio. Adds the chat icon and sends your WooCommerce orders to your Replio dashboard.
 * Version: 1.0.0
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * Author: Replio
 * License: GPLv2 or later
 * Text Domain: replio-connector
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Replio ka address. Apne server par lagane se pehle yahan badal dein (ya Settings > Replio mein).
define( 'REPLIO_DEFAULT_URL', 'http://localhost:8000' );

add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);

final class Replio_Connector {

	const BATCH = 50;

	/** @var array<int,true> */
	private $queued = array();

	/** @var array<int,true> */
	private $deleted = array();

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_post_replio_connect', array( $this, 'handle_connect' ) );
		add_action( 'admin_post_replio_disconnect', array( $this, 'handle_disconnect' ) );
		add_action( 'admin_post_replio_sync', array( $this, 'handle_sync' ) );
		add_action( 'wp_footer', array( $this, 'footer_widget' ), 99 );

		// Orders: jis order mein kuch badle, uska id yaad rakho aur request ke aakhir mein ek saath bhejo
		foreach ( array( 'woocommerce_new_order', 'woocommerce_update_order', 'woocommerce_order_status_changed', 'woocommerce_checkout_order_processed' ) as $hook ) {
			add_action( $hook, array( $this, 'queue_order' ), 20, 1 );
		}
		foreach ( array( 'woocommerce_trash_order', 'woocommerce_delete_order' ) as $hook ) {
			add_action( $hook, array( $this, 'queue_deleted' ), 20, 1 );
		}
		add_action( 'wp_trash_post', array( $this, 'queue_deleted_post' ), 20, 1 );
		add_action( 'before_delete_post', array( $this, 'queue_deleted_post' ), 20, 1 );
		add_action( 'shutdown', array( $this, 'flush' ), 5 );
	}

	/* ---------- small helpers ---------- */

	private function server() {
		return rtrim( (string) get_option( 'replio_url', REPLIO_DEFAULT_URL ), '/' );
	}

	private function token() {
		return (string) get_option( 'replio_token', '' );
	}

	private function connected() {
		return '' !== $this->token();
	}

	private function woo() {
		return class_exists( 'WooCommerce' ) && function_exists( 'wc_get_orders' );
	}

	private function notice( $type, $message ) {
		set_transient( 'replio_notice_' . get_current_user_id(), array( $type, $message ), 120 );
	}

	private function back() {
		wp_safe_redirect( admin_url( 'options-general.php?page=replio' ) );
		exit;
	}

	/**
	 * Replio ko request bhejta hai.
	 *
	 * @return array{0:int,1:array}|string  [status, json] ya error ka matn
	 */
	private function call( $path, array $body, $token = '' ) {
		$headers = array(
			'Content-Type' => 'application/json',
			'Accept'       => 'application/json',
		);

		if ( '' !== $token ) {
			$headers['Authorization'] = 'Bearer ' . $token;
		}

		$res = wp_remote_post(
			$this->server() . '/api/plugin/' . $path,
			array(
				'timeout' => 25,
				'headers' => $headers,
				'body'    => wp_json_encode( $body ),
			)
		);

		if ( is_wp_error( $res ) ) {
			return 'Could not reach Replio at ' . $this->server() . ': ' . $res->get_error_message();
		}

		$data = json_decode( wp_remote_retrieve_body( $res ), true );

		return array( (int) wp_remote_retrieve_response_code( $res ), is_array( $data ) ? $data : array() );
	}

	private function message( $status, array $data ) {
		if ( ! empty( $data['message'] ) ) {
			return (string) $data['message'];
		}

		return 'Replio answered with an error (' . $status . ').';
	}

	/* ---------- admin page ---------- */

	public function menu() {
		add_options_page( 'Replio', 'Replio', 'manage_options', 'replio', array( $this, 'page' ) );
	}

	public function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$key    = 'replio_notice_' . get_current_user_id();
		$notice = get_transient( $key );
		delete_transient( $key );

		$last = get_option( 'replio_last_sync' );
		?>
		<div class="wrap">
			<h1>Replio</h1>

			<?php if ( $notice ) : ?>
				<div class="notice notice-<?php echo 'success' === $notice[0] ? 'success' : 'error'; ?> is-dismissible"><p><?php echo esc_html( $notice[1] ); ?></p></div>
			<?php endif; ?>

			<?php if ( $this->connected() ) : ?>
				<p><strong>Status:</strong> <span style="color:#11663f;font-weight:700;">Connected</span> to <?php echo esc_html( $this->server() ); ?></p>
				<p>The chat icon is shown on your website.
					<?php echo $this->woo() ? 'WooCommerce orders are sent to your Replio dashboard.' : 'Install WooCommerce to send orders too.'; ?></p>

				<?php if ( is_array( $last ) ) : ?>
					<p>Last orders sync: <?php echo esc_html( wp_date( 'Y-m-d H:i', (int) $last['time'] ) ); ?>
						<?php echo empty( $last['error'] ) ? '(' . (int) $last['count'] . ' orders sent)' : '- ' . esc_html( $last['error'] ); ?></p>
				<?php endif; ?>

				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;margin-right:8px;">
					<input type="hidden" name="action" value="replio_sync">
					<?php wp_nonce_field( 'replio_sync' ); ?>
					<?php submit_button( 'Send all orders now', 'primary', 'submit', false, $this->woo() ? array() : array( 'disabled' => 'disabled' ) ); ?>
				</form>

				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;">
					<input type="hidden" name="action" value="replio_disconnect">
					<?php wp_nonce_field( 'replio_disconnect' ); ?>
					<?php submit_button( 'Disconnect', 'secondary', 'submit', false ); ?>
				</form>
			<?php else : ?>
				<p>In your Replio dashboard open Stores, choose this website and copy its connect code. Paste it below.</p>

				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="replio_connect">
					<?php wp_nonce_field( 'replio_connect' ); ?>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="replio_code">Connect code</label></th>
							<td><input id="replio_code" name="code" type="text" class="regular-text" maxlength="20" autocomplete="off" required style="text-transform:uppercase;letter-spacing:.1em;"></td>
						</tr>
						<tr>
							<th scope="row"><label for="replio_url">Replio address</label></th>
							<td>
								<input id="replio_url" name="replio_url" type="url" class="regular-text" value="<?php echo esc_attr( $this->server() ); ?>" required>
								<p class="description">Leave as it is unless Replio told you a different address.</p>
							</td>
						</tr>
					</table>
					<?php submit_button( 'Connect' ); ?>
				</form>
			<?php endif; ?>
		</div>
		<?php
	}

	/* ---------- connect / disconnect / sync ---------- */

	public function handle_connect() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed.' );
		}
		check_admin_referer( 'replio_connect' );

		$code = strtoupper( sanitize_text_field( wp_unslash( $_POST['code'] ?? '' ) ) );
		$url  = esc_url_raw( trim( wp_unslash( $_POST['replio_url'] ?? '' ) ), array( 'http', 'https' ) );

		if ( '' === $code || '' === $url ) {
			$this->notice( 'error', 'Enter the connect code and the Replio address.' );
			$this->back();
		}

		update_option( 'replio_url', rtrim( $url, '/' ), false );

		$res = $this->call( 'connect', array( 'code' => $code, 'site_url' => home_url() ) );

		if ( is_string( $res ) ) {
			$this->notice( 'error', $res );
			$this->back();
		}

		list( $status, $data ) = $res;

		if ( 200 !== $status || empty( $data['token'] ) ) {
			$this->notice( 'error', $this->message( $status, $data ) );
			$this->back();
		}

		update_option( 'replio_token', (string) $data['token'], false );
		update_option( 'replio_public_key', (string) ( $data['public_key'] ?? '' ), false );
		update_option( 'replio_widget_url', esc_url_raw( (string) ( $data['widget_url'] ?? '' ) ), false );

		$text = 'Connected to Replio.';

		if ( empty( $data['public_key'] ) ) {
			$text .= ' The chat icon will appear after you turn on a chatbot in Replio.';
		}

		if ( $this->woo() ) {
			list( $sent, $error ) = $this->import_all( 20 );
			$text                 .= $error ? ' Orders could not be sent yet: ' . $error : ' ' . $sent . ' orders sent.';
		}

		$this->notice( 'success', $text );
		$this->back();
	}

	public function handle_disconnect() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed.' );
		}
		check_admin_referer( 'replio_disconnect' );

		$this->forget();
		$this->notice( 'success', 'Disconnected. To connect again, make a new code in Replio.' );
		$this->back();
	}

	public function handle_sync() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed.' );
		}
		check_admin_referer( 'replio_sync' );

		if ( ! $this->connected() || ! $this->woo() ) {
			$this->notice( 'error', 'Connect to Replio and activate WooCommerce first.' );
			$this->back();
		}

		list( $sent, $error ) = $this->import_all( 200 );

		if ( $error ) {
			$this->notice( 'error', $error );
		} else {
			$this->notice( 'success', $sent . ' orders sent to Replio.' );
		}

		$this->back();
	}

	private function forget() {
		foreach ( array( 'replio_token', 'replio_public_key', 'replio_widget_url', 'replio_last_sync' ) as $name ) {
			delete_option( $name );
		}
	}

	/* ---------- chat icon ---------- */

	public function footer_widget() {
		$key = (string) get_option( 'replio_public_key', '' );
		$src = (string) get_option( 'replio_widget_url', '' );

		if ( ! $this->connected() || '' === $key || '' === $src ) {
			return;
		}

		echo '<script src="' . esc_url( $src ) . '" data-key="' . esc_attr( $key ) . '" defer></script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
	}

	/* ---------- orders ---------- */

	private function map_order( $order ) {
		$items = array();

		foreach ( $order->get_items() as $item ) {
			$items[] = array(
				'name'     => (string) $item->get_name(),
				'quantity' => (int) $item->get_quantity(),
			);
		}

		$name   = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
		$placed = $order->get_date_created();
		$status = $order->get_status();

		return array(
			'external_id'    => (string) $order->get_id(),
			'number'         => (string) $order->get_order_number(),
			'status'         => (string) $status,
			'status_label'   => (string) wc_get_order_status_name( $status ),
			'payment'        => (string) $order->get_payment_method_title(),
			'total'          => (float) $order->get_total(),
			'currency'       => (string) $order->get_currency(),
			'customer_name'  => $name,
			'customer_email' => (string) $order->get_billing_email(),
			'items'          => array_slice( $items, 0, 50 ),
			'placed_at'      => $placed ? $placed->date( 'c' ) : null,
		);
	}

	/** Orders (aur hataye gaye ids) Replio ko bhejta hai. Kamyab ho to null, warna error ka matn. */
	private function send( array $orders, array $deleted = array() ) {
		$res = $this->call( 'orders', array( 'orders' => array_values( $orders ), 'deleted' => array_values( $deleted ) ), $this->token() );

		if ( is_string( $res ) ) {
			return $res;
		}

		list( $status, $data ) = $res;

		if ( 401 === $status ) {
			$this->forget();

			return 'Replio no longer knows this connection. Connect again with a new code.';
		}

		return 200 === $status ? null : $this->message( $status, $data );
	}

	/** Saare orders pages mein bhejta hai. @return array{0:int,1:string} */
	private function import_all( $max_pages ) {
		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 300 ); // phpcs:ignore
		}

		$sent  = 0;
		$error = '';

		for ( $page = 1; $page <= $max_pages; $page++ ) {
			$orders = wc_get_orders(
				array(
					'type'    => 'shop_order',
					'status'  => 'any',
					'limit'   => self::BATCH,
					'paged'   => $page,
					'orderby' => 'date',
					'order'   => 'DESC',
					'return'  => 'objects',
				)
			);

			if ( ! $orders ) {
				break;
			}

			$rows = array();
			foreach ( $orders as $order ) {
				if ( in_array( $order->get_status(), array( 'trash', 'auto-draft', 'checkout-draft' ), true ) ) {
					continue;
				}
				$rows[] = $this->map_order( $order );
			}

			$error = (string) $this->send( $rows );

			if ( '' !== $error ) {
				break;
			}

			$sent += count( $rows );

			if ( count( $orders ) < self::BATCH ) {
				break;
			}
		}

		update_option( 'replio_last_sync', array( 'time' => time(), 'count' => $sent, 'error' => $error ), false );

		return array( $sent, $error );
	}

	public function queue_order( $order_id ) {
		if ( $this->connected() ) {
			$this->queued[ (int) $order_id ] = true;
		}
	}

	public function queue_deleted( $order_id ) {
		if ( $this->connected() ) {
			$this->deleted[ (int) $order_id ] = true;
		}
	}

	public function queue_deleted_post( $post_id ) {
		if ( $this->connected() && 'shop_order' === get_post_type( $post_id ) ) {
			$this->deleted[ (int) $post_id ] = true;
		}
	}

	/** Request khatam hone par jama hue orders ek saath bhejta hai */
	public function flush() {
		if ( ! $this->connected() || ! $this->woo() || ( ! $this->queued && ! $this->deleted ) ) {
			return;
		}

		// Visitor ko jawab pehle bhej do, phir Replio ko batao
		if ( function_exists( 'fastcgi_finish_request' ) ) {
			fastcgi_finish_request();
		}

		$rows    = array();
		$deleted = array_keys( $this->deleted );

		foreach ( array_keys( $this->queued ) as $id ) {
			if ( isset( $this->deleted[ $id ] ) ) {
				continue;
			}

			$order = wc_get_order( $id );

			if ( ! $order || $order instanceof WC_Order_Refund ) {
				continue;
			}

			$status = $order->get_status();

			if ( 'trash' === $status ) {
				$deleted[] = $id;
			} elseif ( ! in_array( $status, array( 'auto-draft', 'checkout-draft' ), true ) ) {
				$rows[] = $this->map_order( $order );
			}
		}

		$deleted = array_map( 'strval', array_values( array_unique( $deleted ) ) );

		foreach ( array_chunk( $rows, 100 ) as $i => $chunk ) {
			$error = $this->send( $chunk, 0 === $i ? array_slice( $deleted, 0, 100 ) : array() );
			update_option( 'replio_last_sync', array( 'time' => time(), 'count' => count( $chunk ), 'error' => (string) $error ), false );
		}

		if ( ! $rows && $deleted ) {
			$error = $this->send( array(), array_slice( $deleted, 0, 100 ) );
			update_option( 'replio_last_sync', array( 'time' => time(), 'count' => 0, 'error' => (string) $error ), false );
		}

		$this->queued  = array();
		$this->deleted = array();
	}
}

new Replio_Connector();