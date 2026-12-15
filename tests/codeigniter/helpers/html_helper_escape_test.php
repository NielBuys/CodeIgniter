<?php

/**
 * img(), link_tag() and meta(): URLs and attribute values cannot leave
 * their attribute
 */
class Html_helper_escape_test extends CI_TestCase {

	public function set_up()
	{
		$this->ci_set_config('charset', 'UTF-8');
		$this->ci_set_config('base_url', 'http://example.com/');
		$this->ci_set_config('index_page', 'index.php');
		$this->helper('html');
	}

	// --------------------------------------------------------------------

	public function test_img_escapes_src_and_values()
	{
		$this->assertSame(
			'<img src="http://example.com/x.png&quot; onerror=&quot;alert(1)" alt="" />',
			img('x.png" onerror="alert(1)')
		);
		$this->assertSame(
			'<img src="https://example.com/x.png&quot; onerror=&quot;alert(1)" alt="" />',
			img('https://example.com/x.png" onerror="alert(1)')
		);
		$this->assertSame(
			'<img src="http://example.com/index.php/x&quot;y" alt="" />',
			img('x"y', TRUE)
		);
		$this->assertSame(
			'<img src="http://example.com/a.png" alt="&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;" title="Tom &amp; Jerry" />',
			img(array('src' => 'a.png', 'alt' => '"><script>alert(1)</script>', 'title' => 'Tom & Jerry'))
		);

		// Already escaped text and plain values are unchanged
		$this->assertSame('<img src="http://example.com/a.png?x=1&amp;y=2" alt="Tom &amp; Jerry" />', img(array('src' => 'a.png?x=1&amp;y=2', 'alt' => 'Tom &amp; Jerry')));
		$this->assertSame('<img src="http://example.com/a.png" alt="" class="photo" />', img('a.png', FALSE, array('class' => 'photo')));
		$this->assertSame('<img src="data:image/png;base64,AAAA" alt="" />', img('data:image/png;base64,AAAA'));

		// Invalid characters for the charset are replaced, not lost
		$this->assertSame("<img src=\"http://example.com/a\u{FFFD}.png\" alt=\"\" />", img("a\xC3.png"));
	}

	// --------------------------------------------------------------------

	public function test_link_tag_escapes_href_and_values()
	{
		$this->assertSame(
			"<link href=\"http://example.com/s.css&quot; onload=&quot;alert(1)\" rel=\"stylesheet\" type=\"text/css\" />\n",
			link_tag('s.css" onload="alert(1)')
		);
		$this->assertSame(
			"<link href=\"https://cdn.example.com/s.css&quot;&gt;\" rel=\"stylesheet\" type=\"text/css\" />\n",
			link_tag('https://cdn.example.com/s.css">')
		);
		$this->assertSame(
			"<link href=\"http://example.com/index.php/s&quot;\" rel=\"a&quot;b\" type=\"c&quot;d\" media=\"e&quot;f\" title=\"g&quot;h\" />\n",
			link_tag('s"', 'a"b', 'c"d', 'g"h', 'e"f', TRUE)
		);
		$this->assertSame(
			"<link href=\"http://example.com/f.ico\" rel=\"icon\" title=\"&quot; onload=&quot;alert(1)\" />\n",
			link_tag(array('href' => 'f.ico', 'rel' => 'icon', 'title' => '" onload="alert(1)'))
		);

		// Plain and already escaped values are unchanged
		$this->assertSame(
			"<link href=\"http://example.com/s.css?v=1&amp;t=2\" rel=\"stylesheet\" type=\"text/css\" media=\"print\" />\n",
			link_tag('s.css?v=1&amp;t=2', 'stylesheet', 'text/css', '', 'print')
		);
	}

	// --------------------------------------------------------------------

	public function test_meta_escapes_name_and_content()
	{
		$this->assertSame(
			"<meta name=\"description\" content=\"&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;\" />\n",
			meta('description', '"><script>alert(1)</script>')
		);
		$this->assertSame(
			"<meta http-equiv=\"a&quot;b\" content=\"Tom &amp; Jerry\" />\n",
			meta(array('name' => 'a"b', 'content' => 'Tom & Jerry', 'type' => 'equiv'))
		);

		// Plain and already escaped values are unchanged
		$this->assertSame("<meta name=\"robots\" content=\"noindex, nofollow\" />\n", meta('robots', 'noindex, nofollow'));
		$this->assertSame("<meta name=\"author\" content=\"Tom &amp; Jerry\" />\n", meta('author', 'Tom &amp; Jerry'));
	}

}
