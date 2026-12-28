<?php

defined('ABSPATH') || exit;

/**
 * Protokolliert die vollständige Exception-Kette des Probeunterrichts.
 */
function flzpu_log_error(Throwable $error, string $context): void
{
	flzlib_log_error($error, 'flz_probeunterricht', $context);
}

/**
 * Sichere Fehlergrenze für Backend-Seiten.
 */
function flzpu_render_admin_error(Throwable $error, string $context): void
{
	flzlib_ui_render_admin_error($error, 'flz_probeunterricht', $context, 'flz-probeunterricht');
}

/**
 * Ergänzt eine technische Ursache um den fachlichen Probeunterrichts-Kontext.
 */
function flzpu_operation_error(Throwable $error, string $operation): flzlib_db_objects\FlzlibDbObjectsException
{
	return flzlib_operation_error($error, $operation, 'flz_probeunterricht');
}

/**
 * Prüft Berechtigung und Nonce einer Probeunterrichts-Backend-Seite.
 */
function flzpu_assert_admin_request(): void
{
	flzlib_ui_assert_admin_request('flzpu', 'flz-probeunterricht', 'flzpu_admin_action');
}

/**
 * Prüft Berechtigung und Nonce eines CSV-Direktdownloads.
 */
function flzpu_assert_csv_export_request(string $nonce_action): void
{
	flzlib_ui_assert_csv_export_request('flzpu', 'flz-probeunterricht', $nonce_action);
}
