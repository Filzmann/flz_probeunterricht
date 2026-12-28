<?php

declare(strict_types=1);

namespace flzlib_db_objects {
	define( 'ABSPATH', __DIR__ . '/' );
	final class FlzlibDbTransaction {
		public static array $events = array();

		public static function run( callable $callback, string $operation ) {
			self::$events[] = 'transaction:' . $operation;
			return $callback();
		}
	}
}

namespace {
	// Test-Exceptions werden ausschließlich von der CLI ausgewertet.
	// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped

	final class FlzpuSetting {
		public static int $maximum = 100;

		public static function lock_capacity_limit(): int {
			return self::$maximum;
		}
	}

	final class FlzpuSchool {
		public static array $schools = array();
		public static array $lock_order = array();
		public int $id;
		public int $capacity = 10;
		public int $available_seats;

		public function __construct( int $id, int $available_seats ) {
			$this->id = $id;
			$this->available_seats = $available_seats;
			self::$schools[ $id ] = $this;
		}

		public static function get_by_id_for_update( int $id ): ?self {
			self::$lock_order[] = $id;
			return self::$schools[ $id ] ?? null;
		}

		public static function get_all_by(): array {
			return array_values( self::$schools );
		}

		public function claim_seat(): void {
			if ( $this->available_seats <= 0 ) {
				throw new UnexpectedValueException( 'Kein Schulplatz verfügbar.' );
			}
			--$this->available_seats;
		}

		public function release_seat(): void {
			++$this->available_seats;
		}

		public function save(): int {
			return 1;
		}
	}

	final class FlzpuParticipant {
		public static array $records = array();
		public ?int $id = null;
		public ?FlzpuSchool $school = null;
		public string $name = '';
		public string $firstName = '';
		public string $email = '';
		public string $class = '';
		public bool $lunch = false;
		public string $updated_at = '';

		public function __construct( array $data = array() ) {
			foreach ( $data as $key => $value ) {
				$this->{$key} = $value;
			}
		}

		public static function count_by(): int {
			return count( self::$records );
		}

		public static function get_by_id_for_update( int $id ): ?self {
			return self::$records[ $id ] ?? null;
		}

		public static function get_all_by(): array {
			return array_values( self::$records );
		}

		public function save(): int {
			$this->id ??= count( self::$records ) + 1;
			self::$records[ $this->id ] = $this;
			return 1;
		}

		public function delete(): int {
			unset( self::$records[ $this->id ] );
			return 1;
		}
	}

	function is_email( string $email ): bool {
		return false !== filter_var( $email, FILTER_VALIDATE_EMAIL );
	}

	require dirname( __DIR__ ) . '/includes/class-flz-pu-registration-service.php';

	function valid_registration( int $school_id ): array {
		return array(
			'name'      => 'Beispiel',
			'firstName' => 'Mia',
			'email'     => 'mia@example.test',
			'class'     => '6a',
			'lunch'     => false,
			'school_id' => $school_id,
		);
	}

	$school_a = new FlzpuSchool( 3, 5 );
	$school_b = new FlzpuSchool( 9, 5 );

	// Deny: fehlendes Pflichtfeld.
	$missing = valid_registration( 3 );
	unset( $missing['email'] );
	try {
		FlzpuRegistrationService::register( $missing );
		throw new RuntimeException( 'Eine Anmeldung ohne E-Mail wurde akzeptiert.' );
	} catch ( UnexpectedValueException $error ) {
		// Erwarteter Deny-Fall.
	}

	// Deny: ungültige E-Mail-Adresse.
	$bad_mail = valid_registration( 3 );
	$bad_mail['email'] = 'keine-mail';
	try {
		FlzpuRegistrationService::register( $bad_mail );
		throw new RuntimeException( 'Eine Anmeldung mit ungültiger E-Mail wurde akzeptiert.' );
	} catch ( UnexpectedValueException $error ) {
		// Erwarteter Deny-Fall.
	}

	// Deny: ungültige Schul-ID.
	$bad_school = valid_registration( 0 );
	try {
		FlzpuRegistrationService::register( $bad_school );
		throw new RuntimeException( 'Eine Anmeldung mit ungültiger Schul-ID wurde akzeptiert.' );
	} catch ( UnexpectedValueException $error ) {
		// Erwarteter Deny-Fall.
	}

	// Deny: unerlaubte Zeichen in der Klassenangabe.
	$bad_class = valid_registration( 3 );
	$bad_class['class'] = '6a<script>';
	try {
		FlzpuRegistrationService::register( $bad_class );
		throw new RuntimeException( 'Eine Anmeldung mit unerlaubten Zeichen in der Klasse wurde akzeptiert.' );
	} catch ( UnexpectedValueException $error ) {
		// Erwarteter Deny-Fall.
	}

	// Deny: unbekannte Grundschule (nach bestandener Feldprüfung).
	try {
		FlzpuRegistrationService::register( valid_registration( 99 ) );
		throw new RuntimeException( 'Eine Anmeldung mit unbekannter Grundschule wurde akzeptiert.' );
	} catch ( UnexpectedValueException $error ) {
		// Erwarteter Deny-Fall.
	}
	if ( 0 !== count( FlzpuParticipant::$records ) || 5 !== $school_a->available_seats ) {
		throw new RuntimeException( 'Ein abgewiesener Registrierungsversuch hatte eine verbotene Nebenwirkung.' );
	}

	// Allow: gültige Anmeldung.
	$participant = FlzpuRegistrationService::register( valid_registration( 3 ) );
	if ( 1 !== count( FlzpuParticipant::$records ) || 4 !== $school_a->available_seats ) {
		throw new RuntimeException( 'Die gültige Anmeldung buchte keinen Platz.' );
	}

	// Allow: Schulwechsel bucht den Platz um (neue Schule -1, alte +1).
	FlzpuSchool::$lock_order = array();
	FlzpuRegistrationService::update(
		$participant,
		valid_registration( 9 ) + array( 'name' => 'Umbuchung' )
	);
	if ( 5 !== $school_a->available_seats || 4 !== $school_b->available_seats ) {
		throw new RuntimeException( 'Der Schulwechsel hat die Platzbilanz nicht umgebucht.' );
	}
	if ( 9 !== (int) $participant->school->id ) {
		throw new RuntimeException( 'Der Teilnehmer wurde nicht der neuen Schule zugeordnet.' );
	}
	// Beide Schulen müssen in aufsteigender ID-Reihenfolge gesperrt werden (Deadlock-Schutz).
	$locks = array_values( array_intersect( FlzpuSchool::$lock_order, array( 3, 9 ) ) );
	if ( array( 3, 9 ) !== $locks ) {
		throw new RuntimeException( 'Die Schulen wurden nicht in sortierter Reihenfolge gesperrt (Deadlock-Schutz verletzt).' );
	}

	// Deny: Schulwechsel auf unbekannte Schule ohne Nebenwirkung.
	try {
		FlzpuRegistrationService::update( $participant, valid_registration( 99 ) );
		throw new RuntimeException( 'Ein Schulwechsel auf eine unbekannte Schule wurde akzeptiert.' );
	} catch ( UnexpectedValueException $error ) {
		// Erwarteter Deny-Fall.
	}
	if ( 5 !== $school_a->available_seats || 4 !== $school_b->available_seats || 9 !== (int) $participant->school->id ) {
		throw new RuntimeException( 'Der abgewiesene Schulwechsel hatte eine verbotene Nebenwirkung.' );
	}

	// Allow: Update ohne Schulwechsel verändert die Platzbilanz nicht.
	$class_update = valid_registration( 9 );
	$class_update['class'] = '6b';
	FlzpuRegistrationService::update( $participant, $class_update );
	if ( 5 !== $school_a->available_seats || 4 !== $school_b->available_seats || '6b' !== $participant->class ) {
		throw new RuntimeException( 'Ein Update ohne Schulwechsel veränderte die Platzbilanz oder die Daten falsch.' );
	}

	// Deny: Update/Löschen eines unbekannten Teilnehmers ohne Nebenwirkung.
	$ghost = new FlzpuParticipant( array( 'id' => 12345 ) );
	try {
		FlzpuRegistrationService::update( $ghost, valid_registration( 3 ) );
		throw new RuntimeException( 'Ein Update eines unbekannten Teilnehmers wurde akzeptiert.' );
	} catch ( UnexpectedValueException $error ) {
		// Erwarteter Deny-Fall.
	}
	try {
		FlzpuRegistrationService::delete( $ghost );
		throw new RuntimeException( 'Ein Löschen eines unbekannten Teilnehmers wurde akzeptiert.' );
	} catch ( UnexpectedValueException $error ) {
		// Erwarteter Deny-Fall.
	}
	if ( 1 !== count( FlzpuParticipant::$records ) || 4 !== $school_b->available_seats ) {
		throw new RuntimeException( 'Ein abgewiesener Update-/Löschvorgang hatte eine verbotene Nebenwirkung.' );
	}

	echo "OK: flz_probeunterricht registration validation and school change smoke test\n";
}
