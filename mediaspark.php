<?php
/**
 * Plugin Name:       MediaSpark – Media Library Organizer, Folders, WebP & AVIF Converter
 * Plugin URI:        https://wordpress.org/plugins/mediaspark/
 * Description:       Organize your media library with folders, tags, and bulk alt text. Local on-upload WebP and AVIF converter via GD/Imagick — no API keys or quotas.
 * Version:           2.2.4
 * Author:            PluginJoy
 * Author URI:        https://pluginjoy.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       mediaspark
 * Domain Path:       /languages
 * Requires at least: 6.0
 * Tested up to: 7.2
 * Requires PHP:      7.4
 *
 * @package MediaSpark
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MEDIASPARK_VERSION', '2.2.4' );
define( 'MEDIASPARK_FILE', __FILE__ );
define( 'MEDIASPARK_DIR', plugin_dir_path( __FILE__ ) );
define( 'MEDIASPARK_URL', plugin_dir_url( __FILE__ ) );
define( 'MEDIASPARK_PRO_URL', 'https://pluginjoy.com/plugins/mediaspark/' );

require_once MEDIASPARK_DIR . 'includes/v3-review-boost.php';

/**
 * Helper: Check if MediaSpark Pro is active.
 *
 * @return bool
 */
function mediaspark_is_pro_active() {
	return defined( 'MEDIASPARK_PRO_VERSION' )
		|| defined( 'MEDIASP_PRO_VERSION' )
		|| defined( 'MEDIASP_PRO_ACTIVE' )
		|| defined( 'MS_PRO_VERSION' )
		|| defined( 'MSP_VERSION' );
}

/**
 * Main MediaSpark class.
 */
final class MediaSpark {

	/**
	 * Singleton instance.
	 *
	 * @var MediaSpark|null
	 */
	private static $instance = null;

	/**
	 * Get singleton instance.
	 *
	 * @return MediaSpark
	 */
	public static function get() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_action( 'init', array( $this, 'init_textdomain' ) );
		add_action( 'init', array( $this, 'register_taxonomies' ), 5 );
		add_action( 'admin_menu', array( $this, 'admin_menu' ) );
		add_action( 'admin_head', array( $this, 'hide_bulk_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_init', array( $this, 'handle_bulk_assign_post' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'admin_assets' ) );
		add_action( 'admin_notices', array( $this, 'admin_notices' ) );
		add_action( 'add_attachment', array( $this, 'auto_add_meta' ) );

		// Filter-only native lazy loading & async decoding.
		add_filter( 'wp_get_attachment_image_attributes', array( $this, 'enhance_image_attributes' ), 10, 1 );

		// Native GD/Imagick on-upload WebP / AVIF conversion.
		add_filter( 'image_editor_output_format', array( $this, 'filter_upload_output_format' ), 10, 1 );
		add_filter( 'wp_editor_set_quality', array( $this, 'filter_upload_quality' ), 10, 2 );

		// Media Library dropdown filters (list view).
		add_action( 'restrict_manage_posts', array( $this, 'render_library_filters' ) );

		// AJAX & plugin links.
		add_action( 'wp_ajax_mediaspark_dismiss_review', array( $this, 'ajax_dismiss_review' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( MEDIASPARK_FILE ), array( $this, 'action_links' ) );
		add_filter( 'plugin_row_meta', array( $this, 'plugin_row_meta' ), 10, 2 );
		add_filter( 'admin_footer_text', array( $this, 'admin_footer_text' ) );

		// Bulk actions.
		add_filter( 'bulk_actions-upload', array( $this, 'bulk_actions' ) );
		add_filter( 'handle_bulk_actions-upload', array( $this, 'handle_bulk_actions' ), 10, 3 );
	}

	/**
	 * Load plugin translations.
	 */
	public function init_textdomain() {
		load_plugin_textdomain( 'mediaspark', false, dirname( plugin_basename( MEDIASPARK_FILE ) ) . '/languages' );
	}

	/**
	 * Plugin list action links.
	 *
	 * @param array $links Existing links.
	 * @return array
	 */
	public function action_links( $links ) {
		$extra = array(
			'<a href="' . esc_url( admin_url( 'upload.php?page=mediaspark' ) ) . '">' . esc_html__( 'Dashboard', 'mediaspark' ) . '</a>',
		);

		if ( ! mediaspark_is_pro_active() ) {
			$extra[] = '<a href="' . esc_url( MEDIASPARK_PRO_URL ) . '" target="_blank" rel="noopener noreferrer" style="color:#9333ea;font-weight:600;">' . esc_html__( 'Get Pro', 'mediaspark' ) . '</a>';
		}

		return array_merge( $extra, $links );
	}

	/**
	 * Plugin list row meta links (Support + Rate this plugin).
	 *
	 * @param array  $links Existing meta links.
	 * @param string $file  Plugin file basename.
	 * @return array
	 */
	public function plugin_row_meta( $links, $file ) {
		if ( plugin_basename( MEDIASPARK_FILE ) !== $file ) {
			return $links;
		}

		$links[] = '<a href="' . esc_url( 'https://wordpress.org/support/plugin/mediaspark/' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Support', 'mediaspark' ) . '</a>';
		$links[] = '<a href="' . esc_url( 'https://wordpress.org/support/plugin/mediaspark/reviews/#new-post' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Rate this plugin', 'mediaspark' ) . '</a>';

		return $links;
	}

	/**
	 * Subtle admin footer text strictly on MediaSpark's own screens.
	 *
	 * @param string $text Existing footer text.
	 * @return string
	 */
	public function admin_footer_text( $text ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! in_array( $screen->id, array( 'media_page_mediaspark', 'upload_page_mediaspark-bulk' ), true ) ) {
			return $text;
		}

		$review_link  = '<a href="' . esc_url( 'https://wordpress.org/support/plugin/mediaspark/reviews/#new-post' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'WordPress.org', 'mediaspark' ) . '</a>';
		$support_link = '<a href="' . esc_url( 'https://wordpress.org/support/plugin/mediaspark/' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Support Forum', 'mediaspark' ) . '</a>';

		return sprintf(
			/* translators: 1: WordPress.org reviews link, 2: WordPress.org support forum link */
			esc_html__( 'Enjoying MediaSpark? Leave an honest review on %1$s · Need help? Visit our %2$s.', 'mediaspark' ),
			$review_link,
			$support_link
		);
	}

	/**
	 * Register hierarchical Media Folders and flat Media Tags taxonomies.
	 */
	public function register_taxonomies() {
		register_taxonomy(
			'mediaspark_folder',
			'attachment',
			array(
				'hierarchical'          => true,
				'labels'                => array(
					'name'          => __( 'Media Folders', 'mediaspark' ),
					'singular_name' => __( 'Media Folder', 'mediaspark' ),
					'add_new_item'  => __( 'Add New Folder', 'mediaspark' ),
					'menu_name'     => __( 'Media Folders', 'mediaspark' ),
					'all_items'     => __( 'All Folders', 'mediaspark' ),
				),
				'show_ui'               => true,
				'show_in_rest'          => true,
				'show_admin_column'     => true,
				'public'                => false,
				'rewrite'               => false,
				'query_var'             => true,
				'update_count_callback' => '_update_generic_term_count',
			)
		);

		register_taxonomy(
			'mediaspark_tag',
			'attachment',
			array(
				'hierarchical'          => false,
				'labels'                => array(
					'name'          => __( 'Media Tags', 'mediaspark' ),
					'singular_name' => __( 'Media Tag', 'mediaspark' ),
					'add_new_item'  => __( 'Add New Tag', 'mediaspark' ),
					'menu_name'     => __( 'Media Tags', 'mediaspark' ),
					'all_items'     => __( 'All Tags', 'mediaspark' ),
				),
				'show_ui'               => true,
				'show_in_rest'          => true,
				'show_admin_column'     => true,
				'public'                => false,
				'rewrite'               => false,
				'query_var'             => true,
				'update_count_callback' => '_update_generic_term_count',
			)
		);
	}

	/**
	 * Render Media Folder and Media Tag filter dropdowns in Media Library list view.
	 */
	public function render_library_filters() {
		$screen = get_current_screen();
		if ( ! $screen || 'upload' !== $screen->id ) {
			return;
		}

		$taxonomies = array(
			'mediaspark_folder' => __( 'All Folders', 'mediaspark' ),
			'mediaspark_tag'    => __( 'All Tags', 'mediaspark' ),
		);

		foreach ( $taxonomies as $tax => $all_label ) {
			$terms = get_terms(
				array(
					'taxonomy'   => $tax,
					'hide_empty' => false,
				)
			);
			if ( is_wp_error( $terms ) || empty( $terms ) ) {
				continue;
			}
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only WP list-table filter param.
			$selected = isset( $_GET[ $tax ] ) ? sanitize_text_field( wp_unslash( $_GET[ $tax ] ) ) : '';
			wp_dropdown_categories(
				array(
					'show_option_all' => $all_label,
					'taxonomy'        => $tax,
					'name'            => $tax,
					'orderby'         => 'name',
					'selected'        => $selected,
					'hierarchical'    => 'mediaspark_folder' === $tax,
					'show_count'      => true,
					'hide_empty'      => false,
					'value_field'     => 'slug',
				)
			);
		}
	}

	/**
	 * Auto-populate alt text and/or tags from cleaned filename on upload.
	 *
	 * @param int $id Attachment ID.
	 */
	public function auto_add_meta( $id ) {
		$options = get_option( 'mediaspark_options', array() );
		if ( ! is_array( $options ) ) {
			return;
		}

		$title = (string) get_the_title( $id );
		$clean = trim( (string) preg_replace( '/\s+/', ' ', str_replace( array( '-', '_', '.' ), ' ', $title ) ) );
		$words = array_values( array_filter( explode( ' ', $clean ) ) );

		if ( empty( $words ) ) {
			return;
		}

		if ( ! empty( $options['auto_alt'] ) && wp_attachment_is_image( $id ) ) {
			$existing_alt = (string) get_post_meta( $id, '_wp_attachment_image_alt', true );
			if ( '' === trim( $existing_alt ) ) {
				$alt_text = ucfirst( implode( ' ', array_slice( $words, 0, 8 ) ) );
				update_post_meta( $id, '_wp_attachment_image_alt', sanitize_text_field( $alt_text ) );
			}
		}

		if ( ! empty( $options['auto_tags'] ) ) {
			$tag_words = array_slice( $words, 0, 2 );
			if ( ! empty( $tag_words ) ) {
				wp_set_object_terms( $id, $tag_words, 'mediaspark_tag', true );
			}
		}
	}

	/**
	 * Filter-only native lazy loading and async decoding for images when enabled.
	 *
	 * @param array $attr Image HTML attributes.
	 * @return array
	 */
	public function enhance_image_attributes( $attr ) {
		if ( ! is_array( $attr ) || is_admin() ) {
			return $attr;
		}
		$options = get_option( 'mediaspark_options', array() );
		if ( ! empty( $options['auto_lazy_load'] ) ) {
			if ( empty( $attr['loading'] ) ) {
				$attr['loading'] = 'lazy';
			}
			if ( empty( $attr['decoding'] ) ) {
				$attr['decoding'] = 'async';
			}
		}
		return $attr;
	}

	/**
	 * Convert newly uploaded JPEG/PNG images to WebP or AVIF via WordPress's native GD/Imagick editor.
	 *
	 * @param array $formats Existing MIME output format map.
	 * @return array
	 */
	public function filter_upload_output_format( $formats ) {
		$options = get_option( 'mediaspark_options', array() );
		$target  = isset( $options['modern_format'] ) ? (string) $options['modern_format'] : 'none';
		if ( ! in_array( $target, array( 'webp', 'avif' ), true ) ) {
			return $formats;
		}
		$mime = 'image/' . $target;
		if ( ! function_exists( 'wp_image_editor_supports' ) || ! wp_image_editor_supports( array( 'mime_type' => $mime ) ) ) {
			if ( 'avif' === $target && function_exists( 'wp_image_editor_supports' ) && wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) ) ) {
				$mime = 'image/webp';
			} else {
				return $formats;
			}
		}
		$formats['image/jpeg'] = $mime;
		$formats['image/png']  = $mime;
		return $formats;
	}

	/**
	 * Apply configured compression quality when encoding WebP or AVIF uploads.
	 *
	 * @param int    $quality   Default quality.
	 * @param string $mime_type Output MIME type.
	 * @return int
	 */
	public function filter_upload_quality( $quality, $mime_type = '' ) {
		if ( ! in_array( $mime_type, array( 'image/webp', 'image/avif' ), true ) ) {
			return $quality;
		}
		$options = get_option( 'mediaspark_options', array() );
		$custom  = isset( $options['modern_quality'] ) ? absint( $options['modern_quality'] ) : 82;
		if ( $custom >= 60 && $custom <= 95 ) {
			return $custom;
		}
		return $quality;
	}

	/**
	 * Register MediaSpark admin pages.
	 */
	public function admin_menu() {
		add_media_page(
			__( 'MediaSpark', 'mediaspark' ),
			__( 'MediaSpark', 'mediaspark' ),
			'upload_files',
			'mediaspark',
			array( $this, 'dashboard_page' )
		);

		add_submenu_page(
			'upload.php',
			__( 'Bulk Assign', 'mediaspark' ),
			__( 'Bulk Assign', 'mediaspark' ),
			'upload_files',
			'mediaspark-bulk',
			array( $this, 'bulk_assign_page' )
		);
	}

	/**
	 * Keep internal bulk-assign handler hidden from the Media submenu.
	 */
	public function hide_bulk_menu() {
		remove_submenu_page( 'upload.php', 'mediaspark-bulk' );
	}

	/**
	 * Register MediaSpark settings.
	 */
	public function register_settings() {
		register_setting(
			'mediaspark_options',
			'mediaspark_options',
			array(
				'sanitize_callback' => array( $this, 'sanitize_options' ),
			)
		);
	}

	/**
	 * Sanitize MediaSpark options.
	 *
	 * @param mixed $input Raw option input.
	 * @return array
	 */
	public function sanitize_options( $input ) {
		if ( ! is_array( $input ) ) {
			$input = array();
		}
		$fmt = isset( $input['modern_format'] ) ? sanitize_key( $input['modern_format'] ) : 'none';
		if ( ! in_array( $fmt, array( 'none', 'webp', 'avif' ), true ) ) {
			$fmt = 'none';
		}
		$qual = isset( $input['modern_quality'] ) ? absint( $input['modern_quality'] ) : 82;
		$qual = max( 60, min( 95, $qual ) );
		return array(
			'auto_alt'       => ! empty( $input['auto_alt'] ) ? 1 : 0,
			'auto_tags'      => ! empty( $input['auto_tags'] ) ? 1 : 0,
			'auto_lazy_load' => ! empty( $input['auto_lazy_load'] ) ? 1 : 0,
			'modern_format'  => $fmt,
			'modern_quality' => $qual,
		);
	}

	/**
	 * Enqueue admin CSS exclusively on MediaSpark screens.
	 *
	 * @param string $hook Current admin hook.
	 */
	public function admin_assets( $hook ) {
		if ( in_array( $hook, array( 'media_page_mediaspark', 'upload_page_mediaspark-bulk' ), true ) ) {
			wp_enqueue_style( 'mediaspark-admin', MEDIASPARK_URL . 'assets/css/admin.css', array(), MEDIASPARK_VERSION );
		}
	}

	/**
	 * Admin notices (bulk completion feedback + subtle review notice on MediaSpark screen only).
	 */
	public function admin_notices() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only counter passed after nonce-verified redirect.
		if ( isset( $_GET['mediaspark_bulk_done'] ) && current_user_can( 'upload_files' ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$count = absint( wp_unslash( $_GET['mediaspark_bulk_done'] ) );
			if ( $count > 0 ) {
				echo '<div class="notice notice-success is-dismissible"><p>';
				printf(
					/* translators: %d: number of updated media items */
					esc_html__( '%d media item(s) updated successfully!', 'mediaspark' ),
					absint( $count )
				);
				echo '</p></div>';
			}
		}

		$this->maybe_show_review_notice();
	}

	/**
	 * Subtle, permanently dismissible review prompt shown ONLY on MediaSpark's own screen.
	 */
	private function maybe_show_review_notice() {
		if ( ! mediaspark_v3_should_show() ) {
			return;
		}

		$screen = get_current_screen();
		if ( ! $screen || 'media_page_mediaspark' !== $screen->id ) {
			return;
		}

		$folders_count   = $this->safe_term_count( 'mediaspark_folder' );
		$tags_count      = $this->safe_term_count( 'mediaspark_tag' );
		$organized_count = $folders_count + $tags_count;
		if ( $organized_count < 2 ) {
			return;
		}

		$activation     = (int) get_option( 'mediaspark_activation_time', (int) get_option( 'mediaspark_installed', time() ) );
		$days_installed = max( 7, (int) floor( ( time() - $activation ) / DAY_IN_SECONDS ) );
		?>
		<div class="notice notice-info mediaspark-review-notice" style="position:relative;padding:15px 40px 15px 15px;border-left:4px solid #9333ea;">
			<p style="margin:0 0 8px 0;">
				<strong style="color:#9333ea;">
					<?php
					printf(
						/* translators: %d: number of days using MediaSpark */
						esc_html__( "You've been organizing your media with MediaSpark for %d days!", 'mediaspark' ),
						absint( $days_installed )
					);
					?>
				</strong>
			</p>
			<p style="margin:0 0 10px 0;">
				<?php
				printf(
					/* translators: %d: total folders and tags */
					esc_html__( "You've created %d folders & tags. A quick review on WordPress.org helps other site owners discover MediaSpark!", 'mediaspark' ),
					absint( $organized_count )
				);
				?>
			</p>
			<p style="margin:0;">
				<a href="<?php echo esc_url( 'https://wordpress.org/support/plugin/mediaspark/reviews/#new-post' ); ?>" target="_blank" rel="noopener noreferrer" class="button button-primary" style="background:#9333ea;border-color:#9333ea;margin-right:8px;">
					<?php esc_html_e( 'Leave a Review', 'mediaspark' ); ?>
				</a>
				<a href="<?php echo esc_url( 'https://wordpress.org/support/plugin/mediaspark/' ); ?>" target="_blank" rel="noopener noreferrer" class="button" style="margin-right:8px;">
					<?php esc_html_e( 'Support Forum', 'mediaspark' ); ?>
				</a>
				<button type="button" class="button mediaspark-dismiss-review"><?php esc_html_e( 'I already did', 'mediaspark' ); ?></button>
				<button type="button" class="button mediaspark-dismiss-review"><?php esc_html_e( 'Dismiss', 'mediaspark' ); ?></button>
			</p>
		</div>
		<script>
		jQuery(document).ready(function($) {
			$('.mediaspark-dismiss-review').on('click', function(e) {
				e.preventDefault();
				$.post(ajaxurl, {
					action: 'mediaspark_dismiss_review',
					nonce: '<?php echo esc_js( wp_create_nonce( 'mediaspark_review' ) ); ?>'
				});
				$('.mediaspark-review-notice').fadeOut();
			});
		});
		</script>
		<?php
	}

	/**
	 * AJAX: Dismiss review notice (requires nonce + upload_files capability).
	 */
	public function ajax_dismiss_review() {
		check_ajax_referer( 'mediaspark_review', 'nonce' );
		if ( ! current_user_can( 'upload_files' ) ) {
			wp_send_json_error( __( 'Unauthorized', 'mediaspark' ), 403 );
		}
		update_option( 'mediaspark_reviewed', time(), false );
		update_option( 'mediaspark_review_dismissed', time(), false );
		update_user_meta( get_current_user_id(), 'mediaspark_review_dismissed', 1 );
		wp_send_json_success();
	}

	/**
	 * Safe wrapper for wp_count_terms() using WP 5.6+ array syntax.
	 *
	 * @param string $taxonomy Taxonomy slug.
	 * @return int
	 */
	private function safe_term_count( $taxonomy ) {
		$count = wp_count_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
			)
		);
		return is_wp_error( $count ) ? 0 : (int) $count;
	}

	/**
	 * Render main MediaSpark dashboard with tabs & Pro extension hooks.
	 */
	public function dashboard_page() {
		if ( ! current_user_can( 'upload_files' ) ) {
			wp_die( esc_html__( 'Unauthorized access.', 'mediaspark' ), 403 );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only navigation tab.
		$tab    = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'dashboard';
		$stats  = $this->get_stats();
		$is_pro = mediaspark_is_pro_active();

		if ( $is_pro && 'comparison' === $tab ) {
			$tab = 'dashboard';
		}
		?>
		<div class="wrap mediaspark-admin">
			<div class="mediaspark-header">
				<div class="mediaspark-header-content">
					<div>
						<h1><?php esc_html_e( 'MediaSpark', 'mediaspark' ); ?></h1>
						<p class="mediaspark-tagline"><?php esc_html_e( 'Organize & Optimize Your WordPress Media Library', 'mediaspark' ); ?></p>
					</div>
					<span class="mediaspark-version-badge">
						<?php echo esc_html( $is_pro ? __( 'PRO', 'mediaspark' ) : __( 'Free', 'mediaspark' ) ); ?>
						v<?php echo esc_html( MEDIASPARK_VERSION ); ?>
					</span>
				</div>
			</div>

			<nav class="nav-tab-wrapper">
				<a href="<?php echo esc_url( admin_url( 'upload.php?page=mediaspark&tab=dashboard' ) ); ?>" class="nav-tab <?php echo 'dashboard' === $tab ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Dashboard', 'mediaspark' ); ?>
				</a>
				<a href="<?php echo esc_url( admin_url( 'upload.php?page=mediaspark&tab=settings' ) ); ?>" class="nav-tab <?php echo 'settings' === $tab ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Settings', 'mediaspark' ); ?>
				</a>
				<?php if ( ! $is_pro ) : ?>
					<a href="<?php echo esc_url( admin_url( 'upload.php?page=mediaspark&tab=comparison' ) ); ?>" class="nav-tab <?php echo 'comparison' === $tab ? 'nav-tab-active' : ''; ?>">
						<?php esc_html_e( 'Free vs Pro', 'mediaspark' ); ?>
					</a>
				<?php endif; ?>
				<?php
				/**
				 * Extension hook allowing MediaSpark Pro to register extra navigation tabs.
				 *
				 * @since 2.2.0
				 * @param string $tab Currently active tab slug.
				 */
				do_action( 'mediaspark_pro_tabs', $tab );
				?>
			</nav>

			<div class="mediaspark-container">
				<?php
				if ( 'dashboard' === $tab ) {
					$this->render_dashboard( $stats, $is_pro );
				} elseif ( 'settings' === $tab ) {
					$this->render_settings();
				} elseif ( 'comparison' === $tab && ! $is_pro ) {
					$this->render_comparison();
				} else {
					/**
					 * Extension hook allowing MediaSpark Pro to render custom tab panels.
					 *
					 * @since 2.2.0
					 * @param string $tab Currently active tab slug.
					 */
					do_action( 'mediaspark_pro_tab_content', $tab );
				}
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * Memory-safe media library statistics (avoids loading all post objects into RAM).
	 *
	 * @return array{total:int,used:int,unused:int,missing_alt:int,folders:int,tags:int}
	 */
	private function get_stats() {
		global $wpdb;

		$total_query = new WP_Query(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'post_mime_type' => 'image',
				'no_found_rows'  => false,
			)
		);

		$used_query = new WP_Query(
			array(
				'post_type'          => 'attachment',
				'post_status'        => 'inherit',
				'posts_per_page'     => 1,
				'fields'             => 'ids',
				'post_mime_type'     => 'image',
				'post_parent__not_in' => array( 0 ),
				'no_found_rows'      => false,
			)
		);

		$total  = (int) $total_query->found_posts;
		$used   = (int) $used_query->found_posts;
		$unused = max( 0, $total - $used );

		// Lightweight SQL count of images missing alt text.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$with_alt = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(DISTINCT p.ID)
				FROM {$wpdb->posts} p
				INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
				WHERE p.post_type = %s
				AND p.post_status = %s
				AND p.post_mime_type LIKE %s
				AND pm.meta_key = %s
				AND pm.meta_value != ''",
				'attachment',
				'inherit',
				'image/%',
				'_wp_attachment_image_alt'
			)
		);

		return array(
			'total'       => $total,
			'used'        => $used,
			'unused'      => $unused,
			'missing_alt' => max( 0, $total - $with_alt ),
			'folders'     => $this->safe_term_count( 'mediaspark_folder' ),
			'tags'        => $this->safe_term_count( 'mediaspark_tag' ),
		);
	}

	/**
	 * Render Dashboard tab.
	 *
	 * @param array $stats  Computed library statistics.
	 * @param bool  $is_pro Whether MediaSpark Pro is active.
	 */
	private function render_dashboard( $stats, $is_pro ) {
		?>
		<div class="mediaspark-stats">
			<div class="mediaspark-stat">
				<div class="mediaspark-stat-icon" style="background:linear-gradient(135deg,#DDD6FE,#C4B5FD);" aria-hidden="true">&#128444;</div>
				<div>
					<div class="mediaspark-stat-label"><?php esc_html_e( 'Total Images', 'mediaspark' ); ?></div>
					<div class="mediaspark-stat-value"><?php echo esc_html( number_format_i18n( $stats['total'] ) ); ?></div>
				</div>
			</div>

			<div class="mediaspark-stat">
				<div class="mediaspark-stat-icon" style="background:linear-gradient(135deg,#D1FAE5,#A7F3D0);" aria-hidden="true">&#9989;</div>
				<div>
					<div class="mediaspark-stat-label"><?php esc_html_e( 'Attached Media', 'mediaspark' ); ?></div>
					<div class="mediaspark-stat-value"><?php echo esc_html( number_format_i18n( $stats['used'] ) ); ?></div>
				</div>
			</div>

			<div class="mediaspark-stat">
				<div class="mediaspark-stat-icon" style="background:linear-gradient(135deg,#FED7AA,#FDBA74);" aria-hidden="true">&#128237;</div>
				<div>
					<div class="mediaspark-stat-label"><?php esc_html_e( 'Unattached', 'mediaspark' ); ?></div>
					<div class="mediaspark-stat-value"><?php echo esc_html( number_format_i18n( $stats['unused'] ) ); ?></div>
				</div>
			</div>

			<div class="mediaspark-stat">
				<div class="mediaspark-stat-icon" style="background:linear-gradient(135deg,#FEE2E2,#FECACA);" aria-hidden="true">&#9888;</div>
				<div>
					<div class="mediaspark-stat-label"><?php esc_html_e( 'Missing Alt Text', 'mediaspark' ); ?></div>
					<div class="mediaspark-stat-value"><?php echo esc_html( number_format_i18n( $stats['missing_alt'] ) ); ?></div>
				</div>
			</div>

			<div class="mediaspark-stat">
				<div class="mediaspark-stat-icon" style="background:linear-gradient(135deg,#DBEAFE,#BFDBFE);" aria-hidden="true">&#128193;</div>
				<div>
					<div class="mediaspark-stat-label"><?php esc_html_e( 'Folders', 'mediaspark' ); ?></div>
					<div class="mediaspark-stat-value"><?php echo esc_html( number_format_i18n( $stats['folders'] ) ); ?></div>
				</div>
			</div>

			<div class="mediaspark-stat">
				<div class="mediaspark-stat-icon" style="background:linear-gradient(135deg,#FCE7F3,#FBCFE8);" aria-hidden="true">&#127991;</div>
				<div>
					<div class="mediaspark-stat-label"><?php esc_html_e( 'Tags', 'mediaspark' ); ?></div>
					<div class="mediaspark-stat-value"><?php echo esc_html( number_format_i18n( $stats['tags'] ) ); ?></div>
				</div>
			</div>
		</div>

		<div class="mediaspark-card">
			<h2><?php esc_html_e( 'Quick Actions', 'mediaspark' ); ?></h2>
			<p><?php esc_html_e( 'Organize and filter your media library with these tools:', 'mediaspark' ); ?></p>

			<div class="mediaspark-actions">
				<a href="<?php echo esc_url( admin_url( 'upload.php?mode=list' ) ); ?>" class="mediaspark-btn mediaspark-btn-primary">
					<?php esc_html_e( 'Open Media Library (List View)', 'mediaspark' ); ?>
				</a>
				<a href="<?php echo esc_url( admin_url( 'edit-tags.php?taxonomy=mediaspark_folder&post_type=attachment' ) ); ?>" class="mediaspark-btn mediaspark-btn-secondary">
					<?php esc_html_e( 'Manage Folders', 'mediaspark' ); ?>
				</a>
				<a href="<?php echo esc_url( admin_url( 'edit-tags.php?taxonomy=mediaspark_tag&post_type=attachment' ) ); ?>" class="mediaspark-btn mediaspark-btn-secondary">
					<?php esc_html_e( 'Manage Tags', 'mediaspark' ); ?>
				</a>
			</div>
		</div>

		<div class="mediaspark-card">
			<h2><?php esc_html_e( 'Quick Search', 'mediaspark' ); ?></h2>
			<p><?php esc_html_e( 'Find media files by title or keyword:', 'mediaspark' ); ?></p>

			<form method="get" action="<?php echo esc_url( admin_url( 'upload.php' ) ); ?>" style="display:flex;gap:12px;margin-top:15px;">
				<input type="hidden" name="mode" value="list">
				<input type="search" name="s" placeholder="<?php esc_attr_e( 'Enter media title...', 'mediaspark' ); ?>" style="flex:1;padding:10px;border:1px solid #ddd;border-radius:8px;">
				<button type="submit" class="mediaspark-btn mediaspark-btn-primary">
					<?php esc_html_e( 'Search', 'mediaspark' ); ?>
				</button>
			</form>
		</div>

		<?php
		/**
		 * Extension hook rendered on the MediaSpark dashboard.
		 *
		 * @since 2.2.0
		 * @param array $stats Current media stats.
		 */
		do_action( 'mediaspark_after_dashboard', $stats );
		?>

		<?php if ( ! $is_pro ) : ?>
			<div class="mediaspark-pro-card">
				<div class="mediaspark-pro-head">
					<h2><?php esc_html_e( 'Upgrade to MediaSpark Pro', 'mediaspark' ); ?></h2>
					<span class="mediaspark-pro-pill"><?php esc_html_e( 'Premium AI included', 'mediaspark' ); ?></span>
				</div>
				<p class="mediaspark-pro-lead">
					<strong><?php esc_html_e( 'Take your media library from organized to effortless.', 'mediaspark' ); ?></strong>
					<?php esc_html_e( 'MediaSpark Pro adds AI Vision Alt Text, AI Image Tagging, batch watermarking, WebP/AVIF compression, and shared PluginJoy AI credits — no API keys needed.', 'mediaspark' ); ?>
				</p>

				<ul class="mediaspark-pro-features">
					<li><strong><?php esc_html_e( 'AI Vision Alt Text', 'mediaspark' ); ?></strong> — <?php esc_html_e( 'SEO-friendly alt text generated from image content', 'mediaspark' ); ?></li>
					<li><strong><?php esc_html_e( 'AI Image Tagging', 'mediaspark' ); ?></strong> — <?php esc_html_e( 'auto-tag by scene, subject, and style', 'mediaspark' ); ?></li>
					<li><strong><?php esc_html_e( 'Batch Watermarking', 'mediaspark' ); ?></strong> — <?php esc_html_e( 'text and logo watermarks applied in bulk', 'mediaspark' ); ?></li>
					<li><strong><?php esc_html_e( 'WebP & AVIF Compression', 'mediaspark' ); ?></strong> — <?php esc_html_e( 'smaller files and faster Core Web Vitals', 'mediaspark' ); ?></li>
					<li><strong><?php esc_html_e( 'Shared PluginJoy AI Credits & Priority Support', 'mediaspark' ); ?></strong></li>
				</ul>

				<p class="mediaspark-pro-pricing">
					<?php esc_html_e( '30-day money-back guarantee. Credits shared across all PluginJoy Pro plugins.', 'mediaspark' ); ?>
				</p>

				<a href="<?php echo esc_url( MEDIASPARK_PRO_URL ); ?>" target="_blank" rel="noopener noreferrer" class="mediaspark-btn-pro">
					<?php esc_html_e( 'View MediaSpark Pro Features & Pricing →', 'mediaspark' ); ?>
				</a>
			</div>
		<?php endif; ?>

		<div class="mediaspark-card">
			<h2><?php esc_html_e( 'Organization Tips', 'mediaspark' ); ?></h2>
			<ul>
				<li><strong><?php esc_html_e( 'Create hierarchical folders', 'mediaspark' ); ?></strong> — <?php esc_html_e( 'group images by Blog, Products, Landing Pages, or Clients.', 'mediaspark' ); ?></li>
				<li><strong><?php esc_html_e( 'Filter directly in Media Library', 'mediaspark' ); ?></strong> — <?php esc_html_e( 'use the Folder and Tag dropdowns in List View.', 'mediaspark' ); ?></li>
				<li><strong><?php esc_html_e( 'Enable Auto Alt Text & Native Lazy Loading', 'mediaspark' ); ?></strong> — <?php esc_html_e( 'boost accessibility and page speed automatically.', 'mediaspark' ); ?></li>
				<li><strong><?php esc_html_e( 'Bulk assign in seconds', 'mediaspark' ); ?></strong> — <?php esc_html_e( 'select multiple images in the Media Library and pick a MediaSpark bulk action.', 'mediaspark' ); ?></li>
			</ul>
		</div>
		<?php
	}

	/**
	 * Render Settings tab.
	 */
	private function render_settings() {
		$options = get_option( 'mediaspark_options', array() );
		if ( ! is_array( $options ) ) {
			$options = array();
		}
		?>
		<div class="mediaspark-card">
			<h2><?php esc_html_e( 'MediaSpark Settings', 'mediaspark' ); ?></h2>
			<p><?php esc_html_e( 'Configure automatic media organization and performance defaults:', 'mediaspark' ); ?></p>

			<form method="post" action="options.php">
				<?php settings_fields( 'mediaspark_options' ); ?>

				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Auto Add Alt Text', 'mediaspark' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="mediaspark_options[auto_alt]" value="1" <?php checked( ! empty( $options['auto_alt'] ) ); ?>>
								<?php esc_html_e( 'Automatically generate alt text from the filename on upload (if empty)', 'mediaspark' ); ?>
							</label>
							<p class="description">
								<?php esc_html_e( 'Improves SEO and accessibility by ensuring newly uploaded images have descriptive alt text.', 'mediaspark' ); ?>
							</p>
						</td>
					</tr>

					<tr>
						<th scope="row"><?php esc_html_e( 'Auto Add Tags', 'mediaspark' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="mediaspark_options[auto_tags]" value="1" <?php checked( ! empty( $options['auto_tags'] ) ); ?>>
								<?php esc_html_e( 'Automatically add tags from the filename on upload', 'mediaspark' ); ?>
							</label>
							<p class="description">
								<?php esc_html_e( 'Creates MediaSpark tags from the first two words of the uploaded file title.', 'mediaspark' ); ?>
							</p>
						</td>
					</tr>

					<tr>
						<th scope="row"><?php esc_html_e( 'Native Lazy Loading', 'mediaspark' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="mediaspark_options[auto_lazy_load]" value="1" <?php checked( ! empty( $options['auto_lazy_load'] ) ); ?>>
								<?php esc_html_e( 'Add native loading="lazy" and decoding="async" attributes to frontend images', 'mediaspark' ); ?>
							</label>
							<p class="description">
								<?php esc_html_e( 'Filter-only enhancement with zero frontend JavaScript.', 'mediaspark' ); ?>
							</p>
						</td>
					</tr>

					<?php
					$webp_ok = function_exists( 'wp_image_editor_supports' ) && wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) );
					$avif_ok = function_exists( 'wp_image_editor_supports' ) && wp_image_editor_supports( array( 'mime_type' => 'image/avif' ) );
					$cur_fmt = isset( $options['modern_format'] ) ? (string) $options['modern_format'] : 'none';
					$cur_q   = isset( $options['modern_quality'] ) ? absint( $options['modern_quality'] ) : 82;
					?>
					<tr>
						<th scope="row"><label for="mediaspark-modern-format"><?php esc_html_e( 'On-Upload WebP / AVIF', 'mediaspark' ); ?></label></th>
						<td>
							<select id="mediaspark-modern-format" name="mediaspark_options[modern_format]">
								<option value="none" <?php selected( $cur_fmt, 'none' ); ?>><?php esc_html_e( 'Keep original JPEG / PNG', 'mediaspark' ); ?></option>
								<option value="webp" <?php selected( $cur_fmt, 'webp' ); ?> <?php disabled( ! $webp_ok ); ?>><?php esc_html_e( 'Auto-convert new uploads to WebP (Recommended)', 'mediaspark' ); ?></option>
								<option value="avif" <?php selected( $cur_fmt, 'avif' ); ?> <?php disabled( ! $avif_ok ); ?>><?php esc_html_e( 'Auto-convert new uploads to AVIF (smallest files)', 'mediaspark' ); ?></option>
							</select>
							<label style="margin-left:12px;">
								<?php esc_html_e( 'Quality:', 'mediaspark' ); ?>
								<input type="number" name="mediaspark_options[modern_quality]" min="60" max="95" value="<?php echo esc_attr( (string) $cur_q ); ?>" style="width:72px;">
							</label>
							<p class="description">
								<?php
								printf(
									/* translators: 1: WebP server support label, 2: AVIF server support label. */
									esc_html__( 'Local GD/Imagick conversion on upload — unlimited images, zero external quotas. Server status: WebP %1$s · AVIF %2$s.', 'mediaspark' ),
									$webp_ok ? esc_html__( 'Supported', 'mediaspark' ) : esc_html__( 'Unavailable', 'mediaspark' ),
									$avif_ok ? esc_html__( 'Supported', 'mediaspark' ) : esc_html__( 'Unavailable', 'mediaspark' )
								);
								?>
							</p>
						</td>
					</tr>
				</table>

				<?php submit_button(); ?>
			</form>
		</div>

		<div class="mediaspark-card">
			<h2><?php esc_html_e( 'How to Use MediaSpark', 'mediaspark' ); ?></h2>
			<ol style="line-height:1.7;">
				<li><strong><?php esc_html_e( 'Organize with Folders:', 'mediaspark' ); ?></strong> <?php esc_html_e( 'Go to Media → Media Folders to build hierarchical folders.', 'mediaspark' ); ?></li>
				<li><strong><?php esc_html_e( 'Tag Your Media:', 'mediaspark' ); ?></strong> <?php esc_html_e( 'Go to Media → Media Tags to label files by topic or campaign.', 'mediaspark' ); ?></li>
				<li><strong><?php esc_html_e( 'Filter in Media Library:', 'mediaspark' ); ?></strong> <?php esc_html_e( 'Switch the Media Library to List View to filter by folder or tag.', 'mediaspark' ); ?></li>
				<li><strong><?php esc_html_e( 'Bulk Edit Media:', 'mediaspark' ); ?></strong> <?php esc_html_e( 'Select multiple files and choose Assign to Folder, Assign Tags, Set Alt Text from Title, or Set Custom Alt Text.', 'mediaspark' ); ?></li>
			</ol>
		</div>
		<?php
	}

	/**
	 * Render Free vs Pro comparison tab (only shown when Pro is inactive).
	 */
	private function render_comparison() {
		$rows = array(
			array( __( 'Hierarchical Media Folders', 'mediaspark' ), true, true ),
			array( __( 'Flat Media Tags', 'mediaspark' ), true, true ),
			array( __( 'Media Library Folder & Tag Filters', 'mediaspark' ), true, true ),
			array( __( 'Auto Alt Text & Auto Tags on Upload', 'mediaspark' ), true, true ),
			array( __( 'Bulk Assign Folders, Tags & Alt Text', 'mediaspark' ), true, true ),
			array( __( 'On-Upload WebP & AVIF Conversion (GD / Imagick)', 'mediaspark' ), true, true ),
			array( __( 'Native Lazy Loading & Async Decoding', 'mediaspark' ), true, true ),
			array( __( 'Media Analytics & Missing-Alt Dashboard', 'mediaspark' ), true, true ),
			array( __( 'AI Vision Alt Text (30+ languages)', 'mediaspark' ), false, true ),
			array( __( 'AI Automatic Image Tagging', 'mediaspark' ), false, true ),
			array( __( 'Bulk WebP & AVIF Compression for Existing Library + EXIF Strip', 'mediaspark' ), false, true ),
			array( __( 'Batch Text & Logo Watermarking', 'mediaspark' ), false, true ),
			array( __( 'Priority Support & Shared PluginJoy AI Credits', 'mediaspark' ), false, true ),
		);
		?>
		<div class="mediaspark-card">
			<h2><?php esc_html_e( 'Free vs Pro Comparison', 'mediaspark' ); ?></h2>
			<p><?php esc_html_e( 'See what is included in MediaSpark Free and MediaSpark Pro:', 'mediaspark' ); ?></p>

			<table class="mediaspark-comparison-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Feature', 'mediaspark' ); ?></th>
						<th class="free"><?php esc_html_e( 'Free', 'mediaspark' ); ?></th>
						<th class="pro"><?php esc_html_e( 'Pro', 'mediaspark' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $rows as $row ) : ?>
						<tr class="<?php echo ! $row[1] ? 'pro-only' : ''; ?>">
							<td><?php echo esc_html( $row[0] ); ?></td>
							<td class="free"><?php echo $row[1] ? '&#9989;' : '&#8212;'; ?></td>
							<td class="pro">&#9989;</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<div style="text-align:center;margin-top:28px;">
				<a href="<?php echo esc_url( MEDIASPARK_PRO_URL ); ?>" target="_blank" rel="noopener noreferrer" class="mediaspark-btn-pro" style="font-size:16px;padding:14px 30px;">
					<?php esc_html_e( 'Explore MediaSpark Pro on PluginJoy →', 'mediaspark' ); ?>
				</a>
				<p style="margin-top:12px;color:#6B7280;">
					<?php esc_html_e( '30-day money-back guarantee · Shared AI credits across PluginJoy Pro plugins', 'mediaspark' ); ?>
				</p>
			</div>
		</div>
		<?php
	}

	/**
	 * Register Media Library bulk actions.
	 *
	 * @param array $actions Existing actions.
	 * @return array
	 */
	public function bulk_actions( $actions ) {
		$actions['mediaspark_assign_folder']  = __( 'MediaSpark: Assign to Folder', 'mediaspark' );
		$actions['mediaspark_assign_tags']    = __( 'MediaSpark: Assign Tags', 'mediaspark' );
		$actions['mediaspark_set_alt']        = __( 'MediaSpark: Set Alt Text from Title', 'mediaspark' );
		$actions['mediaspark_set_custom_alt'] = __( 'MediaSpark: Set Custom Alt Text', 'mediaspark' );
		return $actions;
	}

	/**
	 * Handle Media Library bulk actions (with per-item capability check & per-user transient).
	 *
	 * @param string $redirect   Redirect URL.
	 * @param string $doaction   Selected bulk action.
	 * @param array  $object_ids Selected attachment IDs.
	 * @return string
	 */
	public function handle_bulk_actions( $redirect, $doaction, $object_ids ) {
		$redirect = remove_query_arg( array( 'mediaspark_bulk_done' ), $redirect );

		if ( 0 !== strpos( (string) $doaction, 'mediaspark_' ) ) {
			return $redirect;
		}

		if ( ! current_user_can( 'upload_files' ) ) {
			return $redirect;
		}

		// Filter to IDs this user is actually allowed to edit.
		$allowed_ids = array();
		foreach ( (array) $object_ids as $raw_id ) {
			$id = absint( $raw_id );
			if ( $id > 0 && current_user_can( 'edit_post', $id ) ) {
				$allowed_ids[] = $id;
			}
		}

		if ( empty( $allowed_ids ) ) {
			return $redirect;
		}

		// Instant action: Set Alt Text from Title.
		if ( 'mediaspark_set_alt' === $doaction ) {
			$updated = 0;
			foreach ( $allowed_ids as $id ) {
				$title = (string) get_the_title( $id );
				$clean = trim( (string) preg_replace( '/\s+/', ' ', str_replace( array( '-', '_', '.' ), ' ', $title ) ) );
				$words = array_values( array_filter( explode( ' ', $clean ) ) );
				if ( ! empty( $words ) ) {
					$alt = ucfirst( implode( ' ', array_slice( $words, 0, 8 ) ) );
					update_post_meta( $id, '_wp_attachment_image_alt', sanitize_text_field( $alt ) );
					$updated++;
				}
			}

			do_action( 'mediaspark_user_won' );
			return add_query_arg( 'mediaspark_bulk_done', $updated, $redirect );
		}

		// Multi-step actions: redirect to internal bulk assign screen.
		$map = array(
			'mediaspark_set_custom_alt' => 'alt',
			'mediaspark_assign_folder'  => 'folder',
			'mediaspark_assign_tags'    => 'tags',
		);

		if ( ! isset( $map[ $doaction ] ) ) {
			return $redirect;
		}

		$transient_key = 'mediaspark_bulk_data_' . get_current_user_id();
		set_transient(
			$transient_key,
			array(
				'type' => $map[ $doaction ],
				'ids'  => $allowed_ids,
			),
			5 * MINUTE_IN_SECONDS
		);

		return admin_url( 'upload.php?page=mediaspark-bulk' );
	}

	/**
	 * Process Bulk Assign form POST before headers are sent (admin_init).
	 */
	public function handle_bulk_assign_post() {
		if ( ! isset( $_POST['mediaspark_bulk_submit'] ) ) {
			return;
		}

		if ( ! current_user_can( 'upload_files' ) ) {
			wp_die( esc_html__( 'Unauthorized access.', 'mediaspark' ), 403 );
		}

		$nonce = isset( $_POST['mediaspark_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['mediaspark_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'mediaspark_bulk_assign' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'mediaspark' ), 403 );
		}

		$raw_ids = isset( $_POST['ids'] ) ? sanitize_text_field( wp_unslash( $_POST['ids'] ) ) : '';
		$type    = isset( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : '';

		if ( ! in_array( $type, array( 'alt', 'folder', 'tags' ), true ) ) {
			return;
		}

		$ids = array();
		foreach ( explode( ',', $raw_ids ) as $raw_id ) {
			$id = absint( $raw_id );
			if ( $id > 0 && current_user_can( 'edit_post', $id ) ) {
				$ids[] = $id;
			}
		}

		if ( empty( $ids ) ) {
			return;
		}

		$updated = 0;

		if ( 'alt' === $type ) {
			$alt = isset( $_POST['alt'] ) ? sanitize_text_field( wp_unslash( $_POST['alt'] ) ) : '';
			if ( '' !== $alt ) {
				foreach ( $ids as $id ) {
					update_post_meta( $id, '_wp_attachment_image_alt', $alt );
					$updated++;
				}
			}
		} else {
			$taxonomy = ( 'folder' === $type ) ? 'mediaspark_folder' : 'mediaspark_tag';
			$term_id  = isset( $_POST['term'] ) ? absint( wp_unslash( $_POST['term'] ) ) : 0;

			if ( ! empty( $_POST['new_term'] ) ) {
				$new_term_name = sanitize_text_field( wp_unslash( $_POST['new_term'] ) );
				if ( '' !== $new_term_name ) {
					$new_term = wp_insert_term( $new_term_name, $taxonomy );
					if ( ! is_wp_error( $new_term ) && isset( $new_term['term_id'] ) ) {
						$term_id = (int) $new_term['term_id'];
					} elseif ( is_wp_error( $new_term ) && 'term_exists' === $new_term->get_error_code() ) {
						$term_id = (int) $new_term->get_error_data( 'term_exists' );
					}
				}
			}

			if ( $term_id > 0 ) {
				foreach ( $ids as $id ) {
					wp_add_object_terms( $id, $term_id, $taxonomy );
					$updated++;
				}
			}
		}

		if ( $updated > 0 ) {
			delete_transient( 'mediaspark_bulk_data_' . get_current_user_id() );
			do_action( 'mediaspark_user_won' );
			wp_safe_redirect( add_query_arg( 'mediaspark_bulk_done', $updated, admin_url( 'upload.php?mode=list' ) ) );
			exit;
		}
	}

	/**
	 * Render internal Bulk Assign page.
	 */
	public function bulk_assign_page() {
		if ( ! current_user_can( 'upload_files' ) ) {
			wp_die( esc_html__( 'Unauthorized access.', 'mediaspark' ), 403 );
		}

		$transient_key = 'mediaspark_bulk_data_' . get_current_user_id();
		$data          = get_transient( $transient_key );
		$type          = is_array( $data ) && isset( $data['type'] ) ? sanitize_key( $data['type'] ) : '';
		$ids           = is_array( $data ) && isset( $data['ids'] ) ? array_map( 'absint', (array) $data['ids'] ) : array();
		$ids           = array_values( array_filter( $ids ) );

		if ( empty( $type ) || empty( $ids ) ) {
			echo '<div class="wrap"><h1>' . esc_html__( 'Bulk Assign', 'mediaspark' ) . '</h1>';
			echo '<p>' . esc_html__( 'Please select media items from the Media Library and choose a MediaSpark bulk action.', 'mediaspark' ) . '</p>';
			echo '<p><a href="' . esc_url( admin_url( 'upload.php?mode=list' ) ) . '" class="button">' . esc_html__( 'Back to Media Library', 'mediaspark' ) . '</a></p></div>';
			return;
		}

		$taxonomy = '';
		$title    = __( 'Alt Text', 'mediaspark' );
		if ( 'folder' === $type ) {
			$taxonomy = 'mediaspark_folder';
			$title    = __( 'Folder', 'mediaspark' );
		} elseif ( 'tags' === $type ) {
			$taxonomy = 'mediaspark_tag';
			$title    = __( 'Tag', 'mediaspark' );
		}
		?>
		<div class="wrap mediaspark-admin">
			<div class="mediaspark-header">
				<div class="mediaspark-header-content">
					<div>
						<h1>
							<?php
							printf(
								/* translators: %s: action title */
								esc_html__( 'MediaSpark – Bulk Assign %s', 'mediaspark' ),
								esc_html( $title )
							);
							?>
						</h1>
						<p class="mediaspark-tagline">
							<?php
							printf(
								/* translators: 1: item type label, 2: count of selected files */
								esc_html__( 'Apply %1$s to %2$d selected media item(s)', 'mediaspark' ),
								esc_html( $title ),
								absint( count( $ids ) )
							);
							?>
						</p>
					</div>
				</div>
			</div>

			<div class="mediaspark-container">
				<div class="mediaspark-card">
					<form method="post" style="max-width:600px;">
						<?php if ( 'alt' === $type ) : ?>
							<p>
								<label for="mediaspark-alt" style="font-weight:600;display:block;margin-bottom:8px;">
									<?php esc_html_e( 'Enter Alt Text:', 'mediaspark' ); ?>
								</label>
								<input type="text" name="alt" id="mediaspark-alt" class="regular-text" required style="width:100%;padding:8px;font-size:14px;">
								<span class="description" style="display:block;margin-top:8px;">
									<?php
									printf(
										/* translators: %d: number of selected files */
										esc_html__( 'This alt text will be applied to all %d selected file(s).', 'mediaspark' ),
										absint( count( $ids ) )
									);
									?>
								</span>
							</p>
						<?php else : ?>
							<p>
								<label for="mediaspark-term" style="font-weight:600;display:block;margin-bottom:8px;">
									<?php
									printf(
										/* translators: %s: Folder or Tag */
										esc_html__( 'Select %s:', 'mediaspark' ),
										esc_html( $title )
									);
									?>
								</label>
								<select name="term" id="mediaspark-term" class="regular-text" style="width:100%;padding:8px;font-size:14px;">
									<option value=""><?php esc_html_e( '-- Select --', 'mediaspark' ); ?></option>
									<?php
									$terms = get_terms(
										array(
											'taxonomy'   => $taxonomy,
											'hide_empty' => false,
										)
									);
									if ( ! is_wp_error( $terms ) ) {
										foreach ( $terms as $term ) {
											echo '<option value="' . esc_attr( (string) $term->term_id ) . '">' . esc_html( $term->name ) . '</option>';
										}
									}
									?>
								</select>
							</p>

							<p style="margin-top:20px;">
								<label for="mediaspark-new-term" style="font-weight:600;display:block;margin-bottom:8px;">
									<?php
									printf(
										/* translators: %s: Folder or Tag */
										esc_html__( 'Or Create New %s:', 'mediaspark' ),
										esc_html( $title )
									);
									?>
								</label>
								<input type="text" name="new_term" id="mediaspark-new-term" class="regular-text" style="width:100%;padding:8px;font-size:14px;">
								<span class="description" style="display:block;margin-top:8px;">
									<?php esc_html_e( 'Leave blank to use the selection above.', 'mediaspark' ); ?>
								</span>
							</p>
						<?php endif; ?>

						<input type="hidden" name="ids" value="<?php echo esc_attr( implode( ',', $ids ) ); ?>">
						<input type="hidden" name="type" value="<?php echo esc_attr( $type ); ?>">
						<?php wp_nonce_field( 'mediaspark_bulk_assign', 'mediaspark_nonce' ); ?>

						<p class="submit" style="margin-top:28px;">
							<input type="submit" name="mediaspark_bulk_submit" class="button-primary button-large" value="<?php esc_attr_e( 'Apply to Selected Files', 'mediaspark' ); ?>" style="background:#9333ea;border-color:#9333ea;">
							<a href="<?php echo esc_url( admin_url( 'upload.php?mode=list' ) ); ?>" class="button button-large" style="margin-left:10px;"><?php esc_html_e( 'Cancel', 'mediaspark' ); ?></a>
						</p>
					</form>
				</div>
			</div>
		</div>
		<?php
	}
}

/**
 * Plugin activation hook.
 */
function mediaspark_activate() {
	if ( version_compare( PHP_VERSION, '7.4', '<' ) ) {
		deactivate_plugins( plugin_basename( __FILE__ ) );
		wp_die( esc_html__( 'MediaSpark requires PHP 7.4 or higher.', 'mediaspark' ) );
	}
	if ( version_compare( get_bloginfo( 'version' ), '6.0', '<' ) ) {
		deactivate_plugins( plugin_basename( __FILE__ ) );
		wp_die( esc_html__( 'MediaSpark requires WordPress 6.0 or higher.', 'mediaspark' ) );
	}
	if ( ! get_option( 'mediaspark_installed' ) ) {
		update_option( 'mediaspark_installed', time(), false );
	}
}
register_activation_hook( __FILE__, 'mediaspark_activate' );

// Boot plugin.
MediaSpark::get();
