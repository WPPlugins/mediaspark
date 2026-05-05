<?php
/**
 * v3 Review Boost — drop-in module for PluginJoy plugins.
 *
 * REPLACE mediaspark with the plugin's option/meta prefix (e.g. "sitefix",
 * "mediaspark", "safesnap", "gtg", "healthspark").
 * REPLACE mediaspark with the wordpress.org plugin slug (e.g. "a11y-enhancer",
 * "mediaspark", "safesnap", "global-time-ghost", "healthspark").
 *
 * This module:
 *  - Backfills activation_time for older installs that never recorded one.
 *  - Adds a subtle review prompt on post-edit screens (highest leverage placement).
 *  - Uses the direct ?rate=5 review URL to lower friction.
 *  - Provides a do_action('mediaspark_user_won') success-event hook that fires
 *    the prompt immediately, regardless of timer.
 *
 * Hardened to coexist with the plugin's existing 7-day admin notice — this is
 * an additive layer, not a replacement.
 *
 * @package PluginJoy
 * @since   v3-review-boost 1.0
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Backfill activation_time for installs that have been around but never recorded one.
 */
add_action( 'admin_init', function() {
    if ( get_option( 'mediaspark_activation_time' ) ) { return; }
    // No activation_time → could be a brand-new install OR an old install that pre-dates tracking.
    // If WordPress itself is older than 14 days on this site, assume the plugin's been there a while.
    $site_age = (int) get_option( 'install_date', 0 );
    if ( ! $site_age ) {
        // Fallback: use the oldest user account date as proxy.
        $first_user = get_users( array( 'orderby' => 'registered', 'order' => 'ASC', 'number' => 1, 'fields' => array( 'user_registered' ) ) );
        if ( ! empty( $first_user ) ) {
            $site_age = strtotime( $first_user[0]->user_registered );
        }
    }
    if ( $site_age && ( time() - $site_age ) > ( 14 * DAY_IN_SECONDS ) ) {
        // Site has been around a while → treat plugin as already 30 days in.
        update_option( 'mediaspark_activation_time', time() - ( 30 * DAY_IN_SECONDS ) );
    } else {
        update_option( 'mediaspark_activation_time', time() );
    }
}, 5 );

/**
 * Eager-mode marker: success event fired → show prompt right now.
 */
add_action( 'mediaspark_user_won', function() {
    if ( ! current_user_can( 'manage_options' ) ) { return; }
    update_user_meta( get_current_user_id(), 'mediaspark_review_eager', 1 );
} );

/**
 * Should we show the boost prompt to this admin right now?
 */
function mediaspark_v3_should_show() {
    if ( ! current_user_can( 'manage_options' ) ) { return false; }
    $uid = get_current_user_id();
    if ( get_user_meta( $uid, 'mediaspark_review_dismissed', true ) ) { return false; }
    if ( get_option( 'mediaspark_review_dismissed' ) ) { return false; }
    if ( get_user_meta( $uid, 'mediaspark_review_eager', true ) ) { return true; }
    $activation = (int) get_option( 'mediaspark_activation_time', 0 );
    if ( ! $activation ) { return false; }
    return ( time() - $activation ) >= ( 7 * DAY_IN_SECONDS );
}

/**
 * Subtle prompt at the bottom of the post-edit screen — most users live here, not on
 * the plugin's own admin pages.
 */
add_action( 'edit_form_after_editor', function() {
    if ( ! mediaspark_v3_should_show() ) { return; }
    $url = 'https://wordpress.org/support/plugin/mediaspark/reviews/?rate=5#new-post';
    ?>
    <div style="margin-top:14px;padding:10px 12px;background:linear-gradient(135deg,#faf5ff,#fff);border:1px solid #e9d5ff;border-radius:8px;font-size:12px;color:#4B5563;line-height:1.5;">
        <span style="margin-right:6px;">⭐</span>
        <?php echo esc_html__( 'Helpful? A 5-star review on WordPress.org would mean the world.', 'default' ); ?>
        <a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener" style="color:#7C3AED;font-weight:600;text-decoration:none;margin-left:4px;">
            <?php echo esc_html__( 'Leave a review →', 'default' ); ?>
        </a>
    </div>
    <?php
} );
