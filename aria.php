<?php
/**
 * Plugin Name:       Aria
 * Plugin URI:        https://github.com/paulosilva/aria
 * Description:       Turns WordPress into an MCP server for AI agents — build Elementor and Gutenberg pages, run the site, and verify the result visually.
 * Version:           0.1.0-dev
 * Requires at least: 6.9
 * Tested up to:      6.9
 * Requires PHP:      8.1
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       aria
 * Domain Path:       /languages
 *
 * Aria is a fork of EMCP Tools by Mian Shahzad Raza (GPL-2.0-or-later).
 * See NOTICE for attribution and the list of divergences.
 *
 * This file is the bootstrap ONLY: plugin header, constants, the uninstall hook,
 * and the entry point that hands off to Aria_Bootstrap. All feature logic lives
 * in classes under includes/.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Plugin constants.
define( 'ARIA_VERSION', '0.1.0-dev' );
define( 'ARIA_DIR', plugin_dir_path( __FILE__ ) );
define( 'ARIA_URL', plugin_dir_url( __FILE__ ) );
define( 'ARIA_BASENAME', plugin_basename( __FILE__ ) );

// Claim the WP\MCP namespace for our bundled MCP Adapter copy, at file-load —
// BEFORE any other plugin can autoload an adapter class. Other plugins bundle
// the adapter behind their own autoloaders (Rank Math SEO, …) and PHP allows
// only one class of a given name per request, so without this the namespace
// can shear across two adapter versions and the MCP session dies mid-request
// ("Session terminated", -32600). Lazy: registers a resolver, loads nothing.
require_once ARIA_DIR . 'includes/class-mcp-adapter-bootstrap.php';
Aria_Adapter_Bootstrap::preload_bundled_namespace();

// Hand off to the bootstrap (loads classes + wires hooks) once dependencies
// like Elementor are available.
require_once ARIA_DIR . 'includes/class-bootstrap.php';
add_action( 'plugins_loaded', array( 'Aria_Bootstrap', 'boot' ), 20 );
