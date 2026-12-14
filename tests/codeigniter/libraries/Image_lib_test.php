<?php

/**
 * Image manipulation library: transparency kept by the GD driver, and the
 * rotation angle check
 */
class Image_lib_test extends CI_TestCase {

	protected $dir;

	public function set_up()
	{
		if ( ! function_exists('imagecreatetruecolor'))
		{
			$this->markTestSkipped('GD not available');
		}

		$ci = $this->ci_instance();
		$ci->lang = $this->getMockBuilder('CI_Lang')->onlyMethods(array('load', 'line'))->getMock();
		$ci->lang->expects($this->any())->method('line')->willReturn(FALSE);

		$this->dir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'ci_image_lib_'.uniqid().DIRECTORY_SEPARATOR;
		mkdir($this->dir);
	}

	// --------------------------------------------------------------------

	public function tear_down()
	{
		if ($this->dir !== NULL)
		{
			array_map('unlink', glob($this->dir.'*'));
			rmdir($this->dir);
		}
	}

	// --------------------------------------------------------------------

	public function test_resize_keeps_webp_transparency()
	{
		if ( ! function_exists('imagewebp') OR ! function_exists('imagecreatefromwebp'))
		{
			$this->markTestSkipped('GD without WebP support');
		}

		$source = $this->_transparent_image('webp');
		$target = $this->dir.'resized.webp';

		$lib = new CI_Image_lib(array(
			'image_library' => 'gd2',
			'source_image' => $source,
			'new_image' => $target,
			'maintain_ratio' => FALSE,
			'width' => 4,
			'height' => 4
		));

		$this->assertTrue($lib->resize(), implode(' ', $lib->error_msg));
		$this->assertSame(127, $this->_alpha_at($target, 'webp'));
	}

	// --------------------------------------------------------------------

	public function test_resize_keeps_png_transparency()
	{
		$source = $this->_transparent_image('png');
		$target = $this->dir.'resized.png';

		$lib = new CI_Image_lib(array(
			'image_library' => 'gd2',
			'source_image' => $source,
			'new_image' => $target,
			'maintain_ratio' => FALSE,
			'width' => 4,
			'height' => 4
		));

		$this->assertTrue($lib->resize(), implode(' ', $lib->error_msg));
		$this->assertSame(127, $this->_alpha_at($target, 'png'));
	}

	// --------------------------------------------------------------------

	public function test_rotate_rejects_angle_with_extra_text()
	{
		// None of these is an allowed angle. The old loose check accepted some
		// of them ('90;id' == 90 on PHP 7, TRUE on any version), and the
		// ImageMagick driver passed the angle to the shell unescaped.
		foreach (array('90;id', '180 && id', '270|id', TRUE, 0, '-90', '0x5A', 1e20, '') as $angle)
		{
			$lib = new CI_Image_lib();
			$lib->image_library = 'imagemagick';
			$lib->library_path = $this->dir.'missing/convert';
			$lib->rotation_angle = $angle;

			$this->assertFalse($lib->rotate(), var_export($angle, TRUE));
			$this->assertSame(array('imglib_rotation_angle_required'), $lib->error_msg, var_export($angle, TRUE));
		}
	}

	// --------------------------------------------------------------------

	public function test_rotate_accepts_numeric_angle_forms()
	{
		$source = $this->_sized_image(6, 3);

		foreach (array(90, '90', 90.0, ' 90', '90 ', "90\n", 'vrt') as $i => $angle)
		{
			$target = $this->dir.'rotated'.$i.'.png';

			$lib = new CI_Image_lib(array(
				'image_library' => 'gd2',
				'source_image' => $source,
				'new_image' => $target,
				'rotation_angle' => $angle
			));

			$this->assertTrue($lib->rotate(), var_export($angle, TRUE).': '.implode(' ', $lib->error_msg));

			list($width, $height) = getimagesize($target);
			if ($angle === 'vrt')
			{
				$this->assertSame(array(6, 3), array($width, $height));
				$this->assertSame('vrt', $lib->rotation_angle);
			}
			else
			{
				// The angle is now the integer, so the new size is known
				$this->assertSame(array(3, 6), array($width, $height), var_export($angle, TRUE));
				$this->assertSame(90, $lib->rotation_angle);
				$this->assertSame(array(3, 6), array($lib->width, $lib->height), var_export($angle, TRUE));
			}
		}
	}

	// --------------------------------------------------------------------

	/**
	 * Write a PNG of the given size and return its path
	 */
	protected function _sized_image($width, $height)
	{
		$im = imagecreatetruecolor($width, $height);
		$path = $this->dir.'sized.png';
		imagepng($im, $path);

		return $path;
	}

	// --------------------------------------------------------------------

	/**
	 * Write an 8x8 fully transparent image and return its path
	 */
	protected function _transparent_image($type)
	{
		$im = imagecreatetruecolor(8, 8);
		imagealphablending($im, FALSE);
		imagesavealpha($im, TRUE);
		imagefill($im, 0, 0, imagecolorallocatealpha($im, 255, 0, 0, 127));

		$path = $this->dir.'source.'.$type;
		$type === 'webp' ? imagewebp($im, $path, 100) : imagepng($im, $path);

		return $path;
	}

	// --------------------------------------------------------------------

	protected function _alpha_at($path, $type)
	{
		$im = ($type === 'webp') ? imagecreatefromwebp($path) : imagecreatefrompng($path);

		return (imagecolorat($im, 1, 1) >> 24) & 0x7F;
	}
}
