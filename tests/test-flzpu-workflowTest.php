<?php

namespace {

	if ( ! function_exists( 'get_option' ) ) {
		function get_option( $name, $default = false ) {
			return $GLOBALS['flzpu_test_options'][ $name ] ?? $default;
		}
	}
	if ( ! function_exists( 'update_option' ) ) {
		function update_option( $name, $value ) {
			$GLOBALS['flzpu_test_options'][ $name ] = $value;
			return true;
		}
	}
	if ( ! function_exists( 'delete_option' ) ) {
		function delete_option( $name ) {
			unset( $GLOBALS['flzpu_test_options'][ $name ] );
			return true;
		}
	}
	if ( ! function_exists( 'absint' ) ) {
		function absint( $value ) {
			return abs( (int) $value );
		}
	}
	if ( ! function_exists( 'current_datetime' ) ) {
		function current_datetime() {
			return new DateTimeImmutable( 'now', new DateTimeZone( 'UTC' ) );
		}
	}

	require_once dirname( __DIR__ ) . '/includes/privacy.php';
	require_once dirname( __DIR__ ) . '/includes/unconfirmed-release.php';

	class FlzpuWorkflowTest extends \PHPUnit\Framework\TestCase {

		public function setUp(): void {
			parent::setUp();
			$GLOBALS['flzpu_test_options'] = array();
		}

		public function tearDown(): void {
			$GLOBALS['flzpu_test_options'] = array();
			parent::tearDown();
		}

		public function test_retention_months_default_und_clamp(): void {
			$this->assertSame( 24, flzpu_retention_months() );

			update_option( 'flzpu_retention_months', 9999 );
			$this->assertSame( 120, flzpu_retention_months() );

			update_option( 'flzpu_retention_months', 0 );
			$this->assertSame( 1, flzpu_retention_months() );

			update_option( 'flzpu_retention_months', 36 );
			$this->assertSame( 36, flzpu_retention_months() );
		}

		public function test_unconfirmed_release_hours_default_und_clamp(): void {
			$this->assertSame( 48, flzpu_unconfirmed_release_hours() );

			update_option( 'flzpu_unconfirmed_release_hours', 99999 );
			$this->assertSame( 720, flzpu_unconfirmed_release_hours() );

			// absint() macht negative Werte positiv, erst danach wird geklemmt.
			update_option( 'flzpu_unconfirmed_release_hours', -5 );
			$this->assertSame( 5, flzpu_unconfirmed_release_hours() );

			update_option( 'flzpu_unconfirmed_release_hours', 0 );
			$this->assertSame( 1, flzpu_unconfirmed_release_hours() );
		}

		public function test_unconfirmed_warning_hours_default_und_clamp(): void {
			// Default 24, gedeckelt auf release_hours - 1 (Default: 48 - 1 = 47).
			$this->assertSame( 24, flzpu_unconfirmed_warning_hours() );

			update_option( 'flzpu_unconfirmed_warning_hours', 99999 );
			$this->assertSame( 47, flzpu_unconfirmed_warning_hours() );

			update_option( 'flzpu_unconfirmed_release_hours', 720 );
			$this->assertSame( 719, flzpu_unconfirmed_warning_hours() );

			update_option( 'flzpu_unconfirmed_warning_hours', 0 );
			$this->assertSame( 0, flzpu_unconfirmed_warning_hours() );
		}

		public function test_retention_cutoff_liegt_in_der_vergangenheit(): void {
			$cutoff = flzpu_retention_cutoff();
			$this->assertSame( 1, preg_match( '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $cutoff ) );
			$this->assertLessThan( time(), strtotime( $cutoff ) );
		}
	}
}
