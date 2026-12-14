<?php
/**
 * Database MCP tools: list-tables/describe-table/query (read; enabled) +
 * insert-row/update-rows/delete-rows (structured, parameterized writes;
 * disabled-by-default). Reads via validated read-only SQL; writes via
 * $wpdb->insert/update/delete with forced WHERE, protected tables, before-image
 * snapshots, confirm-on-delete, and an audit log.
 *
 * @package ELPHMCP
 * @since   3.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * @since 3.0.0
 */
class ELPHMCP_Database_Abilities {

	/** @var string[] */
	private $ability_names = array();

	public function get_ability_names(): array {
		return $this->ability_names;
	}

	public function register(): void {
		$this->register_list_tables();
		$this->register_describe_table();
		$this->register_query();
		$this->register_insert_row();
		$this->register_update_rows();
		$this->register_delete_rows();
	}

	/** All database tools require manage_options. */
	public function check_permission(): bool {
		return current_user_can( 'manage_options' );
	}

	private function ability( string $name, string $label, string $description, string $exec, array $props, array $required, bool $readonly ): void {
		$this->ability_names[] = $name;
		elphmcp_register_ability(
			$name,
			array(
				'label'               => $label,
				'description'         => $description,
				'category'            => 'elphmcp',
				'execute_callback'    => array( $this, $exec ),
				'permission_callback' => array( $this, 'check_permission' ),
				'input_schema'        => array( 'type' => 'object', 'properties' => $props, 'required' => $required ),
				'output_schema'       => array( 'type' => 'object' ),
				'meta'                => array( 'annotations' => array( 'readonly' => $readonly, 'destructive' => ! $readonly ), 'show_in_rest' => true ),
			)
		);
	}

	// ---- reads ---------------------------------------------------------

	private function register_list_tables(): void {
		$this->ability( 'elphmcp/list-tables', __( 'List Tables', 'elphmcp' ), __( 'List database tables with estimated row counts and sizes.', 'elphmcp' ), 'execute_list_tables', array(), array(), true );
	}
	public function execute_list_tables( $input ) {
		global $wpdb;
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT table_name AS n, table_rows AS r, (data_length + index_length) AS sz FROM information_schema.TABLES WHERE table_schema = %s ORDER BY n ASC',
				DB_NAME
			),
			ARRAY_A
		);
		$out = array();
		foreach ( (array) $rows as $row ) {
			$out[] = array( 'table' => (string) $row['n'], 'rows' => (int) $row['r'], 'size_bytes' => (int) $row['sz'] );
		}
		return array( 'tables' => $out );
	}

	private function register_describe_table(): void {
		$this->ability( 'elphmcp/describe-table', __( 'Describe Table', 'elphmcp' ), __( 'Return the columns, types, and keys of a table.', 'elphmcp' ), 'execute_describe_table', array( 'table' => array( 'type' => 'string' ) ), array( 'table' ), true );
	}
	public function execute_describe_table( $input ) {
		$table = ELPHMCP_Database_Guard::valid_table( (string) ( $input['table'] ?? '' ) );
		if ( is_wp_error( $table ) ) {
			return $table;
		}
		global $wpdb;
		$cols = $wpdb->get_results( 'DESCRIBE `' . str_replace( '`', '', $table ) . '`', ARRAY_A );
		return array( 'table' => $table, 'columns' => is_array( $cols ) ? $cols : array() );
	}

	private function register_query(): void {
		$this->ability( 'elphmcp/query', __( 'Query (read-only)', 'elphmcp' ), __( 'Run a read-only SQL query (SELECT/SHOW/DESCRIBE/EXPLAIN). Writes/DDL and file-access SQL are rejected. Results are capped.', 'elphmcp' ), 'execute_query', array( 'sql' => array( 'type' => 'string' ), 'limit' => array( 'type' => 'integer' ) ), array( 'sql' ), true );
	}
	public function execute_query( $input ) {
		$sql = (string) ( $input['sql'] ?? '' );
		$ro  = ELPHMCP_Database_Guard::is_read_only_sql( $sql );
		if ( is_wp_error( $ro ) ) {
			return $ro;
		}
		// mysql.* holds the server's own account hashes; the user tables hold password
		// hashes, session tokens and activation keys. The user tools redact those.
		if ( ELPHMCP_Database_Guard::references_system_schema( $sql ) ) {
			return new \WP_Error( 'protected_read', __( 'Reading the server system schemas (mysql, information_schema, performance_schema, sys) is not allowed.', 'elphmcp' ) );
		}
		if ( ELPHMCP_Database_Guard::query_touches_protected( $sql ) ) {
			return new \WP_Error( 'protected_read', __( 'Reading the user tables (passwords, session tokens, activation keys) via raw SQL is not allowed. Use the list-users / get-user tools instead.', 'elphmcp' ) );
		}
		global $wpdb;
		$limit = isset( $input['limit'] ) ? (int) $input['limit'] : ELPHMCP_Database_Guard::MAX_ROWS;
		$limit = min( ELPHMCP_Database_Guard::MAX_ROWS, max( 1, $limit ) );
		// Bound the work in the database; +1 detects truncation.
		$bounded = ELPHMCP_Database_Guard::bound_sql( $sql, $limit + 1 );
		if ( is_wp_error( $bounded ) ) {
			return $bounded;
		}
		$restore_timeout = ELPHMCP_Database_Guard::apply_statement_timeout( $wpdb );
		try {
			$rows  = $wpdb->get_results( $bounded, ARRAY_A ); // phpcs:ignore WordPress.DB -- validated read-only; admin-authored.
			$error = (string) $wpdb->last_error; // Before the restore query clears it.
		} finally {
			$restore_timeout();
		}
		if ( null === $rows || '' !== $error ) {
			return new \WP_Error( 'query_failed', '' !== $error ? $error : __( 'Query failed.', 'elphmcp' ) );
		}
		$truncated = count( $rows ) > $limit;
		if ( $truncated ) {
			$rows = array_slice( $rows, 0, $limit );
		}
		return array( 'rows' => $rows, 'row_count' => count( $rows ), 'truncated' => $truncated );
	}

	// ---- writes (disabled by default) ---------------------------------

	private function register_insert_row(): void {
		$this->ability( 'elphmcp/insert-row', __( 'Insert Row', 'elphmcp' ), __( 'Insert a row into a table (parameterized). Refuses protected tables. Disabled by default.', 'elphmcp' ), 'execute_insert_row', array( 'table' => array( 'type' => 'string' ), 'data' => array( 'type' => 'object' ) ), array( 'table', 'data' ), false );
	}
	public function execute_insert_row( $input ) {
		$data = (array) ( $input['data'] ?? array() );
		if ( empty( $data ) ) {
			return new \WP_Error( 'no_data', __( 'A non-empty data object is required.', 'elphmcp' ) );
		}
		$table = ELPHMCP_Database_Guard::valid_table( (string) ( $input['table'] ?? '' ) );
		if ( is_wp_error( $table ) ) {
			return $table;
		}
		if ( ELPHMCP_Database_Guard::is_protected( $table ) ) {
			return new \WP_Error( 'protected_table', __( 'Writes to this table are not allowed.', 'elphmcp' ) );
		}
		$unknown = ELPHMCP_Database_Guard::unknown_column( $table, array_keys( $data ) );
		if ( $unknown ) {
			return $unknown;
		}
		global $wpdb;
		$ok = $wpdb->insert( $table, $data );
		if ( false === $ok ) {
			return new \WP_Error( 'insert_failed', $wpdb->last_error ? $wpdb->last_error : __( 'Insert failed.', 'elphmcp' ) );
		}
		ELPHMCP_Database_Guard::log( 'insert', $table, (int) $ok );
		if ( class_exists( 'ELPHMCP_Change_Log' ) ) {
			ELPHMCP_Change_Log::record( array(
				'domain'   => 'database',
				'action'   => 'insert',
				'target'   => $table,
				'summary'  => 'Inserted a row into ' . $table,
				'rollback' => array( 'type' => 'db-before-image', 'op' => 'insert', 'table' => $table, 'inserted_key' => $data ),
			) );
		}
		return array( 'table' => $table, 'insert_id' => (int) $wpdb->insert_id, 'affected' => (int) $ok );
	}

	private function register_update_rows(): void {
		$this->ability( 'elphmcp/update-rows', __( 'Update Rows', 'elphmcp' ), __( 'Update rows matching an equality WHERE (required, non-empty). Parameterized; before-image snapshot; refuses protected tables. Disabled by default.', 'elphmcp' ), 'execute_update_rows', array( 'table' => array( 'type' => 'string' ), 'data' => array( 'type' => 'object' ), 'where' => array( 'type' => 'object' ) ), array( 'table', 'data', 'where' ), false );
	}
	public function execute_update_rows( $input ) {
		$data  = (array) ( $input['data'] ?? array() );
		$where = (array) ( $input['where'] ?? array() );
		if ( empty( $data ) ) {
			return new \WP_Error( 'no_data', __( 'A non-empty data object is required.', 'elphmcp' ) );
		}
		if ( empty( $where ) ) {
			return new \WP_Error( 'where_required', __( 'A non-empty where object is required for update.', 'elphmcp' ) );
		}
		$table = ELPHMCP_Database_Guard::valid_table( (string) ( $input['table'] ?? '' ) );
		if ( is_wp_error( $table ) ) {
			return $table;
		}
		if ( ELPHMCP_Database_Guard::is_protected( $table ) ) {
			return new \WP_Error( 'protected_table', __( 'Writes to this table are not allowed.', 'elphmcp' ) );
		}
		$unknown = ELPHMCP_Database_Guard::unknown_column( $table, array_merge( array_keys( $data ), array_keys( $where ) ) );
		if ( $unknown ) {
			return $unknown;
		}
		$before = ELPHMCP_Database_Guard::before_image( $table, $where );
		global $wpdb;
		$affected = $wpdb->update( $table, $data, $where );
		if ( false === $affected ) {
			return new \WP_Error( 'update_failed', $wpdb->last_error ? $wpdb->last_error : __( 'Update failed.', 'elphmcp' ) );
		}
		ELPHMCP_Database_Guard::log( 'update', $table, (int) $affected, $before );
		if ( class_exists( 'ELPHMCP_Change_Log' ) ) {
			ELPHMCP_Change_Log::record( array(
				'domain'   => 'database',
				'action'   => 'update',
				'target'   => $table,
				'summary'  => sprintf( 'Updated %d row(s) in %s', (int) $affected, $table ),
				'rollback' => array( 'type' => 'db-before-image', 'op' => 'update', 'table' => $table, 'key_cols' => array_keys( $where ), 'before_rows' => $before ),
			) );
		}
		return array( 'table' => $table, 'affected' => (int) $affected, 'before_image_rows' => count( $before ) );
	}

	private function register_delete_rows(): void {
		$this->ability( 'elphmcp/delete-rows', __( 'Delete Rows', 'elphmcp' ), __( 'Delete rows matching an equality WHERE (required). Needs confirm:true; before-image snapshot; refuses protected tables. Disabled by default.', 'elphmcp' ), 'execute_delete_rows', array( 'table' => array( 'type' => 'string' ), 'where' => array( 'type' => 'object' ), 'confirm' => array( 'type' => 'boolean' ) ), array( 'table', 'where' ), false );
	}
	public function execute_delete_rows( $input ) {
		if ( empty( $input['confirm'] ) || true !== $input['confirm'] ) {
			return new \WP_Error( 'confirm_required', __( 'Deleting rows requires confirm:true.', 'elphmcp' ) );
		}
		$where = (array) ( $input['where'] ?? array() );
		if ( empty( $where ) ) {
			return new \WP_Error( 'where_required', __( 'A non-empty where object is required for delete.', 'elphmcp' ) );
		}
		$table = ELPHMCP_Database_Guard::valid_table( (string) ( $input['table'] ?? '' ) );
		if ( is_wp_error( $table ) ) {
			return $table;
		}
		if ( ELPHMCP_Database_Guard::is_protected( $table ) ) {
			return new \WP_Error( 'protected_table', __( 'Writes to this table are not allowed.', 'elphmcp' ) );
		}
		$unknown = ELPHMCP_Database_Guard::unknown_column( $table, array_keys( $where ) );
		if ( $unknown ) {
			return $unknown;
		}
		$before = ELPHMCP_Database_Guard::before_image( $table, $where );
		global $wpdb;
		$affected = $wpdb->delete( $table, $where );
		if ( false === $affected ) {
			return new \WP_Error( 'delete_failed', $wpdb->last_error ? $wpdb->last_error : __( 'Delete failed.', 'elphmcp' ) );
		}
		ELPHMCP_Database_Guard::log( 'delete', $table, (int) $affected, $before );
		if ( class_exists( 'ELPHMCP_Change_Log' ) ) {
			ELPHMCP_Change_Log::record( array(
				'domain'   => 'database',
				'action'   => 'delete',
				'target'   => $table,
				'summary'  => sprintf( 'Deleted %d row(s) from %s', (int) $affected, $table ),
				'rollback' => array( 'type' => 'db-before-image', 'op' => 'delete', 'table' => $table, 'key_cols' => array_keys( $where ), 'before_rows' => $before ),
			) );
		}
		return array( 'table' => $table, 'affected' => (int) $affected, 'before_image_rows' => count( $before ) );
	}
}
