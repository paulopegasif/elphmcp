<?php
/**
 * MCP Skills Abilities.
 *
 * Registers the elphmcp/list-skills and elphmcp/get-skill tools.
 *
 * @package ELPHMCP
 * @since   3.2.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ELPHMCP_Skill_Abilities {

	/**
	 * Returns the registered ability names.
	 *
	 * @return string[]
	 */
	public function get_ability_names(): array {
		return array(
			'elphmcp/list-skills',
			'elphmcp/get-skill',
		);
	}

	/**
	 * Registers the skill tools with the Abilities API.
	 */
	public function register(): void {
		elphmcp_register_ability(
			'elphmcp/list-skills',
			array(
				'label'               => __( 'List Agent Skills', 'elphmcp' ),
				'description'         => __( 'Lists available agent skills, recipes, and documentation loaded in this ELPHMCP instance.', 'elphmcp' ),
				'category'            => 'elphmcp',
				'execute_callback'    => array( $this, 'tool_list_skills' ),
				'permission_callback' => array( $this, 'can_read_skills' ),
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'search' => array(
							'type'        => 'string',
							'description' => __( 'Optional search keyword to filter skills by name, slug, or description.', 'elphmcp' ),
						),
					),
				),
				'meta'                => array(
					'annotations'  => array(
						'readonly'    => true,
						'destructive' => false,
						'idempotent'  => true,
					),
					'show_in_rest' => true,
				),
			)
		);

		elphmcp_register_ability(
			'elphmcp/get-skill',
			array(
				'label'               => __( 'Get Agent Skill', 'elphmcp' ),
				'description'         => __( 'Fetches the complete instructions, rules, or reference documentation of a specific skill.', 'elphmcp' ),
				'category'            => 'elphmcp',
				'execute_callback'    => array( $this, 'tool_get_skill' ),
				'permission_callback' => array( $this, 'can_read_skills' ),
				'input_schema'        => array(
					'type'       => 'object',
					'required'   => array( 'slug' ),
					'properties' => array(
						'slug' => array(
							'type'        => 'string',
							'description' => __( 'The skill slug (e.g., "wp-elementor-skill", "elementor-motion-system").', 'elphmcp' ),
						),
						'file' => array(
							'type'        => 'string',
							'description' => __( 'Optional relative file path inside the skill folder (defaults to "SKILL.md").', 'elphmcp' ),
						),
					),
				),
				'meta'                => array(
					'annotations'  => array(
						'readonly'    => true,
						'destructive' => false,
						'idempotent'  => true,
					),
					'show_in_rest' => true,
				),
			)
		);
	}

	/**
	 * Permission check: any authenticated user with edit_posts or manage_options.
	 *
	 * @return bool
	 */
	public function can_read_skills(): bool {
		return current_user_can( 'edit_posts' ) || current_user_can( 'manage_options' );
	}

	/**
	 * Executes elphmcp/list-skills.
	 *
	 * @param array $args Tool arguments.
	 * @return array
	 */
	public function tool_list_skills( array $args = array() ): array {
		$search = isset( $args['search'] ) ? sanitize_text_field( (string) $args['search'] ) : '';
		$skills = ELPHMCP_Skill_Catalog::list( $search );

		return array(
			'count'  => count( $skills ),
			'skills' => $skills,
		);
	}

	/**
	 * Executes elphmcp/get-skill.
	 *
	 * @param array $args Tool arguments.
	 * @return array
	 */
	public function tool_get_skill( array $args = array() ): array {
		$slug = isset( $args['slug'] ) ? sanitize_text_field( (string) $args['slug'] ) : '';
		$file = isset( $args['file'] ) ? sanitize_text_field( (string) $args['file'] ) : '';

		if ( empty( $slug ) ) {
			return array(
				'success' => false,
				'error'   => __( 'Missing required parameter: slug', 'elphmcp' ),
			);
		}

		$result = ELPHMCP_Skill_Catalog::get( $slug, $file );
		if ( is_wp_error( $result ) ) {
			return array(
				'success' => false,
				'error'   => $result->get_error_message(),
			);
		}

		return array_merge( array( 'success' => true ), $result );
	}
}
