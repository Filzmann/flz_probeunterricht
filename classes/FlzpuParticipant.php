<?php
defined( 'ABSPATH' ) || exit;

// Exception-Texte sind interne Logdaten; HTML-Escaping erfolgt erst an der UI-Grenze.
// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped

class FlzpuParticipant extends FlzlibPerson{
	
	public int|null $id;
	public string|null $class;
	public bool|null $lunch;
	public FlzpuSchool|null $school;
	public string|null $status;
	public string|null $activationExpiration;
	public string|null $activationToken;
	public string|null $activationWarningSentAt;
	public bool $isConfirmed;
	public string|null $created_at;
	public string|null $updated_at;
	public string|null $record_uuid;

	public function __construct(array $data	) {
		parent::__construct($data);
		$this->class     = $data['class']??null;
		$this->lunch     = $data['lunch']??null;
		$this->school    = $data['school']??null;
		$this->status    = $data['status']??'pending';
		$this->activationExpiration = $data['activationExpiration']??null;
		$this->activationToken      = $data['activationToken']??null;
		$this->activationWarningSentAt = $data['activationWarningSentAt'] ?? null;
		$this->isConfirmed = isset($data['isConfirmed']) ? (bool) $data['isConfirmed'] : true;
		$this->created_at           = $data['created_at'] ?? null;
		$this->updated_at           = $data['updated_at'] ?? null;
		$this->record_uuid = $data['record_uuid'] ?? null;
	}
	protected function prepareDataForSaving(): array {
		$this->record_uuid ??= wp_generate_uuid4();
		return [
			'name' => $this->name,
			'firstName' => $this->firstName,
			'email' => $this->email,
			'class' => $this->class,
			'lunch' => $this->lunch,
			'school_id' => $this->school->id,
			'status'=> $this->status,
			'activationExpiration' => $this->activationExpiration,
			'activationToken' => $this->activationToken,
			'activationWarningSentAt' => $this->activationWarningSentAt,
			'isConfirmed' => $this->isConfirmed ? 1 : 0,
			'created_at' => $this->created_at,
			'updated_at' => $this->updated_at,
			'record_uuid' => $this->record_uuid,
		];
	}

	protected static function get_table_schema(): string {
		return "(
			id INT(11) NOT NULL AUTO_INCREMENT,
	        name VARCHAR(255) NULL,
	        firstName VARCHAR(255) NULL,
	        class VARCHAR(255) NULL,
	        lunch BOOLEAN NULL,
	        email VARCHAR(255) NULL,
	        school_id INT(11) NULL,
	        status VARCHAR(25) DEFAULT 'pending',
	        activationExpiration TIMESTAMP,
	        activationToken VARCHAR(255) NULL,
	        activationWarningSentAt DATETIME NULL,
	        isConfirmed tinyint(1) NOT NULL DEFAULT 1,
	        created_at DATETIME NULL,
	        updated_at DATETIME NULL,
			record_uuid char(36) NULL,
	        PRIMARY KEY (id),
			UNIQUE KEY record_uuid (record_uuid)
        )
        ";
	}

	public static function get_by_id_for_update(int $id): ?self {
		$sql = 'SELECT * FROM ' . static::table_name() . ' WHERE id = %d FOR UPDATE';
		$models = static::query_models($sql, array($id), 'Sperren eines Probeunterrichtsteilnehmenden');

		return $models[0] ?? null;
	}

	/** @return array<int,self> */
	public static function find_expired(string $cutoff): array {
		$sql = 'SELECT * FROM ' . static::table_name()
			. ' WHERE created_at IS NOT NULL AND created_at < %s ORDER BY id ASC';

		return static::query_models($sql, array($cutoff), 'Laden abgelaufener Probeunterrichtsanmeldungen');
	}

	/** @return array<int,self> */
	public static function find_pending_expiring_between(string $start, string $end): array {
		$sql = 'SELECT * FROM ' . static::table_name() . ' WHERE isConfirmed = 0 AND activationWarningSentAt IS NULL AND activationExpiration > %s AND activationExpiration <= %s ORDER BY id ASC';
		return static::query_models($sql, array($start, $end), 'Laden vorgemerkter Probeunterrichtsanmeldungen zur Warnung');
	}

	/** @return array<int,self> */
	public static function find_pending_expired(string $now): array {
		$sql = 'SELECT * FROM ' . static::table_name() . ' WHERE isConfirmed = 0 AND activationExpiration <= %s ORDER BY id ASC';
		return static::query_models($sql, array($now), 'Laden abgelaufener Probeunterrichtsvormerkungen');
	}

	public static function reset( int $new_available_seats = 8 ): void {
		FlzpuRegistrationService::reset($new_available_seats);
	}

	public function generate_activation_link(): string {
		$this->activationToken = wp_generate_password( 48, false, false );

		// Speichere den Token und das Ablaufdatum in der Datenbank
		$release_hours = function_exists('flzpu_unconfirmed_release_hours') ? flzpu_unconfirmed_release_hours() : 48;
		$hour_seconds = defined('HOUR_IN_SECONDS') ? HOUR_IN_SECONDS : 3600;
		$this->activationExpiration = gmdate( 'Y-m-d H:i:s', time() + $release_hours * $hour_seconds );
		$this->activationWarningSentAt = null;
		$this->save();

		// Baue den Aktivierungslink
		return add_query_arg(
			array(
				'flzpu_activate' => '1',
				'id' => $this->id,
				'token' => $this->activationToken,
			),
			home_url( '/' )
		);
	}

	function send_activation_email(): void {
		$activation_link = $this->generate_activation_link();
		// E-Mail-Inhalt erstellen
		$subject = 'Probeunterricht am Tagore Gymnasium';
		$message = 'Bitte klicken Sie auf den folgenden Link, um die Teilnahme am Probeunterricht zu bestätigen: <br /> ' . $activation_link;

		// E-Mail versenden
		if ( ! wp_mail( $this->email, $subject, $message ) ) {
			throw flzpu_operation_error(
				new RuntimeException( 'wp_mail() hat die Aktivierungs-E-Mail nicht angenommen.' ),
				'Senden der Aktivierungs-E-Mail für Teilnehmer-ID ' . (string) $this->id
			);
		}
	}

	public function activate( $token ): string {
		$expires_at = strtotime( (string) $this->activationExpiration );
		$token_valid = is_string( $token )
			&& $this->activationToken !== null
			&& hash_equals( $this->activationToken, $token );
		if ( $token_valid && $expires_at !== false && $expires_at >= time() ) {
			$this->status = 'active';
			$this->isConfirmed = true;
			$this->activationToken = null;
			$this->activationExpiration = null;
			$this->activationWarningSentAt = null;
			$this->save();

			return flzlib_ui()->notice( 'Der Teilnehmer wurde aktiviert. Sie können das Fenster jetzt schließen!', 'success' );
		} else {
			return flzlib_ui()->notice( 'Fehler bei der Aktivierung. Bitte Link nochmal testen oder Teilnehmer erneut registrieren.', 'error' );
		}
	}

}
