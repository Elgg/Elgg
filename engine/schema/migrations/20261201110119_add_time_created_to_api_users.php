<?php

declare(strict_types=1);

use Phinx\Db\Adapter\MysqlAdapter;
use Phinx\Migration\AbstractMigration;

final class AddTimeCreatedToApiUsers extends AbstractMigration {
 
	/**
	 * Add a time_created column to the api_users table to keep track of the creation time
	 *
	 * @return void
	 */
	public function change(): void {
		if (!$this->hasTable('api_users')) {
			return;
		}
		
		$table = $this->table('api_users');
		if ($table->hasColumn('time_created')) {
			return;
		}
		
		$table->addColumn('time_created', 'integer', [
			'null' => false,
			'default' => '0',
			'limit' => MysqlAdapter::INT_REGULAR,
			'precision' => 11,
		]);
		
		$table->update();
	}
}
