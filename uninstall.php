<?php
/**
 * Alynt ClassMarker Bridge uninstall handler.
 *
 * Intentionally preserves event records and configuration. Retention cleanup is
 * the supported default data lifecycle; destructive removal requires a future,
 * separately approved explicit opt-in.
 *
 * @package AlyntClassMarkerBridge
 * @since   0.1.0
 */
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
