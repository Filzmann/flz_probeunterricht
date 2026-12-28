<?php

declare(strict_types=1);

namespace flzlib_db_objects {
	define( 'ABSPATH', __DIR__ . '/' );
require_once __DIR__ . '/flzlib-stubs.php';


	final class FlzlibDbObjectsException extends \Exception {
		public static array $logged = array();

		public static function log_error( \Throwable $error, string $plugin, string $context ): void {
			self::$logged[] = $plugin . ':' . $context;
		}

		public static function operation( string $operation, string $plugin, \Throwable $previous ): self {
			return new self( $operation, 0, $previous );
		}
	}

	abstract class FlzlibKeyValueSetting extends FlzlibDbObject {
		public string $name;
		public string $value;
		public function __construct( array $data ) {
			if (method_exists(get_parent_class($this), '__construct')) {
				parent::__construct($data['id'] ?? null);
			}
			$this->name = $data['name'];
			$this->value = $data['value'];
		}
		public static function get_value_by_name( string $name ): string {
			$setting = static::get_by_fields(array('name' => function_exists('sanitize_text_field') ? sanitize_text_field($name) : $name));
			return $setting === null ? '' : (string) $setting->value;
		}
		protected function prepareDataForSaving(): array {
			return array('name' => $this->name, 'value' => $this->value);
		}
	}


	final class FlzlibDbTransaction {
		public static array $events = array();

		public static function run( callable $callback, string $operation ) {
			self::$events[] = 'transaction:' . $operation;
			return $callback();
		}
	}

	/**
	 * In-Memory-Fake der flzlib-Basisklasse: persistiert pro Klasse in einem
	 * Array-Store, damit die Fachklassen ohne Datenbank getestet werden.
	 */
	class FlzlibDbObject {
		public static array $stores = array();
		public static int $next_id = 1;
		protected static bool $in_after_create = false;

		public ?int $id = null;

		public function __construct( $id = null ) {
			if ( null !== $id && isset( self::$stores[ static::class ][ (int) $id ] ) ) {
				$stored = self::$stores[ static::class ][ (int) $id ];
				foreach ( get_object_vars( $stored ) as $key => $value ) {
					$this->$key = $value;
				}
			}
		}

		public static function reset_store(): void {
			self::$stores = array();
			self::$next_id = 1;
		}

		public function save(): void {
			$data = $this->prepareDataForSaving();
			$is_insert = empty( $this->id );
			if ( $is_insert && ! self::$in_after_create ) {
				self::$in_after_create = true;
				try {
					static::afterCreate();
				} finally {
					self::$in_after_create = false;
				}
				$this->id = self::$next_id++;
			} elseif ( $is_insert ) {
				$this->id = self::$next_id++;
			}
			self::$stores[ static::class ][ $this->id ] = $this;
		}

		protected function prepareDataForSaving(): array {
			return array();
		}

		protected static function afterCreate(): void {}

		public static function table_name(): string {
			return 'wp_flzpu_' . strtolower( (string) preg_replace( '/^Flzpu/', '', static::class ) ) . 's';
		}

		protected static function query_models( string $sql, array $params, string $operation ): array {
			$models = array_values( self::$stores[ static::class ] ?? array() );
			if ( str_contains( $sql, 'name = %s' ) && isset( $params[0] ) ) {
				$models = array_values( array_filter( $models, static fn( $m ) => ( $m->name ?? null ) === $params[0] ) );
			}
			if ( str_contains( $sql, 'id = %d' ) && isset( $params[0] ) ) {
				$models = array_values( array_filter( $models, static fn( $m ) => (int) $m->id === (int) $params[0] ) );
			}
			return $models;
		}

		public static function get_by_fields( array $fields ): ?object {
			foreach ( self::$stores[ static::class ] ?? array() as $model ) {
				$match = true;
				foreach ( $fields as $key => $value ) {
					if ( ( $model->$key ?? null ) !== $value ) {
						$match = false;
						break;
					}
				}
				if ( $match ) {
					return $model;
				}
			}
			return null;
		}

		public static function count_by(): int {
			return count( self::$stores[ static::class ] ?? array() );
		}

		public static function get_all_by( string $order_by = '' ): array {
			return array_values( self::$stores[ static::class ] ?? array() );
		}
	}
}

namespace {
	// Test-Exceptions werden ausschließlich von der CLI ausgewertet.
	// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped

	if ( ! defined( 'HOUR_IN_SECONDS' ) ) {
		define( 'HOUR_IN_SECONDS', 3600 );
	}

	class FlzlibPerson extends \flzlib_db_objects\FlzlibDbObject {
		public string|null $name;
		public string|null $firstName;
		public string|null $email;

		public function __construct( array $data = array() ) {
			parent::__construct( $data['id'] ?? null );
			$this->name      = $data['name'] ?? null;
			$this->firstName = $data['firstName'] ?? null;
			$this->email     = $data['email'] ?? null;
		}
	}

	final class FlzpuRegistrationService {
		public static array $resets = array();

		public static function reset( int $new_available_seats = 8 ): void {
			self::$resets[] = $new_available_seats;
		}
	}

	final class FlzpuModelUiStub {
		public function notice( string $message, string $type ): string {
			return '<div class="notice notice-' . $type . '">' . $message . '</div>';
		}
	}

	final class FlzpuModelState {
		public static bool $wp_mail_result = true;
		public static array $mails = array();
	}

	function flzlib_ui(): FlzpuModelUiStub {
		return new FlzpuModelUiStub();
	}

	function sanitize_text_field( string $value ): string {
		return trim( $value );
	}

	function wp_generate_uuid4(): string {
		return 'uuid-' . \flzlib_db_objects\FlzlibDbObject::$next_id;
	}

	function wp_generate_password( int $length, bool $special_chars, bool $extra_special_chars ): string {
		return str_repeat( 'x', $length );
	}

	function add_query_arg( array $args, string $url ): string {
		return $url . '?' . http_build_query( $args );
	}

	function home_url( string $path = '' ): string {
		return 'https://example.test' . $path;
	}

	function wp_mail( string $to, string $subject, string $message ): bool {
		FlzpuModelState::$mails[] = array( $to, $subject, $message );
		return FlzpuModelState::$wp_mail_result;
	}

	function flzpu_unconfirmed_release_hours(): int {
		return 48;
	}

	require dirname( __DIR__ ) . '/error-handling.php';
	require dirname( __DIR__ ) . '/classes/FlzpuSchool.php';
	require dirname( __DIR__ ) . '/classes/FlzpuSetting.php';
	require dirname( __DIR__ ) . '/classes/FlzpuParticipant.php';

	// --- FlzpuSchool: Anlegen seedet die Beispielschulen ---
	$first_school = new FlzpuSchool( array( 'name' => 'Testschule', 'available_seats' => 8 ) );
	if ( 8 !== $first_school->capacity ) {
		throw new RuntimeException( 'Kapazität muss aus available_seats vorbelegt werden.' );
	}
	$first_school->save();
	if ( 1 + count( FlzpuSchool::example_schools ) !== FlzpuSchool::count_by() ) {
		throw new RuntimeException( 'afterCreate muss genau die Beispielschulen seeden.' );
	}
	if ( ! FlzpuSchool::get_by_name( 'Testschule' ) instanceof FlzpuSchool ) {
		throw new RuntimeException( 'get_by_name muss die gespeicherte Schule finden.' );
	}
	if ( FlzpuSchool::get_by_name( 'Unbekannt' ) !== null ) {
		throw new RuntimeException( 'get_by_name darf bei unbekanntem Namen null liefern.' );
	}

	// --- FlzpuSchool: claim_seat / release_seat ---
	$first_school->claim_seat();
	if ( 7 !== $first_school->available_seats ) {
		throw new RuntimeException( 'claim_seat muss die freien Plätze um 1 senken.' );
	}
	$first_school->release_seat();
	if ( 8 !== $first_school->available_seats ) {
		throw new RuntimeException( 'release_seat muss die freien Plätze um 1 erhöhen.' );
	}
	if ( FlzpuSchool::get_by_id_for_update( $first_school->id ) === null ) {
		throw new RuntimeException( 'get_by_id_for_update muss die Schule liefern.' );
	}

	// --- Deny: claim_seat ohne freien Platz ---
	$full_school = new FlzpuSchool( array( 'name' => 'Volle Schule', 'available_seats' => 0, 'capacity' => 0 ) );
	$flzpu_denied = false;
	try {
		$full_school->claim_seat();
	} catch ( UnexpectedValueException $error ) {
		$flzpu_denied = true;
	}
	if ( ! $flzpu_denied ) {
		throw new RuntimeException( 'claim_seat muss bei 0 freien Plätzen eine Exception werfen.' );
	}

	// --- FlzpuSetting: Defaults seeden, Werte lesen, Kapazität sperren ---
	$setting = new FlzpuSetting( array( 'name' => 'Eigenes', 'value' => '5' ) );
	$setting->save();
	if ( '180' !== FlzpuSetting::get_value_by_name( 'MaxTeilnehmerGesamt' ) || '8' !== FlzpuSetting::get_value_by_name( 'MaxTeilnehmerProSchule' ) ) {
		throw new RuntimeException( 'afterCreate muss die Standard-Settings anlegen.' );
	}
	if ( '' !== FlzpuSetting::get_value_by_name( 'Unbekannt' ) ) {
		throw new RuntimeException( 'get_value_by_name muss bei unbekanntem Namen leer liefern.' );
	}
	if ( 180 !== FlzpuSetting::lock_capacity_limit() ) {
		throw new RuntimeException( 'lock_capacity_limit muss den Wert der Gesamtkapazität liefern.' );
	}

	// --- Deny: lock_capacity_limit ohne konfigurierte Kapazität ---
	\flzlib_db_objects\FlzlibDbObject::reset_store();
	$flzpu_denied = false;
	try {
		FlzpuSetting::lock_capacity_limit();
	} catch ( UnexpectedValueException $error ) {
		$flzpu_denied = true;
	}
	if ( ! $flzpu_denied ) {
		throw new RuntimeException( 'lock_capacity_limit muss ohne Setting eine Exception werfen.' );
	}

	// --- FlzpuParticipant: Defaults, Aktivierungslink, activate ---
	\flzlib_db_objects\FlzlibDbObject::reset_store();
	$school = new FlzpuSchool( array( 'name' => 'Aktive Schule', 'available_seats' => 5, 'capacity' => 5 ) );
	$school->save();
	\flzlib_db_objects\FlzlibDbObject::$stores[ FlzpuSchool::class ] = array( $school->id => $school );

	$participant = new FlzpuParticipant(
		array(
			'name'      => 'Mia', 'firstName' => 'Mia', 'email' => 'mia@example.test',
			'class' => '6a', 'lunch' => true, 'school' => $school,
		)
	);
	if ( 'pending' !== $participant->status || true !== $participant->isConfirmed ) {
		throw new RuntimeException( 'Participant-Defaults (status=pending, isConfirmed=true) stimmen nicht.' );
	}
	$participant->save();

	$link = $participant->generate_activation_link();
	if ( ! str_contains( $link, 'flzpu_activate=1' ) || ! str_contains( $link, 'token=' ) ) {
		throw new RuntimeException( 'Der Aktivierungslink muss Aktion, ID und Token enthalten.' );
	}
	if ( null === $participant->activationExpiration || strtotime( $participant->activationExpiration ) < time() ) {
		throw new RuntimeException( 'Die Aktivierung muss ein Ablaufdatum in der Zukunft setzen.' );
	}

	// --- Allow: activate mit gültigem Token ---
	$notice = $participant->activate( $participant->activationToken );
	if ( ! str_contains( $notice, 'aktiviert' ) || true !== $participant->isConfirmed || 'active' !== $participant->status || null !== $participant->activationToken ) {
		throw new RuntimeException( 'activate() muss mit gültigem Token den Teilnehmer aktivieren und den Token löschen.' );
	}

	// --- Deny: activate mit falschem Token ---
	$participant2 = new FlzpuParticipant(
		array(
			'name' => 'Noah', 'firstName' => 'Noah', 'email' => 'noah@example.test',
			'school' => $school, 'activationToken' => 'geheim', 'activationExpiration' => gmdate( 'Y-m-d H:i:s', time() + 3600 ),
		)
	);
	$notice = $participant2->activate( 'falsch' );
	if ( ! str_contains( $notice, 'Fehler' ) || 'pending' !== $participant2->status ) {
		throw new RuntimeException( 'activate() muss bei falschem Token einen Fehler melden und den Status unverändert lassen.' );
	}

	// --- Deny: activate mit abgelaufenem Link ---
	$participant3 = new FlzpuParticipant(
		array(
			'name' => 'Lea', 'firstName' => 'Lea', 'email' => 'lea@example.test',
			'school' => $school, 'activationToken' => 'geheim2', 'activationExpiration' => gmdate( 'Y-m-d H:i:s', time() - 3600 ),
		)
	);
	$notice = $participant3->activate( 'geheim2' );
	if ( ! str_contains( $notice, 'Fehler' ) ) {
		throw new RuntimeException( 'activate() muss bei abgelaufenem Link einen Fehler melden.' );
	}

	// --- send_activation_email: Allow und Deny ---
	$participant->send_activation_email();
	if ( 1 !== count( FlzpuModelState::$mails ) || ! str_contains( FlzpuModelState::$mails[0][2], 'flzpu_activate=1' ) ) {
		throw new RuntimeException( 'send_activation_email muss die E-Mail mit Aktivierungslink versenden.' );
	}
	FlzpuModelState::$wp_mail_result = false;
	$flzpu_denied = false;
	try {
		$participant->send_activation_email();
	} catch ( flzlib_db_objects\FlzlibDbObjectsException $error ) {
		$flzpu_denied = true;
	}
	if ( ! $flzpu_denied ) {
		throw new RuntimeException( 'send_activation_email muss bei wp_mail-Fehler eine Operation-Exception werfen.' );
	}

	// --- reset delegiert an den Registration-Service ---
	FlzpuParticipant::reset( 12 );
	if ( array( 12 ) !== FlzpuRegistrationService::$resets ) {
		throw new RuntimeException( 'reset() muss an FlzpuRegistrationService::reset delegieren.' );
	}

	echo "OK: flz_probeunterricht model classes smoke test\n";
}
