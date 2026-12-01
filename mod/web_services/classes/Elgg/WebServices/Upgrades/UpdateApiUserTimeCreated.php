<?php

namespace Elgg\WebServices\Upgrades;

use Elgg\Database\ApiUsersTable;
use Elgg\Database\Clauses\JoinClause;
use Elgg\Database\QueryBuilder;
use Elgg\Database\Update;
use Elgg\Upgrade\Result;
use Elgg\Upgrade\SystemUpgrade;

/**
 * Update the api_users table with the time_created value of known keys
 *
 * @since 7.2
 */
class UpdateApiUserTimeCreated extends SystemUpgrade {
	
	/**
	 * {@inheritdoc}
	 */
	public function getVersion(): int {
		return 2026120101;
	}
	
	/**
	 * {@inheritdoc}
	 */
	public function shouldBeSkipped(): bool {
		return empty($this->countItems());
	}
	
	/**
	 * {@inheritdoc}
	 */
	public function needsIncrementOffset(): bool {
		return false;
	}
	
	/**
	 * {@inheritdoc}
	 */
	public function countItems(): int {
		return elgg_count_entities($this->getOptions());
	}
	
	/**
	 * {@inheritdoc}
	 */
	public function run(Result $result, $offset): Result {
		/** @var \ElggBatch $keys */
		$keys = elgg_get_entities($this->getOptions([
			'offset' => $offset,
		]));
		
		/** @var \ElggApiKey $key */
		foreach ($keys as $key) {
			$api_key = $key->getKeys();
			if (empty($api_key)) {
				$result->addFailures();
				$keys->reportFailure();
				continue;
			}
			
			$update = Update::table(ApiUsersTable::TABLE_NAME);
			$update->set('time_created', $update->param($key->time_created, ELGG_VALUE_TIMESTAMP))
				->where($update->compare('id', '=', $api_key->id, ELGG_VALUE_ID));
			
			if (!elgg()->db->updateData($update)) {
				$result->addFailures();
				$keys->reportFailure();
				continue;
			}
			
			$result->addSuccesses();
		}
		
		return $result;
	}
	
	/**
	 * Get the basic options for this upgrade
	 *
	 * @param array $options additional options
	 *
	 * @return array
	 * @see elgg_get_entities()
	 */
	protected function getOptions(array $options = []): array {
		$defaults = [
			'type' => 'object',
			'subtype' => \ElggApiKey::SUBTYPE,
			'joins' => [
				new JoinClause(ApiUsersTable::TABLE_NAME, 'api', function(QueryBuilder $qb, $joined_alias, $main_alias) {
					$md = $qb->joinMetadataTable($main_alias, 'guid', 'public_key');
					
					return $qb->compare("{$joined_alias}.api_key", '=', "{$md}.value");
				}),
			],
			'wheres' => [
				function(QueryBuilder $qb, $main_alias) {
					return $qb->compare('api.time_created', '=', 0, ELGG_VALUE_TIMESTAMP);
				},
			],
			'limit' => 50,
			'batch' => true,
			'batch_inc_offset' => $this->needsIncrementOffset(),
		];
		
		return array_merge($defaults, $options);
	}
}
