<?php
/**
 * Plugin Name: Alynt ClassMarker Bridge
 * Description: Receives ClassMarker results and coordinates certificate workflows.
 * GitHub Plugin URI: NichlasB/alynt-classmarker-bridge
 * Version: 0.1.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: alynt-classmarker-bridge
 * Domain Path: /languages
 *
 * @package AlyntClassMarkerBridge
 * @since   0.1.0
 */
declare( strict_types=1 );
namespace Alynt\ClassMarkerBridge;

defined( 'ABSPATH' ) || exit;
define( 'ALYNT_CLASSMARKER_BRIDGE_VERSION', '0.1.0' );
define( 'ALYNT_CLASSMARKER_BRIDGE_DIR', plugin_dir_path( __FILE__ ) );
define( 'ALYNT_CLASSMARKER_BRIDGE_SETTINGS_OPTION', 'alynt_classmarker_bridge_settings' );
require_once ALYNT_CLASSMARKER_BRIDGE_DIR . 'includes/class-activator.php';
require_once ALYNT_CLASSMARKER_BRIDGE_DIR . 'includes/class-deactivator.php';
require_once ALYNT_CLASSMARKER_BRIDGE_DIR . 'includes/class-plugin.php';
register_activation_hook( __FILE__, array( Alynt_ClassMarker_Bridge_Activator::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( Alynt_ClassMarker_Bridge_Deactivator::class, 'deactivate' ) );
( new Alynt_ClassMarker_Bridge_Plugin() )->run();
