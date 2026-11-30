<?php

namespace Elgg\Upgrade;

use Elgg\Helpers\Upgrade\TestBatch;
use Elgg\Helpers\Upgrade\NonRequiredTestBatch;

class LocatorUnitTest extends \Elgg\UnitTestCase {

	protected ?\ElggPlugin $plugin = null;

	public function up() {
		$this->plugin = \ElggPlugin::fromId('test_plugin', $this->normalizeTestFilePath('mod/'));
	}

	public function testCanGetPluginUpgrade() {
		elgg_call(ELGG_IGNORE_ACCESS, function() {
			$class = TestBatch::class;
			
			$upgrade = _elgg_services()->upgradeLocator->getUpgrade($class, 'test_plugin');
	
			$this->assertNotEmpty($upgrade);
	
			$this->assertInstanceOf(\ElggUpgrade::class, $upgrade);
			$this->assertEquals('test_plugin:2016101900', $upgrade->id);
			$this->assertEquals('test_plugin', $upgrade->getComponent());
			$this->assertEquals('2016101900', $upgrade->getVersion());
			
			$batch = _elgg_services()->upgradeLocator->getBatch($class, $upgrade);
			$this->assertInstanceOf(\ElggUpgrade::class, $batch->getUpgrade());
			$this->assertEquals($upgrade->guid, $batch->getUpgrade()->guid);
		});
	}

	public function testIgnoresNonRequiredUpgrade() {
		$class = NonRequiredTestBatch::class;

		$upgrade = _elgg_services()->upgradeLocator->getUpgrade($class, 'test_plugin');

		$batch = $upgrade->getBatch();

		$this->assertTrue($batch->shouldBeSkipped());
	}
}
