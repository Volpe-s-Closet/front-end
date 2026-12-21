<?php
// Runs when the plugin is deleted from the WordPress admin.
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'volpes_closet_simple_mode' );
