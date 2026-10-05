<?php
/**
 * Plugin Name:       ELPHMCP
 * Plugin URI:        https://github.com/paulopegasif/elphmcp
 * Description:       Turns WordPress into an MCP server for AI agents — build Elementor and Gutenberg pages, run the site, and verify the result visually.
 * Version:           0.1.1-dev
 * Requires at least: 6.9
 * Tested up to:      7.1.2
 * Requires PHP:      8.1
 * Elementor tested up to:     4.3.3
 * Elementor Pro tested up to: 4.3.3
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       elphmcp
 * Domain Path:       /languages
 *
 * ELPHMCP is a fork of EMCP Tools by Mian Shahzad Raza (GPL-2.0-or-later).
 * See NOTICE for attribution and the list of divergences.
 *
 * This file is the bootstrap ONLY: plugin header, constants, the uninstall hook,
 * and the entry point that hands off to ELPHMCP_Bootstrap. All feature logic lives
 * in classes under includes/.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Plugin constants.
define( 'ELPHMCP_VERSION', '0.1.1-dev' );
define( 'ELPHMCP_DIR', plugin_dir_path( __FILE__ ) );
define( 'ELPHMCP_URL', plugin_dir_url( __FILE__ ) );
define( 'ELPHMCP_BASENAME', plugin_basename( __FILE__ ) );

// Claim the WP\MCP namespace for our bundled MCP Adapter copy, at file-load —
// BEFORE any other plugin can autoload an adapter class. Other plugins bundle
// the adapter behind their own autoloaders (Rank Math SEO, …) and PHP allows
// only one class of a given name per request, so without this the namespace
// can shear across two adapter versions and the MCP session dies mid-request
// ("Session terminated", -32600). Lazy: registers a resolver, loads nothing.
require_once ELPHMCP_DIR . 'includes/class-mcp-adapter-bootstrap.php';
ELPHMCP_Adapter_Bootstrap::preload_bundled_namespace();

// Hand off to the bootstrap (loads classes + wires hooks) once dependencies
// like Elementor are available.
require_once ELPHMCP_DIR . 'includes/class-bootstrap.php';
add_action( 'plugins_loaded', array( 'ELPHMCP_Bootstrap', 'boot' ), 20 );
