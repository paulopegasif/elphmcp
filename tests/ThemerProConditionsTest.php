<?php
/**
 * ELPHMCP_Themer_Pro_Conditions — unit tests.
 */

use PHPUnit\Framework\TestCase;

final class ThemerProConditionsTest extends TestCase {

	protected function setUp(): void {
		elphmcp_test_reset();
	}

	public function test_filter_schema(): void {
		$schema = array(
			'relations' => array(),
			'groups'    => array(
				array(
					'value' => 'singular',
					'subs'  => array(
						array( 'value' => 'post-type:page' ),
					),
				),
				array(
					'value' => 'archive',
					'subs'  => array(
						array( 'value' => 'tax-archive:category' ),
					),
				),
			),
		);

		$res = ELPHMCP_Themer_Pro_Conditions::filter_schema( $schema, 'header' );

		// Check relations.
		$this->assertCount( 1, $res['relations'] );
		$this->assertSame( 'exclude', $res['relations'][0]['value'] );

		// Check singular object addition.
		$this->assertSame( 'post', $res['groups'][0]['subs'][0]['object'] );

		// Check archive object addition.
		$this->assertSame( 'term', $res['groups'][1]['subs'][0]['object'] );
	}
}
