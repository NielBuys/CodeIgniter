<?php

/**
 * Image manipulation library: the NetPBM command line
 *
 * Runs stand-in NetPBM programs (shell scripts that pass the image through
 * unchanged), so it needs a Unix shell and exec().
 */
class Image_lib_netpbm_test extends CI_TestCase {

	protected $dir;
	protected $cwd;
	protected $path;

	public function set_up()
	{
		if (DIRECTORY_SEPARATOR !== '/' OR ! function_exists('exec') OR ! function_exists('imagecreatetruecolor'))
		{
			$this->markTestSkipped('Needs a Unix shell, exec() and GD');
		}

		$ci = $this->ci_instance();
		$ci->lang = $this->getMockBuilder('CI_Lang')->onlyMethods(array('load', 'line'))->getMock();
		$ci->lang->expects($this->any())->method('line')->willReturn(FALSE);

		$this->dir = sys_get_temp_dir().'/ci_image_lib_netpbm_'.uniqid().'/';
		if (strpos($this->dir, ' ') !== FALSE)
		{
			// library_path is used unquoted in the command
			$this->dir = NULL;
			$this->markTestSkipped('The temporary directory path contains a space');
		}

		mkdir($this->dir.'bin', 0777, TRUE);

		// Stand-ins for the three programs a PNG rotation uses
		foreach (array('pngtopnm' => 'cat "$1"', 'pnmflip' => 'cat', 'ppmtopng' => 'cat') as $name => $body)
		{
			file_put_contents($this->dir.'bin/'.$name, "#!/bin/sh\n".$body."\n");
			chmod($this->dir.'bin/'.$name, 0755);
		}

		// Only the first program is run from library_path; the others are
		// looked up on the PATH
		$this->path = getenv('PATH');
		putenv('PATH='.$this->dir.'bin:'.$this->path);

		// A shell command in the destination folder name runs in the
		// current directory, so keep that inside the test folder
		$this->cwd = getcwd();
		chdir($this->dir);
	}

	// --------------------------------------------------------------------

	public function tear_down()
	{
		if ($this->dir === NULL)
		{
			return;
		}

		chdir($this->cwd);
		putenv('PATH='.$this->path);
		exec('rm -rf '.escapeshellarg($this->dir));
	}

	// --------------------------------------------------------------------

	public function test_destination_folder_is_escaped()
	{
		$out = $this->dir.'out $(touch pwned) dir/';
		mkdir($out);
		$source = $this->_image($this->dir.'source.png');

		$lib = new CI_Image_lib(array(
			'image_library' => 'netpbm',
			'library_path' => $this->dir.'bin/',
			'source_image' => $source,
			'new_image' => $out.'rotated.png',
			'rotation_angle' => 180
		));

		$this->assertTrue($lib->rotate(), implode(' ', $lib->error_msg));
		$this->assertFileDoesNotExist($this->dir.'pwned');
		$this->assertFileEquals($source, $out.'rotated.png');
		$this->assertSame(array('rotated.png'), $this->_files($out));
	}

	// --------------------------------------------------------------------

	public function test_temporary_file_is_removed_after_a_failure()
	{
		$out = $this->dir.'out/';
		mkdir($out);
		$source = $this->_image($this->dir.'source.png');
		file_put_contents($this->dir.'bin/ppmtopng', "#!/bin/sh\ncat > /dev/null\nexit 1\n");

		$lib = new CI_Image_lib(array(
			'image_library' => 'netpbm',
			'library_path' => $this->dir.'bin/',
			'source_image' => $source,
			'new_image' => $out.'rotated.png',
			'rotation_angle' => 180
		));

		$this->assertFalse($lib->rotate());
		$this->assertSame(array('imglib_image_process_failed'), $lib->error_msg);
		$this->assertSame(array(), $this->_files($out));
	}

	// --------------------------------------------------------------------

	public function test_unwritable_destination_folder_fails()
	{
		$out = $this->dir.'locked/';
		mkdir($out);
		$source = $this->_image($this->dir.'source.png');

		$lib = new CI_Image_lib(array(
			'image_library' => 'netpbm',
			'library_path' => $this->dir.'bin/',
			'source_image' => $source,
			'new_image' => $out.'rotated.png',
			'rotation_angle' => 180
		));

		chmod($out, 0555);
		clearstatcache();
		if (is_writable($out))
		{
			chmod($out, 0755);
			$this->markTestSkipped('This user can write to a read-only folder (root)');
		}

		$result = $lib->rotate();
		chmod($out, 0755);

		$this->assertFalse($result);
		$this->assertSame(array('imglib_image_process_failed'), $lib->error_msg);
		$this->assertSame(array(), $this->_files($out));
	}

	// --------------------------------------------------------------------

	protected function _image($path)
	{
		imagepng(imagecreatetruecolor(4, 2), $path);
		return $path;
	}

	// --------------------------------------------------------------------

	protected function _files($dir)
	{
		return array_values(array_diff(scandir($dir), array('.', '..')));
	}
}
