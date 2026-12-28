<?php

declare(strict_types=1);

namespace {
	// Test-Exceptions werden ausschließlich von der CLI ausgewertet.
	// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped

	if ( ! defined( 'ABSPATH' ) ) {
		define( 'ABSPATH', __DIR__ . '/' );
	}

	final class FlzpuMenuState {
		public static array $hooks = array();
		public static array $menu_pages = array();
		public static array $submenu_pages = array();
		public static array $inline_styles = array();
		public static int $asset_enqueues = 0;
	}

	function add_action( string $hook, callable|string $callback ): void {
		FlzpuMenuState::$hooks[ $hook ][] = $callback;
	}

	function add_filter( string $hook, callable|string $callback ): void {
		FlzpuMenuState::$hooks[ $hook ][] = $callback;
	}

	function add_menu_page( string $page_title, string $menu_title, string $capability, string $menu_slug, callable|string $callback, string $icon_url = '', ?int $position = null ): void {
		FlzpuMenuState::$menu_pages[] = array(
			'page_title' => $page_title,
			'menu_title' => $menu_title,
			'capability' => $capability,
			'menu_slug'  => $menu_slug,
			'callback'   => $callback,
			'icon_url'   => $icon_url,
			'position'   => $position,
		);
	}

	function add_submenu_page( string $parent_slug, string $page_title, string $menu_title, string $capability, string $menu_slug, callable|string $callback ): void {
		FlzpuMenuState::$submenu_pages[] = array(
			'parent_slug' => $parent_slug,
			'page_title'  => $page_title,
			'menu_title'  => $menu_title,
			'capability'  => $capability,
			'menu_slug'   => $menu_slug,
			'callback'    => $callback,
		);
	}

	function flzlib_ui_components_enqueue_assets(): void {
		FlzpuMenuState::$asset_enqueues++;
	}

	function wp_add_inline_style( string $handle, string $css ): void {
		FlzpuMenuState::$inline_styles[ $handle ][] = $css;
	}

	require dirname( __DIR__ ) . '/backend/backend.php';

	// --- Hooks registriert ---
	foreach ( array( 'admin_menu', 'admin_post_flzpu_export_participants_csv', 'admin_post_flzpu_export_schools_csv', 'admin_enqueue_scripts' ) as $hook ) {
		if ( ! isset( FlzpuMenuState::$hooks[ $hook ] ) ) {
			throw new RuntimeException( 'Der Hook ' . $hook . ' wurde nicht registriert.' );
		}
	}

	// --- Menü: eine Hauptseite und zwei Unterseiten, alle mit Capability flzpu ---
	flzpu_probeunterricht_menu();
	if ( 1 !== count( FlzpuMenuState::$menu_pages ) || 'flzpu' !== FlzpuMenuState::$menu_pages[0]['capability'] || 'flzpu_participants' !== FlzpuMenuState::$menu_pages[0]['menu_slug'] ) {
		throw new RuntimeException( 'Die Hauptmenüseite fehlt oder ist falsch konfiguriert.' );
	}
	if ( 2 !== count( FlzpuMenuState::$submenu_pages ) ) {
		throw new RuntimeException( 'Es müssen genau zwei Untermenüseiten registriert werden.' );
	}
	foreach ( FlzpuMenuState::$submenu_pages as $submenu ) {
		if ( 'flzpu_participants' !== $submenu['parent_slug'] || 'flzpu' !== $submenu['capability'] ) {
			throw new RuntimeException( 'Untermenü ' . $submenu['menu_slug'] . ' hat falsches Parent oder falsche Capability.' );
		}
	}

	// --- Allow: Assets werden auf flzpu_-Adminseiten geladen ---
	flzpu_maybe_enqueue_admin_ui_assets( 'toplevel_page_flzpu_participants' );
	if ( 1 !== FlzpuMenuState::$asset_enqueues || ! isset( FlzpuMenuState::$inline_styles['flz-ui-components'] ) ) {
		throw new RuntimeException( 'Auf flzpu_-Seiten müssen Assets und Inline-CSS geladen werden.' );
	}

	// --- Deny: Fremd-Hooks laden keine Plugin-Assets ---
	flzpu_maybe_enqueue_admin_ui_assets( 'dashboard' );
	flzpu_maybe_enqueue_admin_ui_assets( 'edit.php' );
	if ( 1 !== FlzpuMenuState::$asset_enqueues ) {
		throw new RuntimeException( 'Auf Nicht-flzpu-Seiten dürfen keine Assets geladen werden.' );
	}

	echo "OK: flz_probeunterricht backend menu smoke test\n";
}
