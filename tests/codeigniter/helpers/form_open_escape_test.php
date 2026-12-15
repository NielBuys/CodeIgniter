<?php

/**
 * form_open(): the action and hidden field names are escaped
 */
class Form_open_escape_test extends CI_TestCase {

	public function set_up()
	{
		$this->helper('form');
		$this->ci_instance()->config = new Form_open_escape_test_config();
	}

	// --------------------------------------------------------------------

	public function test_action_and_hidden_names_are_escaped()
	{
		$xss = '"><script>alert(1)</script>';

		$html = form_open('https://example.com/'.$xss, '', array($xss => 'x'));
		$this->assertStringNotContainsString('<script>', $html);
		$this->assertStringContainsString('<form action="https://example.com/&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;"', $html);

		// Already escaped and plain actions
		$this->assertStringStartsWith('<form action="https://example.com/?a=1&amp;b=2"', form_open('https://example.com/?a=1&amp;b=2'));
		$this->assertStringStartsWith('<form action="https://example.com/?a=1&amp;b=2"', form_open('https://example.com/?a=1&b=2'));
	}
}

// --------------------------------------------------------------------

/**
 * Just enough of CI_Config for form_open(), with CSRF protection off
 */
class Form_open_escape_test_config {

	// Read by config_item() in the tests
	public $config = array('charset' => 'UTF-8');

	public function item($item)
	{
		return NULL;
	}

	public function site_url($uri)
	{
		return 'http://www.example.com/index.php/'.$uri;
	}
}
