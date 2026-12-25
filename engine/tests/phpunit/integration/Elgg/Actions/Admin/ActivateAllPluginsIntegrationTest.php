<?php

namespace Elgg\Actions\Admin;

use Elgg\ActionResponseTestCase;
use Elgg\Http\ErrorResponse;
use Elgg\Http\OkResponse;

class ActivateAllPluginsIntegrationTest extends ActionResponseTestCase {

	/**
	 * @var \ElggPlugin[]
	 */
	protected array $plugins = [];

	public function up() {
		parent::up();
		
		_elgg_services()->config->plugins_path = $this->normalizeTestFilePath('mod/');
		_elgg_services()->logger->disable();
		_elgg_services()->session_manager->setLoggedInUser($this->getAdmin());
	}

	public function down() {
		foreach ($this->plugins as $plugin) {
			$plugin->delete();
		}
	}

	protected function createPlugin(string $plugin_id, int $time_created): \ElggPlugin {
		$plugin = \ElggPlugin::fromId($plugin_id);
		$plugin->time_created = $time_created;
		$plugin->save();
		
		return $this->plugins[] = $plugin;
	}

	public function testNoErrorWhenDependencyIsActivatedLater() {
		// newest plugins are activated first, so the dependent plugin needs a second pass
		$parent = $this->createPlugin('parent_plugin', time() - 100);
		$dependent = $this->createPlugin('dependent_plugin', time());
		
		$response = $this->executeAction('admin/plugins/activate_all', [
			'guids' => "{$dependent->guid},{$parent->guid}",
		]);
		
		$this->assertTrue($parent->isActive());
		$this->assertTrue($dependent->isActive());
		$this->assertInstanceOf(OkResponse::class, $response);
	}

	public function testErrorWhenDependencyIsMissing() {
		$dependent = $this->createPlugin('dependent_plugin', time());
		
		$response = $this->executeAction('admin/plugins/activate_all', [
			'guids' => (string) $dependent->guid,
		]);
		
		$this->assertFalse($dependent->isActive());
		$this->assertInstanceOf(ErrorResponse::class, $response);
	}
}
