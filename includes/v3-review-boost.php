<?php
/**
 * Subtle, permanently dismissible review helper for MediaSpark.
 *
 * WordPress.org Guideline #11 compliant:
 * - Records genuine plugin activation time (never backdates new installs).
 * - Never injects banners into unrelated wp-admin screens or post editors.
 *
 * @package MediaSpark
 * @since   2.2.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Record activation time if missing.
 */
add_action( 'admin_init', function () {
	if ( ! get_option( 'mediaspark_activation_time' ) ) {
		$existing = (int) get_option( 'mediaspark_installed', 0 );
		update_option( 'mediaspark_activation_time', $existing > 0 ? $existing : time(), false );
	}
}, 5 );

/**
 * Success-event hook (e.g. fired after bulk organizing media).
 */
add_action( 'mediaspark_user_won', function () {
	if ( ! current_user_can( 'upload_files' ) ) {
		return;
	}
	update_user_meta( get_current_user_id(), 'mediaspark_review_eligible', 1 );
} );

/**
 * Determine whether the subtle review notice should show on MediaSpark's page.
 *
 * @return bool
 */
function mediaspark_v3_should_show() {
	if ( ! current_user_can( 'upload_files' ) ) {
		return false;
	}
	$uid = get_current_user_id();
	if ( get_user_meta( $uid, 'mediaspark_review_dismissed', true ) ) {
		return false;
	}
	if ( get_option( 'mediaspark_reviewed' ) || get_option( 'mediaspark_review_dismissed' ) ) {
		return false;
	}
	$activation = (int) get_option( 'mediaspark_activation_time', (int) get_option( 'mediaspark_installed', 0 ) );
	if ( ! $activation ) {
		return false;
	}
	return ( time() - $activation ) >= ( 7 * DAY_IN_SECONDS );
}
