<?php
/**
 * Plugin Name:       Return Deadline Label for WooCommerce
 * Plugin URI:        https://tapcrateplays.pages.dev/
 * Description:       Show a clear "return by" deadline label on WooCommerce product pages and shop listings. Set your return window once; the deadline date updates automatically every day.
 * Version:           1.0.0
 * Author:            TapCrate
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       return-deadline-label-for-woocommerce
 * Domain Path:       /languages
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * WC requires at least: 7.0
 * WC tested up to:   9.0
 *
 * @package ReturnDeadlineLabel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'RDLFW_VERSION', '1.0.0' );
define( 'RDLFW_OPTION', 'rdlfw_settings' );
define( 'RDLFW_PLUGIN_FILE', __FILE__ );

/**
 * Declare compatibility with WooCommerce High-Performance Order Storage.
 * This plugin stores no order data; it only reads product settings.
 */
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
				'custom_order_tables',
				RDLFW_PLUGIN_FILE,
				true
			);
		}
	}
);

/**
 * Default settings.
 *
 * @return array<string,mixed>
 */
function rdlfw_defaults() {
	return array(
		'enabled'          => 1,
		'days'             => 30,
		'template'         => __( 'Free returns within {days} days — return by {date}', 'return-deadline-label-for-woocommerce' ),
		'position'         => 'after_price',
		'show_on_shop'     => 1,
		'skip_downloadable' => 1,
		'bg_color'         => '#eef7ee',
		'text_color'       => '#1d5c2e',
		'border_color'     => '#9fce9f',
	);
}

/**
 * Get merged settings.
 *
 * @return array<string,mixed>
 */
function rdlfw_get_settings() {
	$saved = get_option( RDLFW_OPTION, array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}
	return array_merge( rdlfw_defaults(), $saved );
}

/**
 * Sanitize settings submitted from the settings page.
 *
 * @param mixed $input Raw input.
 * @return array<string,mixed>
 */
function rdlfw_sanitize_settings( $input ) {
	$defaults = rdlfw_defaults();
	if ( ! is_array( $input ) ) {
		return $defaults;
	}

	$positions = array( 'after_price', 'before_add_to_cart', 'after_add_to_cart', 'shortcode_only' );
	$position  = isset( $input['position'] ) ? sanitize_key( wp_unslash( $input['position'] ) ) : $defaults['position'];
	if ( ! in_array( $position, $positions, true ) ) {
		$position = $defaults['position'];
	}

	$days = isset( $input['days'] ) ? absint( $input['days'] ) : $defaults['days'];
	if ( $days < 1 ) {
		$days = 1;
	}
	if ( $days > 3650 ) {
		$days = 3650;
	}

	$template = isset( $input['template'] )
		? sanitize_text_field( wp_unslash( $input['template'] ) )
		: $defaults['template'];
	if ( '' === $template ) {
		$template = $defaults['template'];
	}

	return array(
		'enabled'           => empty( $input['enabled'] ) ? 0 : 1,
		'days'              => $days,
		'template'          => $template,
		'position'          => $position,
		'show_on_shop'      => empty( $input['show_on_shop'] ) ? 0 : 1,
		'skip_downloadable' => empty( $input['skip_downloadable'] ) ? 0 : 1,
		'bg_color'          => rdlfw_sanitize_color( $input, 'bg_color', $defaults ),
		'text_color'        => rdlfw_sanitize_color( $input, 'text_color', $defaults ),
		'border_color'      => rdlfw_sanitize_color( $input, 'border_color', $defaults ),
	);
}

/**
 * Sanitize one hex color setting, falling back to its default.
 *
 * @param array<string,mixed> $input    Raw input.
 * @param string              $key      Setting key.
 * @param array<string,mixed> $defaults Default settings.
 * @return string
 */
function rdlfw_sanitize_color( $input, $key, $defaults ) {
	if ( ! isset( $input[ $key ] ) ) {
		return $defaults[ $key ];
	}
	$color = sanitize_hex_color( wp_unslash( $input[ $key ] ) );
	return $color ? $color : $defaults[ $key ];
}

/**
 * Register the setting.
 */
function rdlfw_register_settings() {
	register_setting(
		'rdlfw_settings_group',
		RDLFW_OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'rdlfw_sanitize_settings',
			'default'           => rdlfw_defaults(),
		)
	);
}
add_action( 'admin_init', 'rdlfw_register_settings' );

/**
 * Add the settings page under WooCommerce when available, else Settings.
 */
function rdlfw_add_settings_page() {
	$parent = class_exists( 'WooCommerce' ) ? 'woocommerce' : 'options-general.php';
	add_submenu_page(
		$parent,
		__( 'Return Deadline Label', 'return-deadline-label-for-woocommerce' ),
		__( 'Return Deadline Label', 'return-deadline-label-for-woocommerce' ),
		'manage_woocommerce',
		'return-deadline-label',
		'rdlfw_render_settings_page'
	);
}
add_action( 'admin_menu', 'rdlfw_add_settings_page' );

/**
 * Render the settings page. Uses the Settings API (nonce + capability
 * are enforced by options.php and the menu capability above).
 */
function rdlfw_render_settings_page() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}
	$s = rdlfw_get_settings();
	?>
	<div class="wrap">
		<h1><?php echo esc_html__( 'Return Deadline Label for WooCommerce', 'return-deadline-label-for-woocommerce' ); ?></h1>
		<p>
			<?php echo esc_html__( 'Show shoppers exactly how long they have to return an item. The deadline date is calculated from today plus your return window, so it never goes stale.', 'return-deadline-label-for-woocommerce' ); ?>
		</p>
		<p>
			<strong><?php echo esc_html__( 'Preview:', 'return-deadline-label-for-woocommerce' ); ?></strong>
			<?php echo wp_kses_post( rdlfw_render_label( null, $s ) ); ?>
		</p>
		<form method="post" action="options.php">
			<?php settings_fields( 'rdlfw_settings_group' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php echo esc_html__( 'Enable label', 'return-deadline-label-for-woocommerce' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="<?php echo esc_attr( RDLFW_OPTION ); ?>[enabled]" value="1" <?php checked( 1, (int) $s['enabled'] ); ?> />
							<?php echo esc_html__( 'Show the return deadline label', 'return-deadline-label-for-woocommerce' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="rdlfw-days"><?php echo esc_html__( 'Return window (days)', 'return-deadline-label-for-woocommerce' ); ?></label>
					</th>
					<td>
						<input id="rdlfw-days" type="number" min="1" max="3650" step="1"
							name="<?php echo esc_attr( RDLFW_OPTION ); ?>[days]"
							value="<?php echo esc_attr( (string) (int) $s['days'] ); ?>" class="small-text" />
						<p class="description"><?php echo esc_html__( 'A single product can override this in Product data → General → Return window override.', 'return-deadline-label-for-woocommerce' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="rdlfw-template"><?php echo esc_html__( 'Label text', 'return-deadline-label-for-woocommerce' ); ?></label>
					</th>
					<td>
						<input id="rdlfw-template" type="text" class="large-text"
							name="<?php echo esc_attr( RDLFW_OPTION ); ?>[template]"
							value="<?php echo esc_attr( $s['template'] ); ?>" />
						<p class="description">
							<?php echo esc_html__( 'Use {days} for the number of days and {date} for the deadline date. Example: Returns within {days} days — return by {date}.', 'return-deadline-label-for-woocommerce' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="rdlfw-position"><?php echo esc_html__( 'Position on product page', 'return-deadline-label-for-woocommerce' ); ?></label>
					</th>
					<td>
						<select id="rdlfw-position" name="<?php echo esc_attr( RDLFW_OPTION ); ?>[position]">
							<?php
							$options = array(
								'after_price'        => __( 'After price', 'return-deadline-label-for-woocommerce' ),
								'before_add_to_cart' => __( 'Before add-to-cart button', 'return-deadline-label-for-woocommerce' ),
								'after_add_to_cart'  => __( 'After add-to-cart button', 'return-deadline-label-for-woocommerce' ),
								'shortcode_only'     => __( 'Shortcode only (no automatic position)', 'return-deadline-label-for-woocommerce' ),
							);
							foreach ( $options as $value => $label ) :
								?>
								<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $value, $s['position'] ); ?>>
									<?php echo esc_html( $label ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php echo esc_html__( 'Shop / category pages', 'return-deadline-label-for-woocommerce' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="<?php echo esc_attr( RDLFW_OPTION ); ?>[show_on_shop]" value="1" <?php checked( 1, (int) $s['show_on_shop'] ); ?> />
							<?php echo esc_html__( 'Also show a compact label under each product title in listings', 'return-deadline-label-for-woocommerce' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php echo esc_html__( 'Downloadable products', 'return-deadline-label-for-woocommerce' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="<?php echo esc_attr( RDLFW_OPTION ); ?>[skip_downloadable]" value="1" <?php checked( 1, (int) $s['skip_downloadable'] ); ?> />
							<?php echo esc_html__( 'Hide the label on downloadable products', 'return-deadline-label-for-woocommerce' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php echo esc_html__( 'Colors', 'return-deadline-label-for-woocommerce' ); ?></th>
					<td>
						<label>
							<?php echo esc_html__( 'Background', 'return-deadline-label-for-woocommerce' ); ?>
							<input type="color" name="<?php echo esc_attr( RDLFW_OPTION ); ?>[bg_color]" value="<?php echo esc_attr( $s['bg_color'] ); ?>" />
						</label>
						<label>
							<?php echo esc_html__( 'Text', 'return-deadline-label-for-woocommerce' ); ?>
							<input type="color" name="<?php echo esc_attr( RDLFW_OPTION ); ?>[text_color]" value="<?php echo esc_attr( $s['text_color'] ); ?>" />
						</label>
						<label>
							<?php echo esc_html__( 'Border', 'return-deadline-label-for-woocommerce' ); ?>
							<input type="color" name="<?php echo esc_attr( RDLFW_OPTION ); ?>[border_color]" value="<?php echo esc_attr( $s['border_color'] ); ?>" />
						</label>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
		<h2><?php echo esc_html__( 'Shortcodes', 'return-deadline-label-for-woocommerce' ); ?></h2>
		<p><code>[return_deadline_label]</code> — <?php echo esc_html__( 'the full styled label for the current product.', 'return-deadline-label-for-woocommerce' ); ?></p>
		<p><code>[return_deadline_date]</code> — <?php echo esc_html__( 'just the deadline date as plain text, for use inside your own sentence.', 'return-deadline-label-for-woocommerce' ); ?></p>
		<p class="description">
			<?php echo esc_html__( 'This label is informational only. It does not create, change, or enforce your store return policy; make sure the days you enter match your published policy and local consumer law.', 'return-deadline-label-for-woocommerce' ); ?>
		</p>
	</div>
	<?php
}

/**
 * Add a per-product return-window override field (Product data → General).
 */
function rdlfw_product_override_field() {
	global $post;
	if ( ! $post ) {
		return;
	}
	$value = get_post_meta( $post->ID, '_rdlfw_days', true );
	echo '<div class="options_group">';
	woocommerce_wp_text_input(
		array(
			'id'                => '_rdlfw_days',
			'label'             => __( 'Return window override (days)', 'return-deadline-label-for-woocommerce' ),
			'description'       => __( 'Leave empty to use the store-wide return window. Enter 0 to hide the label for this product.', 'return-deadline-label-for-woocommerce' ),
			'desc_tip'          => true,
			'type'              => 'number',
			'value'             => $value,
			'custom_attributes' => array(
				'min'  => '0',
				'max'  => '3650',
				'step' => '1',
			),
		)
	);
	echo '</div>';
}
add_action( 'woocommerce_product_options_general_product_data', 'rdlfw_product_override_field' );

/**
 * Save the per-product override. WooCommerce verifies its own meta nonce
 * before firing this hook; we verify it again before writing.
 *
 * @param int $post_id Product ID.
 */
function rdlfw_save_product_override( $post_id ) {
	if ( ! isset( $_POST['woocommerce_meta_nonce'] ) ) {
		return;
	}
	$nonce = sanitize_text_field( wp_unslash( $_POST['woocommerce_meta_nonce'] ) );
	if ( ! wp_verify_nonce( $nonce, 'woocommerce_save_data' ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_product', $post_id ) ) {
		return;
	}
	if ( ! isset( $_POST['_rdlfw_days'] ) ) {
		return;
	}
	$raw = sanitize_text_field( wp_unslash( $_POST['_rdlfw_days'] ) );
	if ( '' === $raw ) {
		delete_post_meta( $post_id, '_rdlfw_days' );
		return;
	}
	$days = absint( $raw );
	if ( $days > 3650 ) {
		$days = 3650;
	}
	update_post_meta( $post_id, '_rdlfw_days', $days );
}
add_action( 'woocommerce_process_product_meta', 'rdlfw_save_product_override' );

/**
 * Resolve the return window for a product.
 * Returns 0 when the label must be hidden for this product.
 *
 * @param WC_Product|null $product Product, or null for store-wide value.
 * @param array<string,mixed> $settings Settings.
 * @return int
 */
function rdlfw_resolve_days( $product, $settings ) {
	if ( $product instanceof WC_Product ) {
		if ( ! empty( $settings['skip_downloadable'] ) && $product->is_downloadable() ) {
			return 0;
		}
		$override = get_post_meta( $product->get_id(), '_rdlfw_days', true );
		if ( '' !== $override && null !== $override ) {
			return absint( $override );
		}
	}
	return absint( $settings['days'] );
}

/**
 * Deadline date string for a given number of days from today,
 * in the site timezone and locale date format.
 *
 * @param int $days Return window in days.
 * @return string
 */
function rdlfw_deadline_date( $days ) {
	$timestamp = current_time( 'timestamp' ) + ( absint( $days ) * DAY_IN_SECONDS );
	return date_i18n( get_option( 'date_format' ), $timestamp );
}

/**
 * Build the label HTML. Returns an empty string when hidden.
 *
 * @param WC_Product|null     $product  Product, or null for a generic preview.
 * @param array<string,mixed> $settings Settings.
 * @param bool                $compact  Compact listing style.
 * @return string
 */
function rdlfw_render_label( $product, $settings, $compact = false ) {
	if ( empty( $settings['enabled'] ) ) {
		return '';
	}
	$days = rdlfw_resolve_days( $product, $settings );
	if ( $days < 1 ) {
		return '';
	}
	$text = str_replace(
		array( '{days}', '{date}' ),
		array( (string) $days, rdlfw_deadline_date( $days ) ),
		$settings['template']
	);
	/**
	 * Filter the return deadline label text.
	 *
	 * @param string          $text    Label text after placeholder replacement.
	 * @param int             $days    Return window in days.
	 * @param WC_Product|null $product Product, or null for a generic preview.
	 */
	$text = apply_filters( 'rdlfw_label_text', $text, $days, $product );

	$style = sprintf(
		'background-color:%1$s;color:%2$s;border-color:%3$s;',
		esc_attr( $settings['bg_color'] ),
		esc_attr( $settings['text_color'] ),
		esc_attr( $settings['border_color'] )
	);
	$class = 'rdlfw-label' . ( $compact ? ' rdlfw-label--compact' : '' );

	return sprintf(
		'<p class="%1$s" style="%2$s" role="note"><span class="rdlfw-label__icon" aria-hidden="true">&#8635;</span> %3$s</p>',
		esc_attr( $class ),
		$style,
		esc_html( $text )
	);
}

/**
 * Echo the label for the current global product.
 *
 * @param bool $compact Compact listing style.
 */
function rdlfw_echo_label( $compact = false ) {
	global $product;
	$current = ( $product instanceof WC_Product ) ? $product : null;
	// Output is built with esc_html/esc_attr in rdlfw_render_label().
	echo rdlfw_render_label( $current, rdlfw_get_settings(), $compact ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

/**
 * Enqueue the small stylesheet on the front end only.
 */
function rdlfw_enqueue_assets() {
	$settings = rdlfw_get_settings();
	if ( empty( $settings['enabled'] ) ) {
		return;
	}
	wp_enqueue_style(
		'return-deadline-label',
		plugins_url( 'assets/css/return-deadline-label.css', RDLFW_PLUGIN_FILE ),
		array(),
		RDLFW_VERSION
	);
}
add_action( 'wp_enqueue_scripts', 'rdlfw_enqueue_assets' );

/**
 * Wire the automatic display positions chosen in settings.
 */
function rdlfw_wire_positions() {
	if ( is_admin() ) {
		return;
	}
	$settings = rdlfw_get_settings();
	if ( empty( $settings['enabled'] ) ) {
		return;
	}

	switch ( $settings['position'] ) {
		case 'after_price':
			// Price is priority 10 in woocommerce_single_product_summary.
			add_action( 'woocommerce_single_product_summary', 'rdlfw_echo_label', 15 );
			break;
		case 'before_add_to_cart':
			add_action( 'woocommerce_before_add_to_cart_form', 'rdlfw_echo_label' );
			break;
		case 'after_add_to_cart':
			add_action( 'woocommerce_after_add_to_cart_button', 'rdlfw_echo_label' );
			break;
		case 'shortcode_only':
		default:
			break;
	}

	if ( ! empty( $settings['show_on_shop'] ) ) {
		add_action(
			'woocommerce_after_shop_loop_item_title',
			static function () {
				rdlfw_echo_label( true );
			},
			15
		);
	}
}
add_action( 'wp', 'rdlfw_wire_positions' );

/**
 * Shortcode: [return_deadline_label]
 *
 * @return string
 */
function rdlfw_shortcode_label() {
	global $product;
	$current = ( $product instanceof WC_Product ) ? $product : null;
	// Make sure the stylesheet is present even outside product templates.
	rdlfw_enqueue_assets();
	return rdlfw_render_label( $current, rdlfw_get_settings() );
}
add_shortcode( 'return_deadline_label', 'rdlfw_shortcode_label' );

/**
 * Shortcode: [return_deadline_date]
 *
 * @return string
 */
function rdlfw_shortcode_date() {
	global $product;
	$settings = rdlfw_get_settings();
	if ( empty( $settings['enabled'] ) ) {
		return '';
	}
	$current = ( $product instanceof WC_Product ) ? $product : null;
	$days    = rdlfw_resolve_days( $current, $settings );
	if ( $days < 1 ) {
		return '';
	}
	return esc_html( rdlfw_deadline_date( $days ) );
}
add_shortcode( 'return_deadline_date', 'rdlfw_shortcode_date' );

/**
 * Settings link on the Plugins screen.
 *
 * @param string[] $links Existing action links.
 * @return string[]
 */
function rdlfw_action_links( $links ) {
	$url   = admin_url( 'admin.php?page=return-deadline-label' );
	$links[] = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'return-deadline-label-for-woocommerce' ) . '</a>';
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( RDLFW_PLUGIN_FILE ), 'rdlfw_action_links' );
