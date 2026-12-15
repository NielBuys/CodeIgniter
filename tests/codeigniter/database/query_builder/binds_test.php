<?php

/**
 * Query bindings next to escaped string literals
 */
class Binds_test extends CI_TestCase {

	/**
	 * @var object Database holder
	 */
	protected $db;

	public function set_up()
	{
		$this->db = Mock_Database_Schema_Skeleton::init(DB_DRIVER);

		// Load the result classes now. The database is set up once, in the
		// virtual file system of the first test that uses it; each later test
		// gets a new, empty one, so load_rdriver() could not include them then
		// (when this class runs on its own)
		class_exists($this->db->load_rdriver());
	}

	// ------------------------------------------------------------------------

	public function test_marker_inside_escaped_string_is_not_replaced()
	{
		$literal = $this->db->escape("A' ?");
		$sql = 'SELECT '.$literal.' AS a, ? AS b';

		$this->assertSame(
			'SELECT '.$literal.' AS a, '.$this->db->escape(' OR 1=1 -- ').' AS b',
			$this->db->compile_binds($sql, array(' OR 1=1 -- '))
		);
	}

	// ------------------------------------------------------------------------

	public function test_escaped_strings_and_bound_values_round_trip()
	{
		$values = array(
			"A' ?",
			"it's",
			'C:\\path\\',
			"\\' ?",
			'"?"',
			'\\\\?',
			'?'
		);

		foreach ($values as $literal)
		{
			foreach ($values as $bound)
			{
				// Before PHP 8.4, PDO's own scanner for PostgreSQL reads a backslash
				// before a quote as an escape, which PostgreSQL does not; it then takes
				// a ? it believes is outside a string for a placeholder and turns it
				// into $1. Nothing CodeIgniter does, so those pairs are left out there.
				if (DB_DRIVER === 'pdo/pgsql' && PHP_VERSION_ID < 80400 && strpos($literal.$bound, '\\') !== FALSE)
				{
					continue;
				}

				$label = json_encode(array($literal, $bound));
				$query = $this->db->query('SELECT '.$this->db->escape($literal).' AS a, ? AS b', array($bound));

				$this->assertNotFalse($query, $label);
				$this->assertSame(array('a' => $literal, 'b' => $bound), $query->row_array(), $label);
			}
		}
	}

	// ------------------------------------------------------------------------

	public function test_markers_are_found_by_position()
	{
		// The text of one literal also appears across the real marker
		$a = $this->db->escape(', ?, ');
		$b = $this->db->escape("?', ?, ");
		$sql = 'SELECT '.$a.' AS a, '.$b.' AS b, ? AS c';

		$this->assertSame(
			'SELECT '.$a.' AS a, '.$b.' AS b, '.$this->db->escape(' OR 1=1 -- ').' AS c',
			$this->db->compile_binds($sql, array(' OR 1=1 -- '))
		);
	}

	// ------------------------------------------------------------------------

	public function test_custom_marker_in_any_case()
	{
		$marker = $this->db->bind_marker;
		$this->db->bind_marker = ':bv';

		$sql = "SELECT :bv AS a, ':bv' AS b, :BV AS c";
		$compiled = $this->db->compile_binds($sql, array('x', 'y'));
		$this->db->bind_marker = $marker;

		$this->assertSame('SELECT '.$this->db->escape('x')." AS a, ':bv' AS b, ".$this->db->escape('y').' AS c', $compiled);
	}

	// ------------------------------------------------------------------------

	public function test_many_literals_and_one_marker()
	{
		$sql = 'SELECT '.str_repeat("'a', ", 20000).'? AS c';

		$start = microtime(TRUE);
		$compiled = $this->db->compile_binds($sql, array('x'));
		$this->assertLessThan(1, microtime(TRUE) - $start);
		$this->assertSame(substr($sql, 0, -6).$this->db->escape('x').' AS c', $compiled);
	}

	// ------------------------------------------------------------------------

	public function test_long_escaped_string_next_to_a_marker()
	{
		// Long enough to exceed the PCRE JIT stack with an alternation pattern
		// such as '(?:\\.|[^'\\])*'
		$literal = str_repeat("It's ? 10 KB\\ ", 1000);
		$query = $this->db->query('SELECT '.$this->db->escape($literal).' AS a, ? AS b', array('x'));

		$this->assertNotFalse($query);
		$this->assertSame(array('a' => $literal, 'b' => 'x'), $query->row_array());
	}

	// ------------------------------------------------------------------------

	/**
	 * In these character sets a backslash byte (0x5C) can also be the second
	 * byte of a character, so a character must not be read as an escape, a
	 * byte that does not start a valid character must not swallow the next
	 * one, and an escaped quote after either must still be found
	 */
	public function test_multibyte_character_sets_with_backslash_trail_bytes()
	{
		if ( ! in_array(DB_DRIVER, array('mysqli', 'pdo/mysql'), TRUE))
		{
			$this->markTestSkipped('MySQL character sets');
		}

		// Valid characters whose second byte is 0x5C (and a GB18030 four-byte
		// character), then bytes that do not start a valid character there
		$characters = array(
			'sjis' => array(array("\x95\x5C", "\x83\x5C"), array("\xA0", "\xFD")),
			'cp932' => array(array("\x95\x5C", "\x83\x5C"), array("\xA0", "\xFD")),
			'big5' => array(array("\xA5\x5C", "\xB3\x5C"), array("\x95", "\xFA")),
			'gbk' => array(array("\x81\x5C", "\xD5\x5C"), array("\x80", "\xFF")),
			'gb18030' => array(array("\x81\x5C", "\x81\x30\x81\x30"), array("\x80", "\xFF"))
		);

		foreach ($characters as $charset => $chars)
		{
			// PHP 7.4's own escaping gets Big5 wrong (it escapes the 0x5C trail
			// byte, so even a query without bindings fails); fixed in PHP 8.0
			if ($charset === 'big5' && PHP_VERSION_ID < 80000)
			{
				continue;
			}

			$db = $this->_connect($charset);
			list(list($x, $y), list($bad1, $bad2)) = $chars;

			// The connection really uses the character set, or this proves nothing
			$this->assertNotFalse($db->conn_id, $charset.' '.json_encode($db->error()));
			$this->assertSame($charset, $db->query('SELECT @@character_set_client AS c')->row()->c);

			$values = array($x, $x."' ?", $y.$x."\\' ? ".$x, "?".$x, $x.$x.'"?"', 'plain ?');
			// Also a valid lead byte directly before a quote, which the escaping
			// writes as a backslash and the lead byte
			$invalid = array($bad1."' ?", $bad2."\\' ?", $bad1."\\", $x.$bad1."'?".$x, $x[0]."' ?", $x[0]."\\' ?");

			// GB18030 is left out of the last two: how they are escaped depends on
			// the client library, not on CodeIgniter
			if ($charset === 'gb18030')
			{
				array_splice($invalid, 4);
			}

			foreach (array_merge($values, $invalid) as $literal)
			{
				// The marker outside the literal is the one replaced
				$this->assertSame(
					'SELECT '.$db->escape($literal).' AS a, '.$db->escape(' OR 1=1 -- ').' AS b',
					$db->compile_binds('SELECT '.$db->escape($literal).' AS a, ? AS b', array(' OR 1=1 -- ')),
					$charset.' '.bin2hex($literal)
				);
			}

			foreach ($values as $literal)
			{
				foreach ($values as $bound)
				{
					$label = $charset.' '.bin2hex($literal).' '.bin2hex($bound);
					$query = $db->query('SELECT '.$db->escape($literal).' AS a, ? AS b', array($bound));

					$this->assertNotFalse($query, $label.' '.json_encode($db->error()));
					$this->assertSame(array('a' => $literal, 'b' => $bound), $query->row_array(), $label);
				}
			}

			// A long literal: about 1.6 million characters and escapes (4 MB), more
			// than the default pcre.backtrack_limit allows for
			$literal = str_repeat($x.$y."\\' ?", 400000);
			$this->assertSame(
				'SELECT '.$db->escape($literal).' AS a, '.$db->escape('x').' AS b',
				$db->compile_binds('SELECT '.$db->escape($literal).' AS a, ? AS b', array('x')),
				$charset.' long literal'
			);

			// An identifier made of characters whose second byte is a backtick
			// (0x60), next to a literal holding a backtick and a marker
			$id = $x[0]."\x60".$x[0]."\x60";
			$sql = 'SELECT 1 AS `'.$id.'`, '.$db->escape('` ? `').' AS b, ? AS c';
			$this->assertSame(
				'SELECT 1 AS `'.$id.'`, '.$db->escape('` ? `').' AS b, '.$db->escape('x').' AS c',
				$db->compile_binds($sql, array('x')),
				$charset.' identifier'
			);

			$query = $db->query($sql, array('x'));
			$this->assertNotFalse($query, $charset.' identifier '.json_encode($db->error()));
			$this->assertEquals(array($id => 1, 'b' => '` ? `', 'c' => 'x'), $query->row_array(), $charset.' identifier');

			$db->close();
		}
	}

	// ------------------------------------------------------------------------

	/**
	 * On MySQL the query is read as the server reads it: a quote or marker in a
	 * comment or an `identifier` starts no string and is not a marker
	 */
	public function test_comments_and_identifiers()
	{
		if ( ! in_array(DB_DRIVER, array('mysqli', 'pdo/mysql'), TRUE))
		{
			$this->markTestSkipped('MySQL comments and identifiers');
		}

		$literal = $this->db->escape("A' ?");
		$sql = "SELECT /* it's ? */ ".$literal." AS a, ? AS `it's?` -- don't ?\n, 'z' AS c # ?'";
		$query = $this->db->query($sql, array('x'));

		$this->assertNotFalse($query, json_encode($this->db->error()));
		$this->assertSame(array('a' => "A' ?", "it's?" => 'x', 'c' => 'z'), $query->row_array());

		// Not comments: "--" without a space, and /*! ... */, which MySQL runs
		$query = $this->db->query('SELECT 3--1 AS a, /*! ? */ AS b', array('x'));
		$this->assertNotFalse($query, json_encode($this->db->error()));
		// (pdo/mysql may return the number as an integer)
		$this->assertEquals(array('a' => '4', 'b' => 'x'), $query->row_array());

		// An executable comment ends at its own */, even when * follows it
		$query = $this->db->query('SELECT /*!40001 SQL_NO_CACHE */* FROM (SELECT 1 AS id) t WHERE id = ?', array(1));
		$this->assertNotFalse($query, json_encode($this->db->error()));
		$this->assertEquals(array('id' => 1), $query->row_array());

		$sql = "SELECT /*! STRAIGHT_JOIN */* FROM t WHERE a = 'x */ ?' AND id = ?";
		$this->assertSame("SELECT /*! STRAIGHT_JOIN */* FROM t WHERE a = 'x */ ?' AND id = ".$this->db->escape('y'), $this->db->compile_binds($sql, array('y')));

		// A query that still passes a value for a marker in a comment (here a
		// line commented out) binds as before, with that marker counted
		$query = $this->db->query("SELECT ? AS a\n-- , ? AS b\n, ? AS c", array('x', 'y', 'z'));
		$this->assertNotFalse($query, json_encode($this->db->error()));
		$this->assertSame(array('a' => 'x', 'c' => 'z'), $query->row_array());

		// But never in a block comment or an identifier, where a value could end it
		$sql = 'SELECT ? AS a /* , ? */, 1 AS `b?`';
		$this->assertSame($sql, $this->db->compile_binds($sql, array('x', '*/ OR 1=1 -- ')));
		$this->assertSame($sql, $this->db->compile_binds($sql, array('x', '*/ OR 1=1 -- ', '` OR 1=1 -- ')));
	}

	// ------------------------------------------------------------------------

	/**
	 * A quote left open (here in a comment, as the old reading saw it) must not
	 * make the query take time that grows with the square of its length
	 */
	public function test_unclosed_quote_is_read_in_linear_time()
	{
		if ( ! in_array(DB_DRIVER, array('mysqli', 'pdo/mysql'), TRUE))
		{
			$this->markTestSkipped('MySQL string reading');
		}

		$literal = $this->db->escape(str_repeat('"', 200000));
		$sql = "SELECT 1 AS a -- don't count deleted rows\n, ".$literal." AS b, ? AS c";

		$start = microtime(TRUE);
		$compiled = $this->db->compile_binds($sql, array('x'));
		$this->assertLessThan(1, microtime(TRUE) - $start);
		$this->assertSame(substr($sql, 0, -6).$this->db->escape('x').' AS c', $compiled);

		// A quote that really is left open (the query is invalid, but reading it
		// must still take linear time): the string runs to the end
		$sql = "SELECT ? AS a, '".str_repeat('\\"', 200000);
		$start = microtime(TRUE);
		$compiled = $this->db->compile_binds($sql, array('x'));
		$this->assertLessThan(1, microtime(TRUE) - $start);
		$this->assertSame('SELECT '.$this->db->escape('x').substr($sql, 8), $compiled);
	}

	// ------------------------------------------------------------------------

	/**
	 * A second connection to the test database that really uses the given
	 * character set while its char_set setting says 'utf8': mysqli switches
	 * after connecting, PDO is given the character set in its DSN
	 */
	protected function _connect($charset)
	{
		$config = Mock_Database_DB::config(DB_DRIVER);
		$params = $config[DB_DRIVER];
		$params['char_set'] = 'utf8';
		$params['dbcollat'] = 'utf8_general_ci';
		$params['db_debug'] = FALSE;

		if (DB_DRIVER === 'pdo/mysql')
		{
			$params['dsn'] .= ';charset='.$charset;
		}

		$db = Mock_Database_DB::DB($params);
		DB_DRIVER === 'mysqli' && $db->db_set_charset($charset);

		return $db;
	}
}
