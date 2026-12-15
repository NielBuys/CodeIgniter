<?php

/**
 * form_open() adds the CSRF field only for forms that post to this site
 */
class Form_open_csrf_test extends CI_TestCase {

	public function set_up()
	{
		$this->helper('form');

		$ci = $this->ci_instance();
		$ci->config = new Form_open_csrf_test_config();
		$ci->security = new Form_open_csrf_test_security();
	}

	// --------------------------------------------------------------------

	public function test_csrf_field_only_for_own_site()
	{
		$field = '<input type="hidden" name="csrf_test" value="token123" />';

		// Own site: relative URIs and full URLs that start with the base URL
		$this->assertStringContainsString($field, form_open('users/save'));
		$this->assertStringContainsString($field, form_open('http://www.example.com/index.php/users/save'));

		// External sites, also when the base URL appears later in the URL
		$this->assertStringNotContainsString($field, form_open('https://other.example/collect'));
		$this->assertStringNotContainsString($field, form_open('https://other.example/collect?u=http://www.example.com/'));
		$this->assertStringNotContainsString($field, form_open('https://other.example/http://www.example.com/'));

		// GET forms never get the field
		$this->assertStringNotContainsString($field, form_open('users/find', array('method' => 'get')));
	}

	// --------------------------------------------------------------------

	public function test_protocol_relative_base_url()
	{
		$this->ci_instance()->config->base_url = '//www.example.com/';
		$field = '<input type="hidden" name="csrf_test" value="token123" />';

		$this->assertStringContainsString($field, form_open('users/save'));
		$this->assertStringContainsString($field, form_open('https://www.example.com/index.php/users/save'));
		$this->assertStringContainsString($field, form_open('http://www.example.com/index.php/users/save'));

		$this->assertStringNotContainsString($field, form_open('https://other.example/collect?u=//www.example.com/'));
		$this->assertStringNotContainsString($field, form_open('https://www.example.com.other.example/'));
	}
}

// --------------------------------------------------------------------

/**
 * Just enough of CI_Config for form_open()
 */
class Form_open_csrf_test_config {

	// Read by config_item() in the tests
	public $config = array('charset' => 'UTF-8');

	public function item($item)
	{
		return ($item === 'csrf_protection') ? TRUE : NULL;
	}

	public $base_url = 'http://www.example.com/';

	public function base_url()
	{
		return $this->base_url;
	}

	public function site_url($uri)
	{
		return $this->base_url.'index.php/'.$uri;
	}
}

/**
 * Just enough of CI_Security for form_open(), without the random noise
 */
class Form_open_csrf_test_security {

	public function get_random_bytes($length)
	{
		return "\0";
	}

	public function get_csrf_token_name()
	{
		return 'csrf_test';
	}

	public function get_csrf_hash()
	{
		return 'token123';
	}
}
