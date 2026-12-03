<?php

namespace Elgg;

/**
 * System messages service
 *
 * Use elgg()->system_messages
 *
 * @since 1.11.0
 */
class SystemMessagesService {

	public const string SUCCESS = 'success';
	public const string ERROR = 'error';
	public const string SESSION_KEY = '_elgg_msgs';

	/**
	 * Constructor
	 *
	 * @param \ElggSession $session The Elgg session
	 */
	public function __construct(protected \ElggSession $session) {
	}

	/**
	 * Empty and return the given register or all registers. In each case, the return value is
	 * a filtered version of the full registers array.
	 *
	 * @return array The array of registers dumped
	 * @internal
	 */
	public function dumpRegister(): array {
		$result = $this->loadRegisters();
		$this->clearRegisters();
		
		return $result;
	}

	/**
	 * Counts the number of messages, either globally or in a particular register
	 *
	 * @param string $register_name Optionally, the register
	 *
	 * @return integer The number of messages
	 * @deprecated 7.2
	 */
	public function count(string $register_name = ''): int {
		$set = $this->loadRegisters();
		$count = 0;

		foreach ($set as $prop => $values) {
			if ($register_name === $prop || $register_name === '') {
				$count += count($values);
			}
		}

		return $count;
	}

	/**
	 * Registers a success system message
	 *
	 * @param string|array $options a single string or an array of system message options
	 *
	 * @return void
	 */
	public function addSuccessMessage(string|array $options): void {
		if (!is_array($options)) {
			$options = ['message' => $options];
		}

		$options['type'] = self::SUCCESS;
		
		$this->addMessage($options);
	}

	/**
	 * Registers a error system message
	 *
	 * @param string|array $options a single string or an array of system message options
	 *
	 * @return void
	 */
	public function addErrorMessage(string|array $options): void {
		if (!is_array($options)) {
			$options = ['message' => $options];
		}

		$options['type'] = self::ERROR;
		
		$this->addMessage($options);
	}

	/**
	 * Adds a message to the registry
	 *
	 * @param \ElggSystemMessage|array $message Error or errors to add
	 *
	 * @see \ElggSystemMessage::factory()
	 *
	 * @return void
	 *
	 * @since 4.2.0
	 */
	public function addMessage(\ElggSystemMessage|array $message): void {
		if (is_array($message)) {
			$message = \ElggSystemMessage::factory($message);
		}
		
		if (empty($message->getMessage())) {
			return;
		}
		
		$registers = $this->loadRegisters();
		$registers[$message->getType()][] = $message;

		$this->session->set(self::SESSION_KEY, $registers);
	}

	/**
	 * Load the registers from the session
	 *
	 * @return array
	 */
	public function loadRegisters(): array {
		return $this->session->get(self::SESSION_KEY, []);
	}
	
	/**
	 * Clears the registers from the session
	 *
	 * @return void
	 */
	public function clearRegisters(): void {
		$this->session->set(self::SESSION_KEY, []);
	}

	/**
	 * Save the registers to the session
	 *
	 * The method of displaying these messages differs depending upon plugins and
	 * viewtypes.  The core default viewtype retrieves messages in
	 * {@link views/default/page/shells/default.php} and displays messages as
	 * javascript popups.
	 *
	 * Messages are stored as strings in the Elgg session as ['msg'][$register] array.
	 *
	 * @param array $set The set of registers
	 * @return void
	 * @deprecated 7.2
	 */
	public function saveRegisters(array $set): void {
		$filter = function ($el) {
			return ($el instanceof \ElggSystemMessage) && $el->getMessage() !== '';
		};

		$data = [];
		foreach ($set as $prop => $values) {
			if (!is_array($values)) {
				continue;
			}
			
			$arr = array_filter($values, $filter);
			if (!empty($arr)) {
				$data[$prop] = array_values($arr);
			}
		}

		$this->session->set(self::SESSION_KEY, $data);
	}
}
