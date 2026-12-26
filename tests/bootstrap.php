<?php
/**
 * PHPUnit-Bootstrap: lädt vendored Libraries + Plugin-Klassen ohne WordPress.
 *
 * @package flz_probeunterricht
 */

error_reporting( E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED );

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', '/tmp/' );
}
if ( ! defined( 'HOUR_IN_SECONDS' ) ) {
	define( 'HOUR_IN_SECONDS', 3600 );
}

foreach ( array(
	'register_activation_hook', 'register_deactivation_hook', 'add_action',
	'add_filter', 'add_shortcode', 'wp_register_style', 'wp_register_script',
	'wp_enqueue_style', 'wp_enqueue_script',
) as $fn ) {
	if ( ! function_exists( $fn ) ) {
		eval( 'function ' . $fn . '() {}' );
	}
}

if ( ! function_exists( 'plugin_dir_path' ) ) {
	function plugin_dir_path( string $file ): string {
		return dirname( $file ) . '/';
	}
}
if ( ! function_exists( 'plugin_dir_url' ) ) {
	function plugin_dir_url( string $file ): string {
		return 'https://example.test/plugins/' . basename( dirname( $file ) ) . '/';
	}
}
if ( ! function_exists( 'plugins_url' ) ) {
	function plugins_url( $path = '', $plugin = '' ): string {
		return 'https://example.test/plugins/x/' . ltrim( (string) $path, '/' );
	}
}
if ( ! function_exists( 'esc_sql' ) ) {
	function esc_sql( $data ) {
		return $data;
	}
}
if ( ! function_exists( 'sanitize_text_field' ) ) {
	function sanitize_text_field( $value ) {
		return is_scalar( $value ) ? trim( strip_tags( (string) $value ) ) : '';
	}
}
if ( ! function_exists( 'sanitize_email' ) ) {
	function sanitize_email( $value ) {
		return is_scalar( $value ) ? trim( (string) $value ) : '';
	}
}
if ( ! function_exists( 'is_email' ) ) {
	function is_email( $email ) {
		return is_string( $email ) && (bool) filter_var( $email, FILTER_VALIDATE_EMAIL );
	}
}
if ( ! function_exists( 'wp_kses_post' ) ) {
	function wp_kses_post( $c ) {
		return (string) $c;
	}
}
if ( ! function_exists( 'esc_attr' ) ) {
	function esc_attr( $t ) {
		return htmlspecialchars( (string) $t, ENT_QUOTES );
	}
}
if ( ! function_exists( 'esc_html' ) ) {
	function esc_html( $t ) {
		return htmlspecialchars( (string) $t, ENT_QUOTES );
	}
}
if ( ! function_exists( 'wp_generate_uuid4' ) ) {
	function wp_generate_uuid4() {
		return '00000000-0000-4000-8000-000000000000';
	}
}
if ( ! function_exists( 'wp_generate_password' ) ) {
	function wp_generate_password( $length = 12, $special = true, $extra = false ) {
		return str_repeat( 'a', $length );
	}
}
if ( ! function_exists( 'add_query_arg' ) ) {
	function add_query_arg( array $args, string $url ): string {
		$pairs = array();
		foreach ( $args as $k => $v ) {
			$pairs[] = rawurlencode( (string) $k ) . '=' . rawurlencode( (string) $v );
		}
		return $url . ( str_contains( $url, '?' ) ? '&' : '?' ) . implode( '&', $pairs );
	}
}
if ( ! function_exists( 'home_url' ) ) {
	function home_url( $path = '' ): string {
		return 'https://example.test' . $path;
	}
}

require_once dirname( __DIR__ ) . '/lib/loader.php';
require_once dirname( __DIR__ ) . '/classes/FlzpuSchool.php';
require_once dirname( __DIR__ ) . '/classes/FlzpuParticipant.php';
