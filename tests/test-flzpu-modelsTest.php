<?php

namespace {

	class PuFakeWpdb {
		public string $prefix = 'wp_';
		public string $last_error = '';
		public int $insert_id = 0;
		/** @var array<int,array{op:string,table:string,data:array,where:array}> */
		public array $writes = array();
		public array $queries = array();

		public function query( $sql ) {
			$this->queries[] = (string) $sql;
			return 1;
		}
		public function prepare( $query, ...$args ) {
			if ( count( $args ) === 1 && is_array( $args[0] ) ) {
				$args = $args[0];
			}
			foreach ( $args as $arg ) {
				$query = preg_replace( '/%[sdf]/', "'" . $arg . "'", (string) $query, 1 );
			}
			return $query;
		}
		public function get_results( $query ) {
			$this->queries[] = (string) $query;
			return array();
		}
		public function get_var( $query ) {
			return null;
		}
		public function get_row( $query ) {
			return null;
		}
		public function insert( $table, $data, $format = null ) {
			$this->writes[] = array( 'op' => 'insert', 'table' => (string) $table, 'data' => $data, 'where' => array() );
			$this->insert_id = 50;
			return 1;
		}
		public function update( $table, $data, $where, $format = null, $where_format = null ) {
			$this->writes[] = array( 'op' => 'update', 'table' => (string) $table, 'data' => $data, 'where' => $where );
			return 1;
		}
	}

	class FlzpuModelsTest extends \PHPUnit\Framework\TestCase {

		private PuFakeWpdb $wpdb_fake;

		protected function setUp(): void {
			parent::setUp();
			$this->wpdb_fake = new PuFakeWpdb();
			$GLOBALS['wpdb'] = $this->wpdb_fake;
		}

		protected function tearDown(): void {
			unset( $GLOBALS['wpdb'] );
			parent::tearDown();
		}

		private function school( ?int $seats = 3 ): \FlzpuSchool {
			return new \FlzpuSchool( array(
				'id' => 1, 'name' => 'Testschule', 'available_seats' => $seats, 'capacity' => 8,
			) );
		}

		public function testSchoolClaimSeatAllow() {
			$school = $this->school( 3 );
			$school->claim_seat();
			$this->assertSame( 2, $school->available_seats );
			$this->assertCount( 1, $this->wpdb_fake->writes );
			$this->assertSame( 'update', $this->wpdb_fake->writes[0]['op'] );
		}

		public function testSchoolClaimSeatDenyWhenFull() {
			foreach ( array( 0, null ) as $seats ) {
				$school = $this->school( $seats );
				try {
					$school->claim_seat();
					$this->fail( 'claim_seat ohne freien Platz muss werfen (seats=' . var_export( $seats, true ) . ').' );
				} catch ( \UnexpectedValueException $e ) {
					$this->assertStringContainsString( 'kein freier Platz', $e->getMessage() );
				}
			}
			$this->assertSame( array(), $this->wpdb_fake->writes );
		}

		public function testSchoolReleaseSeat() {
			$school = $this->school( 3 );
			$school->release_seat();
			$this->assertSame( 4, $school->available_seats );
			$this->assertCount( 1, $this->wpdb_fake->writes );
		}

		public function testParticipantDefaults() {
			$p = new \FlzpuParticipant( array(
				'name' => 'Kind', 'firstName' => 'Klara', 'email' => 'k@example.org',
				'class' => '5a', 'lunch' => true, 'school' => $this->school(),
			) );
			$this->assertSame( 'pending', $p->status );
			$this->assertTrue( $p->isConfirmed );
			$this->assertNull( $p->activationToken );

			$empty = new \FlzpuParticipant( array() );
			$this->assertSame( 'pending', $empty->status );
		}

		public function testParticipantActivateAllow() {
			$p = new \FlzpuParticipant( array(
				'id' => 9, 'name' => 'Kind', 'firstName' => 'Klara', 'email' => 'k@example.org',
				'school' => $this->school(),
				'status' => 'pending', 'isConfirmed' => false,
				'activationToken' => 'tok',
				'activationExpiration' => gmdate( 'Y-m-d H:i:s', time() + 3600 ),
			) );
			$result = $p->activate( 'tok' );
			$this->assertStringContainsString( 'aktiviert', $result );
			$this->assertSame( 'active', $p->status );
			$this->assertTrue( $p->isConfirmed );
			$this->assertNull( $p->activationToken );
			$this->assertCount( 1, $this->wpdb_fake->writes );
		}

		public function testParticipantActivateDeny() {
			$mk = function () {
				return new \FlzpuParticipant( array(
					'id' => 9, 'name' => 'Kind', 'firstName' => 'Klara', 'email' => 'k@example.org',
					'school' => $this->school(),
					'status' => 'pending', 'isConfirmed' => false,
					'activationToken' => 'tok',
					'activationExpiration' => gmdate( 'Y-m-d H:i:s', time() + 3600 ),
				) );
			};

			// falscher Token
			$p = $mk();
			$this->assertStringContainsString( 'Fehler', $p->activate( 'falsch' ) );
			$this->assertSame( 'pending', $p->status );

			// abgelaufener Token
			$p2 = new \FlzpuParticipant( array(
				'id' => 9, 'name' => 'Kind', 'firstName' => 'Klara', 'email' => 'k@example.org',
				'school' => $this->school(), 'status' => 'pending', 'isConfirmed' => false,
				'activationToken' => 'tok',
				'activationExpiration' => gmdate( 'Y-m-d H:i:s', time() - 10 ),
			) );
			$this->assertStringContainsString( 'Fehler', $p2->activate( 'tok' ) );

			// nicht-string Token
			$p3 = $mk();
			$this->assertStringContainsString( 'Fehler', $p3->activate( null ) );

			// kein Schreibzugriff in allen Deny-Fällen
			$this->assertSame( array(), $this->wpdb_fake->writes );
		}
	}
}
