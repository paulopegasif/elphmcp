<?php
/**
 * Adversarial tests for the read-only SQL policy behind the `query` tool.
 *
 * Every refused case is something a server would execute with an effect, or
 * that would read the user tables or the system schemas past the guard. The
 * allowed cases are ordinary reads that must keep working.
 *
 * @package ELPHMCP
 */

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

require_once ELPHMCP_DIR . 'includes/sql/class-sql-lexer.php';
require_once ELPHMCP_DIR . 'includes/sql/class-sql-policy.php';

class SqlPolicyTest extends TestCase {

	const PROTECTED_TABLES = array( 'wp_users', 'wp_usermeta' );

	private function verdict( string $sql ): string {
		$r = ELPHMCP_SQL_Policy::check( $sql, self::PROTECTED_TABLES );
		return is_wp_error( $r ) ? $r->get_error_code() : 'allowed';
	}

	#[DataProvider( 'refused' )]
	public function test_refused( string $sql, string $code ): void {
		$this->assertSame( $code, $this->verdict( $sql ), $sql );
	}

	public static function refused(): array {
		return array(
			// Executable comments: the server runs what the guard would skip.
			'mysql executable comment'          => array( 'SELECT 1 /*!, user_pass FROM wp_users */', 'executable_comment' ),
			'mysql versioned comment'           => array( 'SELECT 1 /*!80000 , user_pass FROM wp_users */', 'executable_comment' ),
			'mariadb executable comment'        => array( 'SELECT 1 /*M!, user_pass FROM wp_users */', 'executable_comment' ),
			'mariadb versioned comment'         => array( 'SELECT 1 /*M!100000 , user_pass FROM wp_users */', 'executable_comment' ),
			'mariadb comment, lowercase marker' => array( 'SELECT 1 /*m!, user_pass FROM wp_users */', 'executable_comment' ),
			'optimizer hint'                    => array( 'SELECT /*+ MAX_EXECUTION_TIME(1) */ 1', 'executable_comment' ),
			'unterminated comment'              => array( 'SELECT 1 /* , user_pass FROM wp_users', 'unterminated_comment' ),

			// Protected tables, however they are spelled.
			'users table'                       => array( 'SELECT user_pass FROM wp_users', 'protected_read' ),
			'usermeta, quoted'                  => array( 'SELECT meta_value FROM `wp_usermeta`', 'protected_read' ),
			'users, upper case'                 => array( 'SELECT * FROM WP_USERS', 'protected_read' ),
			'users, schema-qualified'           => array( 'SELECT * FROM wordpress.wp_users', 'protected_read' ),
			'users in a subquery'               => array( 'SELECT * FROM (SELECT user_pass FROM wp_users) x', 'protected_read' ),
			'users in a union'                  => array( 'SELECT post_title FROM wp_posts UNION SELECT user_pass FROM wp_users', 'protected_read' ),
			'users in a CTE'                    => array( 'WITH u AS (SELECT * FROM wp_users) SELECT * FROM u', 'protected_read' ),
			'TABLE statement'                   => array( 'TABLE wp_users', 'protected_read' ),
			'DESCRIBE users'                    => array( 'DESCRIBE wp_users', 'protected_read' ),
			'users behind a line comment'       => array( "SELECT 1 -- note\n, user_pass FROM wp_users", 'protected_read' ),
			'users behind a hash comment'       => array( "SELECT 1 # note\n, user_pass FROM wp_users", 'protected_read' ),
			'double-dash without space is math' => array( 'SELECT 1--1, user_pass FROM wp_users', 'protected_read' ),

			// System schemas.
			'mysql.user'                        => array( 'SELECT * FROM mysql.user', 'protected_read' ),
			'information_schema, quoted'        => array( 'SELECT * FROM `information_schema`.`tables`', 'protected_read' ),
			'performance_schema'                => array( 'SELECT * FROM performance_schema.threads', 'protected_read' ),
			'sys'                               => array( 'SELECT * FROM sys.processlist', 'protected_read' ),

			// Not one read statement.
			'stacked statement'                 => array( 'SELECT 1; DROP TABLE wp_posts', 'multi_statement' ),
			'write'                             => array( 'UPDATE wp_posts SET post_title = 1', 'not_read_only' ),
			'write behind parentheses'          => array( '(DELETE FROM wp_posts)', 'not_read_only' ),
			'locking read'                      => array( 'SELECT * FROM wp_posts FOR UPDATE', 'not_read_only' ),
			'share-mode lock'                   => array( 'SELECT * FROM wp_posts LOCK IN SHARE MODE', 'not_read_only' ),
			'explain a write'                   => array( 'EXPLAIN DELETE FROM wp_posts', 'not_read_only' ),
			'variable assignment'               => array( 'SELECT @a := 1', 'not_read_only' ),
			'select into a variable'            => array( 'SELECT 1 INTO @a', 'not_read_only' ),
			'select into outfile'               => array( "SELECT 1 INTO OUTFILE '/tmp/x'", 'not_read_only' ),
			'dumpfile without into'             => array( "SELECT 1 DUMPFILE '/tmp/x'", 'file_access_blocked' ),
			'load_file'                         => array( "SELECT LOAD_FILE('/etc/passwd')", 'file_access_blocked' ),

			// Effects through functions.
			'sleep'                             => array( 'SELECT SLEEP(10)', 'unsafe_function_blocked' ),
			'benchmark'                         => array( 'SELECT BENCHMARK(1e9, MD5(1))', 'unsafe_function_blocked' ),
			'named lock'                        => array( "SELECT GET_LOCK('x', 10)", 'unsafe_function_blocked' ),
			'mariadb sequence advance'          => array( 'SELECT NEXTVAL(s)', 'unsafe_function_blocked' ),
			'mariadb sequence reset'            => array( 'SELECT SETVAL(s, 1)', 'unsafe_function_blocked' ),

			// Unreadable input fails closed.
			'empty'                             => array( '   ', 'empty_sql' ),
		);
	}

	#[DataProvider( 'allowed' )]
	public function test_allowed( string $sql ): void {
		$this->assertSame( 'allowed', $this->verdict( $sql ), $sql );
	}

	public static function allowed(): array {
		return array(
			'plain read'                => array( 'SELECT ID, post_title FROM wp_posts WHERE post_status = "publish" ORDER BY ID DESC LIMIT 10' ),
			'table name in a string'    => array( "SELECT * FROM wp_posts WHERE post_content LIKE '%wp_users%'" ),
			'similar table name'        => array( 'SELECT * FROM wp_users_backup' ),
			'join on posts and meta'    => array( 'SELECT p.ID, m.meta_value FROM wp_posts p JOIN wp_postmeta m ON m.post_id = p.ID' ),
			'string functions'          => array( "SELECT REPLACE(post_title, 'a', 'b'), INSERT(post_title, 1, 2, 'x') FROM wp_posts" ),
			'plain comment'             => array( 'SELECT 1 /* M! not executable: there is a space */' ),
			'quoted keyword as a name'  => array( 'SELECT `into`, `update` FROM wp_posts' ),
			'show'                      => array( 'SHOW TABLES' ),
			'explain a read'            => array( 'EXPLAIN SELECT * FROM wp_posts' ),
			'cte'                       => array( 'WITH t AS (SELECT ID FROM wp_posts) SELECT COUNT(*) FROM t' ),
			'trailing semicolon'        => array( 'SELECT 1;' ),
		);
	}

	public function test_a_limit_only_counts_at_the_top_level_and_at_the_end(): void {
		$this->assertSame( 5, ELPHMCP_SQL_Policy::analyze( 'SELECT * FROM wp_posts LIMIT 5' )['limit'] );
		$this->assertSame( 20, ELPHMCP_SQL_Policy::analyze( 'SELECT * FROM wp_posts LIMIT 10, 20' )['limit'] );
		$this->assertSame( 20, ELPHMCP_SQL_Policy::analyze( 'SELECT * FROM wp_posts LIMIT 20 OFFSET 10' )['limit'] );
		$this->assertNull( ELPHMCP_SQL_Policy::analyze( 'SELECT * FROM (SELECT * FROM wp_posts LIMIT 1) x' )['limit'] );
		$this->assertNull( ELPHMCP_SQL_Policy::analyze( 'SELECT * FROM wp_posts LIMIT 1 UNION SELECT * FROM wp_posts' )['limit'] );
	}
}
