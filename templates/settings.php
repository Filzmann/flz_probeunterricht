<?php
defined( 'ABSPATH' ) || exit; $flzpu_ui = flzlib_ui(); ?>
<div class="wrap">
    <h1>Probeunterricht – Einstellungen</h1>
	<?php if ( ! empty( $flzpu_settings_notice ) ) : ?>
		<?php echo wp_kses($flzpu_ui->notice( $flzpu_settings_notice, 'success' ), flzlib_ui_components_kses_allowed_html()); ?>
	<?php endif; ?>
	<?php if ( null !== $flzpu_privacy_deleted ) : ?>
		<?php echo wp_kses($flzpu_ui->notice( sprintf( 'Abgelaufene Anmeldungen gelöscht: %d.', $flzpu_privacy_deleted ), 'success' ), flzlib_ui_components_kses_allowed_html()); ?>
	<?php endif; ?>
    <div class="flz-ui-panel">
        <h2>Grundeinstellungen</h2>
        <p class="description">Diese Werte steuern die verfügbaren Plätze für den Probeunterricht.</p>
		<?php echo wp_kses($flzpu_ui->form_start( array( 'method' => 'post', 'nonce' => 'flzpu_admin_action' ) ), flzlib_ui_components_kses_allowed_html()); ?>
        <table class="widefat striped flz-ui-admin-table">
            <tr>
                <th>Name</th>
                <th>Wert</th>
            </tr>
            <?php foreach ( $flzpu_settings as $flzpu_setting ) : ?>
				<?php $flzpu_setting_args = flzpu_setting_input_args( (string) $flzpu_setting->name, (string) $flzpu_setting->value ); ?>
                <tr>
	                    <td><?php echo esc_html( $flzpu_setting->name ); ?></td>
                    <td>
						<?php echo wp_kses($flzpu_ui->input( (string) $flzpu_setting_args['type'], array_merge( $flzpu_setting_args, array( 'name' => 'settings[' . $flzpu_setting->id . ']', 'label' => (string) $flzpu_setting->name, 'required' => true ) ) ), flzlib_ui_components_kses_allowed_html()); ?>
                    </td>

                </tr>
            <?php endforeach; ?>
        </table>
			<?php echo wp_kses($flzpu_ui->button_save( array( 'label' => 'Einstellungen speichern' ) ), flzlib_ui_components_kses_allowed_html()); ?>
		<?php echo wp_kses($flzpu_ui->form_end(), flzlib_ui_components_kses_allowed_html()); ?>
    </div>

	<div class="flz-ui-panel">
		<h2>Vorgemerkte Anmeldungen</h2>
		<p>Neue Anmeldungen sind vorgemerkt, bis der Link in der E-Mail bestätigt wurde. Die Freigabeautomatik ist standardmäßig ausgeschaltet.</p>
		<?php echo wp_kses($flzpu_ui->form_start( array( 'method' => 'post', 'nonce' => 'flzpu_admin_action' ) ), flzlib_ui_components_kses_allowed_html()); ?>
			<?php echo wp_kses($flzpu_ui->hidden( 'flzpu_unconfirmed_release_settings', '1' ), flzlib_ui_components_kses_allowed_html()); ?>
			<?php echo wp_kses($flzpu_ui->field( array( 'type' => 'checkbox', 'name' => 'flzpu_unconfirmed_release_enabled', 'label' => 'Vorgemerkte Anmeldungen automatisch freigeben', 'checked' => $flzpu_unconfirmed_release_enabled ) ), flzlib_ui_components_kses_allowed_html()); ?>
			<?php echo wp_kses($flzpu_ui->input( 'number', array( 'name' => 'flzpu_unconfirmed_release_hours', 'label' => 'Stunden bis zur Freigabe', 'value' => $flzpu_unconfirmed_release_hours, 'min' => 1, 'max' => 720, 'required' => true ) ), flzlib_ui_components_kses_allowed_html()); ?>
			<?php echo wp_kses($flzpu_ui->input( 'number', array( 'name' => 'flzpu_unconfirmed_warning_hours', 'label' => 'Warnung vor der Freigabe (Stunden)', 'value' => $flzpu_unconfirmed_warning_hours, 'min' => 0, 'max' => 719, 'required' => true ) ), flzlib_ui_components_kses_allowed_html()); ?>
			<?php echo wp_kses($flzpu_ui->button_save( array( 'label' => 'Vormerkungseinstellungen speichern' ) ), flzlib_ui_components_kses_allowed_html()); ?>
		<?php echo wp_kses($flzpu_ui->form_end(), flzlib_ui_components_kses_allowed_html()); ?>
	</div>

	<div class="flz-ui-panel">
		<h2>Datenschutz und Aufbewahrung</h2>
		<p>Automatische Löschung ist standardmäßig deaktiviert. Die vorgeschlagene Frist beträgt 24 Monate ab dem ursprünglichen Anmeldedatum.</p>
		<?php echo wp_kses($flzpu_ui->form_start( array( 'method' => 'post', 'nonce' => 'flzpu_admin_action' ) ), flzlib_ui_components_kses_allowed_html()); ?>
			<?php echo wp_kses($flzpu_ui->hidden( 'flzpu_privacy_settings', '1' ), flzlib_ui_components_kses_allowed_html()); ?>
			<?php echo wp_kses($flzpu_ui->field( array( 'type' => 'checkbox', 'name' => 'flzpu_retention_enabled', 'label' => 'Automatische Löschung aktivieren', 'checked' => $flzpu_retention_enabled ) ), flzlib_ui_components_kses_allowed_html()); ?>
			<?php echo wp_kses($flzpu_ui->input( 'number', array( 'name' => 'flzpu_retention_months', 'label' => 'Aufbewahrungsfrist in Monaten', 'value' => $flzpu_retention_months, 'min' => 1, 'max' => 120, 'required' => true ) ), flzlib_ui_components_kses_allowed_html()); ?>
			<?php echo wp_kses($flzpu_ui->button_save( array( 'label' => 'Aufbewahrungseinstellungen speichern' ) ), flzlib_ui_components_kses_allowed_html()); ?>
		<?php echo wp_kses($flzpu_ui->form_end(), flzlib_ui_components_kses_allowed_html()); ?>

		<?php echo wp_kses($flzpu_ui->form_start( array( 'method' => 'post', 'action' => admin_url( 'admin-post.php' ), 'nonce' => 'flzpu_delete_expired_participants', 'hidden' => array( 'action' => 'flzpu_delete_expired_participants' ) ) ), flzlib_ui_components_kses_allowed_html()); ?>
			<?php echo wp_kses($flzpu_ui->field( array( 'type' => 'checkbox', 'name' => 'confirm_delete_expired_participants', 'checkbox_value' => '1', 'label' => 'Ich bestätige die endgültige Löschung aller abgelaufenen Anmeldungen.', 'required' => true ) ), flzlib_ui_components_kses_allowed_html()); ?>
			<?php echo wp_kses($flzpu_ui->button_delete( array( 'label' => 'Jetzt abgelaufene Anmeldungen löschen', 'confirm' => 'Sollen alle Anmeldungen außerhalb der gewählten Aufbewahrungsfrist endgültig gelöscht werden?' ) ), flzlib_ui_components_kses_allowed_html()); ?>
		<?php echo wp_kses($flzpu_ui->form_end(), flzlib_ui_components_kses_allowed_html()); ?>
	</div>

    <div class="flz-ui-panel">
        <h2>Demo-Daten</h2>
        <p>Legt einige Beispielanmeldungen für den Probeunterricht an. Vorhandene Grundschulen werden bevorzugt genutzt; fehlen Schulen, werden Einträge aus der lokalen Grundschulliste ergänzt.</p>
        <p class="description">Vorhandene Demo-Anmeldungen werden wiederverwendet. Echte Daten werden nicht gelöscht.</p>
		<?php echo wp_kses($flzpu_ui->form_start( array( 'method' => 'post', 'nonce' => 'flzpu_admin_action' ) ), flzlib_ui_components_kses_allowed_html()); ?>
			<?php echo wp_kses($flzpu_ui->button_new( array( 'label' => 'Demo-Daten anlegen oder auffrischen', 'type' => 'submit', 'attrs' => array( 'name' => 'flzpu_install_demo', 'value' => '1' ) ) ), flzlib_ui_components_kses_allowed_html()); ?>
		<?php echo wp_kses($flzpu_ui->form_end(), flzlib_ui_components_kses_allowed_html()); ?>
    </div>
</div>
