<?php

// v3 review boost (since 2.1.1)
require_once plugin_dir_path( __FILE__ ) . 'includes/v3-review-boost.php';
/**
 * Plugin Name: MediaSpark – Organize Your Media Library
 * Plugin URI: https://wordpress.org/plugins/mediaspark/
 * Description: Organize your WordPress media with folders, tags, and bulk editing. Auto alt text, analytics dashboard, and beautiful interface. Upgrade to Pro for watermarking, compression, and lazy loading.
* Version:     2.1.2
 * Author: PluginJoy
 * Author URI: https://pluginjoy.com
 * License: GPL v2 or later
 * Text Domain: mediaspark
 * Requires at least: 6.0
 * Tested up to: 6.9
 * Requires PHP: 7.4
 */

if (!defined('ABSPATH')) exit;

define('MEDIASPARK_VERSION', '2.1.0');
define('MEDIASPARK_FILE', __FILE__);
define('MEDIASPARK_DIR', plugin_dir_path(__FILE__));
define('MEDIASPARK_URL', plugin_dir_url(__FILE__));
define('MEDIASPARK_PRO_URL', 'https://pluginjoy.com/product/mediaspark-pro/');

class MediaSpark {
    private static $instance = null;
    
    public static function get() {
        return self::$instance ?? (self::$instance = new self());
    }
    
    private function __construct() {
        add_action('init', [$this, 'register_taxonomies'], 5);
        add_action('admin_menu', [$this, 'admin_menu']);
        add_action('admin_head', [$this, 'hide_bulk_menu']);
        add_action('admin_init', [$this, 'register_settings']);
        add_action('admin_enqueue_scripts', [$this, 'admin_assets']);
        add_action('admin_notices', [$this, 'admin_notices']);
        add_action('add_attachment', [$this, 'auto_add_meta']);
        
        // AJAX
        add_action('wp_ajax_mediaspark_dismiss_review', [$this, 'ajax_dismiss_review']);
        add_filter('plugin_action_links_' . plugin_basename(MEDIASPARK_FILE), [$this, 'action_links']);
        
        // Bulk actions
        add_filter('bulk_actions-upload', [$this, 'bulk_actions']);
        add_filter('handle_bulk_actions-upload', [$this, 'handle_bulk_actions'], 10, 3);
    }
    

    public function action_links($links) {
        $extra = [
            '<a href="' . esc_url(admin_url('upload.php?page=mediaspark')) . '">' . esc_html__('Dashboard', 'mediaspark') . '</a>',
            '<a href="' . esc_url(MEDIASPARK_PRO_URL) . '" target="_blank" style="color:#9333ea;font-weight:600;">' . esc_html__('Get Pro', 'mediaspark') . '</a>',
        ];
        return array_merge($extra, $links);
    }

    public function register_taxonomies() {
        // Media Folders (hierarchical)
        register_taxonomy('mediaspark_folder', 'attachment', [
            'hierarchical' => true,
            'labels' => [
                'name' => __('Media Folders', 'mediaspark'),
                'singular_name' => __('Media Folder', 'mediaspark'),
                'add_new_item' => __('Add New Folder', 'mediaspark'),
                'menu_name' => __('Media Folders', 'mediaspark'),
            ],
            'show_ui' => true,
            'show_in_rest' => true,
            'show_admin_column' => true,
            'public' => false,
            'rewrite' => false,
            'update_count_callback' => '_update_generic_term_count',
        ]);
        
        // Media Tags (flat)
        register_taxonomy('mediaspark_tag', 'attachment', [
            'hierarchical' => false,
            'labels' => [
                'name' => __('Media Tags', 'mediaspark'),
                'singular_name' => __('Media Tag', 'mediaspark'),
                'add_new_item' => __('Add New Tag', 'mediaspark'),
                'menu_name' => __('Media Tags', 'mediaspark'),
            ],
            'show_ui' => true,
            'show_in_rest' => true,
            'show_admin_column' => true,
            'public' => false,
            'rewrite' => false,
            'update_count_callback' => '_update_generic_term_count',
        ]);
    }
    
    public function auto_add_meta($id) {
        $options = get_option('mediaspark_options', []);
        $title = get_the_title($id);
        $words = explode(' ', str_replace(['-', '_', '.'], ' ', $title));
        $first_two = array_slice($words, 0, 2);
        
        if (!empty($options['auto_alt'])) {
            $alt_text = implode(' ', $first_two);
            update_post_meta($id, '_wp_attachment_image_alt', sanitize_text_field($alt_text));
        }
        
        if (!empty($options['auto_tags'])) {
            wp_set_object_terms($id, $first_two, 'mediaspark_tag', true);
        }
    }
    
    public function admin_menu() {
        add_media_page(
            'MediaSpark',
            'MediaSpark',
            'upload_files',
            'mediaspark',
            [$this, 'dashboard_page']
        );
        
        // Hidden bulk assign page
        add_submenu_page(
            'upload.php',
            'Bulk Assign',
            'Bulk Assign',
            'upload_files',
            'mediaspark-bulk',
            [$this, 'bulk_assign_page']
        );
    }
    
    public function hide_bulk_menu() {
        remove_submenu_page('upload.php', 'mediaspark-bulk');
    }
    
    public function register_settings() {
        register_setting('mediaspark_options', 'mediaspark_options', [$this, 'sanitize_options']);
    }
    
    public function sanitize_options($input) {
        return [
            'auto_alt' => !empty($input['auto_alt']) ? 1 : 0,
            'auto_tags' => !empty($input['auto_tags']) ? 1 : 0,
        ];
    }
    
    public function admin_assets($hook) {
        if (in_array($hook, ['media_page_mediaspark', 'upload_page_mediaspark-bulk'])) {
            wp_enqueue_style('mediaspark-admin', MEDIASPARK_URL . 'assets/css/admin.css', [], MEDIASPARK_VERSION);
        }
    }
    
    public function admin_notices() {
        // Bulk done notice
        if (!empty($_REQUEST['mediaspark_bulk_done'])) {
            $count = intval($_REQUEST['mediaspark_bulk_done']);
            echo '<div class="notice notice-success is-dismissible"><p>';
            printf(__('%s items updated successfully!', 'mediaspark'), $count);
            echo '</p></div>';
        }
        
        // Review reminder
        $this->maybe_show_review_notice();
    }
    
    private function maybe_show_review_notice() {
        if (get_option('mediaspark_reviewed')) return;

        $install = (int) get_option('mediaspark_install_time', 0);
        if (!$install) {
            update_option('mediaspark_install_time', time(), false);
            return;
        }
        if (floor((time() - $install) / DAY_IN_SECONDS) < 7) return;
        
        $screen = get_current_screen();
        if (!$screen || $screen->id !== 'media_page_mediaspark') return;
        
        $installed = get_option('mediaspark_installed', time());
        $days_installed = floor((time() - $installed) / DAY_IN_SECONDS);
        
        if ($days_installed < 7) return;
        
        // Count media organized
        $folders_count = wp_count_terms('mediaspark_folder');
        $tags_count = wp_count_terms('mediaspark_tag');
        $organized_count = $folders_count + $tags_count;
        
        if ($days_installed >= 7 && $organized_count >= 3) {
            ?>
            <div class="notice notice-info mediaspark-review-notice" style="position:relative;padding:15px 40px 15px 15px;border-left:4px solid #9333ea">
                <p style="margin:0 0 10px 0">
                    <strong style="color:#9333ea">🎉 You've been organizing media for <?php echo $days_installed; ?> days!</strong>
                </p>
                <p style="margin:0 0 10px 0">
                    You've created <?php echo $organized_count; ?> folders & tags! 
                    Could you take 2 minutes to leave a review? It helps us improve MediaSpark!
                </p>
                <p style="margin:0">
                    <a href="https://wordpress.org/support/plugin/mediaspark/reviews/#new-post" target="_blank" class="button button-primary" style="background:#9333ea;border-color:#9333ea;margin-right:10px">
                        ⭐ Leave a Review
                    </a>
                    <a href="#" class="button mediaspark-dismiss-review">I already did</a>
                    <a href="#" class="button mediaspark-dismiss-review">Maybe later</a>
                </p>
                <button type="button" class="notice-dismiss mediaspark-dismiss-review" style="text-decoration:none">
                    <span class="screen-reader-text">Dismiss</span>
                </button>
            </div>
            <script>
            jQuery(document).ready(function($) {
                $('.mediaspark-dismiss-review').on('click', function(e) {
                    e.preventDefault();
                    $.post(ajaxurl, {
                        action: 'mediaspark_dismiss_review',
                        nonce: '<?php echo wp_create_nonce('mediaspark_review'); ?>'
                    });
                    $('.mediaspark-review-notice').fadeOut();
                });
            });
            </script>
            <?php
        }
    }
    
    public function ajax_dismiss_review() {
        check_ajax_referer('mediaspark_review', 'nonce');
        update_option('mediaspark_reviewed', time());
        wp_send_json_success();
    }
    
    public function dashboard_page() {
        $tab = isset($_GET['tab']) ? sanitize_key($_GET['tab']) : 'dashboard';
        
        // Get stats
        $stats = $this->get_stats();
        $is_pro = defined('MEDIASPARK_PRO_VERSION');
        ?>
        <div class="wrap mediaspark-admin">
            <!-- Header -->
            <div class="mediaspark-header">
                <div class="mediaspark-header-content">
                    <div>
                        <h1>📁 MediaSpark</h1>
                        <p class="mediaspark-tagline">Organize Your Media Library</p>
                    </div>
                    <span class="mediaspark-version-badge"><?php echo $is_pro ? '⭐ PRO' : 'Free'; ?> v<?php echo MEDIASPARK_VERSION; ?></span>
                </div>
            </div>
            
            <!-- Tabs -->
            <nav class="nav-tab-wrapper">
                <a href="?page=mediaspark&tab=dashboard" class="nav-tab <?php echo $tab === 'dashboard' ? 'nav-tab-active' : ''; ?>">
                    📊 Dashboard
                </a>
                <a href="?page=mediaspark&tab=settings" class="nav-tab <?php echo $tab === 'settings' ? 'nav-tab-active' : ''; ?>">
                    ⚙️ Settings
                </a>
                <a href="?page=mediaspark&tab=comparison" class="nav-tab <?php echo $tab === 'comparison' ? 'nav-tab-active' : ''; ?>">
                    ⭐ Free vs Pro
                </a>
            </nav>
            
            <div class="mediaspark-container">
                <?php
                if ($tab === 'dashboard') {
                    $this->render_dashboard($stats);
                } elseif ($tab === 'settings') {
                    $this->render_settings();
                } elseif ($tab === 'comparison') {
                    $this->render_comparison();
                }
                ?>
            </div>
        </div>
        <?php
    }
    
    private function get_stats() {
        $total_query = new WP_Query([
            'post_type' => 'attachment',
            'post_status' => 'inherit',
            'posts_per_page' => -1,
            'post_mime_type' => 'image',
        ]);
        
        $used_query = new WP_Query([
            'post_type' => 'attachment',
            'post_status' => 'inherit',
            'posts_per_page' => -1,
            'post_mime_type' => 'image',
            'post_parent__not_in' => [0],
        ]);
        
        $total = $total_query->found_posts;
        $used = $used_query->found_posts;
        
        return [
            'total' => $total,
            'used' => $used,
            'unused' => $total - $used,
            'folders' => wp_count_terms('mediaspark_folder'),
            'tags' => wp_count_terms('mediaspark_tag'),
        ];
    }
    
    private function render_dashboard($stats) {
        ?>
        <!-- Stats Cards -->
        <div class="mediaspark-stats">
            <div class="mediaspark-stat">
                <div class="mediaspark-stat-icon" style="background:linear-gradient(135deg,#DDD6FE,#C4B5FD)">🖼️</div>
                <div>
                    <div class="mediaspark-stat-label">Total Media</div>
                    <div class="mediaspark-stat-value"><?php echo $stats['total']; ?></div>
                </div>
            </div>
            
            <div class="mediaspark-stat">
                <div class="mediaspark-stat-icon" style="background:linear-gradient(135deg,#D1FAE5,#A7F3D0)">✅</div>
                <div>
                    <div class="mediaspark-stat-label">Used Media</div>
                    <div class="mediaspark-stat-value"><?php echo $stats['used']; ?></div>
                </div>
            </div>
            
            <div class="mediaspark-stat">
                <div class="mediaspark-stat-icon" style="background:linear-gradient(135deg,#FED7AA,#FDBA74)">📭</div>
                <div>
                    <div class="mediaspark-stat-label">Unused Media</div>
                    <div class="mediaspark-stat-value"><?php echo $stats['unused']; ?></div>
                </div>
            </div>
            
            <div class="mediaspark-stat">
                <div class="mediaspark-stat-icon" style="background:linear-gradient(135deg,#DBEAFE,#BFDBFE)">📁</div>
                <div>
                    <div class="mediaspark-stat-label">Folders</div>
                    <div class="mediaspark-stat-value"><?php echo $stats['folders']; ?></div>
                </div>
            </div>
            
            <div class="mediaspark-stat">
                <div class="mediaspark-stat-icon" style="background:linear-gradient(135deg,#FCE7F3,#FBCFE8)">🏷️</div>
                <div>
                    <div class="mediaspark-stat-label">Tags</div>
                    <div class="mediaspark-stat-value"><?php echo $stats['tags']; ?></div>
                </div>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="mediaspark-card">
            <h2>🚀 Quick Actions</h2>
            <p>Organize your media library with these tools:</p>
            
            <div class="mediaspark-actions">
                <a href="upload.php" class="mediaspark-btn mediaspark-btn-primary">
                    📁 Go to Media Library
                </a>
                <a href="edit-tags.php?taxonomy=mediaspark_folder&post_type=attachment" class="mediaspark-btn mediaspark-btn-secondary">
                    ➕ Manage Folders
                </a>
                <a href="edit-tags.php?taxonomy=mediaspark_tag&post_type=attachment" class="mediaspark-btn mediaspark-btn-secondary">
                    🏷️ Manage Tags
                </a>
            </div>
        </div>
        
        <!-- Quick Search -->
        <div class="mediaspark-card">
            <h2>🔍 Quick Search</h2>
            <p>Find media files by name:</p>
            
            <div style="display:flex;gap:12px;margin-top:15px">
                <input type="text" id="mediaspark-search" placeholder="Enter media title..." style="flex:1;padding:10px;border:1px solid #ddd;border-radius:8px">
                <button onclick="mediasparkSearch()" class="mediaspark-btn mediaspark-btn-primary">
                    Search
                </button>
            </div>
            <p style="font-size:13px;color:#6B7280;margin:10px 0 0 0">
                Results open in your Media Library in a new tab.
            </p>
        </div>
        
        <script>
        function mediasparkSearch() {
            const query = document.getElementById('mediaspark-search').value;
            if (query) {
                window.open('upload.php?s=' + encodeURIComponent(query), '_blank');
            }
        }
        </script>
        
        <!-- Pro Features -->
        <?php if (!defined('MEDIASPARK_PRO_VERSION')): ?>
        <div class="mediaspark-pro-card">
            <div class="mediaspark-pro-head">
                <h2>⭐ Upgrade to MediaSpark Pro</h2>
                <span class="mediaspark-pro-pill">Premium AI included</span>
            </div>
            <p class="mediaspark-pro-lead">
                <strong>Stop drowning in unorganized media — let AI clean it up.</strong>
                Pro adds AI Auto Alt Text, AI image tagging, watermarking, bulk compression, and lazy loading. Powered by Claude Sonnet 4.6 — no API keys needed.
            </p>

            <ul class="mediaspark-pro-features">
                <li>🤖 <strong>AI Auto Alt Text</strong> — Claude generates SEO-friendly alt text for every image</li>
                <li>🏷️ <strong>AI Image Tagging</strong> — auto-tag your library by content, color, scene</li>
                <li>🖼️ <strong>Watermarking</strong> — text + image watermarks, batch-applied</li>
                <li>🗜️ <strong>Bulk Image Compression</strong> — WebP / AVIF with quality tuning</li>
                <li>⚡ <strong>Lazy Loading + CDN-ready URLs</strong> — faster page loads</li>
                <li>📊 <strong>Advanced Analytics</strong> — usage tracking, performance insights</li>
                <li>⚡ <strong>Premium AI credits</strong> — 50 / 200 / 1000 per month, shared with Clarity SEO Pro and SiteFix Pro</li>
                <li>💬 <strong>Priority support</strong> — 24-hour response, business days</li>
            </ul>

            <p class="mediaspark-pro-pricing">
                From $9.95/mo. 30-day money-back guarantee.
            </p>

            <a href="<?php echo esc_url(MEDIASPARK_PRO_URL); ?>" target="_blank" rel="noopener" class="mediaspark-btn-pro">
                View Pro Features &amp; Pricing →
            </a>
        </div>
        <?php endif; ?>
        
        <!-- Tips -->
        <div class="mediaspark-card">
            <h2>💡 Organization Tips</h2>
            <ul>
                <li>✅ <strong>Create folders</strong> for different content types (e.g., Blog Images, Products, Banners)</li>
                <li>✅ <strong>Use tags</strong> for themes or topics (e.g., Nature, People, Tech)</li>
                <li>✅ <strong>Enable auto alt text</strong> to improve SEO automatically</li>
                <li>✅ <strong>Bulk edit</strong> media in your Media Library using MediaSpark actions</li>
                <li>✅ <strong>Delete unused media</strong> to save server space</li>
                <li>⭐ <strong>Love MediaSpark?</strong> <a href="https://wordpress.org/support/plugin/mediaspark/reviews/#new-post" target="_blank">Leave a review!</a></li>
            </ul>
        </div>
        <?php
    }
    
    private function render_settings() {
        $options = get_option('mediaspark_options', []);
        ?>
        <div class="mediaspark-card">
            <h2>⚙️ MediaSpark Settings</h2>
            <p>Configure automatic features for uploaded media:</p>
            
            <form method="post" action="options.php">
                <?php settings_fields('mediaspark_options'); ?>
                
                <table class="form-table">
                    <tr>
                        <th scope="row">Auto Add Alt Text</th>
                        <td>
                            <label>
                                <input type="checkbox" name="mediaspark_options[auto_alt]" value="1" <?php checked(!empty($options['auto_alt'])); ?>>
                                Automatically add alt text from filename on upload
                            </label>
                            <p class="description">
                                Improves SEO by adding descriptive alt text to images.
                            </p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">Auto Add Tags</th>
                        <td>
                            <label>
                                <input type="checkbox" name="mediaspark_options[auto_tags]" value="1" <?php checked(!empty($options['auto_tags'])); ?>>
                                Automatically add tags from filename on upload
                            </label>
                            <p class="description">
                                Creates tags from the first two words of the filename.
                            </p>
                        </td>
                    </tr>
                </table>
                
                <?php submit_button(); ?>
            </form>
        </div>
        
        <div class="mediaspark-card">
            <h2>📋 How to Use MediaSpark</h2>
            
            <h3>1. Organize with Folders</h3>
            <p>Go to Media → Media Folders to create hierarchical folders for your media files.</p>
            
            <h3>2. Tag Your Media</h3>
            <p>Go to Media → Media Tags to create tags for easy filtering and searching.</p>
            
            <h3>3. Bulk Edit Media</h3>
            <p>In your Media Library, select multiple files and use the "Bulk Actions" dropdown:</p>
            <ul>
                <li>• <strong>MediaSpark: Assign to Folder</strong> - Add files to a folder</li>
                <li>• <strong>MediaSpark: Assign Tags</strong> - Add tags to files</li>
                <li>• <strong>MediaSpark: Set Alt Text from Title</strong> - Auto-generate alt text</li>
                <li>• <strong>MediaSpark: Set Custom Alt Text</strong> - Set custom alt text</li>
            </ul>
            
            <h3>4. Enable Auto Features</h3>
            <p>Enable the checkboxes above to automatically add alt text and tags to newly uploaded media.</p>
        </div>
        <?php
    }
    
    private function render_comparison() {
        ?>
        <div class="mediaspark-card">
            <h2>⭐ Free vs Pro Comparison</h2>
            <p>See what's included in each version:</p>
            
            <table class="mediaspark-comparison-table">
                <thead>
                    <tr>
                        <th>Feature</th>
                        <th class="free">Free</th>
                        <th class="pro">Pro</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Media Folders (hierarchical)</td>
                        <td class="free">✅</td>
                        <td class="pro">✅</td>
                    </tr>
                    <tr>
                        <td>Media Tags (flat)</td>
                        <td class="free">✅</td>
                        <td class="pro">✅</td>
                    </tr>
                    <tr>
                        <td>Auto Alt Text on Upload</td>
                        <td class="free">✅</td>
                        <td class="pro">✅</td>
                    </tr>
                    <tr>
                        <td>Auto Tags on Upload</td>
                        <td class="free">✅</td>
                        <td class="pro">✅</td>
                    </tr>
                    <tr>
                        <td>Bulk Assign Folders</td>
                        <td class="free">✅</td>
                        <td class="pro">✅</td>
                    </tr>
                    <tr>
                        <td>Bulk Assign Tags</td>
                        <td class="free">✅</td>
                        <td class="pro">✅</td>
                    </tr>
                    <tr>
                        <td>Bulk Set Alt Text</td>
                        <td class="free">✅</td>
                        <td class="pro">✅</td>
                    </tr>
                    <tr>
                        <td>Media Analytics Dashboard</td>
                        <td class="free">✅ Basic</td>
                        <td class="pro">✅ Advanced</td>
                    </tr>
                    <tr>
                        <td>Quick Media Search</td>
                        <td class="free">✅</td>
                        <td class="pro">✅</td>
                    </tr>
                    <tr class="pro-only">
                        <td>Image Watermarking</td>
                        <td class="free">❌</td>
                        <td class="pro">✅</td>
                    </tr>
                    <tr class="pro-only">
                        <td>Bulk Image Compression</td>
                        <td class="free">❌</td>
                        <td class="pro">✅</td>
                    </tr>
                    <tr class="pro-only">
                        <td>Lazy Loading</td>
                        <td class="free">❌</td>
                        <td class="pro">✅</td>
                    </tr>
                    <tr class="pro-only">
                        <td>Image Editing (crop, resize, rotate)</td>
                        <td class="free">❌</td>
                        <td class="pro">✅</td>
                    </tr>
                    <tr class="pro-only">
                        <td>Auto-Optimize on Upload</td>
                        <td class="free">❌</td>
                        <td class="pro">✅</td>
                    </tr>
                    <tr class="pro-only">
                        <td>Usage Tracking & Insights</td>
                        <td class="free">❌</td>
                        <td class="pro">✅</td>
                    </tr>
                    <tr class="pro-only">
                        <td>Priority Email Support</td>
                        <td class="free">❌</td>
                        <td class="pro">✅</td>
                    </tr>
                    <tr class="pro-only">
                        <td>Lifetime Updates</td>
                        <td class="free">❌</td>
                        <td class="pro">✅</td>
                    </tr>
                </tbody>
            </table>
            
            <div style="text-align:center;margin-top:30px">
                <a href="https://pluginjoy.com/product/mediaspark-pro/" target="_blank" class="mediaspark-btn-pro" style="font-size:18px;padding:16px 32px">
                    Upgrade to Pro - $49 (Lifetime) →
                </a>
                <p style="margin-top:15px;color:#6B7280">
                    One-time payment • No recurring fees • Use forever
                </p>
            </div>
        </div>
        <?php
    }
    
    public function bulk_actions($actions) {
        $actions['mediaspark_assign_folder'] = __('MediaSpark: Assign to Folder', 'mediaspark');
        $actions['mediaspark_assign_tags'] = __('MediaSpark: Assign Tags', 'mediaspark');
        $actions['mediaspark_set_alt'] = __('MediaSpark: Set Alt Text from Title', 'mediaspark');
        $actions['mediaspark_set_custom_alt'] = __('MediaSpark: Set Custom Alt Text', 'mediaspark');
        return $actions;
    }
    
    public function handle_bulk_actions($redirect, $doaction, $object_ids) {
        $redirect = remove_query_arg(['mediaspark_bulk_done'], $redirect);
        
        if (strpos($doaction, 'mediaspark_') !== 0) {
            return $redirect;
        }
        
        // Set Alt Text from Title - instant action
        if ($doaction === 'mediaspark_set_alt') {
            foreach ($object_ids as $id) {
                $title = get_the_title($id);
                $words = explode(' ', str_replace(['-', '_', '.'], ' ', $title));
                $alt = implode(' ', array_slice($words, 0, 2));
                update_post_meta($id, '_wp_attachment_image_alt', sanitize_text_field($alt));
            }
            
            return add_query_arg('mediaspark_bulk_done', count($object_ids), $redirect);
        }
        
        // Other actions - redirect to bulk assign page
        $type = str_replace('mediaspark_', '', $doaction);
        if ($type === 'set_custom_alt') {
            $type = 'alt';
        } elseif ($type === 'assign_folder') {
            $type = 'folder';
        } elseif ($type === 'assign_tags') {
            $type = 'tags';
        }
        
        set_transient('mediaspark_bulk_data', ['type' => $type, 'ids' => $object_ids], 60);
        return admin_url('upload.php?page=mediaspark-bulk');
    }
    
    public function bulk_assign_page() {
        // Handle form submission
        if (isset($_POST['mediaspark_bulk_submit']) && wp_verify_nonce($_POST['mediaspark_nonce'], 'mediaspark_bulk_assign')) {
            $ids = array_map('intval', explode(',', $_POST['ids']));
            $type = sanitize_key($_POST['type']);
            $success = false;
            
            if ($type === 'alt') {
                $alt = sanitize_text_field($_POST['alt'] ?? '');
                if (!empty($alt)) {
                    foreach ($ids as $id) {
                        update_post_meta($id, '_wp_attachment_image_alt', $alt);
                    }
                    $success = true;
                }
            } else {
                $taxonomy = ($type === 'folder') ? 'mediaspark_folder' : 'mediaspark_tag';
                $term_id = !empty($_POST['term']) ? intval($_POST['term']) : 0;
                
                // Check if creating new term
                if (!empty($_POST['new_term'])) {
                    $new_term_name = sanitize_text_field($_POST['new_term']);
                    if (!empty($new_term_name)) {
                        $new_term = wp_insert_term($new_term_name, $taxonomy);
                        if (!is_wp_error($new_term)) {
                            $term_id = $new_term['term_id'];
                        } elseif ($new_term->get_error_code() === 'term_exists') {
                            $term_id = $new_term->get_error_data('term_exists');
                        }
                    }
                }
                
                if ($term_id) {
                    foreach ($ids as $id) {
                        wp_add_object_terms($id, $term_id, $taxonomy);
                    }
                    $success = true;
                }
            }
            
            if ($success) {
                wp_redirect(add_query_arg('mediaspark_bulk_done', count($ids), admin_url('upload.php')));
                exit;
            } else {
                echo '<div class="notice notice-error"><p>' . __('No changes applied. Please select a term or enter a new one.', 'mediaspark') . '</p></div>';
            }
        }
        
        // Get bulk data
        $data = get_transient('mediaspark_bulk_data');
        if ($data) {
            $type = $data['type'];
            $ids = $data['ids'];
            delete_transient('mediaspark_bulk_data');
        } else {
            $type = '';
            $ids = [];
        }
        
        if (empty($type) || empty($ids)) {
            echo '<div class="wrap"><h1>' . __('Bulk Assign', 'mediaspark') . '</h1>';
            echo '<p>' . __('Please select media items from the library and choose a bulk action.', 'mediaspark') . '</p></div>';
            return;
        }
        
        $taxonomy = '';
        $title = '';
        if ($type === 'folder') {
            $taxonomy = 'mediaspark_folder';
            $title = __('Folder', 'mediaspark');
        } elseif ($type === 'tags') {
            $taxonomy = 'mediaspark_tag';
            $title = __('Tags', 'mediaspark');
        }
        ?>
        <div class="wrap mediaspark-admin">
            <div class="mediaspark-header">
                <div class="mediaspark-header-content">
                    <div>
                        <h1>📁 MediaSpark - Bulk <?php echo esc_html(ucfirst($type)); ?></h1>
                        <p class="mediaspark-tagline">Assign <?php echo esc_html($title); ?> to <?php echo count($ids); ?> selected files</p>
                    </div>
                </div>
            </div>
            
            <div class="mediaspark-container">
                <div class="mediaspark-card">
                    <form method="post" style="max-width:600px">
                        <?php if ($type === 'alt'): ?>
                            <p>
                                <label for="alt" style="font-weight:600;display:block;margin-bottom:8px">
                                    <?php _e('Enter Alt Text:', 'mediaspark'); ?>
                                </label>
                                <input type="text" name="alt" id="alt" class="regular-text" required style="width:100%;padding:8px;font-size:14px" />
                                <span class="description" style="display:block;margin-top:8px">
                                    This alt text will be applied to all <?php echo count($ids); ?> selected files.
                                </span>
                            </p>
                        <?php else: ?>
                            <p>
                                <label for="term" style="font-weight:600;display:block;margin-bottom:8px">
                                    <?php printf(__('Select %s:', 'mediaspark'), esc_html($title)); ?>
                                </label>
                                <select name="term" id="term" class="regular-text" style="width:100%;padding:8px;font-size:14px">
                                    <option value=""><?php _e('-- Select --', 'mediaspark'); ?></option>
                                    <?php
                                    $terms = get_terms(['taxonomy' => $taxonomy, 'hide_empty' => false]);
                                    foreach ($terms as $term) {
                                        echo '<option value="' . esc_attr($term->term_id) . '">' . esc_html($term->name) . '</option>';
                                    }
                                    ?>
                                </select>
                            </p>
                            
                            <p style="margin-top:20px">
                                <label for="new_term" style="font-weight:600;display:block;margin-bottom:8px">
                                    <?php printf(__('Or Create New %s:', 'mediaspark'), esc_html($title)); ?>
                                </label>
                                <input type="text" name="new_term" id="new_term" class="regular-text" style="width:100%;padding:8px;font-size:14px" />
                                <span class="description" style="display:block;margin-top:8px">
                                    Leave blank to use selected <?php echo esc_html(strtolower($title)); ?> above.
                                </span>
                            </p>
                        <?php endif; ?>
                        
                        <input type="hidden" name="ids" value="<?php echo esc_attr(implode(',', $ids)); ?>" />
                        <input type="hidden" name="type" value="<?php echo esc_attr($type); ?>" />
                        <?php wp_nonce_field('mediaspark_bulk_assign', 'mediaspark_nonce'); ?>
                        
                        <p class="submit" style="margin-top:30px">
                            <input type="submit" name="mediaspark_bulk_submit" class="button-primary button-large" value="<?php esc_attr_e('Apply to Selected Files', 'mediaspark'); ?>" style="background:#9333ea;border-color:#9333ea" />
                            <a href="<?php echo admin_url('upload.php'); ?>" class="button button-large" style="margin-left:10px">Cancel</a>
                        </p>
                    </form>
                </div>
            </div>
        </div>
        <?php
    }
}

// Activation
register_activation_hook(__FILE__, 'mediaspark_activate');
function mediaspark_activate() {
    if (version_compare(PHP_VERSION, '7.4', '<')) {
        deactivate_plugins(plugin_basename(__FILE__));
        wp_die(__('MediaSpark requires PHP 7.4 or higher.', 'mediaspark'));
    }
    
    if (version_compare(get_bloginfo('version'), '6.0', '<')) {
        deactivate_plugins(plugin_basename(__FILE__));
        wp_die(__('MediaSpark requires WordPress 6.0 or higher.', 'mediaspark'));
    }
    
    if (!get_option('mediaspark_installed')) {
        update_option('mediaspark_installed', time());
    }
}

// Init
MediaSpark::get();
