<?php

namespace Elgg\Notifications;

use Elgg\Mocks\Database;
use Elgg\Database\RelationshipsTable;
use Elgg\Database\Select;
use Elgg\Exceptions\InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;

class SubscriptionsServiceUnitTest extends \Elgg\UnitTestCase {

	protected ?\ElggObject $object = null;
	
	protected ?SubscriptionsService $service = null;
	
	protected ?Database $db = null;
	
	protected ?SubscriptionNotificationEvent $event = null;

	public function up() {
		$this->object = $this->createObject();
		$this->db = _elgg_services()->db;

		_elgg_services()->notifications->registerMethod('apples');
		_elgg_services()->notifications->registerMethod('bananas');
		
		$this->event = new SubscriptionNotificationEvent($this->object, 'create');
		
		$this->service = $this->setupService();
	}
	
	public function down() {
		_elgg_services()->notifications->unregisterMethod('apples');
		_elgg_services()->notifications->unregisterMethod('bananas');
	}
	
	/**
	 * Create a SubscriptionService
	 *
	 * @return \Elgg\Notifications\SubscriptionsService
	 */
	protected function setupService(): SubscriptionsService {
		return new SubscriptionsService(
			$this->db,
			_elgg_services()->relationshipsTable,
			_elgg_services()->events
		);
	}

	public function testGetSubscriptionsWithNoMethodsProvided() {
		$this->assertEquals([], $this->service->getNotificationEventSubscriptions($this->event, []));
	}

	public function testGetSubscriptionsWithBadObject() {
		$this->assertEquals([], $this->service->getNotificationEventSubscriptions($this->event, [
			'apples',
			'bananas'
		]));
	}

	public function testQueryGenerationForRetrievingSubscriptionRelationships() {
		$methods = [
			'apples',
			'bananas'
		];

		$guids = array_unique(array_filter([$this->object->container_guid, $this->object->guid]));
		$select = Select::fromTable(RelationshipsTable::TABLE_NAME);
		$select->select('guid_one AS guid')
			->addSelect("GROUP_CONCAT(relationship SEPARATOR ',') AS methods")
			->where($select->compare('guid_two', 'in', $guids, ELGG_VALUE_GUID))
			->andWhere($select->compare('relationship', 'in', ['notify:apples', 'notify:bananas'], ELGG_VALUE_STRING))
			->groupBy('guid_one');
		
		$this->db->addQuerySpec([
			'sql' => $select->getSQL(),
			'params' => $select->getParameters(),
			'results' => function() {
				return [];
			},
			'times' => 1,
		]);

		$this->assertEquals([], $this->service->getNotificationEventSubscriptions($this->event, $methods));
	}

	public function testGetSubscriptionsForContainerWithNoMethodsProvided() {
		$container_guid = 132;
		
		$this->assertEquals([], $this->service->getSubscriptionsForContainer($container_guid, []));
	}

	#[DataProvider('invalidTypeSubtypeActionProvider')]
	public function testAddSubscriptionThrowsExceptionWithInvalidTypeSubtypeActionInput($type, $subtype, $action) {
		$this->expectException(InvalidArgumentException::class);
		$this->service->addSubscription($this->object->owner_guid, 'apples', $this->object->guid, $type, $subtype, $action);
	}

	#[DataProvider('invalidTypeSubtypeActionProvider')]
	public function testHasSubscriptionThrowsExceptionWithInvalidTypeSubtypeActionInput($type, $subtype, $action) {
		$this->expectException(InvalidArgumentException::class);
		$this->service->hasSubscription($this->object->owner_guid, 'apples', $this->object->guid, $type, $subtype, $action);
	}

	#[DataProvider('invalidTypeSubtypeActionProvider')]
	public function testRemoveSubscriptionThrowsExceptionWithInvalidTypeSubtypeActionInput($type, $subtype, $action) {
		$this->expectException(InvalidArgumentException::class);
		$this->service->removeSubscription($this->object->owner_guid, 'apples', $this->object->guid, $type, $subtype, $action);
	}

	#[DataProvider('invalidTypeSubtypeActionProvider')]
	public function testGetEntitySubscriptionsThrowsExceptionWithInvalidTypeSubtypeActionInput($type, $subtype, $action) {
		$this->expectException(InvalidArgumentException::class);
		$this->service->getEntitySubscriptions($this->object->guid, $this->object->owner_guid, ['apples'], $type, $subtype, $action);
	}
	
	public static function invalidTypeSubtypeActionProvider() {
		return [
			['foo', null, null],
			[null, 'foo', null],
			[null, null, 'foo'],
			['foo', 'bar', null],
			['foo', null, 'bar'],
			[null, 'foo', 'bar'],
		];
	}

	#[DataProvider('relationshipNameProvider')]
	public function testGetSubscriptionRelationshipName($expected, $method, $type = null, $subtype = null, $action = null) {
		$this->assertEquals($expected, $this->service->getSubscriptionRelationshipName($method, $type, $subtype, $action));
	}

	public static function relationshipNameProvider() {
		return [
			['notify:site', 'site'],
			['notify:site', 'site', 'type', null, null],
			['notify:site', 'site', null, 'subtype', null],
			['notify:site', 'site', null, null, 'action'],
			['notify:site', 'site', 'type', 'subtype', null],
			['notify:site', 'site', 'type', null, 'action'],
			['notify:site', 'site', null, 'subtype', 'action'],
			['notify:type:subtype:action:site', 'site', 'type', 'subtype', 'action'],
		];
	}
}
