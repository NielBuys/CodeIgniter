<?php

/**
 * auto_link(): no script schemes, and quotes cannot leave the href
 */
class Url_helper_auto_link_test extends CI_TestCase {

	public function set_up()
	{
		$this->helper('url');
	}

	// --------------------------------------------------------------------

	public function test_script_schemes_are_not_linked()
	{
		$strings = array(
			'javascript://example.com/%0Aalert(1)',
			'JavaScript://example.com/%0Aalert`1`//x',
			'vbscript://example.com/x',
			'LiveScript://example.com/x',
			'data://example.com/x',
			'Text before:JAVASCRIPT://example.com/x'
		);

		foreach ($strings as $in)
		{
			$this->assertSame($in, auto_link($in, 'url'), $in);
		}
	}

	// --------------------------------------------------------------------

	public function test_quotes_cannot_leave_the_href()
	{
		$this->assertSame(
			'<a href="https://example.com/x&quot;onmouseover=&quot;alert`1`//x">https://example.com/x"onmouseover="alert`1`//x</a>',
			auto_link('https://example.com/x"onmouseover="alert`1`//x', 'url')
		);
	}

	// --------------------------------------------------------------------

	public function test_allowed_schemes_and_escaped_text()
	{
		$strings = array(
			'Visit http://example.com/page now' => 'Visit <a href="http://example.com/page">http://example.com/page</a> now',
			'Visit HTTPS://example.com/ now' => 'Visit <a href="HTTPS://example.com/">HTTPS://example.com/</a> now',
			'Get ftp://example.com/f.zip' => 'Get <a href="ftp://example.com/f.zip">ftp://example.com/f.zip</a>',
			'Get ftps://example.com/file' => 'Get <a href="ftps://example.com/file">ftps://example.com/file</a>',
			'Get sftp://example.com/file' => 'Get <a href="sftp://example.com/file">sftp://example.com/file</a>',
			'Clone git://example.com/repo' => 'Clone <a href="git://example.com/repo">git://example.com/repo</a>',
			'Join irc://example.com/chan' => 'Join <a href="irc://example.com/chan">irc://example.com/chan</a>',
			'(www.example.com)' => '(<a href="http://www.example.com">www.example.com</a>)',
			// Already escaped text: the link stops at the entity, as before
			'See https://example.com/?a=1&amp;b=2' => 'See <a href="https://example.com/?a=1&amp">https://example.com/?a=1&amp</a>;b=2'
		);

		foreach ($strings as $in => $out)
		{
			$this->assertSame($out, auto_link($in, 'url'), $in);
		}
	}
}
