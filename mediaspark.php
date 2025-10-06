<?php
/**
 * Plugin Name: MediaSpark
 * Plugin URI: https://pluginjoy.com/mediaspark
 * Description: Organize your WordPress media with folders, tags, and alt texts. Features enhanced bulk editing, analytics dashboard, free vs pro comparison, auto alt/tags on upload, and premium UI. Upgrade to Pro at pluginjoy.com for advanced features like watermarking, compression, lazy loading, and more.
 * Version: 1.6.4
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: PluginJoy
 * Author URI: https://pluginjoy.com
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: mediaspark
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Prevent direct file access.
if ( ! defined( 'WPINC' ) ) {
    die;
}

// Define plugin constants.
define( 'MEDIASPARK_VERSION', '1.6.4' );
define( 'MEDIASPARK_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'MEDIASPARK_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// PluginJoy Ping Setup (voor elke free plugin).
define( 'PJ_SLUG', 'mediaspark' );
define( 'PJ_PING_URL', 'https://pluginjoy.com/wp-json/pj/v1/ping' );

// Gecombineerde Activation hook: Oorspronkelijke checks + initial ping.
register_activation_hook( __FILE__, 'mediaspark_activate_with_ping' );
function mediaspark_activate_with_ping() {
    // Oorspronkelijke activatie-logica.
    if ( version_compare( PHP_VERSION, '7.4', '<' ) ) {
        deactivate_plugins( plugin_basename( __FILE__ ) );
        wp_die( esc_html__( 'MediaSpark requires PHP 7.4 or higher.', 'mediaspark' ) );
    }
    if ( version_compare( get_bloginfo( 'version' ), '6.0', '<' ) ) {
        deactivate_plugins( plugin_basename( __FILE__ ) );
        wp_die( esc_html__( 'MediaSpark requires WordPress 6.0 or higher.', 'mediaspark' ) );
    }
    delete_transient( 'mediaspark_plugin_data' );
    delete_transient( 'mediaspark_usage_counts' );
    set_transient( 'mediaspark_activation_time', time(), 14 * DAY_IN_SECONDS );

    // Ping-logica: Send initial ping.
    if ( function_exists( 'wp_remote_post' ) ) {
        $body = array(
            'slug' => PJ_SLUG,
            'url' => home_url(),
            'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
            'action' => 'activate',
        );
        wp_remote_post( PJ_PING_URL, array(
            'body' => $body,
            'timeout' => 5,
            'user-agent' => 'PJ-Free-Ping/1.0',
        ) );
    }
    // Schedule weekly cron if not exists.
    if ( ! wp_next_scheduled( 'pj_weekly_ping_' . PJ_SLUG ) ) {
        wp_schedule_event( time(), 'weekly', 'pj_weekly_ping_' . PJ_SLUG );
    }
}

// Cron hook: Weekly active ping.
add_action( 'pj_weekly_ping_' . PJ_SLUG, 'pj_send_active_ping' );
function pj_send_active_ping() {
    if ( ! function_exists( 'wp_remote_post' ) ) {
        return;
    }
    $body = array(
        'slug' => PJ_SLUG,
        'url' => home_url(),
        'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
        'action' => 'active',
    );
    wp_remote_post( PJ_PING_URL, array(
        'body' => $body,
        'timeout' => 5,
        'user-agent' => 'PJ-Free-Ping/1.0',
    ) );
}

// Deactivation: Clear cron.
register_deactivation_hook( __FILE__, 'pj_clear_cron' );
function pj_clear_cron() {
    wp_clear_scheduled_hook( 'pj_weekly_ping_' . PJ_SLUG );
}

// Register taxonomies.
add_action( 'init', 'mediaspark_register_taxonomies', 5 );
function mediaspark_register_taxonomies() {
    $folder_labels = array(
        'name' => esc_html__( 'Media Folders', 'mediaspark' ),
        'singular_name' => esc_html__( 'Media Folder', 'mediaspark' ),
        'search_items' => esc_html__( 'Search Media Folders', 'mediaspark' ),
        'all_items' => esc_html__( 'All Media Folders', 'mediaspark' ),
        'parent_item' => esc_html__( 'Parent Media Folder', 'mediaspark' ),
        'parent_item_colon' => esc_html__( 'Parent Media Folder:', 'mediaspark' ),
        'edit_item' => esc_html__( 'Edit Media Folder', 'mediaspark' ),
        'update_item' => esc_html__( 'Update Media Folder', 'mediaspark' ),
        'add_new_item' => esc_html__( 'Add New Media Folder', 'mediaspark' ),
        'new_item_name' => esc_html__( 'New Media Folder Name', 'mediaspark' ),
        'menu_name' => esc_html__( 'Media Folders', 'mediaspark' ),
    );
    register_taxonomy( 'mediaspark_media_folder', 'attachment', array(
        'hierarchical' => true,
        'labels' => $folder_labels,
        'show_ui' => true,
        'show_in_rest' => true,
        'show_admin_column' => true,
        'public' => false,
        'rewrite' => false,
        'update_count_callback' => '_update_generic_term_count',
    ) );
    $tag_labels = array(
        'name' => esc_html__( 'Media Tags', 'mediaspark' ),
        'singular_name' => esc_html__( 'Media Tag', 'mediaspark' ),
        'search_items' => esc_html__( 'Search Media Tags', 'mediaspark' ),
        'all_items' => esc_html__( 'All Media Tags', 'mediaspark' ),
        'edit_item' => esc_html__( 'Edit Media Tag', 'mediaspark' ),
        'update_item' => esc_html__( 'Update Media Tag', 'mediaspark' ),
        'add_new_item' => esc_html__( 'Add New Media Tag', 'mediaspark' ),
        'new_item_name' => esc_html__( 'New Media Tag Name', 'mediaspark' ),
        'menu_name' => esc_html__( 'Media Tags', 'mediaspark' ),
        'separate_items_with_commas' => esc_html__( 'Separate media tags with commas', 'mediaspark' ),
        'add_or_remove_items' => esc_html__( 'Add or remove media tags', 'mediaspark' ),
        'choose_from_most_used' => esc_html__( 'Choose from the most used media tags', 'mediaspark' ),
    );
    register_taxonomy( 'mediaspark_media_tag', 'attachment', array(
        'hierarchical' => false,
        'labels' => $tag_labels,
        'show_ui' => true,
        'show_in_rest' => true,
        'show_admin_column' => true,
        'public' => false,
        'rewrite' => false,
        'update_count_callback' => '_update_generic_term_count',
    ) );
}

// Auto add alt/tags on upload.
add_action( 'add_attachment', 'mediaspark_auto_add_meta' );
function mediaspark_auto_add_meta( $id ) {
    $options = get_option( 'mediaspark_options', array() );
    $title = get_the_title( $id );
    $words = explode( ' ', str_replace( array( '-', '_', '.' ), ' ', $title ) );
    $first_two = array_slice( $words, 0, 2 );
    $alt_text = implode( ' ', $first_two );
    if ( ! empty( $options['auto_alt'] ) ) {
        update_post_meta( $id, '_wp_attachment_image_alt', sanitize_text_field( $alt_text ) );
    }
    if ( ! empty( $options['auto_tags'] ) ) {
        wp_set_object_terms( $id, $first_two, 'mediaspark_media_tag', true );
    }
}

// Admin menus.
add_action( 'admin_menu', 'mediaspark_admin_menu' );
function mediaspark_admin_menu() {
    add_media_page( esc_html__( 'MediaSpark Dashboard', 'mediaspark' ), esc_html__( 'MediaSpark', 'mediaspark' ), 'upload_files', 'mediaspark', 'mediaspark_main_page' );
    add_submenu_page( 'upload.php', esc_html__( 'Bulk Assign', 'mediaspark' ), esc_html__( 'Bulk Assign', 'mediaspark' ), 'upload_files', 'mediaspark-bulk', 'mediaspark_bulk_page' );
}

add_action( 'admin_head', 'mediaspark_remove_bulk_menu' );
function mediaspark_remove_bulk_menu() {
    remove_submenu_page( 'upload.php', 'mediaspark-bulk' );
}

// Register settings.
add_action( 'admin_init', 'mediaspark_register_settings' );
function mediaspark_register_settings() {
    register_setting( 'mediaspark_options', 'mediaspark_options', 'mediaspark_sanitize_options' );
    add_settings_section( 'mediaspark_general_section', esc_html__( 'General Settings', 'mediaspark' ), null, 'mediaspark-settings' );
    add_settings_field( 'auto_tags', esc_html__( 'Auto Add Tags on Upload', 'mediaspark' ), 'mediaspark_auto_tags_callback', 'mediaspark-settings', 'mediaspark_general_section' );
    add_settings_field( 'auto_alt', esc_html__( 'Auto Add Alt Text on Upload', 'mediaspark' ), 'mediaspark_auto_alt_callback', 'mediaspark-settings', 'mediaspark_general_section' );
}

function mediaspark_sanitize_options( $input ) {
    $input['auto_tags'] = ! empty( $input['auto_tags'] ) ? 1 : 0;
    $input['auto_alt'] = ! empty( $input['auto_alt'] ) ? 1 : 0;
    return $input;
}

function mediaspark_auto_tags_callback() {
    $options = get_option( 'mediaspark_options', array() );
    $checked = ! empty( $options['auto_tags'] ) ? 'checked' : '';
    echo '<input type="checkbox" name="mediaspark_options[auto_tags]" value="1" ' . $checked . ' /> ' . esc_html__( 'Enable auto tags from first two words of file title.', 'mediaspark' );
}

function mediaspark_auto_alt_callback() {
    $options = get_option( 'mediaspark_options', array() );
    $checked = ! empty( $options['auto_alt'] ) ? 'checked' : '';
    echo '<input type="checkbox" name="mediaspark_options[auto_alt]" value="1" ' . $checked . ' /> ' . esc_html__( 'Enable auto alt text from first two words of file title.', 'mediaspark' );
}

// Review reminder notice.
add_action( 'admin_init', 'mediaspark_review_notice' );
function mediaspark_review_notice() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $activation_time = get_transient( 'mediaspark_activation_time' );
    if ( ! $activation_time ) {
        return;
    }

    $current_time = time();
    $days_since_activation = floor( ( $current_time - $activation_time ) / DAY_IN_SECONDS );
    $review_status = get_option( 'mediaspark_review_status', '' );

    if ( $review_status === 'dismissed' || $review_status === 'reviewed' ) {
        return;
    }

    if ( $days_since_activation >= 5 && $days_since_activation < 12 ) {
        add_action( 'admin_notices', 'mediaspark_display_review_notice' );
    } elseif ( $days_since_activation >= 12 ) {
        add_action( 'admin_notices', 'mediaspark_display_followup_notice' );
    }
}

function mediaspark_display_review_notice() {
    if ( get_current_screen()->base !== 'media_page_mediaspark' ) {
        return;
    }
    ?>
    <div class="notice notice-info is-dismissible mediaspark-review-notice">
        <p><?php esc_html_e( 'Enjoying MediaSpark? We’d love to hear your feedback! Please consider leaving a review to help us improve.', 'mediaspark' ); ?></p>
        <p>
            <a href="https://wordpress.org/support/plugin/mediaspark/reviews/#new-post" target="_blank" class="button button-pro"><?php esc_html_e( 'Leave a Review', 'mediaspark' ); ?></a>
            <a href="<?php echo esc_url( wp_nonce_url( add_query_arg( 'mediaspark_review_action', 'dismiss' ), 'mediaspark_review_dismiss' ) ); ?>" class="button"><?php esc_html_e( 'Dismiss', 'mediaspark' ); ?></a>
            <a href="<?php echo esc_url( wp_nonce_url( add_query_arg( 'mediaspark_review_action', 'later' ), 'mediaspark_review_later' ) ); ?>" class="button"><?php esc_html_e( 'Remind Me Later', 'mediaspark' ); ?></a>
        </p>
    </div>
    <?php
}

function mediaspark_display_followup_notice() {
    if ( get_current_screen()->base !== 'media_page_mediaspark' ) {
        return;
    }
    ?>
    <div class="notice notice-info is-dismissible mediaspark-review-notice">
        <p><?php esc_html_e( 'It’s been a while since you started using MediaSpark! Your review would mean a lot to us and help others discover the plugin.', 'mediaspark' ); ?></p>
        <p>
            <a href="https://wordpress.org/support/plugin/mediaspark/reviews/#new-post" target="_blank" class="button button-pro"><?php esc_html_e( 'Leave a Review', 'mediaspark' ); ?></a>
            <a href="<?php echo esc_url( wp_nonce_url( add_query_arg( 'mediaspark_review_action', 'dismiss' ), 'mediaspark_review_dismiss' ) ); ?>" class="button"><?php esc_html_e( 'Dismiss', 'mediaspark' ); ?></a>
        </p>
    </div>
    <?php
}

add_action( 'admin_init', 'mediaspark_handle_review_action' );
function mediaspark_handle_review_action() {
    if ( ! isset( $_GET['mediaspark_review_action'] ) || ! wp_verify_nonce( $_GET['_wpnonce'], 'mediaspark_review_' . $_GET['mediaspark_review_action'] ) ) {
        return;
    }

    if ( $_GET['mediaspark_review_action'] === 'dismiss' ) {
        update_option( 'mediaspark_review_status', 'dismissed' );
    } elseif ( $_GET['mediaspark_review_action'] === 'later' ) {
        set_transient( 'mediaspark_activation_time', time() - ( 4 * DAY_IN_SECONDS ), 14 * DAY_IN_SECONDS );
    } elseif ( $_GET['mediaspark_review_action'] === 'reviewed' ) {
        update_option( 'mediaspark_review_status', 'reviewed' );
    }

    wp_safe_redirect( remove_query_arg( array( 'mediaspark_review_action', '_wpnonce' ) ) );
    exit;
}

// Main dashboard page with tabs.
function mediaspark_main_page() {
    $tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'analytics';
    ?>
    <div class="wrap" id="mediaspark-main">
        <!-- PluginJoy logo - Positioned top-right corner -->
        <div style="position: absolute; top: 10px; right: 10px;">
            <a href="https://pluginjoy.com" target="_blank" rel="noopener noreferrer" title="Powered by PluginJoy">
                <img src="<?php echo esc_url( MEDIASPARK_PLUGIN_URL . 'assets/images/pluginjoy-logo.png' ); ?>" alt="PluginJoy Logo" style="width: 50px; height: 50px; border: none;">
            </a>
        </div>
        <h1><?php esc_html_e( 'MediaSpark Dashboard', 'mediaspark' ); ?></h1>
        <nav class="nav-tab-wrapper">
            <a href="<?php echo esc_url( add_query_arg( 'tab', 'analytics' ) ); ?>" class="nav-tab <?php echo ( $tab === 'analytics' ) ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Analytics', 'mediaspark' ); ?></a>
            <a href="<?php echo esc_url( add_query_arg( 'tab', 'settings' ) ); ?>" class="nav-tab <?php echo ( $tab === 'settings' ) ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Settings', 'mediaspark' ); ?></a>
            <a href="<?php echo esc_url( add_query_arg( 'tab', 'comparison' ) ); ?>" class="nav-tab <?php echo ( $tab === 'comparison' ) ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Free vs Pro', 'mediaspark' ); ?></a>
        </nav>
        <div class="tab-content">
            <?php
            if ( $tab === 'analytics' ) {
                mediaspark_analytics_page_content();
            } elseif ( $tab === 'settings' ) {
                ?>
                <form method="post" action="options.php">
                    <?php
                    settings_fields( 'mediaspark_options' );
                    do_settings_sections( 'mediaspark-settings' );
                    submit_button();
                    ?>
                </form>
                <?php
            } elseif ( $tab === 'comparison' ) {
                mediaspark_comparison_page();
            }
            ?>
        </div>
    </div>
    <?php
}

// Analytics content.
function mediaspark_analytics_page_content() {
    $total_images_query = new WP_Query( array(
        'post_type' => 'attachment',
        'post_status' => 'inherit',
        'posts_per_page' => -1,
        'post_mime_type' => 'image',
    ) );
    $total_images = $total_images_query->found_posts;

    $used_images_query = new WP_Query( array(
        'post_type' => 'attachment',
        'post_status' => 'inherit',
        'posts_per_page' => -1,
        'post_mime_type' => 'image',
        'post_parent__not_in' => array( 0 ),
    ) );
    $used_images = $used_images_query->found_posts;

    $unused_images = $total_images - $used_images;

    $folders_count = wp_count_terms( 'mediaspark_media_folder' );
    $tags_count = wp_count_terms( 'mediaspark_media_tag' );
    ?>
    <div class="mediaspark-dashboard">
        <h2><?php esc_html_e( 'Media Analytics', 'mediaspark' ); ?></h2>
        <!-- Cool free feature: Quick Media Search -->
        <div style="margin-bottom: 20px; padding: 10px; background: #f9f9f9; border-radius: 5px;">
            <label for="mediaspark-quick-search"><?php esc_html_e( 'Quick Search Media by Name:', 'mediaspark' ); ?></label>
            <input type="text" id="mediaspark-quick-search" placeholder="<?php esc_html_e( 'Enter media title...', 'mediaspark' ); ?>" style="width: 300px; padding: 5px; margin-left: 10px;" />
            <button onclick="mediasparkQuickSearch()" class="button" style="margin-left: 5px;"><?php esc_html_e( 'Search', 'mediaspark' ); ?></button>
            <p style="font-size: 12px; color: #666; margin-top: 5px;"><?php esc_html_e( 'Results open in a new tab in your Media Library.', 'mediaspark' ); ?></p>
        </div>
        <script>
        function mediasparkQuickSearch() {
            var query = document.getElementById('mediaspark-quick-search').value;
            if (query) {
                window.open('upload.php?s=' + encodeURIComponent(query), '_blank');
            }
        }
        </script>
        <div class="stats">
            <div class="stat-box">
                <h3><?php esc_html_e( 'Total Media', 'mediaspark' ); ?></h3>
                <p><?php echo esc_html( $total_images ); ?></p>
            </div>
            <div class="stat-box">
                <h3><?php esc_html_e( 'Used Media', 'mediaspark' ); ?></h3>
                <p><?php echo esc_html( $used_images ); ?></p>
            </div>
            <div class="stat-box">
                <h3><?php esc_html_e( 'Unused Media', 'mediaspark' ); ?></h3>
                <p><?php echo esc_html( $unused_images ); ?></p>
            </div>
            <div class="stat-box">
                <h3><?php esc_html_e( 'Folders', 'mediaspark' ); ?></h3>
                <p><?php echo esc_html( $folders_count ); ?></p>
            </div>
            <div class="stat-box">
                <h3><?php esc_html_e( 'Tags', 'mediaspark' ); ?></h3>
                <p><?php echo esc_html( $tags_count ); ?></p>
            </div>
        </div>
        <p><a href="https://pluginjoy.com/mediaspark-pro" class="button button-pro"><?php esc_html_e( 'Upgrade to Pro for Advanced Analytics', 'mediaspark' ); ?></a></p>
    </div>
    <?php
}

// Free vs Pro comparison.
function mediaspark_comparison_page() {
    ?>
    <h2><?php esc_html_e( 'Free vs Pro Comparison', 'mediaspark' ); ?></h2>
    <table class="widefat striped">
        <thead>
            <tr>
                <th><?php esc_html_e( 'Feature', 'mediaspark' ); ?></th>
                <th><?php esc_html_e( 'Free', 'mediaspark' ); ?></th>
                <th><?php esc_html_e( 'Pro', 'mediaspark' ); ?></th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><?php esc_html_e( 'Media Folders & Tags', 'mediaspark' ); ?></td>
                <td>&#10004;</td>
                <td>&#10004; (Advanced Hierarchy)</td>
            </tr>
            <tr>
                <td><?php esc_html_e( 'Auto Alt/Tags on Upload', 'mediaspark' ); ?></td>
                <td>&#10004;</td>
                <td>&#10004;</td>
            </tr>
            <tr>
                <td><?php esc_html_e( 'Bulk Editing (Folders, Tags, Alt)', 'mediaspark' ); ?></td>
                <td>&#10004; (Basic)</td>
                <td>&#10004; (Advanced, including WooCommerce Matching)</td>
            </tr>
            <tr>
                <td><?php esc_html_e( 'Analytics Dashboard', 'mediaspark' ); ?></td>
                <td>&#10004; (Basic)</td>
                <td>&#10004; (Advanced Detection & Charts)</td>
            </tr>
            <tr>
                <td><?php esc_html_e( 'Image Compression', 'mediaspark' ); ?></td>
                <td>&#10007;</td>
                <td>&#10004;</td>
            </tr>
            <tr>
                <td><?php esc_html_e( 'Watermarking', 'mediaspark' ); ?></td>
                <td>&#10007;</td>
                <td>&#10004;</td>
            </tr>
            <tr>
                <td><?php esc_html_e( 'Lazy Loading', 'mediaspark' ); ?></td>
                <td>&#10007;</td>
                <td>&#10004;</td>
            </tr>
        </tbody>
    </table>
    <p><a href="https://pluginjoy.com/mediaspark-pro" class="button button-primary button-pro"><?php esc_html_e( 'Upgrade to Pro', 'mediaspark' ); ?></a></p>
    <?php
}

// Bulk actions in media library.
add_filter( 'bulk_actions-upload', 'mediaspark_bulk_actions' );
function mediaspark_bulk_actions( $actions ) {
    $actions['mediaspark_assign_folder'] = esc_html__( 'Assign to Folder', 'mediaspark' );
    $actions['mediaspark_assign_tags'] = esc_html__( 'Assign Tags', 'mediaspark' );
    $actions['mediaspark_set_alt'] = esc_html__( 'Set Alt Text from Title', 'mediaspark' );
    $actions['mediaspark_set_custom_alt'] = esc_html__( 'Set Custom Alt Text', 'mediaspark' );
    return $actions;
}

add_filter( 'handle_bulk_actions-upload', 'mediaspark_handle_bulk_actions', 10, 3 );
function mediaspark_handle_bulk_actions( $redirect, $doaction, $object_ids ) {
    $redirect = remove_query_arg( array( 'mediaspark_bulk_done' ), $redirect );
    if ( strpos( $doaction, 'mediaspark_' ) !== 0 ) {
        return $redirect;
    }
    if ( $doaction === 'mediaspark_set_alt' ) {
        foreach ( $object_ids as $id ) {
            $title = get_the_title( $id );
            $words = explode( ' ', str_replace( array( '-', '_', '.' ), ' ', $title ) );
            $alt = implode( ' ', array_slice( $words, 0, 2 ) );
            update_post_meta( $id, '_wp_attachment_image_alt', sanitize_text_field( $alt ) );
        }
        $redirect = add_query_arg( 'mediaspark_bulk_done', count( $object_ids ), $redirect );
    } else {
        $type = str_replace( 'mediaspark_', '', $doaction );
        if ( $type === 'set_custom_alt' ) {
            $type = 'alt';
        } elseif ( $type === 'assign_folder' ) {
            $type = 'folder';
        } elseif ( $type === 'assign_tags' ) {
            $type = 'tags';
        }
        set_transient( 'mediaspark_bulk_data', array( 'type' => $type, 'ids' => $object_ids ), 60 );
        $redirect = admin_url( 'upload.php?page=mediaspark-bulk' );
    }
    return $redirect;
}

add_action( 'admin_notices', 'mediaspark_bulk_notice' );
function mediaspark_bulk_notice() {
    if ( ! empty( $_REQUEST['mediaspark_bulk_done'] ) ) {
        $count = intval( $_REQUEST['mediaspark_bulk_done'] );
        printf( '<div id="message" class="updated notice is-dismissible"><p>' . esc_html__( '%s items updated.', 'mediaspark' ) . '</p></div>', $count );
    }
}

// Bulk form page.
function mediaspark_bulk_page() {
    if ( isset( $_POST['mediaspark_bulk_submit'] ) && wp_verify_nonce( $_POST['mediaspark_nonce'], 'mediaspark_bulk_assign' ) ) {
        $ids = array_map( 'intval', explode( ',', $_POST['ids'] ) );
        $type = sanitize_key( $_POST['type'] );
        $term_id = 0;
        if ( $type === 'alt' ) {
            $alt = sanitize_text_field( $_POST['alt'] ?? '' );
            if ( ! empty( $alt ) ) {
                foreach ( $ids as $id ) {
                    update_post_meta( $id, '_wp_attachment_image_alt', $alt );
                }
                $term_id = 1; // Use as flag for success
            }
        } else {
            $taxonomy = ( $type === 'folder' ) ? 'mediaspark_media_folder' : 'mediaspark_media_tag';
            $term_id = ! empty( $_POST['term'] ) ? intval( $_POST['term'] ) : 0;
            if ( ! empty( $_POST['new_term'] ) ) {
                $new_term_name = sanitize_text_field( $_POST['new_term'] );
                if ( ! empty( $new_term_name ) ) {
                    $new_term = wp_insert_term( $new_term_name, $taxonomy );
                    if ( ! is_wp_error( $new_term ) ) {
                        $term_id = $new_term['term_id'];
                    } elseif ( $new_term->get_error_code() === 'term_exists' ) {
                        $term_id = $new_term->get_error_data( 'term_exists' );
                    }
                }
            }
            if ( $term_id ) {
                foreach ( $ids as $id ) {
                    wp_add_object_terms( $id, $term_id, $taxonomy );
                }
            }
        }
        if ( $term_id ) {
            wp_redirect( add_query_arg( 'mediaspark_bulk_done', count( $ids ), admin_url( 'upload.php' ) ) );
            exit;
        } else {
            echo '<div class="notice notice-error"><p>' . esc_html__( 'No changes applied. Please select a term or enter a new one.', 'mediaspark' ) . '</p></div>';
        }
    }
    $data = get_transient( 'mediaspark_bulk_data' );
    if ( $data ) {
        $type = $data['type'];
        $ids = $data['ids'];
        delete_transient( 'mediaspark_bulk_data' );
    } else {
        $type = '';
        $ids = array();
    }
    if ( empty( $type ) || empty( $ids ) ) {
        echo '<div class="wrap"><h1>' . esc_html__( 'Bulk Assign', 'mediaspark' ) . '</h1><p>' . esc_html__( 'Please select media items from the library and choose a bulk action.', 'mediaspark' ) . '</p></div>';
        return;
    }
    $taxonomy = '';
    $title = '';
    if ( $type === 'folder' ) {
        $taxonomy = 'mediaspark_media_folder';
        $title = esc_html__( 'Folder', 'mediaspark' );
    } elseif ( $type === 'tags' ) {
        $taxonomy = 'mediaspark_media_tag';
        $title = esc_html__( 'Tags', 'mediaspark' );
    } elseif ( $type !== 'alt' ) {
        echo '<div class="wrap"><h1>' . esc_html__( 'Invalid Type', 'mediaspark' ) . '</h1><p>' . esc_html__( 'Invalid bulk action type.', 'mediaspark' ) . '</p></div>';
        return;
    }
    ?>
    <div class="wrap">
        <h1><?php printf( esc_html__( 'Bulk %s', 'mediaspark' ), esc_html( ucfirst( $type ) ) ); ?></h1>
        <form method="post">
            <?php if ( $type === 'alt' ) { ?>
                <label for="alt"><?php esc_html_e( 'Enter Alt Text:', 'mediaspark' ); ?></label>
                <input type="text" name="alt" id="alt" class="widefat" required />
            <?php } else { ?>
                <label for="term"><?php printf( esc_html__( 'Select %s:', 'mediaspark' ), esc_html( $title ) ); ?></label>
                <select name="term" id="term">
                    <option value=""><?php esc_html_e( '-- Select --', 'mediaspark' ); ?></option>
                    <?php
                    $terms = get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false ) );
                    foreach ( $terms as $term ) {
                        echo '<option value="' . esc_attr( $term->term_id ) . '">' . esc_html( $term->name ) . '</option>';
                    }
                    ?>
                </select>
                <br />
                <label for="new_term"><?php printf( esc_html__( 'Or Create New %s:', 'mediaspark' ), esc_html( $title ) ); ?></label>
                <input type="text" name="new_term" id="new_term" />
            <?php } ?>
            <input type="hidden" name="ids" value="<?php echo esc_attr( implode( ',', $ids ) ); ?>" />
            <input type="hidden" name="type" value="<?php echo esc_attr( $type ); ?>" />
            <?php wp_nonce_field( 'mediaspark_bulk_assign', 'mediaspark_nonce' ); ?>
            <p class="submit"><input type="submit" name="mediaspark_bulk_submit" class="button-primary" value="<?php esc_attr_e( 'Apply', 'mediaspark' ); ?>" /></p>
        </form>
    </div>
    <?php
}

// Enqueue styles.
add_action( 'admin_enqueue_scripts', 'mediaspark_admin_styles' );
function mediaspark_admin_styles( $hook ) {
    if ( in_array( $hook, array( 'media_page_mediaspark', 'upload_page_mediaspark-bulk' ) ) ) {
        wp_enqueue_style( 'mediaspark-admin', MEDIASPARK_PLUGIN_URL . 'assets/css/mediaspark-admin.css', array(), MEDIASPARK_VERSION );
    }
}
?>