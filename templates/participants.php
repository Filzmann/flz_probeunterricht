<?php
defined( 'ABSPATH' ) || exit;
$flzpu_ui = flz_ui();
$flzpu_participant_sort_link = static function ( string $label, string $sort ) use ( $flzpu_ui, $participant_orderby, $participant_order, $participant_base_args ): string {
	return $flzpu_ui->admin_table_sort_link(
		array(
			'label'         => $label,
			'sort'          => $sort,
			'current_sort'  => $participant_orderby,
			'current_order' => $participant_order,
			'url_args'      => $participant_base_args,
		)
	);
};

$flzpu_school_options_for = static function ( int $current_school_id = 0 ) use ( $schools ): array {
	$options = array();

	foreach ( $schools as $school ) {
		if ( empty( $school->id ) || 9999 === (int) $school->id ) {
			continue;
		}

		$options[ (string) $school->id ] = array(
			'label'    => $school->name . ' (' . $school->available_seats . ')',
			'disabled' => $school->available_seats <= 0 && (int) $school->id !== $current_school_id,
		);
	}

	return $options;
};

$flzpu_participant_csv_statuses = array();
if ( ! empty( $participant_csv_notice['missing_participants'] ) && is_array( $participant_csv_notice['missing_participants'] ) ) {
	foreach ( $participant_csv_notice['missing_participants'] as $missing_participant ) {
		$flzpu_participant_csv_statuses[ (int) $missing_participant['id'] ] = true;
	}
}

$flzpu_participant_row = static function ( FlzPuParticipant $participant ) use ( $flzpu_ui, $flzpu_school_options_for, $flzpu_participant_csv_statuses ): string {
	$is_new = empty( $participant->id );
	$row_id = $is_new ? 'flzpu-participant-new' : 'flzpu-participant-' . (int) $participant->id;
	$current_school_id = ! empty( $participant->school?->id ) ? (int) $participant->school->id : 0;
	$delete_action = '';
	$is_csv_removable = ! $is_new && isset( $flzpu_participant_csv_statuses[ (int) $participant->id ] );
	$name_view = esc_html( (string) ( $participant->name ?? '' ) );
	if ( $is_csv_removable ) {
		$name_view .= ' <span class="flzpu-participant-csv-status"><span class="dashicons dashicons-trash" aria-hidden="true"></span><span>Nicht in der letzten CSV enthalten</span></span>';
	}

	if ( ! $is_new ) {
		$selection = ! $participant->isConfirmed
			? '<input type="checkbox" name="participant_bulk_ids[]" value="' . esc_attr( (string) $participant->id ) . '" form="flzpu-participant-bulk-form" aria-label="Vormerkung markieren" />'
			: '';
		if ( ! $participant->isConfirmed ) {
			$delete_action .= $flzpu_ui->action_form_button(
				array(
					'preset' => 'save',
					'label' => 'Telefonisch bestätigen',
					'button' => array( 'type' => 'submit', 'icon' => '', 'hide_label' => false, 'confirm' => 'Diese Vormerkung jetzt bestätigen?' ),
					'method' => 'post',
					'nonce' => 'flzpu_admin_action',
					'hidden' => array( 'participant_confirm' => $participant->id ),
				)
			);
		}
		$delete_action .= $flzpu_ui->action_form_button(
			array(
				'preset' => 'delete',
				'label'  => 'Teilnehmer löschen',
				'method' => 'post',
				'nonce'  => 'flzpu_admin_action',
				'hidden' => array( 'participant_delete' => $participant->id ),
			)
		);
	}

	return $flzpu_ui->editable_row(
		array(
			'id'         => $row_id,
			'class'      => $is_csv_removable ? 'flzpu-participant-csv-removable' : '',
			'new'        => $is_new,
			'row_hidden' => $is_new,
			'form'       => array(
				'method' => 'post',
				'nonce'  => 'flzpu_admin_action',
				'hidden' => array(
					'participant_save[id]'            => $participant->id ?? '',
					'participant_save[old_school_id]' => $current_school_id ?: '',
				),
			),
			'cells'      => array(
				array( 'view_html' => $selection ),
				array( 'view' => $participant->id ?? 'neu' ),
				array(
					'view_html' => $name_view,
					'field' => array(
						'type'     => 'text',
						'name'     => 'participant_save[name]',
						'label'    => 'Name',
						'value'    => $participant->name ?? '',
						'required' => true,
					),
				),
				array(
					'view'  => $participant->firstName ?? '',
					'field' => array(
						'type'     => 'text',
						'name'     => 'participant_save[firstName]',
						'label'    => 'Vorname',
						'value'    => $participant->firstName ?? '',
						'required' => true,
					),
				),
				array(
					'view'  => $participant->class ?? '',
					'field' => array(
						'type'     => 'text',
						'name'     => 'participant_save[class]',
						'label'    => 'Klasse',
						'value'    => $participant->class ?? '',
						'required' => true,
					),
				),
				array(
					'view'  => $participant->email ?? '',
					'field' => array(
						'type'         => 'email',
						'name'         => 'participant_save[email]',
						'label'        => 'E-Mail Eltern',
						'value'        => $participant->email ?? '',
						'required'     => true,
						'autocomplete' => 'email',
					),
				),
				array(
					'view'  => $participant->school?->name ?? '',
					'field' => array(
						'type'        => 'select',
						'name'        => 'participant_save[school_id]',
						'label'       => 'Schule',
						'value'       => $current_school_id ? (string) $current_school_id : '',
						'placeholder' => 'Bitte Grundschule auswählen',
						'options'     => $flzpu_school_options_for( $current_school_id ),
						'required'    => true,
					),
				),
				array(
					'view'  => $participant->lunch ? 'ja' : 'nein',
					'field' => array(
						'type'            => 'checkbox',
						'name'            => 'participant_save[lunch]',
						'label'           => 'Teilnahme Essen',
						'checked'         => ! empty( $participant->lunch ),
						'unchecked_value' => '0',
					),
				),
				array( 'view' => $participant->isConfirmed ? 'bestätigt' : 'unbestätigt' ),
			),
			'edit'       => array( 'label' => 'Teilnehmer bearbeiten' ),
			'save'       => array(
				'label' => 'Teilnehmer speichern',
			),
			'extra_actions' => $delete_action,
		)
	);
};

$flzpu_new_participant = new FlzPuParticipant( array() );
$flzpu_new_participant->school = new FlzPuSchool( array() );
?>
<div class="wrap">
	<h1>Teilnehmer bearbeiten (Anzeige: <?php echo esc_html( count( $participants ) ); ?> / Gesamt: <?php echo esc_html( FlzPuParticipant::count_by() ); ?>)</h1>
	<?php if ( ! empty( $participant_csv_notice ) ) : ?>
		<?php echo $flzpu_ui->notice( $participant_csv_notice['message'], $participant_csv_notice['type'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escaped die Notice. ?>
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
							<input type="hidden" name="orderby" value="<?php echo esc_attr( $participant_orderby ); ?>" />
							<input type="hidden" name="order" value="<?php echo esc_attr( $participant_order ); ?>" />
							<?php if ( '' !== $participant_class_filter ) : ?>
								<input type="hidden" name="class_filter" value="<?php echo esc_attr( $participant_class_filter ); ?>" />
							<?php endif; ?>
							<?php if ( $participant_school_filter > 0 ) : ?>
								<input type="hidden" name="school_filter" value="<?php echo esc_attr( (string) $participant_school_filter ); ?>" />
							<?php endif; ?>
							<?php if ( '' !== $participant_status_filter ) : ?>
								<input type="hidden" name="status_filter" value="<?php echo esc_attr( $participant_status_filter ); ?>" />
							<?php endif; ?>
							<?php echo $flzpu_ui->input( 'text', array( 'name' => 'participant_search', 'label' => 'Teilnehmer nach Nachname filtern', 'value' => $participant_search, 'placeholder' => 'Nachname' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escaped die Komponente. ?>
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
								<input type="hidden" name="orderby" value="<?php echo esc_attr( $participant_orderby ); ?>" />
								<input type="hidden" name="order" value="<?php echo esc_attr( $participant_order ); ?>" />
								<?php if ( '' !== $participant_search ) : ?>
									<input type="hidden" name="participant_search" value="<?php echo esc_attr( $participant_search ); ?>" />
								<?php endif; ?>
								<?php if ( $participant_school_filter > 0 ) : ?>
									<input type="hidden" name="school_filter" value="<?php echo esc_attr( (string) $participant_school_filter ); ?>" />
								<?php endif; ?>
								<?php if ( '' !== $participant_status_filter ) : ?>
									<input type="hidden" name="status_filter" value="<?php echo esc_attr( $participant_status_filter ); ?>" />
								<?php endif; ?>
								<?php echo $flzpu_ui->field( array( 'type' => 'select', 'name' => 'class_filter', 'label' => 'Klasse filtern', 'value' => $participant_class_filter, 'options' => $participant_class_options ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escaped die Komponente. ?>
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
								<input type="hidden" name="orderby" value="<?php echo esc_attr( $participant_orderby ); ?>" />
								<input type="hidden" name="order" value="<?php echo esc_attr( $participant_order ); ?>" />
								<?php if ( '' !== $participant_search ) : ?>
									<input type="hidden" name="participant_search" value="<?php echo esc_attr( $participant_search ); ?>" />
								<?php endif; ?>
								<?php if ( '' !== $participant_class_filter ) : ?>
									<input type="hidden" name="class_filter" value="<?php echo esc_attr( $participant_class_filter ); ?>" />
								<?php endif; ?>
								<?php if ( '' !== $participant_status_filter ) : ?>
									<input type="hidden" name="status_filter" value="<?php echo esc_attr( $participant_status_filter ); ?>" />
								<?php endif; ?>
								<?php echo $flzpu_ui->field( array( 'type' => 'select', 'name' => 'school_filter', 'label' => 'Schule filtern', 'value' => (string) $participant_school_filter, 'options' => $participant_school_filter_options ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escaped die Komponente. ?>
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
								<input type="hidden" name="orderby" value="<?php echo esc_attr( $participant_orderby ); ?>" />
								<input type="hidden" name="order" value="<?php echo esc_attr( $participant_order ); ?>" />
								<?php if ( '' !== $participant_search ) : ?>
									<input type="hidden" name="participant_search" value="<?php echo esc_attr( $participant_search ); ?>" />
								<?php endif; ?>
								<?php if ( '' !== $participant_class_filter ) : ?>
									<input type="hidden" name="class_filter" value="<?php echo esc_attr( $participant_class_filter ); ?>" />
								<?php endif; ?>
								<?php if ( $participant_school_filter > 0 ) : ?>
									<input type="hidden" name="school_filter" value="<?php echo esc_attr( (string) $participant_school_filter ); ?>" />
								<?php endif; ?>
								<?php echo $flzpu_ui->field( array( 'type' => 'select', 'name' => 'status_filter', 'label' => 'Status filtern', 'value' => $participant_status_filter, 'options' => $participant_status_options ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escaped die Komponente. ?>
								<?php echo $flzpu_ui->button_filter( array( 'label' => 'Status filtern' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escaped die Komponente. ?>
							</form>
						</div>
					</th>
					<th>Aktionen</th>
				</tr>
			</thead>
			<tbody>
				<?php echo $flzpu_participant_row( $flzpu_new_participant ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escaped die Tabellenzeile. ?>
				<?php foreach ( $participants as $participant ) : ?>
					<?php echo $flzpu_participant_row( $participant ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escaped die Tabellenzeile. ?>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php if ( '' !== $participant_search || '' !== $participant_class_filter || $participant_school_filter > 0 || '' !== $participant_status_filter ) : ?>
			<p>
				<?php echo $flzpu_ui->button( array( 'href' => admin_url( 'admin.php?page=flzpu_participants' ), 'label' => 'Filter zurücksetzen', 'variant' => 'secondary' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escaped die Komponente. ?>
			</p>
		<?php endif; ?>
		<?php
		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escaped die CSV-Komponente inklusive URL und Labels.
		echo '<div class="flz-ui-card-grid flz-ui-card-grid--two-columns flzpu-csv-grid">';
		echo $flzpu_ui->csv_panel( array( 'title' => 'Teilnehmerliste CSV', 'description' => 'Vollständiger Snapshot ohne Aktivierungstoken. Die Datei wird zuerst geprüft und kann anschließend ohne erneute Auswahl importiert werden.', 'format' => 'Datensatz-ID; Nachname; Vorname; Klasse; E-Mail Eltern; Grundschule; Mittagessen; Status; Anmeldedatum; Bestätigt', 'format_description' => '<strong>Datensatz-ID</strong>: dauerhafte Kennung, bitte unverändert lassen. <strong>Mittagessen / Bestätigt</strong>: 1 = ja, 0 = nein. <strong>Status</strong>: pending oder active. <strong>Anmeldedatum</strong>: JJJJ-MM-TT HH:MM:SS. Neue unbestätigte Importe erhalten keinen Bestätigungslink und müssen bei Bedarf manuell bestätigt werden.', 'export' => array( 'href' => $participant_csv_export_url, 'label' => 'Teilnehmerliste herunterladen' ), 'upload' => array( 'nonce' => 'flzpu_admin_action', 'file_name' => 'participants-csv', 'file_id' => 'participants-csv', 'button_label' => 'Teilnehmenden-CSV prüfen', 'submit_name' => 'submit_csv' ) ) );
		if ( $participant_csv_stage_ready ) {
			echo $flzpu_ui->form_start( array( 'method' => 'post', 'nonce' => 'flzpu_admin_action', 'hidden' => array( 'confirm_participant_csv_import' => '1' ) ) );
			if ( ! empty( $participant_csv_notice['missing_participants'] ) && is_array( $participant_csv_notice['missing_participants'] ) ) {
				echo '<fieldset class="flzpu-participant-csv-deletions"><legend>Nicht in der CSV enthaltene Teilnehmende endgültig löschen</legend><p>Wählen Sie jede Person einzeln aus. Nicht ausgewählte Teilnehmende bleiben erhalten.</p>';
				foreach ( $participant_csv_notice['missing_participants'] as $missing_participant ) {
					echo $flzpu_ui->field( array( 'type' => 'checkbox', 'name' => 'delete_missing_participants[]', 'checkbox_value' => (string) $missing_participant['id'], 'label' => (string) $missing_participant['label'] . ': endgültig löschen.' ) );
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
