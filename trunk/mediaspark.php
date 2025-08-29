<?php
/**
 * Plugin Name:       MediaSpark
 * Plugin URI:        https://pluginjoy.com/mediaspark
 * Description:       Organize your WordPress media library with folders, tags, auto alt text/tags on upload, basic bulk editing (tags, alt text, folders), image compression preview, and analytics for used/unused images. Upgrade to Pro for advanced features.
 * Version:           1.4.8
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            PluginJoy
 * Author URI:        https://pluginjoy.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       mediaspark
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
define( 'MEDIASPARK_VERSION', '1.4.8' );
define( 'MEDIASPARK_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'MEDIASPARK_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// Activation hook.
register_activation_hook( __FILE__, 'mediaspark_activate' );
function mediaspark_activate() {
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
}

// Register taxonomies.
add_action( 'init', 'mediaspark_register_taxonomies', 5 );
function mediaspark_register_taxonomies() {
    $folder_labels = array(
        'name'              => esc_html__( 'Media Folders', 'mediaspark' ),
        'singular_name'     => esc_html__( 'Media Folder', 'mediaspark' ),
        'search_items'      => esc_html__( 'Search Media Folders', 'mediaspark' ),
        'all_items'         => esc_html__( 'All Media Folders', 'mediaspark' ),
        'parent_item'       => esc_html__( 'Parent Media Folder', 'mediaspark' ),
        'parent_item_colon' => esc_html__( 'Parent Media Folder:', 'mediaspark' ),
        'edit_item'         => esc_html__( 'Edit Media Folder', 'mediaspark' ),
        'update_item'       => esc_html__( 'Update Media Folder', 'mediaspark' ),
        'add_new_item'      => esc_html__( 'Add New Media Folder', 'mediaspark' ),
        'new_item_name'     => esc_html__( 'New Media Folder Name', 'mediaspark' ),
        'menu_name'         => esc_html__( 'Media Folders', 'mediaspark' ),
    );
    register_taxonomy( 'mediaspark_media_folder', 'attachment', array(
        'hierarchical'      => true,
        'labels'            => $folder_labels,
        'show_ui'           => true,
        'show_in_rest'      => true,
        'show_admin_column' => true,
        'public'            => false,
        'rewrite'           => false,
    ) );

    $tag_labels = array(
        'name'                       => esc_html__( 'Media Tags', 'mediaspark' ),
        'singular_name'              => esc_html__( 'Media Tag', 'mediaspark' ),
        'search_items'               => esc_html__( 'Search Media Tags', 'mediaspark' ),
        'all_items'                  => esc_html__( 'All Media Tags', 'mediaspark' ),
        'edit_item'                  => esc_html__( 'Edit Media Tag', 'mediaspark' ),
        'update_item'               => esc_html__( 'Update Media Tag', 'mediaspark' ),
        'add_new_item'              => esc_html__( 'Add New Media Tag', 'mediaspark' ),
        'new_item_name'             => esc_html__( 'New Media Tag Name', 'mediaspark' ),
        'menu_name'                 => esc_html__( 'Media Tags', 'mediaspark' ),
        'separate_items_with_commas' => esc_html__( 'Separate media tags with commas', 'mediaspark' ),
        'add_or_remove_items'        => esc_html__( 'Add or remove media tags', 'mediaspark' ),
        'choose_from_most_used'      => esc_html__( 'Choose from the most used media tags', 'mediaspark' ),
    );
    register_taxonomy( 'mediaspark_media_tag', 'attachment', array(
        'hierarchical'      => false,
        'labels'            => $tag_labels,
        'show_ui'           => true,
        'show_in_rest'      => true,
        'show_admin_column' => true,
        'public'            => false,
        'rewrite'           => false,
    ) );
}

// Add admin menus.
add_action( 'admin_menu', 'mediaspark_admin_menu' );
function mediaspark_admin_menu() {
    add_options_page(
        esc_html__( 'MediaSpark Settings', 'mediaspark' ),
        esc_html__( 'MediaSpark', 'mediaspark' ),
        'manage_options',
        'mediaspark-settings',
        'mediaspark_settings_page'
    );
    add_media_page(
        esc_html__( 'MediaSpark Analytics', 'mediaspark' ),
        esc_html__( 'Media Analytics', 'mediaspark' ),
        'upload_files',
        'mediaspark-analytics',
        'mediaspark_analytics_page'
    );
}

// Register settings.
add_action( 'admin_init', 'mediaspark_register_settings' );
function mediaspark_register_settings() {
    register_setting( 'mediaspark_options', 'mediaspark_options', 'mediaspark_sanitize_options' );
    add_settings_section( 'mediaspark_general_section', esc_html__( 'General Settings', 'mediaspark' ), null, 'mediaspark-settings' );
    add_settings_field( 'auto_tags', esc_html__( 'Auto Add Tags on Upload', 'mediaspark' ), 'mediaspark_auto_tags_callback', 'mediaspark-settings', 'mediaspark_general_section' );
    add_settings_field( 'auto_alt', esc_html__( 'Auto Set Alt Text on Upload', 'mediaspark' ), 'mediaspark_auto_alt_callback', 'mediaspark-settings', 'mediaspark_general_section' );
    add_settings_field( 'compress_preview', esc_html__( 'Enable Image Compression Preview', 'mediaspark' ), 'mediaspark_compress_preview_callback', 'mediaspark-settings', 'mediaspark_general_section' );
}

// Sanitize options.
function mediaspark_sanitize_options( $input ) {
    $output = array();
    $output['auto_tags'] = isset( $input['auto_tags'] ) ? 1 : 0;
    $output['auto_alt'] = isset( $input['auto_alt'] ) ? 1 : 0;
    $output['compress_preview'] = isset( $input['compress_preview'] ) ? 1 : 0;
    return $output;
}

// Settings callbacks.
function mediaspark_auto_tags_callback() {
    $options = get_option( 'mediaspark_options', array() );
    $checked = isset( $options['auto_tags'] ) && $options['auto_tags'] ? 'checked' : '';
    echo '<input type="checkbox" name="mediaspark_options[auto_tags]" value="1" ' . esc_attr( $checked ) . ' />';
    echo ' <label>' . esc_html__( 'Automatically add tags based on the first two words of the file title.', 'mediaspark' ) . '</label>';
}

function mediaspark_auto_alt_callback() {
    $options = get_option( 'mediaspark_options', array() );
    $checked = isset( $options['auto_alt'] ) && $options['auto_alt'] ? 'checked' : '';
    echo '<input type="checkbox" name="mediaspark_options[auto_alt]" value="1" ' . esc_attr( $checked ) . ' />';
    echo ' <label>' . esc_html__( 'Automatically set alt text based on the first two words of the file title.', 'mediaspark' ) . '</label>';
}

function mediaspark_compress_preview_callback() {
    $options = get_option( 'mediaspark_options', array() );
    $checked = isset( $options['compress_preview'] ) && $options['compress_preview'] ? 'checked' : '';
    echo '<input type="checkbox" name="mediaspark_options[compress_preview]" value="1" ' . esc_attr( $checked ) . ' />';
    echo ' <label>' . esc_html__( 'Enable preview of image compression (one image per session in free version).', 'mediaspark' ) . '</label>';
}

// Enqueue admin assets.
add_action( 'admin_enqueue_scripts', 'mediaspark_enqueue_admin_assets', 1 );
function mediaspark_enqueue_admin_assets( $hook ) {
    if ( 'settings_page_mediaspark-settings' === $hook || 'media_page_mediaspark-analytics' === $hook || 'upload.php' === $hook ) {
        wp_enqueue_style(
            'mediaspark-admin',
            MEDIASPARK_PLUGIN_URL . 'assets/mediaspark-admin.css',
            array(),
            MEDIASPARK_VERSION
        );
        wp_enqueue_script(
            'mediaspark-admin',
            MEDIASPARK_PLUGIN_URL . 'assets/js/mediaspark-admin.js',
            array( 'jquery' ),
            MEDIASPARK_VERSION,
            true
        );
        wp_localize_script(
            'mediaspark-admin',
            'mediasparkAdmin',
            array(
                'bulkLimitMessage' => esc_js( __( 'Free version limits bulk editing to 5 items. Upgrade to Pro for unlimited editing.', 'mediaspark' ) ),
                'placeholders' => array(
                    'tag' => esc_js( __( 'Enter tag', 'mediaspark' ) ),
                    'alt' => esc_js( __( 'Enter alt text', 'mediaspark' ) ),
                    'folder' => esc_js( __( 'Enter folder name', 'mediaspark' ) ),
                ),
            )
        );
    }
}

// Settings page.
function mediaspark_settings_page() {
    ?>
    <div class="wrap">
        <h1><?php echo esc_html__( 'MediaSpark Settings', 'mediaspark' ); ?></h1>
        <div class="mediaspark-pro-banner">
            <h2><?php echo esc_html__( 'Supercharge Your Media Management with MediaSpark Pro!', 'mediaspark' ); ?></h2>
            <p><?php echo esc_html__( 'Unlock advanced tools:', 'mediaspark' ); ?></p>
            <ul>
                <li><?php echo esc_html__( 'Unlimited bulk editing for tags, alt text, and folders', 'mediaspark' ); ?></li>
                <li><?php echo esc_html__( 'AI-powered tag and alt text generation', 'mediaspark' ); ?></li>
                <li><?php echo esc_html__( 'Automatic watermarking', 'mediaspark' ); ?></li>
                <li><?php echo esc_html__( 'Bulk image compression and resizing', 'mediaspark' ); ?></li>
                <li><?php echo esc_html__( 'WooCommerce auto-tagging', 'mediaspark' ); ?></li>
                <li><?php echo esc_html__( 'Lazy loading and CDN integration', 'mediaspark' ); ?></li>
                <li><?php echo esc_html__( 'Advanced analytics with CSV export', 'mediaspark' ); ?></li>
                <li><?php echo esc_html__( 'Custom media views and SEO optimization', 'mediaspark' ); ?></li>
            </ul>
            <a href="<?php echo esc_url( 'https://pluginjoy.com/mediaspark-pro' ); ?>" target="_blank" class="button button-primary"><?php echo esc_html__( 'Upgrade to Pro!', 'mediaspark' ); ?></a>
        </div>
        <form method="post" action="options.php">
            <?php
            settings_fields( 'mediaspark_options' );
            do_settings_sections( 'mediaspark-settings' );
            submit_button();
            ?>
        </form>
    </div>
    <?php
}

// Analytics page.
function mediaspark_analytics_page() {
    if ( isset( $_GET['mediaspark_refresh_counts'] ) && check_admin_referer( 'mediaspark_refresh_counts' ) ) {
        delete_transient( 'mediaspark_usage_counts' );
        wp_safe_redirect( admin_url( 'upload.php?page=mediaspark-analytics' ) );
        exit;
    }
    ?>
    <div class="wrap">
        <h1><?php echo esc_html__( 'MediaSpark Analytics', 'mediaspark' ); ?></h1>
        <div class="mediaspark-pro-banner mediaspark-pro-banner-secondary">
            <h2><?php echo esc_html__( 'Get More with MediaSpark Pro!', 'mediaspark' ); ?></h2>
            <p><?php echo esc_html__( 'Upgrade for advanced analytics and custom media views.', 'mediaspark' ); ?></p>
            <a href="<?php echo esc_url( 'https://pluginjoy.com/mediaspark-pro' ); ?>" target="_blank" class="button button-primary"><?php echo esc_html__( 'Upgrade to Pro', 'mediaspark' ); ?></a>
        </div>
        <p><?php echo esc_html__( 'Filter images or view usage report.', 'mediaspark' ); ?></p>
        <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'upload.php?mediaspark_filter=used' ), 'mediaspark_filter' ) ); ?>" class="button button-primary"><?php echo esc_html__( 'View Used Images', 'mediaspark' ); ?></a>
        <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'upload.php?mediaspark_filter=unused' ), 'mediaspark_filter' ) ); ?>" class="button button-secondary"><?php echo esc_html__( 'View Unused Images', 'mediaspark' ); ?></a>
        <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'upload.php?page=mediaspark-analytics&mediaspark_refresh_counts=1' ), 'mediaspark_refresh_counts' ) ); ?>" class="button button-secondary"><?php echo esc_html__( 'Refresh Counts', 'mediaspark' ); ?></a>
        <p class="description"><?php echo esc_html__( 'Counts reflect images only.', 'mediaspark' ); ?></p>
        <h2><?php echo esc_html__( 'Media Usage Report', 'mediaspark' ); ?></h2>
        <?php mediaspark_usage_report(); ?>
    </div>
    <?php
}

// Auto enhance on upload.
add_action( 'add_attachment', 'mediaspark_auto_enhance' );
function mediaspark_auto_enhance( $post_id ) {
    if ( ! $post_id || ! wp_attachment_is_image( $post_id ) ) {
        return;
    }
    $options = get_option( 'mediaspark_options', array() );
    $title = get_the_title( $post_id );
    if ( empty( $title ) ) {
        return;
    }
    $words = array_filter( explode( ' ', sanitize_title( $title ) ) );
    $first_two = array_slice( $words, 0, 2 );
    $text = implode( ' ', $first_two );
    if ( ! empty( $options['auto_alt'] ) && ! empty( $text ) ) {
        update_post_meta( $post_id, '_wp_attachment_image_alt', sanitize_text_field( $text ) );
    }
    if ( ! empty( $options['auto_tags'] ) && ! empty( $text ) ) {
        wp_set_object_terms( $post_id, sanitize_text_field( $text ), 'mediaspark_media_tag', true );
    }
    if ( ! empty( $options['compress_preview'] ) ) {
        mediaspark_compress_preview( $post_id );
    }
    delete_transient( 'mediaspark_usage_counts' );
}

// Invalidate usage counts.
add_action( 'delete_attachment', 'mediaspark_invalidate_usage_counts' );
add_action( 'transition_post_status', 'mediaspark_invalidate_usage_counts_on_status', 10, 3 );
function mediaspark_invalidate_usage_counts() {
    delete_transient( 'mediaspark_usage_counts' );
}
function mediaspark_invalidate_usage_counts_on_status( $new_status, $old_status, $post ) {
    if ( 'attachment' === $post->post_type ) {
        delete_transient( 'mediaspark_usage_counts' );
    }
}

// Filter media library.
add_action( 'pre_get_posts', 'mediaspark_media_library_filter' );
function mediaspark_media_library_filter( $query ) {
    if ( ! is_admin() || ! $query->is_main_query() || 'attachment' !== $query->get( 'post_type' ) ) {
        return;
    }
    if ( ! isset( $_GET['mediaspark_filter'] ) || ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ), 'mediaspark_filter' ) ) {
        return;
    }
    $filter = sanitize_text_field( wp_unslash( $_GET['mediaspark_filter'] ) );
    if ( 'used' === $filter ) {
        $query->set( 'post_parent__not_in', array( 0 ) );
        $query->set( 'post_mime_type', 'image' );
    } elseif ( 'unused' === $filter ) {
        $query->set( 'post_parent', 0 );
        $query->set( 'post_mime_type', 'image' );
    }
}

// Add list view notice.
add_action( 'admin_notices', 'mediaspark_list_view_notice' );
function mediaspark_list_view_notice() {
    if ( 'upload.php' !== get_current_screen()->id ) {
        return;
    }
    if ( ! isset( $_GET['mode'] ) || ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ), 'mediaspark_mode' ) ) {
        return;
    }
    $mode = sanitize_text_field( wp_unslash( $_GET['mode'] ) );
    if ( 'list' === $mode ) {
        return;
    }
    ?>
    <div class="notice notice-info is-dismissible">
        <p><?php echo esc_html__( 'MediaSpark bulk actions are available in list view. Switch to list view using the icon in the top-right.', 'mediaspark' ); ?></p>
    </div>
    <?php
}

// Add bulk actions.
add_filter( 'bulk_actions-upload', 'mediaspark_bulk_actions' );
function mediaspark_bulk_actions( $actions ) {
    $actions['mediaspark_bulk_tag'] = esc_html__( 'Apply Media Tag', 'mediaspark' );
    $actions['mediaspark_bulk_alt'] = esc_html__( 'Apply Alt Text', 'mediaspark' );
    $actions['mediaspark_bulk_folder'] = esc_html__( 'Apply Media Folder', 'mediaspark' );
    return $actions;
}

// Handle bulk tag action.
add_filter( 'handle_bulk_actions-upload', 'mediaspark_handle_bulk_tag', 10, 3 );
function mediaspark_handle_bulk_tag( $redirect_to, $doaction, $media_ids ) {
    if ( 'mediaspark_bulk_tag' !== $doaction ) {
        return $redirect_to;
    }
    if ( ! current_user_can( 'upload_files' ) ) {
        $redirect_to = add_query_arg( 'mediaspark_error', 'permission_denied', $redirect_to );
        wp_redirect( $redirect_to );
        exit;
    }
    check_admin_referer( 'bulk-media' );
    $tag = isset( $_REQUEST['mediaspark_bulk_tag'] ) ? trim( sanitize_text_field( wp_unslash( $_REQUEST['mediaspark_bulk_tag'] ) ) ) : '';
    if ( empty( $tag ) ) {
        $redirect_to = add_query_arg( 'mediaspark_error', 'empty_tag', $redirect_to );
        wp_redirect( $redirect_to );
        exit;
    }
    if ( count( $media_ids ) > 5 ) {
        $redirect_to = add_query_arg( 'mediaspark_error', 'bulk_limit', $redirect_to );
        wp_redirect( $redirect_to );
        exit;
    }
    $processed_count = 0;
    foreach ( $media_ids as $media_id ) {
        if ( wp_attachment_is_image( $media_id ) ) {
            $result = wp_set_object_terms( $media_id, $tag, 'mediaspark_media_tag', true );
            if ( is_wp_error( $result ) ) {
                continue;
            }
            $processed_count++;
        }
    }
    $redirect_to = add_query_arg( array( 'mediaspark_tagged_count' => $processed_count, '_wpnonce' => wp_create_nonce( 'mediaspark_notice' ) ), $redirect_to );
    wp_redirect( $redirect_to );
    exit;
}

// Handle bulk alt text action.
add_filter( 'handle_bulk_actions-upload', 'mediaspark_handle_bulk_alt', 10, 3 );
function mediaspark_handle_bulk_alt( $redirect_to, $doaction, $media_ids ) {
    if ( 'mediaspark_bulk_alt' !== $doaction ) {
        return $redirect_to;
    }
    if ( ! current_user_can( 'upload_files' ) ) {
        $redirect_to = add_query_arg( 'mediaspark_error', 'permission_denied', $redirect_to );
        wp_redirect( $redirect_to );
        exit;
    }
    check_admin_referer( 'bulk-media' );
    $alt = isset( $_REQUEST['mediaspark_bulk_alt'] ) ? trim( sanitize_text_field( wp_unslash( $_REQUEST['mediaspark_bulk_alt'] ) ) ) : '';
    if ( empty( $alt ) ) {
        $redirect_to = add_query_arg( 'mediaspark_error', 'empty_alt', $redirect_to );
        wp_redirect( $redirect_to );
        exit;
    }
    if ( count( $media_ids ) > 5 ) {
        $redirect_to = add_query_arg( 'mediaspark_error', 'bulk_limit', $redirect_to );
        wp_redirect( $redirect_to );
        exit;
    }
    $processed_count = 0;
    foreach ( $media_ids as $media_id ) {
        if ( wp_attachment_is_image( $media_id ) ) {
            if ( update_post_meta( $media_id, '_wp_attachment_image_alt', $alt ) ) {
                $processed_count++;
            }
        }
    }
    $redirect_to = add_query_arg( array( 'mediaspark_alt_count' => $processed_count, '_wpnonce' => wp_create_nonce( 'mediaspark_notice' ) ), $redirect_to );
    wp_redirect( $redirect_to );
    exit;
}

// Handle bulk folder action.
add_filter( 'handle_bulk_actions-upload', 'mediaspark_handle_bulk_folder', 10, 3 );
function mediaspark_handle_bulk_folder( $redirect_to, $doaction, $media_ids ) {
    if ( 'mediaspark_bulk_folder' !== $doaction ) {
        return $redirect_to;
    }
    if ( ! current_user_can( 'upload_files' ) ) {
        $redirect_to = add_query_arg( 'mediaspark_error', 'permission_denied', $redirect_to );
        wp_redirect( $redirect_to );
        exit;
    }
    check_admin_referer( 'bulk-media' );
    $folder = isset( $_REQUEST['mediaspark_bulk_folder'] ) ? trim( sanitize_text_field( wp_unslash( $_REQUEST['mediaspark_bulk_folder'] ) ) ) : '';
    if ( empty( $folder ) ) {
        $redirect_to = add_query_arg( 'mediaspark_error', 'empty_folder', $redirect_to );
        wp_redirect( $redirect_to );
        exit;
    }
    $term = term_exists( $folder, 'mediaspark_media_folder' );
    if ( ! $term ) {
        $term = wp_insert_term( $folder, 'mediaspark_media_folder' );
        if ( is_wp_error( $term ) ) {
            $redirect_to = add_query_arg( 'mediaspark_error', 'folder_create_fail', $redirect_to );
            wp_redirect( $redirect_to );
            exit;
        }
        $term_id = $term['term_id'];
    } else {
        $term_id = $term['term_id'];
    }
    if ( count( $media_ids ) > 5 ) {
        $redirect_to = add_query_arg( 'mediaspark_error', 'bulk_limit', $redirect_to );
        wp_redirect( $redirect_to );
        exit;
    }
    $processed_count = 0;
    foreach ( $media_ids as $media_id ) {
        if ( wp_attachment_is_image( $media_id ) ) {
            $result = wp_set_object_terms( $media_id, (int) $term_id, 'mediaspark_media_folder', true );
            if ( is_wp_error( $result ) ) {
                continue;
            }
            $processed_count++;
        }
    }
    $redirect_to = add_query_arg( array( 'mediaspark_folder_count' => $processed_count, '_wpnonce' => wp_create_nonce( 'mediaspark_notice' ) ), $redirect_to );
    wp_redirect( $redirect_to );
    exit;
}

// Display bulk notices.
add_action( 'admin_notices', 'mediaspark_bulk_notices' );
function mediaspark_bulk_notices() {
    if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ), 'mediaspark_notice' ) ) {
        return;
    }
    if ( ! empty( $_GET['mediaspark_tagged_count'] ) ) {
        $count = intval( $_GET['mediaspark_tagged_count'] );
        // translators: %d is the number of images to which the tag was applied.
        $message = sprintf( _n( 'Tag applied to %d image.', 'Tag applied to %d images.', $count, 'mediaspark' ), $count );
        echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $message ) . '</p></div>';
    } elseif ( ! empty( $_GET['mediaspark_alt_count'] ) ) {
        $count = intval( $_GET['mediaspark_alt_count'] );
        // translators: %d is the number of images to which the alt text was applied.
        $message = sprintf( _n( 'Alt text applied to %d image.', 'Alt text applied to %d images.', $count, 'mediaspark' ), $count );
        echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $message ) . '</p></div>';
    } elseif ( ! empty( $_GET['mediaspark_folder_count'] ) ) {
        $count = intval( $_GET['mediaspark_folder_count'] );
        // translators: %d is the number of images to which the folder was applied.
        $message = sprintf( _n( 'Folder applied to %d image.', 'Folder applied to %d images.', $count, 'mediaspark' ), $count );
        echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $message ) . '</p></div>';
    } elseif ( ! empty( $_GET['mediaspark_error'] ) ) {
        $error = sanitize_text_field( wp_unslash( $_GET['mediaspark_error'] ) );
        if ( 'bulk_limit' === $error ) {
            echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'Free version limits bulk editing to 5 items. Upgrade to Pro for unlimited editing.', 'mediaspark' ) . '</p></div>';
        } elseif ( 'empty_tag' === $error ) {
            echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'No tag entered.', 'mediaspark' ) . '</p></div>';
        } elseif ( 'empty_alt' === $error ) {
            echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'No alt text entered.', 'mediaspark' ) . '</p></div>';
        } elseif ( 'empty_folder' === $error ) {
            echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'No folder name entered.', 'mediaspark' ) . '</p></div>';
        } elseif ( 'folder_create_fail' === $error ) {
            echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'Failed to create folder.', 'mediaspark' ) . '</p></div>';
        } elseif ( 'permission_denied' === $error ) {
            echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'You do not have permission to perform this action.', 'mediaspark' ) . '</p></div>';
        }
    }
}

// Image compression preview.
function mediaspark_compress_preview( $post_id ) {
    if ( ! wp_attachment_is_image( $post_id ) ) {
        return;
    }
    $image = wp_get_attachment_image_src( $post_id, 'full' );
    if ( ! $image ) {
        return;
    }
    update_post_meta( $post_id, '_mediaspark_compressed_preview', true );
    delete_transient( 'mediaspark_usage_counts' );
}

// Media usage report.
function mediaspark_usage_report() {
    $transient = get_transient( 'mediaspark_usage_counts' );
    if ( false !== $transient ) {
        $used_count = $transient['used'];
        $unused_count = $transient['unused'];
    } else {
        $used_args = array(
            'post_type' => 'attachment',
            'post_status' => 'inherit',
            'post_parent__not_in' => array( 0 ),
            'posts_per_page' => -1,
            'post_mime_type' => 'image',
        );
        $used = new WP_Query( $used_args );
        $used_count = $used->found_posts;
        $unused_args = array(
            'post_type' => 'attachment',
            'post_status' => 'inherit',
            'post_parent' => 0,
            'posts_per_page' => -1,
            'post_mime_type' => 'image',
        );
        $unused = new WP_Query( $unused_args );
        $unused_count = $unused->found_posts;
        set_transient( 'mediaspark_usage_counts', array( 'used' => $used_count, 'unused' => $unused_count ), HOUR_IN_SECONDS );
    }
    ?>
    <p><?php echo esc_html__( 'Used Images:', 'mediaspark' ) . ' ' . intval( $used_count ) . ' | ' . esc_html__( 'Unused Images:', 'mediaspark' ) . ' ' . intval( $unused_count ); ?></p>
    <p class="description"><?php echo esc_html__( 'Counts reflect images only. Click "Refresh Counts" to update.', 'mediaspark' ); ?></p>
    <?php
}