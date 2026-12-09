<?php
defined( 'ABSPATH' ) || exit;
$flzpu_ui = flz_ui();
$flzpu_participant_sort_link = static function ( string $flzpu_label, string $flzpu_sort ) use ( $flzpu_ui, $flzpu_participant_orderby, $flzpu_participant_order, $flzpu_participant_base_args ): string {
	return $flzpu_ui->admin_table_sort_link(
		array(
			'label'         => $flzpu_label,
			'sort'          => $flzpu_sort,
			'current_sort'  => $flzpu_participant_orderby,
			'current_order' => $flzpu_participant_order,
			'url_args'      => $flzpu_participant_base_args,
		)
	);
};

$flzpu_school_options_for = static function ( int $flzpu_current_school_id = 0 ) use ( $flzpu_schools ): array {
	$flzpu_options = array();

	foreach ( $flzpu_schools as $flzpu_school ) {
		if ( empty( $flzpu_school->id ) || 9999 === (int) $flzpu_school->id ) {
			continue;
		}

		$flzpu_options[ (string) $flzpu_school->id ] = array(
			'label'    => $flzpu_school->name . ' (' . $flzpu_school->available_seats . ')',
			'disabled' => $flzpu_school->available_seats <= 0 && (int) $flzpu_school->id !== $flzpu_current_school_id,
		);
	}

	return $flzpu_options;
};

$flzpu_participant_csv_statuses = array();
if ( ! empty( $flzpu_participant_csv_notice['missing_participants'] ) && is_array( $flzpu_participant_csv_notice['missing_participants'] ) ) {
	foreach ( $flzpu_participant_csv_notice['missing_participants'] as $flzpu_missing_participant ) {
		$flzpu_participant_csv_statuses[ (int) $flzpu_missing_participant['id'] ] = true;
	}
}

$flzpu_participant_row = static function ( FlzPuParticipant $flzpu_participant ) use ( $flzpu_ui, $flzpu_school_options_for, $flzpu_participant_csv_statuses ): string {
	$flzpu_is_new = empty( $flzpu_participant->id );
	$flzpu_row_id = $flzpu_is_new ? 'flzpu-participant-new' : 'flzpu-participant-' . (int) $flzpu_participant->id;
	$flzpu_current_school_id = ! empty( $flzpu_participant->school?->id ) ? (int) $flzpu_participant->school->id : 0;
	$flzpu_delete_action = '';
	$flzpu_is_csv_removable = ! $flzpu_is_new && isset( $flzpu_participant_csv_statuses[ (int) $flzpu_participant->id ] );
	$flzpu_name_view = esc_html( (string) ( $flzpu_participant->name ?? '' ) );
	if ( $flzpu_is_csv_removable ) {
		$flzpu_name_view .= ' <span class="flzpu-participant-csv-status"><span class="dashicons dashicons-trash" aria-hidden="true"></span><span>Nicht in der letzten CSV enthalten</span></span>';
	}

	if ( ! $flzpu_is_new ) {
		$flzpu_selection = ! $flzpu_participant->isConfirmed
			? '<input type="checkbox" name="participant_bulk_ids[]" value="' . esc_attr( (string) $flzpu_participant->id ) . '" form="flzpu-participant-bulk-form" aria-label="Vormerkung markieren" />'
			: '';
		if ( ! $flzpu_participant->isConfirmed ) {
			$flzpu_delete_action .= $flzpu_ui->action_form_button(
				array(
					'preset' => 'save',
					'label' => 'Telefonisch bestätigen',
					'button' => array( 'type' => 'submit', 'icon' => '', 'hide_label' => false, 'confirm' => 'Diese Vormerkung jetzt bestätigen?' ),
					'method' => 'post',
					'nonce' => 'flzpu_admin_action',
					'hidden' => array( 'participant_confirm' => $flzpu_participant->id ),
				)
			);
		}
		$flzpu_delete_action .= $flzpu_ui->action_form_button(
			array(
				'preset' => 'delete',
				'label'  => 'Teilnehmer löschen',
				'method' => 'post',
				'nonce'  => 'flzpu_admin_action',
				'hidden' => array( 'participant_delete' => $flzpu_participant->id ),
			)
		);
	}

	return $flzpu_ui->editable_row(
		array(
			'id'         => $flzpu_row_id,
			'class'      => $flzpu_is_csv_removable ? 'flzpu-participant-csv-removable' : '',
			'new'        => $flzpu_is_new,
			'row_hidden' => $flzpu_is_new,
			'form'       => array(
				'method' => 'post',
				'nonce'  => 'flzpu_admin_action',
				'hidden' => array(
					'participant_save[id]'            => $flzpu_participant->id ?? '',
					'participant_save[old_school_id]' => $flzpu_current_school_id ?: '',
				),
			),
			'cells'      => array(
				array( 'view_html' => $flzpu_selection ),
				array( 'view' => $flzpu_participant->id ?? 'neu' ),
				array(
					'view_html' => $flzpu_name_view,
					'field' => array(
						'type'     => 'text',
						'name'     => 'participant_save[name]',
						'label'    => 'Name',
						'value'    => $flzpu_participant->name ?? '',
						'required' => true,
					),
				),
				array(
					'view'  => $flzpu_participant->firstName ?? '',
					'field' => array(
						'type'     => 'text',
						'name'     => 'participant_save[firstName]',
						'label'    => 'Vorname',
						'value'    => $flzpu_participant->firstName ?? '',
						'required' => true,
					),
				),
				array(
					'view'  => $flzpu_participant->class ?? '',
					'field' => array(
						'type'     => 'text',
						'name'     => 'participant_save[class]',
						'label'    => 'Klasse',
						'value'    => $flzpu_participant->class ?? '',
						'required' => true,
					),
				),
				array(
					'view'  => $flzpu_participant->email ?? '',
					'field' => array(
						'type'         => 'email',
						'name'         => 'participant_save[email]',
						'label'        => 'E-Mail Eltern',
						'value'        => $flzpu_participant->email ?? '',
						'required'     => true,
						'autocomplete' => 'email',
					),
				),
				array(
					'view'  => $flzpu_participant->school?->name ?? '',
					'field' => array(
						'type'        => 'select',
						'name'        => 'participant_save[school_id]',
						'label'       => 'Schule',
						'value'       => $flzpu_current_school_id ? (string) $flzpu_current_school_id : '',
						'placeholder' => 'Bitte Grundschule auswählen',
						'options'     => $flzpu_school_options_for( $flzpu_current_school_id ),
						'required'    => true,
					),
				),
				array(
					'view'  => $flzpu_participant->lunch ? 'ja' : 'nein',
					'field' => array(
						'type'            => 'checkbox',
						'name'            => 'participant_save[lunch]',
						'label'           => 'Teilnahme Essen',
						'checked'         => ! empty( $flzpu_participant->lunch ),
						'unchecked_value' => '0',
					),
				),
				array( 'view' => $flzpu_participant->isConfirmed ? 'bestätigt' : 'unbestätigt' ),
			),
			'edit'       => array( 'label' => 'Teilnehmer bearbeiten' ),
			'save'       => array(
				'label' => 'Teilnehmer speichern',
			),
			'extra_actions' => $flzpu_delete_action,
		)
	);
};

$flzpu_new_participant = new FlzPuParticipant( array() );
$flzpu_new_participant->school = new FlzPuSchool( array() );
?>
<div class="wrap">
	<h1>Teilnehmer bearbeiten (Anzeige: <?php echo esc_html( count( $flzpu_participants ) ); ?> / Gesamt: <?php echo esc_html( FlzPuParticipant::count_by() ); ?>)</h1>
	<?php if ( ! empty( $flzpu_participant_csv_notice ) ) : ?>
		<?php echo $flzpu_ui->notice( $flzpu_participant_csv_notice['message'], $flzpu_participant_csv_notice['type'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escaped die Notice. ?>
	<?php endif; ?>
	<p>
		<?php echo $flzpu_ui->button_new( array( 'label' => 'Neuen Teilnehmer anlegen', 'attrs' => array( 'data-flz-ui-show-new-row' => 'flzpu-participant-new' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escaped die Komponente. ?>
	</p>

		<?php echo $flzpu_ui->form_start( array( 'method' => 'post', 'nonce' => 'flzpu_admin_action', 'attrs' => array( 'id' => 'flzpu-participant-bulk-form' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escaped das Formular. ?>
			<p>
				<?php echo $flzpu_ui->button_save( array( 'label' => 'Markierte Vormerkungen bestätigen', 'type' => 'submit', 'confirm' => 'Alle markierten Vormerkungen jetzt bestätigen?', 'attrs' => array( 'name' => 'participant_bulk_action', 'value' => 'confirm' ), 'hide_label' => false ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escaped den Button. ?>
				<?php echo $flzpu_ui->button_delete( array( 'label' => 'Markierte Vormerkungen freigeben', 'type' => 'submit', 'confirm' => 'Alle markierten Vormerkungen löschen und Plätze freigeben?', 'attrs' => array( 'name' => 'participant_bulk_action', 'value' => 'delete' ), 'hide_label' => false ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escaped den Button. ?>
			</p>
		<?php echo $flzpu_ui->form_end(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escaped das Formularende. ?>
		<table class="widefat striped flz-ui-admin-table">
		<thead>
			<tr>
				<th scope="col">Markieren</th>
				<th><?php echo $flzpu_participant_sort_link( 'ID', 'id' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escaped den Sortierlink. ?></th>
				<th>
					<div class="flz-ui-table-head">
						<?php echo $flzpu_participant_sort_link( 'Name', 'name' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escaped den Sortierlink. ?>
						<form method="get" class="flz-ui-table-filter-form">
							<input type="hidden" name="page" value="flzpu_participants" />
							<input type="hidden" name="orderby" value="<?php echo esc_attr( $flzpu_participant_orderby ); ?>" />
							<input type="hidden" name="order" value="<?php echo esc_attr( $flzpu_participant_order ); ?>" />
							<?php if ( '' !== $flzpu_participant_class_filter ) : ?>
								<input type="hidden" name="class_filter" value="<?php echo esc_attr( $flzpu_participant_class_filter ); ?>" />
							<?php endif; ?>
							<?php if ( $flzpu_participant_school_filter > 0 ) : ?>
								<input type="hidden" name="school_filter" value="<?php echo esc_attr( (string) $flzpu_participant_school_filter ); ?>" />
							<?php endif; ?>
							<?php if ( '' !== $flzpu_participant_status_filter ) : ?>
								<input type="hidden" name="status_filter" value="<?php echo esc_attr( $flzpu_participant_status_filter ); ?>" />
							<?php endif; ?>
							<?php echo $flzpu_ui->input( 'text', array( 'name' => 'participant_search', 'label' => 'Teilnehmer nach Nachname filtern', 'value' => $flzpu_participant_search, 'placeholder' => 'Nachname' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escaped die Komponente. ?>
							<?php echo $flzpu_ui->button_filter( array( 'label' => 'Teilnehmer filtern' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escaped die Komponente. ?>
						</form>
					</div>
				</th>
					<th><?php echo $flzpu_participant_sort_link( 'Vorname', 'firstName' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escaped den Sortierlink. ?></th>
					<th>
						<div class="flz-ui-table-head">
							<?php echo $flzpu_participant_sort_link( 'Klasse', 'class' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escaped den Sortierlink. ?>
							<form method="get" class="flz-ui-table-filter-form">
								<input type="hidden" name="page" value="flzpu_participants" />
								<input type="hidden" name="orderby" value="<?php echo esc_attr( $flzpu_participant_orderby ); ?>" />
								<input type="hidden" name="order" value="<?php echo esc_attr( $flzpu_participant_order ); ?>" />
								<?php if ( '' !== $flzpu_participant_search ) : ?>
									<input type="hidden" name="participant_search" value="<?php echo esc_attr( $flzpu_participant_search ); ?>" />
								<?php endif; ?>
								<?php if ( $flzpu_participant_school_filter > 0 ) : ?>
									<input type="hidden" name="school_filter" value="<?php echo esc_attr( (string) $flzpu_participant_school_filter ); ?>" />
								<?php endif; ?>
								<?php if ( '' !== $flzpu_participant_status_filter ) : ?>
									<input type="hidden" name="status_filter" value="<?php echo esc_attr( $flzpu_participant_status_filter ); ?>" />
								<?php endif; ?>
								<?php echo $flzpu_ui->field( array( 'type' => 'select', 'name' => 'class_filter', 'label' => 'Klasse filtern', 'value' => $flzpu_participant_class_filter, 'options' => $flzpu_participant_class_options ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escaped die Komponente. ?>
								<?php echo $flzpu_ui->button_filter( array( 'label' => 'Klasse filtern' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escaped die Komponente. ?>
							</form>
						</div>
					</th>
					<th><?php echo $flzpu_participant_sort_link( 'Email Eltern', 'email' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escaped den Sortierlink. ?></th>
					<th>
						<div class="flz-ui-table-head">
							<?php echo $flzpu_participant_sort_link( 'Schule', 'school' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escaped den Sortierlink. ?>
							<form method="get" class="flz-ui-table-filter-form">
								<input type="hidden" name="page" value="flzpu_participants" />
								<input type="hidden" name="orderby" value="<?php echo esc_attr( $flzpu_participant_orderby ); ?>" />
								<input type="hidden" name="order" value="<?php echo esc_attr( $flzpu_participant_order ); ?>" />
								<?php if ( '' !== $flzpu_participant_search ) : ?>
									<input type="hidden" name="participant_search" value="<?php echo esc_attr( $flzpu_participant_search ); ?>" />
								<?php endif; ?>
								<?php if ( '' !== $flzpu_participant_class_filter ) : ?>
									<input type="hidden" name="class_filter" value="<?php echo esc_attr( $flzpu_participant_class_filter ); ?>" />
								<?php endif; ?>
								<?php if ( '' !== $flzpu_participant_status_filter ) : ?>
									<input type="hidden" name="status_filter" value="<?php echo esc_attr( $flzpu_participant_status_filter ); ?>" />
								<?php endif; ?>
								<?php echo $flzpu_ui->field( array( 'type' => 'select', 'name' => 'school_filter', 'label' => 'Schule filtern', 'value' => (string) $flzpu_participant_school_filter, 'options' => $flzpu_participant_school_filter_options ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escaped die Komponente. ?>
								<?php echo $flzpu_ui->button_filter( array( 'label' => 'Schule filtern' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escaped die Komponente. ?>
							</form>
						</div>
					</th>
					<th><?php echo $flzpu_participant_sort_link( 'Teilnahme Essen', 'lunch' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escaped den Sortierlink. ?></th>
					<th>
						<div class="flz-ui-table-head">
							<?php echo $flzpu_participant_sort_link( 'Status', 'status' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escaped den Sortierlink. ?>
							<form method="get" class="flz-ui-table-filter-form">
								<input type="hidden" name="page" value="flzpu_participants" />
								<input type="hidden" name="orderby" value="<?php echo esc_attr( $flzpu_participant_orderby ); ?>" />
								<input type="hidden" name="order" value="<?php echo esc_attr( $flzpu_participant_order ); ?>" />
								<?php if ( '' !== $flzpu_participant_search ) : ?>
									<input type="hidden" name="participant_search" value="<?php echo esc_attr( $flzpu_participant_search ); ?>" />
								<?php endif; ?>
								<?php if ( '' !== $flzpu_participant_class_filter ) : ?>
									<input type="hidden" name="class_filter" value="<?php echo esc_attr( $flzpu_participant_class_filter ); ?>" />
								<?php endif; ?>
								<?php if ( $flzpu_participant_school_filter > 0 ) : ?>
									<input type="hidden" name="school_filter" value="<?php echo esc_attr( (string) $flzpu_participant_school_filter ); ?>" />
								<?php endif; ?>
								<?php echo $flzpu_ui->field( array( 'type' => 'select', 'name' => 'status_filter', 'label' => 'Status filtern', 'value' => $flzpu_participant_status_filter, 'options' => $flzpu_participant_status_options ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escaped die Komponente. ?>
								<?php echo $flzpu_ui->button_filter( array( 'label' => 'Status filtern' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escaped die Komponente. ?>
							</form>
						</div>
					</th>
					<th>Aktionen</th>
				</tr>
			</thead>
			<tbody>
				<?php echo $flzpu_participant_row( $flzpu_new_participant ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escaped die Tabellenzeile. ?>
				<?php foreach ( $flzpu_participants as $flzpu_participant ) : ?>
					<?php echo $flzpu_participant_row( $flzpu_participant ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escaped die Tabellenzeile. ?>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php if ( '' !== $flzpu_participant_search || '' !== $flzpu_participant_class_filter || $flzpu_participant_school_filter > 0 || '' !== $flzpu_participant_status_filter ) : ?>
			<p>
				<?php echo $flzpu_ui->button( array( 'href' => admin_url( 'admin.php?page=flzpu_participants' ), 'label' => 'Filter zurücksetzen', 'variant' => 'secondary' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escaped die Komponente. ?>
			</p>
		<?php endif; ?>
		<?php
		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escaped die CSV-Komponente inklusive URL und Labels.
		echo '<div class="flz-ui-card-grid flz-ui-card-grid--two-columns flzpu-csv-grid">';
		echo $flzpu_ui->csv_panel( array( 'title' => 'Teilnehmerliste CSV', 'description' => 'Vollständiger Snapshot ohne Aktivierungstoken. Die Datei wird zuerst geprüft und kann anschließend ohne erneute Auswahl importiert werden.', 'format' => 'Datensatz-ID; Nachname; Vorname; Klasse; E-Mail Eltern; Grundschule; Mittagessen; Status; Anmeldedatum; Bestätigt', 'format_description' => '<strong>Datensatz-ID</strong>: dauerhafte Kennung, bitte unverändert lassen. <strong>Mittagessen / Bestätigt</strong>: 1 = ja, 0 = nein. <strong>Status</strong>: pending oder active. <strong>Anmeldedatum</strong>: JJJJ-MM-TT HH:MM:SS. Neue unbestätigte Importe erhalten keinen Bestätigungslink und müssen bei Bedarf manuell bestätigt werden.', 'export' => array( 'href' => $flzpu_participant_csv_export_url, 'label' => 'Teilnehmerliste herunterladen' ), 'upload' => array( 'nonce' => 'flzpu_admin_action', 'file_name' => 'participants-csv', 'file_id' => 'participants-csv', 'button_label' => 'Teilnehmenden-CSV prüfen', 'submit_name' => 'submit_csv' ) ) );
		if ( $flzpu_participant_csv_stage_ready ) {
			echo $flzpu_ui->form_start( array( 'method' => 'post', 'nonce' => 'flzpu_admin_action', 'hidden' => array( 'confirm_participant_csv_import' => '1' ) ) );
			if ( ! empty( $flzpu_participant_csv_notice['missing_participants'] ) && is_array( $flzpu_participant_csv_notice['missing_participants'] ) ) {
				echo '<fieldset class="flzpu-participant-csv-deletions"><legend>Nicht in der CSV enthaltene Teilnehmende endgültig löschen</legend><p>Wählen Sie jede Person einzeln aus. Nicht ausgewählte Teilnehmende bleiben erhalten.</p>';
				foreach ( $flzpu_participant_csv_notice['missing_participants'] as $flzpu_missing_participant ) {
					echo $flzpu_ui->field( array( 'type' => 'checkbox', 'name' => 'delete_missing_participants[]', 'checkbox_value' => (string) $flzpu_missing_participant['id'], 'label' => (string) $flzpu_missing_participant['label'] . ': endgültig löschen.' ) );
				}
				echo '</fieldset>';
			}
			echo $flzpu_ui->button_save( array( 'label' => 'Geprüfte Teilnehmenden-CSV jetzt importieren', 'hide_label' => false, 'confirm' => 'Die geprüfte Teilnehmenden-CSV jetzt importieren? Gewählte Löschoptionen entfernen Teilnehmende endgültig.' ) );
			echo $flzpu_ui->form_end();
		}
		echo '</div>';
		// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
		?>

		<h2>Teilnehmerliste löschen und verfügbare Plätze zurücksetzen</h2>
		<?php echo $flzpu_ui->form_start( array( 'method' => 'post', 'nonce' => 'flzpu_admin_action' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escaped das Formular. ?>
			<?php echo $flzpu_ui->input( 'number', array( 'name' => 'available_seats', 'label' => 'Neue Anzahl der verfügbaren Plätze für alle Schulen', 'value' => (int) FlzPuSetting::get_value_by_name( 'MaxTeilnehmerProSchule' ), 'min' => 0, 'required' => true ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escaped die Komponente. ?>
			<?php echo $flzpu_ui->button_reset( array( 'label' => 'Teilnehmerliste leeren', 'confirm' => 'Sind Sie sicher, dass Sie alle Teilnehmer löschen und die verfügbaren Plätze zurücksetzen wollen?', 'attrs' => array( 'name' => 'reset_participants' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escaped die Komponente. ?>
		<?php echo $flzpu_ui->form_end(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escaped das Formularende. ?>
</div>
