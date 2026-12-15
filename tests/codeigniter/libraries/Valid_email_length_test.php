<?php

/**
 * E-mail validation: very long addresses are rejected before the slow
 * internationalised-domain conversion
 */
class Valid_email_length_test extends CI_TestCase {

	public function set_up()
	{
		$_SERVER['REQUEST_METHOD'] = 'POST';
		$this->ci_set_config('charset', 'UTF-8');

		$security = new Mock_Core_Security();
		$this->ci_instance_var('lang', $this->getMockBuilder('CI_Lang')->onlyMethods(array('load'))->getMock());
		$this->ci_instance_var('load', $this->getMockBuilder('CI_Loader')->onlyMethods(array('helper'))->getMock());
		$this->ci_instance_var('input', new Mock_Core_Input($security, new Mock_Core_Utf8()));
		$this->lang('form_validation');
		$this->helper('form');
	}

	// --------------------------------------------------------------------

	public function test_long_internationalised_domain_is_rejected_quickly()
	{
		if ( ! function_exists('idn_to_ascii'))
		{
			$this->markTestSkipped('intl is not available');
		}

		// 20000 x U+0301 and 20000 x U+0316: about 80 KB
		$address = 'a@'.str_repeat("\xCC\x81", 20000).str_repeat("\xCC\x96", 20000).'.com';
		$form_validation = new CI_Form_validation();
		$email = new CI_Email();

		$start = microtime(TRUE);
		$this->assertFalse($form_validation->valid_email($address));
		$this->assertFalse($form_validation->valid_emails($address.', sam@example.com'));
		$this->assertFalse($email->valid_email($address));
		$this->assertLessThan(0.25, microtime(TRUE) - $start);
	}

	// --------------------------------------------------------------------

	public function test_real_addresses_still_pass()
	{
		$form_validation = new CI_Form_validation();
		$email = new CI_Email();

		$this->assertTrue($form_validation->valid_email('sam@example.com'));
		$this->assertTrue($email->valid_email('sam@example.com'));

		if (function_exists('idn_to_ascii'))
		{
			$this->assertTrue($form_validation->valid_email('sam@exämple.com'));
			$this->assertTrue($email->valid_email('sam@exämple.com'));

			// Decomposed Hangul (3 jamo, 9 bytes per syllable): about 1.8 KB
			// of input for a 235-character ASCII domain
			$label = str_repeat("\u{1100}\u{1161}\u{11A8}", 50);
			$address = 'sam@'.$label.'.'.$label.'.'.$label.'.'.$label.'.com';
			$this->assertGreaterThan(1280, strlen($address));
			$this->assertTrue($form_validation->valid_email($address));
			$this->assertTrue($email->valid_email($address));
		}

		$this->assertFalse($form_validation->valid_email(''));
		$this->assertFalse($email->valid_email(''));
	}
}
