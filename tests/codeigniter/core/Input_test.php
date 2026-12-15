<?php

class Input_test extends CI_TestCase {

	public function set_up()
	{
		// Set server variable to GET as default, since this will leave unset in STDIN env
		$_SERVER['REQUEST_METHOD'] = 'GET';

		// Set config for Input class
		$this->ci_set_config('allow_get_array',	TRUE);
		$this->ci_set_config('global_xss_filtering', FALSE);
		$this->ci_set_config('csrf_protection', FALSE);

		$security = new Mock_Core_Security();

		$this->ci_set_config('charset', 'UTF-8');
		$utf8 = new Mock_Core_Utf8();

		$this->input = new Mock_Core_Input($security, $utf8);
	}

	// --------------------------------------------------------------------

	public function tear_down()
	{
		$_POST = [];
		$_GET = [];
	}

	// --------------------------------------------------------------------

	public function test_get_not_exists()
	{
		$this->assertSame(array(), $this->input->get());
		$this->assertNull($this->input->get('foo'));
	}

	// --------------------------------------------------------------------

	public function test_get_exist()
	{
		$_SERVER['REQUEST_METHOD'] = 'GET';
		$_GET['foo'] = 'bar';

		$this->assertArrayHasKey('foo', $this->input->get());
		$this->assertEquals('bar', $this->input->get('foo'));
	}

	// --------------------------------------------------------------------

	public function test_get_exist_with_xss_clean()
	{
		$_SERVER['REQUEST_METHOD'] = 'GET';
		$_GET['harm'] = "Hello, i try to <script>alert('Hack');</script> your site";

		$this->assertArrayHasKey('harm', $this->input->get());
		$this->assertEquals("Hello, i try to <script>alert('Hack');</script> your site", $this->input->get('harm'));
		$this->assertEquals("Hello, i try to [removed]alert&#40;'Hack'&#41;;[removed] your site", $this->input->get('harm', TRUE));
	}

	// --------------------------------------------------------------------

	public function test_post_not_exists()
	{
		$this->assertSame(array(), $this->input->post());
		$this->assertNull($this->input->post('foo'));
	}

	// --------------------------------------------------------------------

	public function test_post_exist()
	{
		$_SERVER['REQUEST_METHOD'] = 'POST';
		$_POST['foo'] = 'bar';

		$this->assertArrayHasKey('foo', $this->input->post());
		$this->assertEquals('bar', $this->input->post('foo'));
	}

	// --------------------------------------------------------------------

	public function test_post_exist_with_xss_clean()
	{
		$_SERVER['REQUEST_METHOD'] = 'POST';
		$_POST['harm'] = "Hello, i try to <script>alert('Hack');</script> your site";

		$this->assertArrayHasKey('harm', $this->input->post());
		$this->assertEquals("Hello, i try to <script>alert('Hack');</script> your site", $this->input->post('harm'));
		$this->assertEquals("Hello, i try to [removed]alert&#40;'Hack'&#41;;[removed] your site", $this->input->post('harm', TRUE));
	}

	// --------------------------------------------------------------------

	public function test_post_get()
	{
		$_SERVER['REQUEST_METHOD'] = 'POST';
		$_POST['foo'] = 'bar';

		$this->assertEquals('bar', $this->input->post_get('foo'));
	}

	// --------------------------------------------------------------------

	public function test_get_post()
	{
		$_SERVER['REQUEST_METHOD'] = 'GET';
		$_GET['foo'] = 'bar';

		$this->assertEquals('bar', $this->input->get_post('foo'));
	}

	// --------------------------------------------------------------------

	public function test_cookie()
	{
		$_COOKIE['foo'] = 'bar';
		$this->assertEquals('bar', $this->input->cookie('foo'));
		$this->assertNull($this->input->cookie('bar'));
	}

	// --------------------------------------------------------------------

	public function test_server()
	{
		$this->assertEquals('GET', $this->input->server('REQUEST_METHOD'));
	}

	// --------------------------------------------------------------------

	public function test_fetch_from_array()
	{
		$data = array(
			'foo' => 'bar',
			'harm' => 'Hello, i try to <script>alert(\'Hack\');</script> your site',
		);

		$foo = $this->input->fetch_from_array($data, 'foo');
		$harm = $this->input->fetch_from_array($data, 'harm');
		$harmless = $this->input->fetch_from_array($data, 'harm', TRUE);

		$this->assertEquals('bar', $foo);
		$this->assertEquals("Hello, i try to <script>alert('Hack');</script> your site", $harm);
		$this->assertEquals("Hello, i try to [removed]alert&#40;'Hack'&#41;;[removed] your site", $harmless);

		$_SERVER['REQUEST_METHOD'] = 'POST';
		$_POST['foo'] = array('bar' => 'baz');
		$barArray = array('bar' => 'baz');

		$this->assertEquals('baz', $this->input->post('foo[bar]'));
		$this->assertEquals($barArray, $this->input->post('foo[]'));
		$this->assertNull($this->input->post('foo[baz]'));
	}

	// --------------------------------------------------------------------

	public function test_valid_ip()
	{
		$this->assertTrue($this->input->valid_ip('192.18.0.1'));
		$this->assertTrue($this->input->valid_ip('192.18.0.1', 'ipv4'));
		$this->assertFalse($this->input->valid_ip('555.0.0.0'));
		$this->assertFalse($this->input->valid_ip('2001:db8:0:85a3::ac1f:8001', 'ipv4'));

		// v6 tests
		$this->assertFalse($this->input->valid_ip('192.18.0.1', 'ipv6'));

		$ip_v6 = array(
			'2001:0db8:0000:85a3:0000:0000:ac1f:8001',
			'2001:db8:0:85a3:0:0:ac1f:8001',
			'2001:db8:0:85a3::ac1f:8001'
		);

		foreach ($ip_v6 as $ip)
		{
			$this->assertTrue($this->input->valid_ip($ip));
			$this->assertTrue($this->input->valid_ip($ip, 'ipv6'));
		}
	}

	// --------------------------------------------------------------------

	public function test_method()
	{
		$_SERVER['REQUEST_METHOD'] = 'GET';
		$this->assertEquals('get', $this->input->method());
		$this->assertEquals('GET', $this->input->method(TRUE));
		$_SERVER['REQUEST_METHOD'] = 'POST';
		$this->assertEquals('post', $this->input->method());
		$this->assertEquals('POST', $this->input->method(TRUE));
	}

	// --------------------------------------------------------------------

	public function test_is_ajax_request()
	{
		$this->assertFalse($this->input->is_ajax_request());
		$_SERVER['HTTP_X_REQUESTED_WITH'] = 'test';
		$this->assertFalse($this->input->is_ajax_request());
		$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
		$this->assertTrue($this->input->is_ajax_request());
	}

	// --------------------------------------------------------------------

	public function test_input_stream()
	{
		$this->markTestSkipped('TODO: Find a way to test input://');
	}

	// --------------------------------------------------------------------

	public function test_set_cookie()
	{
		$this->markTestSkipped('TODO: Find a way to test HTTP headers');
	}

	// --------------------------------------------------------------------

	/**
	 * Headers cannot be inspected here, but the call must not raise a
	 * deprecation: setcookie() rejects NULL as the value on PHP 8.1+.
	 */
	public function test_set_cookie_null_value()
	{
		$deprecations = array();
		set_error_handler(function ($errno, $errstr, $errfile) use (&$deprecations) {
			// "headers already sent" is expected under the test runner; only deprecations from CI_Input matter
			$errno === E_DEPRECATED && basename($errfile) === 'Input.php' && $deprecations[] = $errstr;
			return TRUE;
		});

		try
		{
			$this->input->set_cookie('ci_null_cookie', NULL);
		}
		finally
		{
			restore_error_handler();
		}

		$this->assertSame(array(), $deprecations);
	}

	// --------------------------------------------------------------------

	public function test_get_request_header()
	{
		$this->markTestSkipped('TODO: Find a way to test HTTP headers');
	}

	// --------------------------------------------------------------------

	public function test_ip_address()
	{
		$this->input->ip_address = '127.0.0.1';
		$this->assertEquals('127.0.0.1', $this->input->ip_address());

		// 127.0.0.1 is set in our Bootstrap file
		$this->input->ip_address = FALSE;
		$this->assertEquals('127.0.0.1', $this->input->ip_address());

		// Invalid
		$_SERVER['REMOTE_ADDR'] = 'invalid_ip_address';
		$this->input->ip_address = FALSE; // reset cached value
		$this->assertEquals('0.0.0.0', $this->input->ip_address());

		$_SERVER['REMOTE_ADDR'] = '127.0.0.1';

		// Proxy_ips tests
		$this->input->ip_address = FALSE;
		$this->ci_set_config('proxy_ips', '127.0.0.3, 127.0.0.4, 127.0.0.2');
		$_SERVER['HTTP_CLIENT_IP'] = '127.0.0.2';
		$this->assertEquals('127.0.0.1', $this->input->ip_address());

		// Invalid spoof
		$this->input->ip_address = FALSE;
		$this->ci_set_config('proxy_ips', 'invalid_ip_address');
		$_SERVER['HTTP_CLIENT_IP'] = 'invalid_ip_address';
		$this->assertEquals('127.0.0.1', $this->input->ip_address());

		$this->input->ip_address = FALSE;
		$this->ci_set_config('proxy_ips', 'http://foo/bar/baz, 127.0.0.1/1');
		$_SERVER['HTTP_CLIENT_IP'] = '127.0.0.1';
		$this->assertEquals('127.0.0.1', $this->input->ip_address());

		$this->input->ip_address = FALSE;
		$this->ci_set_config('proxy_ips', 'http://foo/bar/baz, 127.0.0.2');
		$_SERVER['HTTP_CLIENT_IP'] = '127.0.0.2';
		$_SERVER['REMOTE_ADDR'] = '127.0.0.2';
		$this->assertEquals('127.0.0.2', $this->input->ip_address());

		//IPv6
		$this->input->ip_address = FALSE;
		$this->ci_set_config('proxy_ips', 'FE80:0000:0000:0000:0202:B3FF:FE1E:8329/1, FE80:0000:0000:0000:0202:B3FF:FE1E:8300/2');
		$_SERVER['HTTP_CLIENT_IP'] = 'FE80:0000:0000:0000:0202:B3FF:FE1E:8300';
		$_SERVER['REMOTE_ADDR'] = 'FE80:0000:0000:0000:0202:B3FF:FE1E:8329';
		$this->assertEquals('FE80:0000:0000:0000:0202:B3FF:FE1E:8300', $this->input->ip_address());

		$this->input->ip_address = FALSE;
		$this->ci_set_config('proxy_ips', '0::/32');
		$_SERVER['HTTP_CLIENT_IP'] = '127.0.0.7';
		$_SERVER['REMOTE_ADDR'] = '0000:0000:0000:0000:0000:0000:0000:0001';
		$this->assertEquals('127.0.0.7', $this->input->ip_address());

		$this->input->ip_address = FALSE;
		$_SERVER['REMOTE_ADDR'] = '127.0.0.1'; // back to reality
	}

	// --------------------------------------------------------------------

	public function test_ip_address_rightmost()
	{
		$headers = array('HTTP_X_FORWARDED_FOR', 'HTTP_CLIENT_IP', 'HTTP_X_CLIENT_IP', 'HTTP_X_CLUSTER_CLIENT_IP');
		foreach ($headers as $header)
		{
			unset($_SERVER[$header]);
		}

		$ip = function ($remote_addr, $forwarded_for, $client_ip = NULL)
		{
			$_SERVER['REMOTE_ADDR'] = $remote_addr;
			$_SERVER['HTTP_X_FORWARDED_FOR'] = $forwarded_for;
			if ($client_ip === NULL)
			{
				unset($_SERVER['HTTP_CLIENT_IP']);
			}
			else
			{
				$_SERVER['HTTP_CLIENT_IP'] = $client_ip;
			}

			$this->input->ip_address = FALSE;
			return $this->input->ip_address();
		};

		try
		{
			$this->ci_set_config('proxy_ips', '10.0.0.1');

			// Off by default: the first address in the list, as before
			$this->ci_set_config('proxy_ips_rightmost', NULL);
			$this->assertSame('198.51.100.7', $ip('10.0.0.1', '198.51.100.7, 203.0.113.9'));
			$this->ci_set_config('proxy_ips_rightmost', FALSE);
			$this->assertSame('198.51.100.7', $ip('10.0.0.1', '198.51.100.7, 203.0.113.9'));

			// On: the address our proxy appended, not the one the client sent
			$this->ci_set_config('proxy_ips_rightmost', TRUE);
			$this->assertSame('203.0.113.9', $ip('10.0.0.1', '198.51.100.7, 203.0.113.9'));
			$this->assertSame('203.0.113.9', $ip('10.0.0.1', '203.0.113.9'));
			$this->assertSame('203.0.113.9', $ip('10.0.0.1', ' 198.51.100.7 ,203.0.113.9 '));

			// Not from a trusted proxy: the headers are ignored
			$this->assertSame('192.0.2.50', $ip('192.0.2.50', '198.51.100.7, 203.0.113.9'));

			// Several trusted proxies, by address and by subnet
			$this->ci_set_config('proxy_ips', '10.0.0.1, 10.0.0.2');
			$this->assertSame('203.0.113.9', $ip('10.0.0.1', '198.51.100.7, 203.0.113.9, 10.0.0.2'));
			$this->ci_set_config('proxy_ips', array('10.0.0.0/24'));
			$this->assertSame('203.0.113.9', $ip('10.0.0.1', '198.51.100.7, 203.0.113.9, 10.0.0.5'));
			$this->assertSame('10.0.1.5', $ip('10.0.0.1', '198.51.100.7, 10.0.1.5, 10.0.0.5'));

			// Only trusted proxies in the list: the one furthest away
			$this->assertSame('10.0.0.3', $ip('10.0.0.1', '10.0.0.3, 10.0.0.2'));

			// A port added by the proxy is dropped
			$this->assertSame('203.0.113.9', $ip('10.0.0.1', '198.51.100.7, 203.0.113.9:5555'));
			$this->assertSame('2001:db8::9', $ip('10.0.0.1', '198.51.100.7, [2001:db8::9]:5555'));
			$this->assertSame('2001:db8::9', $ip('10.0.0.1', '[2001:db8::9]'));

			// An entry that is not an address stops the reading and
			// REMOTE_ADDR is kept; the other headers, which the client
			// can set, are not read once one is present
			$this->assertSame('10.0.0.1', $ip('10.0.0.1', '198.51.100.7, unknown, 10.0.0.2'));
			$this->assertSame('10.0.0.1', $ip('10.0.0.1', '198.51.100.7, '));
			$this->assertSame('10.0.0.1', $ip('10.0.0.1', '198.51.100.7, 203.0.113.9:x'));
			$this->assertSame('10.0.0.1', $ip('10.0.0.1', '198.51.100.7, unknown', '203.0.113.20'));

			// Without X-Forwarded-For, the next header present is read
			$_SERVER['REMOTE_ADDR'] = '10.0.0.1';
			unset($_SERVER['HTTP_X_FORWARDED_FOR']);
			$_SERVER['HTTP_CLIENT_IP'] = '203.0.113.20';
			$this->input->ip_address = FALSE;
			$this->assertSame('203.0.113.20', $this->input->ip_address());

			// IPv6 proxies and clients
			$this->ci_set_config('proxy_ips', '2001:db8::/32');
			$this->assertSame('203.0.113.9', $ip('2001:db8::1', '198.51.100.7, 203.0.113.9, 2001:db8::2'));
			$this->assertSame('2001:db9::9', $ip('2001:db8::1', '2001:db9::7, 2001:db9::9'));

			// No usable REMOTE_ADDR (e.g. on the command line), with a subnet
			// in proxy_ips: no error, in either mode
			foreach (array(TRUE, FALSE) as $rightmost)
			{
				$this->ci_set_config('proxy_ips_rightmost', $rightmost);
				$this->ci_set_config('proxy_ips', '10.0.0.0/8, 2001:db8::/32');
				$this->assertSame('0.0.0.0', $ip('', '203.0.113.9'));
				$this->assertSame('0.0.0.0', $ip('unix:', '203.0.113.9'));
				unset($_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_X_FORWARDED_FOR']);
				$this->input->ip_address = FALSE;
				$this->assertSame('0.0.0.0', $this->input->ip_address());
			}
		}
		finally
		{
			foreach ($headers as $header)
			{
				unset($_SERVER[$header]);
			}

			$this->ci_set_config('proxy_ips', '');
			$this->ci_set_config('proxy_ips_rightmost', NULL);
			$this->input->ip_address = FALSE;
			$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
		}
	}

	// --------------------------------------------------------------------

	public function test_user_agent()
	{
		$_SERVER['HTTP_USER_AGENT'] = 'test';
		$this->assertEquals('test', $this->input->user_agent());
	}
}
