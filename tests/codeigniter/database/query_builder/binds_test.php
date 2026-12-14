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

	public function test_long_escaped_string_next_to_a_marker()
	{
		// Long enough to exceed the PCRE JIT stack with an alternation pattern
		// such as '(?:\\.|[^'\\])*'
		$literal = str_repeat("It's ? 10 KB\\ ", 1000);
		$query = $this->db->query('SELECT '.$this->db->escape($literal).' AS a, ? AS b', array('x'));

		$this->assertNotFalse($query);
		$this->assertSame(array('a' => $literal, 'b' => 'x'), $query->row_array());
	}
}
