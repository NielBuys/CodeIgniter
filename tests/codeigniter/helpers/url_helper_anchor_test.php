<?php

/**
 * anchor(), anchor_popup() and mailto(): the URL or address cannot leave
 * its attribute
 */
class Url_helper_anchor_test extends CI_TestCase {

	public function set_up()
	{
		$this->ci_set_config('charset', 'UTF-8');
		$this->helper('url');
	}

	// --------------------------------------------------------------------

	public function test_anchor_escapes_url()
	{
		$this->assertSame(
			'<a href="https://example.com/&quot; onmouseover=&quot;alert(1)">Website</a>',
			anchor('https://example.com/" onmouseover="alert(1)', 'Website')
		);

		// With no title the URL is the text, escaped as well
		$this->assertSame(
			'<a href="https://example.com/&lt;b&gt;">https://example.com/&lt;b&gt;</a>',
			anchor('https://example.com/<b>')
		);

		// Already escaped URLs and plain URLs
		$this->assertSame('<a href="https://example.com/?a=1&amp;b=2">Go</a>', anchor('https://example.com/?a=1&amp;b=2', 'Go'));
		$this->assertSame('<a href="https://example.com/?a=1&amp;b=2">Go</a>', anchor('https://example.com/?a=1&b=2', 'Go'));
		$this->assertSame('<a href="https://example.com/page">Go <b>now</b></a>', anchor('https://example.com/page', 'Go <b>now</b>'));
	}

	// --------------------------------------------------------------------

	public function test_mailto_escapes_address()
	{
		$this->assertSame(
			'<a href="mailto:sam@example.com&quot; onmouseover=&quot;alert(1)">Mail</a>',
			mailto('sam@example.com" onmouseover="alert(1)', 'Mail')
		);
		$this->assertSame('<a href="mailto:sam@example.com">sam@example.com</a>', mailto('sam@example.com'));
		$this->assertSame('<a href="mailto:">Mail</a>', mailto(NULL, 'Mail'));
	}

	// --------------------------------------------------------------------

	public function test_anchor_popup_escapes_url_for_javascript_and_html()
	{
		$html = anchor_popup("https://example.com/');alert(1);//", 'Open');
		$this->assertSame(
			'<a href="https://example.com/&#039;);alert(1);//" onclick="window.open(\'https://example.com/\&#039;);alert(1);//\', \'_blank\'); return false;">Open</a>',
			$html
		);

		$html = anchor_popup('https://example.com/" onmouseover="alert(1)', 'Open', array('window_name' => "w');alert(2);//"));
		$this->assertStringNotContainsString('" onmouseover="', $html);
		$this->assertStringContainsString("'w\\&#039;);alert(2);//'", $html);

		$this->assertSame(
			'<a href="https://example.com/page" onclick="window.open(\'https://example.com/page\', \'_blank\'); return false;">Open</a>',
			anchor_popup('https://example.com/page', 'Open')
		);
	}

	// --------------------------------------------------------------------

	public function test_anchor_popup_encoded_quotes_cannot_end_the_javascript_string()
	{
		// The browser decodes these in onclick before the script runs
		foreach (array('&#039;', '&#39;', '&#x27;', '&apos;') as $quote)
		{
			$html = anchor_popup('https://example.com/'.$quote.');alert(1);//', 'Open', array('window_name' => 'w'.$quote.');alert(2);//'));
			$onclick = html_entity_decode(substr($html, strpos($html, 'onclick="') + 9), ENT_QUOTES | ENT_HTML5, 'UTF-8');

			$this->assertStringStartsWith("window.open('https://example.com/\\');alert(1);//', 'w\\');alert(2);//', ", $onclick, $quote);
		}

		// An already escaped ampersand still reaches the script as &
		$html = anchor_popup('https://example.com/?a=1&amp;b=2', 'Open');
		$this->assertStringContainsString('href="https://example.com/?a=1&amp;b=2"', $html);
		$this->assertStringContainsString("window.open('https://example.com/?a=1&amp;b=2', '_blank')", $html);
	}

	// --------------------------------------------------------------------

	public function test_invalid_characters_are_replaced_not_lost()
	{
		$html = anchor("https://example.com/caf\xE9", 'Cafe');
		$this->assertSame("<a href=\"https://example.com/caf\u{FFFD}\">Cafe</a>", $html);

		$html = mailto("sam\xE9@example.com", 'Mail');
		$this->assertSame("<a href=\"mailto:sam\u{FFFD}@example.com\">Mail</a>", $html);
	}

	// --------------------------------------------------------------------

	public function test_safe_mailto_writes_address_as_character_references()
	{
		// Each character of the address becomes &#NN; when the script writes
		// it, so a quote in it cannot end the href attribute
		$html = safe_mailto('sam@example.com" onmouseover="alert(1)', 'Mail');
		$this->assertSame(2, substr_count($html, "= '|34';"));

		// The only quotes written as they are open and close the href
		$this->assertSame(2, substr_count($html, "= '\"';"));
	}
}
