<?php
/**
 * Read-only REST-Schnittstelle (öffentlich, keine Teilnehmendendaten).
 */

defined( 'ABSPATH' ) || exit;

function flzpu_register_rest_routes(): void {
	register_rest_route(
		'flz/v1',
		'/probeunterricht/schools',
		array(
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'callback'            => 'flzpu_rest_schools',
		)
	);
}
add_action( 'rest_api_init', 'flzpu_register_rest_routes' );

function flzpu_rest_schools( WP_REST_Request $request ): WP_REST_Response {
	$schools = FlzPuSchool::get_all_by( array(), 'name', 'ASC' );
	$out     = array();
	foreach ( $schools as $school ) {
		$out[] = array(
			'id'              => (int) $school->id,
			'name'            => $school->name,
			'capacity'        => (int) $school->capacity,
			'available_seats' => (int) $school->available_seats,
		);
	}
	return rest_ensure_response( $out );
}
