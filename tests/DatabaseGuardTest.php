<?php
/**
 * Tests for the database guard: the server-side statement timeout (MariaDB,
 * MySQL, neither) and the row bound on reads.
 *
 * @package ELPHMCP
 */

use PHPUnit\Framework\TestCase;

require_once ELPHMCP_DIR . 'includes/sql/class-sql-lexer.php';
require_once ELPHMCP_DIR . 'includes/sql/class-sql-policy.php';
require_once ELPHMCP_DIR . 'includes/class-database-guard.php';

/** Answers SHOW SESSION VARIABLES like the given server would, and records queries. */
class ELPHMCP_Test_Timeout_Wpdb {
	public $queries  = array();
	public $suppress = array();
	private $vars;

	public function __construct( array $vars ) {
		$this->vars = $vars;
	}
	public function suppress_errors( $on = true ) {
		$this->suppress[] = $on;
		return false;
	}
	public function get_var( $sql, $col = 0 ) {
		$this->queries[] = $sql;
		// The probe must never be a SELECT @@var: that errors on a server lacking it.
		if ( preg_match( "/^SHOW SESSION VARIABLES LIKE '([a-z_]+)'$/", $sql, $m ) && 1 === $col ) {
			return $this->vars[ $m[1] ] ?? null;
		}
		return null;
	}
	public function prepare( $sql, ...$args ) {
		return vsprintf( str_replace( array( '%f', '%d' ), array( '%s', '%s' ), $sql ), $args );
	}
	public function query( $sql ) {
		$this->queries[] = $sql;
		return true;
	}
}

class DatabaseGuardTest extends TestCase {

	protected function setUp(): void {
		elphmcp_test_reset();
	}

	public function test_mariadb_gets_max_statement_time_and_it_is_restored(): void {
		$db      = new ELPHMCP_Test_Timeout_Wpdb( array( 'max_statement_time' => '0.000000', 'max_execution_time' => '0' ) );
		$restore = ELPHMCP_Database_Guard::apply_statement_timeout( $db );
		$this->assertContains( 'SET SESSION max_statement_time = ' . (float) ELPHMCP_Database_Guard::MAX_QUERY_SECONDS, $db->queries );
		$this->assertNotContains( "SHOW SESSION VARIABLES LIKE 'max_execution_time'", $db->queries, 'MariaDB must not fall through to the MySQL probe' );
		$restore();
		$this->assertSame( 'SET SESSION max_statement_time = 0', end( $db->queries ) );
	}

	public function test_mysql_gets_max_execution_time_in_milliseconds(): void {
		$db      = new ELPHMCP_Test_Timeout_Wpdb( array( 'max_execution_time' => '0' ) );
		$restore = ELPHMCP_Database_Guard::apply_statement_timeout( $db );
		$this->assertContains( 'SET SESSION max_execution_time = ' . ( ELPHMCP_Database_Guard::MAX_QUERY_SECONDS * 1000 ), $db->queries );
		$restore();
		$this->assertSame( 'SET SESSION max_execution_time = 0', end( $db->queries ) );
	}

	public function test_a_server_with_neither_is_left_alone(): void {
		$db = new ELPHMCP_Test_Timeout_Wpdb( array() );
		ELPHMCP_Database_Guard::apply_statement_timeout( $db )();
		foreach ( $db->queries as $q ) {
			$this->assertStringStartsWith( 'SHOW SESSION VARIABLES', $q );
		}
		$this->assertSame( array( true, false ), $db->suppress, 'errors suppressed around the probe, then put back' );
	}

	public function test_the_timeout_is_filterable_but_never_below_one_second(): void {
		add_filter( 'elphmcp_db_query_max_seconds', static fn() => 0 );
		$db = new ELPHMCP_Test_Timeout_Wpdb( array( 'max_execution_time' => '0' ) );
		ELPHMCP_Database_Guard::apply_statement_timeout( $db );
		$this->assertContains( 'SET SESSION max_execution_time = 1000', $db->queries );
	}

	public function test_a_handle_without_the_methods_gets_a_noop(): void {
		$restore = ELPHMCP_Database_Guard::apply_statement_timeout( new stdClass() );
		$this->assertNull( $restore() );
	}

	public function test_bound_sql(): void {
		// No LIMIT: one is added on its own line, so a trailing comment cannot eat it.
		$this->assertSame( "SELECT 1 FROM t -- x\n LIMIT 50", ELPHMCP_Database_Guard::bound_sql( 'SELECT 1 FROM t -- x', 50 ) );
		// A LIMIT inside a subquery is not the outer bound.
		$this->assertSame( "SELECT * FROM (SELECT 1 FROM t LIMIT 1) x\n LIMIT 50", ELPHMCP_Database_Guard::bound_sql( 'SELECT * FROM (SELECT 1 FROM t LIMIT 1) x', 50 ) );
		// The row count is the larger number in `LIMIT skip, count`.
		$this->assertInstanceOf( WP_Error::class, ELPHMCP_Database_Guard::bound_sql( 'SELECT 1 FROM t LIMIT 1, 500', 50 ) );
		// SHOW and DESCRIBE are left as they are.
		$this->assertSame( 'SHOW TABLES', ELPHMCP_Database_Guard::bound_sql( 'SHOW TABLES;', 50 ) );
		// Refused SQL stays refused.
		$this->assertInstanceOf( WP_Error::class, ELPHMCP_Database_Guard::bound_sql( 'DELETE FROM t', 50 ) );
	}

	public function test_protected_table_match_is_exact_and_case_insensitive(): void {
		$this->assertTrue( ELPHMCP_Database_Guard::table_is_protected( 'WP_Users', array( 'wp_users' ) ) );
		$this->assertFalse( ELPHMCP_Database_Guard::table_is_protected( 'wp_users_backup', array( 'wp_users' ) ) );
	}

	public function test_unparsable_sql_counts_as_touching_protected_tables(): void {
		$this->assertTrue( ELPHMCP_Database_Guard::query_touches_tables( "SELECT 'unterminated", array( 'wp_users' ) ) );
		$this->assertTrue( ELPHMCP_Database_Guard::references_system_schema( 'SELECT 1 /*M! , x */' ) );
		$this->assertFalse( ELPHMCP_Database_Guard::query_touches_tables( '', array( 'wp_users' ) ) );
	}
}
