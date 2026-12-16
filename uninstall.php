<?php
/**
 * MediaSpark Uninstall — removes plugin options and user meta.
 *
 * Media folders and tags assigned to attachments are preserved in taxonomy tables
 * so users do not lose their media organization if reinstalling.
 *
 * @package MediaSpark
 * @since   2.2.0
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'mediaspark_options' );
delete_option( 'mediaspark_installed' );
delete_option( 'mediaspark_install_time' );
delete_option( 'mediaspark_activation_time' );
delete_option( 'mediaspark_reviewed' );
delete_option( 'mediaspark_review_dismissed' );

delete_metadata( 'user', 0, 'mediaspark_review_dismissed', '', true );
delete_metadata( 'user', 0, 'mediaspark_review_eligible', '', true );
delete_metadata( 'user', 0, 'mediaspark_review_eager', '', true );
