<?php

declare(strict_types=1);

namespace {
	// Test-Exceptions werden ausschließlich von der CLI ausgewertet.
	// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped

	if ( ! defined( 'ABSPATH' ) ) {
		define( 'ABSPATH', __DIR__ . '/' );
	}

	final class WP_REST_Request {}
	final class WP_REST_Response {
		public mixed $data;

		public function __construct( mixed $data ) {
			$this->data = $data;
		}
	}

	final class FlzpuRestState {
		public static array $routes = array();
	}

	final class FlzpuSchool {
		public int $id;
		public string $name;
		public int $capacity;
		public int $available_seats;
		public string $secret = 'internal-only';

		public function __construct( int $id, string $name, int $capacity, int $available_seats ) {
			$this->id = $id;
			$this->name = $name;
			$this->capacity = $capacity;
			$this->available_seats = $available_seats;
		}

		public static function get_all_by( array $where = array(), string $order_by = '', string $order = '' ): array {
			return array( new self( 7, 'Grundschule Beispiel', 30, 12 ) );
		}
	}

	function add_action(): void {}
	function register_rest_route( string $namespace, string $route, array $args ): void {
		FlzpuRestState::$routes[ $namespace . $route ] = $args;
	}
	function rest_ensure_response( mixed $data ): WP_REST_Response {
		return $data instanceof WP_REST_Response ? $data : new WP_REST_Response( $data );
	}

	require dirname( __DIR__ ) . '/includes/rest.php';

	// Route ist read-only und öffentlich (keine Teilnehmerdaten im Vertrag).
	flzpu_register_rest_routes();
	$route = FlzpuRestState::$routes['flz/v1/probeunterricht/schools'] ?? null;
	if ( null === $route || 'GET' !== $route['methods'] || '__return_true' !== $route['permission_callback'] ) {
		throw new RuntimeException( 'Die REST-Route ist nicht als öffentlicher GET-Endpoint registriert.' );
	}

	$response = flzpu_rest_schools( new WP_REST_Request() );
	if ( ! $response instanceof WP_REST_Response || 1 !== count( $response->data ) ) {
		throw new RuntimeException( 'Die REST-Antwort enthält nicht genau eine Schule.' );
	}
	$school = $response->data[0];
	if ( array( 'id', 'name', 'capacity', 'available_seats' ) !== array_keys( $school ) ) {
		throw new RuntimeException( 'Die REST-Antwort enthält unerwartete oder interne Felder.' );
	}
	if ( 7 !== $school['id'] || 'Grundschule Beispiel' !== $school['name'] || 30 !== $school['capacity'] || 12 !== $school['available_seats'] ) {
		throw new RuntimeException( 'Die REST-Antwort bildet die Schulwerte falsch ab.' );
	}

	echo "OK: flz_probeunterricht REST schools execution smoke test\n";
}
