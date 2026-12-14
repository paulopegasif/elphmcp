<?php
/**
 * WordPress refuses to register a post type whose name is longer than 20
 * characters, and only says so in a debug notice.
 *
 * @package ELPHMCP
 */

use PHPUnit\Framework\TestCase;

class PostTypeNamesTest extends TestCase {

	public function test_post_type_constants_fit_the_wordpress_limit(): void {
		$found = array();
		$files = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( dirname( __DIR__ ) . '/includes', FilesystemIterator::SKIP_DOTS ) );
		foreach ( $files as $file ) {
			if ( 'php' !== $file->getExtension() ) {
				continue;
			}
			if ( preg_match_all( "/const\s+(?:POST_TYPE|CPT)\s*=\s*'([^']+)'/", (string) file_get_contents( $file->getPathname() ), $m ) ) {
				foreach ( $m[1] as $name ) {
					$found[ $name ] = strlen( $name );
				}
			}
		}

		$this->assertNotEmpty( $found );
		foreach ( $found as $name => $length ) {
			$this->assertLessThanOrEqual( 20, $length, $name );
		}
	}
}
