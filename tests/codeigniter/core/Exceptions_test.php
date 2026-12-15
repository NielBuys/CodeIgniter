<?php

/**
 * Error pages: messages are escaped in HTML output
 */
class Exceptions_test extends CI_TestCase {

	public function set_up()
	{
		// The application's own error views (tests run as a web request,
		// see is_cli() in tests/mocks/core/common.php)
		$this->ci_set_config('charset', 'UTF-8');
		$this->ci_set_config('error_views_path', realpath(PROJECT_BASE.'application/views/errors').DIRECTORY_SEPARATOR);
	}

	// --------------------------------------------------------------------

	public function test_show_php_error_escapes_message()
	{
		$exceptions = new CI_Exceptions();

		ob_start();
		$exceptions->show_php_error(E_WARNING, 'Undefined array key "<script>alert(1)</script>"', '/var/www/app/controllers/Test.php', 12);
		$output = ob_get_clean();

		$this->assertStringContainsString('Undefined array key &quot;&lt;script&gt;alert(1)&lt;/script&gt;&quot;', $output);
		$this->assertStringNotContainsString('<script>', $output);
		$this->assertStringContainsString('controllers/Test.php', $output);
	}

	// --------------------------------------------------------------------

	public function test_show_php_error_keeps_message_with_invalid_characters()
	{
		$exceptions = new CI_Exceptions();

		ob_start();
		$exceptions->show_php_error(E_WARNING, "Undefined array key \"\xFF<b>\"", '/var/www/app/controllers/Test.php', 12);
		$output = ob_get_clean();

		$this->assertStringContainsString("Undefined array key &quot;\u{FFFD}&lt;b&gt;&quot;", $output);
	}

	// --------------------------------------------------------------------

	public function test_show_php_error_does_not_escape_twice()
	{
		// With html_errors on, PHP escapes the messages of built-in
		// functions before they reach the error handler
		$exceptions = new CI_Exceptions();

		ob_start();
		$exceptions->show_php_error(E_WARNING, 'include(missing &amp; &quot;x&quot;.php): Failed to open stream', '/var/www/app/controllers/Test.php', 12);
		$output = ob_get_clean();

		$this->assertStringContainsString('include(missing &amp; &quot;x&quot;.php): Failed to open stream', $output);
	}
}
