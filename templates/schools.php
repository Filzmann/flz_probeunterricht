<?php
defined( 'ABSPATH' ) || exit;
$flzpu_ui = flz_ui();
$flzpu_school_sort_link = static function ( string $flzpu_label, string $flzpu_sort ) use ( $flzpu_ui, $flzpu_school_orderby, $flzpu_school_order, $flzpu_school_base_args ): string {
	return $flzpu_ui->admin_table_sort_link(
		array(
			'label'         => $flzpu_label,
			'sort'          => $flzpu_sort,
			'current_sort'  => $flzpu_school_orderby,
			'current_order' => $flzpu_school_order,
			'url_args'      => $flzpu_school_base_args,
		)
	);
};

$flzpu_school_row = static function ( FlzPuSchool $flzpu_school ) use ( $flzpu_ui ): string {
	$flzpu_is_new = empty( $flzpu_school->id );
	$flzpu_row_id = $flzpu_is_new ? 'flzpu-school-new' : 'flzpu-school-' . (int) $flzpu_school->id;
	$flzpu_delete_action = '';

	if ( ! $flzpu_is_new ) {
		$flzpu_delete_action .= $flzpu_ui->action_form_button(
			array(
				'preset' => 'delete',
				'label'  => 'Schule löschen',
				'method' => 'post',
				'nonce'  => 'flzpu_admin_action',
				'hidden' => array( 'school_delete' => $flzpu_school->id ),
			)
		);
	}

	return $flzpu_ui->editable_row(
		array(
			'id'         => $flzpu_row_id,
			'new'        => $flzpu_is_new,
			'row_hidden' => $flzpu_is_new,
			'form'       => array(
				'method' => 'post',
				'nonce'  => 'flzpu_admin_action',
				'hidden' => array( 'school_id' => $flzpu_school->id ?? '' ),
			),
			'cells'      => array(
				array(
					'view'  => $flzpu_school->name ?? '',
					'field' => array(
						'type'     => 'text',
						'name'     => 'name',
						'label'    => 'Name',
						'value'    => $flzpu_school->name ?? '',
						'required' => true,
					),
				),
				array(
					'view'  => ($flzpu_school->available_seats ?? 0) . ' frei / ' . ($flzpu_school->capacity ?? 0) . ' gesamt',
					'field' => array(
						'type'     => 'number',
						'name'     => 'capacity',
						'label'    => 'Gesamtkapazität',
						'value'    => $flzpu_school->capacity ?? '',
						'required' => true,
						'min'      => 0,
					),
				),
			),
			'edit'       => array( 'label' => 'Schule bearbeiten' ),
			'save'       => array(
				'label' => 'Schule speichern',
				'attrs' => array( 'name' => 'school_submit' ),
			),
			'extra_actions' => $flzpu_delete_action,
		)
	);
};
?>
<div class="wrap">
	<h1>Schulen bearbeiten</h1>
	<?php if ( ! empty( $flzpu_school_csv_notice ) ) : ?>
		<?php echo $flzpu_ui->notice( $flzpu_school_csv_notice['message'], $flzpu_school_csv_notice['type'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escaped die Notice. ?>
	<?php endif; ?>
	<p>
		<?php echo $flzpu_ui->button_new( array( 'label' => 'Neue Schule anlegen', 'attrs' => array( 'data-flz-ui-show-new-row' => 'flzpu-school-new' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escaped die Komponente. ?>
	</p>
	<table class="widefat striped flz-ui-admin-table">
		<thead>
			<tr>
				<th>
					<div class="flz-ui-table-head">
						<?php echo $flzpu_school_sort_link( 'Name', 'name' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escaped den Sortierlink. ?>
						<form method="get" class="flz-ui-table-filter-form">
							<input type="hidden" name="page" value="flzpu_schools" />
							<input type="hidden" name="orderby" value="<?php echo esc_attr( $flzpu_school_orderby ); ?>" />
							<input type="hidden" name="order" value="<?php echo esc_attr( $flzpu_school_order ); ?>" />
							<?php echo $flzpu_ui->input( 'text', array( 'name' => 'school_search', 'label' => 'Schule suchen', 'value' => $flzpu_school_search, 'placeholder' => 'Schulname' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escaped die Komponente. ?>
							<?php echo $flzpu_ui->button_filter( array( 'label' => 'Schulen filtern' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escaped die Komponente. ?>
						</form>
					</div>
				</th>
				<th><?php echo $flzpu_school_sort_link( 'Plätze', 'capacity' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escaped den Sortierlink. ?></th>
				<th>Aktionen</th>
			</tr>
		</thead>
		<tbody>
			<?php echo $flzpu_school_row( new FlzPuSchool( array() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escaped die Tabellenzeile. ?>
			<?php foreach ( $flzpu_schools as $flzpu_school ) : ?>
				<?php echo $flzpu_school_row( $flzpu_school ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escaped die Tabellenzeile. ?>
			<?php endforeach; ?>
		</tbody>
	</table>
	<?php if ( '' !== $flzpu_school_search ) : ?>
		<p>
			<?php echo $flzpu_ui->button( array( 'href' => admin_url( 'admin.php?page=flzpu_schools' ), 'label' => 'Filter zurücksetzen', 'variant' => 'secondary' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escaped die Komponente. ?>
		</p>
	<?php endif; ?>
	<?php
	// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escaped die CSV-Komponente inklusive URL, Labels und Formularfeldern.
	echo '<div class="flz-ui-card-grid flz-ui-card-grid--two-columns flzpu-csv-grid">';
	echo $flzpu_ui->csv_panel( array( 'title' => 'Schulen CSV', 'description' => 'Download für Excel oder Import derselben Datei. Die Datei wird zuerst geprüft und kann anschließend ohne erneute Auswahl importiert werden.', 'format' => 'Datensatz-ID; Schule; Kapazität', 'format_description' => '<strong>Datensatz-ID</strong>: dauerhafte Kennung, bitte unverändert lassen. <strong>Schule</strong>: Name der Grundschule. <strong>Kapazität</strong>: maximale Anzahl der Plätze (0 bis 10000).', 'export' => array( 'href' => $flzpu_school_csv_export_url, 'label' => 'Schulen-CSV herunterladen' ), 'upload' => array( 'nonce' => 'flzpu_admin_action', 'file_name' => 'schools-csv', 'file_id' => 'schools-csv', 'button_label' => 'Schulen-CSV prüfen', 'submit_name' => 'submit_csv' ) ) );
	if ( $flzpu_school_csv_stage_ready ) {
		echo $flzpu_ui->form_start( array( 'method' => 'post', 'nonce' => 'flzpu_admin_action', 'hidden' => array( 'confirm_school_csv_import' => '1' ) ) );
		echo $flzpu_ui->button_save( array( 'label' => 'Geprüfte Schulen-CSV jetzt importieren', 'hide_label' => false, 'confirm' => 'Die geprüfte Schulen-CSV jetzt importieren? Die Daten werden danach aus der Zwischenablage gelöscht.' ) );
		echo $flzpu_ui->form_end();
	}
	echo '</div>';
	// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
	?>
</div>
