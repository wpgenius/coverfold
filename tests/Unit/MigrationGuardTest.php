<?php
/**
 * Tests for who can trigger the migration in includes/class-coverfold-migration.php.
 *
 * @package Coverfold
 */

namespace Coverfold\Tests\Unit;

use Brain\Monkey\Functions;
use Coverfold\Tests\TestCase;
use Coverfold_Migration;

/**
 * Migration guard tests.
 */
class MigrationGuardTest extends TestCase {

	/**
	 * Requests that must not start the migration.
	 *
	 * @return array<string, array{0: bool, 1: bool}>
	 */
	public function blocked() {
		return array(
			'AJAX request by an admin' => array( true, true ),
			'visitor or non-admin'     => array( false, false ),
		);
	}

	/**
	 * The stored version is not even read.
	 *
	 * @dataProvider blocked
	 *
	 * @param bool $ajax    Whether this is an AJAX request.
	 * @param bool $allowed Whether the user can manage the site.
	 */
	public function test_admin_init_does_not_migrate( $ajax, $allowed ) {
		Functions\when( 'wp_doing_ajax' )->justReturn( $ajax );
		Functions\when( 'current_user_can' )->justReturn( $allowed );
		Functions\expect( 'get_option' )->never();

		Coverfold_Migration::migrate_on_admin_init();
	}

	public function test_admin_page_load_by_an_admin_checks_the_version() {
		Functions\when( 'wp_doing_ajax' )->justReturn( false );
		Functions\when( 'current_user_can' )->justReturn( true );
		Functions\expect( 'get_option' )->once()->andReturn( Coverfold_Migration::DB_VERSION );

		Coverfold_Migration::migrate_on_admin_init();
	}
}
