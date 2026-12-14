<?php

/**
 * File cache driver: cache IDs stay inside the cache directory
 */
class Cache_file_test extends CI_TestCase {

	protected $dir;
	protected $cache;

	public function set_up()
	{
		$this->helper('file');
		require_once(SYSTEM_PATH.'libraries/Driver.php');
		require_once(SYSTEM_PATH.'libraries/Cache/drivers/Cache_file.php');

		// A real directory: the checks are about paths outside it
		$this->dir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'ci_cache_file_'.uniqid().DIRECTORY_SEPARATOR;
		mkdir($this->dir.'cache'.DIRECTORY_SEPARATOR.'sub', 0777, TRUE);

		$ci = $this->ci_instance();
		$ci->load = $this->getMockBuilder('CI_Loader')->disableOriginalConstructor()->onlyMethods(array('helper'))->getMock();
		$ci->config = $this->getMockBuilder('CI_Config')->disableOriginalConstructor()->onlyMethods(array('item'))->getMock();
		$ci->config->expects($this->any())->method('item')->willReturn($this->dir.'cache'.DIRECTORY_SEPARATOR);

		$this->cache = new CI_Cache_file();
	}

	// --------------------------------------------------------------------

	public function tear_down()
	{
		$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($this->dir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
		foreach ($it as $file)
		{
			$file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
		}

		rmdir($this->dir);
	}

	// --------------------------------------------------------------------

	public function test_ids_with_parent_segments_are_refused()
	{
		$outside = $this->dir.'outside.txt';
		$contents = serialize(array('time' => time(), 'ttl' => 0, 'data' => 'secret'));
		file_put_contents($outside, $contents);

		foreach (array('../outside.txt', 'sub/../../outside.txt', 'sub\\..\\..\\outside.txt', '..') as $id)
		{
			$this->assertFalse($this->cache->get($id), $id);
			$this->assertFalse($this->cache->get_metadata($id), $id);
			$this->assertFalse($this->cache->save($id, 'overwritten'), $id);
			$this->assertFalse($this->cache->increment($id), $id);
			$this->assertFalse($this->cache->delete($id), $id);
		}

		$this->assertFalse($this->cache->save("item\0.php", 'data'));
		$this->assertFileExists($outside);
		$this->assertSame($contents, file_get_contents($outside));
	}

	// --------------------------------------------------------------------

	public function test_plain_and_subdirectory_ids_still_work()
	{
		foreach (array('item', 'sub/item', 'a..b', 'sub/..item', 'item..') as $id)
		{
			$this->assertTrue($this->cache->save($id, 'value', 0), $id);
			$this->assertSame('value', $this->cache->get($id), $id);
			$this->assertIsArray($this->cache->get_metadata($id), $id);
			$this->assertTrue($this->cache->delete($id), $id);
			$this->assertFalse($this->cache->get($id), $id);
		}
	}
}
