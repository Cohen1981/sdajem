<?php
/**
 * @copyright (c) 2025 Alexander Bahlo <abahlo@hotmail.de>
 * @license       GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Sda\Component\Sdajem\Administrator\Table;

use Exception;
use Joomla\CMS\Application\ApplicationHelper;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Date\Date;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Table\Table;
use Joomla\Database\DatabaseDriver;
use Joomla\Registry\Registry;
use Sda\Component\Sdajem\Administrator\Library\Enums\EventStatusEnum;
use Sda\Component\Sdajem\Administrator\Library\Trait\EventTableTrait;
use function defined;

// phpcs:disable PSR1.Files.SideEffects
defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * @package     Sda\Component\Sdajem\Administrator\Table
 * @since       1.0.0
 */
class EventTable extends Table
{
	/**
	 * Constructor
	 *
	 * @param   DatabaseDriver  $db  Database connector object
	 *
	 * @since   1.0.0
	 *
	 */
	public function __construct(DatabaseDriver $db)
	{
		$this->typeAlias = 'com_sdajem';
		parent::__construct('#__sdajem_events', 'id', $db);
	}

	/**
	 * Generate a valid alias from title / date.
	 * Remains public to be able to check for duplicated alias before saving
	 *
	 * @return  string
	 * @since   1.0.0
	 */
	public function generateAlias(): string
	{
		if (empty($this->alias))
		{
			$this->alias = ApplicationHelper::stringURLSafe($this->title . '-' . HTMLHelper::date($this->startDateTime, 'd.m.Y'));
		}

		if (trim(str_replace('-', '', $this->alias)) == '')
		{
			$this->alias = Factory::getDate()->format('Y-m-d-H-i-s');
		}

		return $this->alias;
	}

	/**
	 * @return boolean
	 * @throws Exception
	 * @since  1.0.0
	 */
	public function check(): bool
	{
		$app = Factory::getApplication();
		$params = ComponentHelper::getParams('com_sdajem');

		$isPrivate = false;

		// an event can be private and should not be shown to the public
		if (isset($this->params))
		{
			if (isset($this->params['private_event']))
			{
				$isPrivate = (bool)$this->params['private_event'];
			}
		}

		try
		{
			parent::check();
		}

		catch (Exception $e)
		{
			$app->enqueueMessage($e->getMessage(), 'error');

			return false;
		}

		// Check the publish down date is not earlier than publish up.
		if ($this->publish_down > $this->getDatabase()->getNullDate() && $this->publish_down < $this->publish_up)
		{
			$app->enqueueMessage(Text::_('JGLOBAL_START_PUBLISH_AFTER_FINISH'), 'warning');

			return false;
		}

		// set the created by to the logged in user
		if (!$this->created_by)
		{
			$this->created_by = Factory::getApplication()->getIdentity()->id;
		}

		// set the created date to the current date
		if (!$this->created)
		{
			$this->created = Date::getInstance()->toSql();
		}

		// Set publish_up, publish_down to null if not set
		if (!$this->publish_up)
		{
			$this->publish_up = Date::getInstance()->toSql();
		}

		if (!$this->publish_down)
		{
			$this->publish_down = null;
		}

		if (!$this->published)
		{
			$this->published = 1;
		}

		// set the hostId to null if not set
		if (!$this->hostId)
		{
			$this->hostId = null;
		}

		// set the organizerId to null if not set
		if (!$this->organizerId)
		{
			$this->organizerId = null;
		}

		// set the eventStatus to OPEN if not set and the access level to the administrated value
		if (!isset($this->eventStatus))
		{
			$this->eventStatus = EventStatusEnum::OPEN->value;
			$this->access      = $params->get('sda_public_planing');
		}

		// set the access level to the administrated value if the eventStatus is not CONFIRMED or the event is private
		if (!$this->eventStatus == EventStatusEnum::CONFIRMED->value || $isPrivate)
		{
			$this->access = $params->get('sda_public_planing');
		}
		else
		{
			$this->access = 1;
		}

		if (!$this->registerUntil)
		{
			$this->registerUntil = null;
		}

		if (!$this->state)
		{
			$this->state = 0;
		}

		if (!$this->ordering)
		{
			$this->ordering = 0;
		}

		$this->sdajem_location_id = ($this->sdajem_location_id !=='' ? $this->sdajem_location_id : null);

		return true;
	}

	/**
	 * @param   bool  $updateNulls  True to update fields even if they are null.
	 *
	 * @return boolean
	 * @since 1.0.2
	 *
	 */
	public function store($updateNulls = true): bool
	{
		// Transform the params field
		if (is_array($this->params))
		{
			$registry     = new Registry($this->params);
			$this->params = (string) $registry;
		}

		return parent::store($updateNulls);
	}
}
