<?php
/**
 * Tests for the enquiry validation logic (pure function, no DB).
 *
 * @package UnitMap
 */

use PHPUnit\Framework\TestCase;

use function UnitMap\validate_enquiry;
use function UnitMap\is_valid_email;

final class EnquiryTest extends TestCase {

	private function base() {
		return array(
			'name'    => 'Jane Renter',
			'email'   => 'jane@example.com',
			'message' => 'I would like to tour this unit next week please.',
			'unit'    => 102,
		);
	}

	public function test_valid_payload_passes() {
		$r = validate_enquiry( $this->base() );
		$this->assertTrue( $r['valid'] );
		$this->assertSame( array(), $r['errors'] );
		$this->assertSame( 102, $r['data']['unit'] );
	}

	public function test_missing_name_fails() {
		$in = $this->base();
		$in['name'] = '   ';
		$r = validate_enquiry( $in );
		$this->assertFalse( $r['valid'] );
		$this->assertArrayHasKey( 'name', $r['errors'] );
	}

	public function test_invalid_email_fails() {
		$in = $this->base();
		$in['email'] = 'not-an-email';
		$r = validate_enquiry( $in );
		$this->assertFalse( $r['valid'] );
		$this->assertArrayHasKey( 'email', $r['errors'] );
	}

	public function test_missing_email_fails() {
		$in = $this->base();
		$in['email'] = '';
		$r = validate_enquiry( $in );
		$this->assertArrayHasKey( 'email', $r['errors'] );
	}

	public function test_short_message_fails() {
		$in = $this->base();
		$in['message'] = 'too short';
		$r = validate_enquiry( $in );
		$this->assertFalse( $r['valid'] );
		$this->assertArrayHasKey( 'message', $r['errors'] );
	}

	public function test_overlong_message_fails() {
		$in = $this->base();
		$in['message'] = str_repeat( 'a', 2001 );
		$r = validate_enquiry( $in );
		$this->assertArrayHasKey( 'message', $r['errors'] );
	}

	public function test_unit_coerced_to_int() {
		$in = $this->base();
		$in['unit'] = '102abc';
		$r = validate_enquiry( $in );
		$this->assertSame( 102, $r['data']['unit'] );
	}

	public function test_fields_are_trimmed() {
		$in = $this->base();
		$in['name'] = '  Jane  ';
		$r = validate_enquiry( $in );
		$this->assertSame( 'Jane', $r['data']['name'] );
	}

	public function test_email_validator() {
		$this->assertTrue( is_valid_email( 'a@b.co' ) );
		$this->assertFalse( is_valid_email( 'a@b' ) );
		$this->assertFalse( is_valid_email( '' ) );
	}
}
