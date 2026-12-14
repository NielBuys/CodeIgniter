<?php

/**
 * sanitize_filename(): backslashes cannot form a path traversal
 */
class Security_sanitize_filename_test extends CI_TestCase {

	protected $security;

	public function set_up()
	{
		$this->ci_set_config('charset', 'UTF-8');
		$this->security = new Mock_Core_Security();
	}

	// --------------------------------------------------------------------

	public function test_backslashes_do_not_form_parent_segments()
	{
		$b = '\\';
		$strings = array(
			'..'.$b.$b.'..'.$b.$b.'index.php',
			'.'.$b.'./.'.$b.'./application/config/database.php',
			'..'.$b.'/..'.$b.'/index.php',
			'.'.$b.$b.'.'.$b.'/index.php',
			'report'.$b.'0.txt',
			'report'.$b.$b.'0.txt'
		);

		foreach ($strings as $in)
		{
			foreach (array(FALSE, TRUE) as $relative_path)
			{
				$out = $this->security->sanitize_filename($in, $relative_path);
				$label = json_encode($in).($relative_path ? ' (relative path)' : '').' => '.json_encode($out);

				$this->assertFalse(strpos($out, $b), $label);
				$this->assertFalse(strpos($out, "\0"), $label);
				$this->assertFalse(strpos($out, '../'), $label);
				$relative_path OR $this->assertFalse(strpos($out, '/'), $label);
			}
		}
	}

	// --------------------------------------------------------------------

	public function test_ordinary_names_are_unchanged()
	{
		$b = '\\';

		$this->assertSame('photo.jpg', $this->security->sanitize_filename('photo.jpg'));
		$this->assertSame('dir/photo.jpg', $this->security->sanitize_filename('dir/photo.jpg', TRUE));
		$this->assertSame('foo', $this->security->sanitize_filename('./<!--foo-->'));

		// A single backslash was already removed (by stripslashes())
		$this->assertSame('dirfile.txt', $this->security->sanitize_filename('dir'.$b.'file.txt'));
	}
}
