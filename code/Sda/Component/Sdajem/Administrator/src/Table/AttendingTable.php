<?php
/**
 * @copyright (c) 2025 Alexander Bahlo <abahlo@hotmail.de>
 * @license       GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Sda\Component\Sdajem\Administrator\Table;

use Exception;
use Joomla\CMS\Application\ApplicationHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Table\Table;
use Joomla\Database\DatabaseDriver;
use Joomla\Registry\Registry;
use Sda\Component\Sdajem\Administrator\Model\EventModel;
use function defined;

// phpcs:disable PSR1.Files.SideEffects
defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * @package     Sda\Component\Sdajem\Administrator\Table
 * Fields
 * @since       1.0.0
 * @property  int    id
 * @property  int    $access
 * @property  string alias
 * @property  int    state
 * @property  int    ordering
 * @property  int    event_id
 * @property  int    users_user_id
 * @property  int    status
 * @property  string fittings
 * @property  int    is_interest
 */
class AttendingTable extends Table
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
		parent::__construct('#__sdajem_attendings', 'id', $db);
	}

	/**
	 * Generate a valid alias from title / date.
	 * Remains public to be able to check for duplicated alias before saving
	 *
	 * @return  string
	 * @throws Exception
	 * @since   1.0.0
	 */
	public function generateAlias(): string
	{
		$event       = (new EventModel())->getItem($this->event_id);
		$user        = Factory::getApplication()->getIdentity($this->users_user_id);
		$this->alias = $user->username . '-' . $event->title;

		$this->alias = ApplicationHelper::stringURLSafe($this->alias);

		if (trim(str_replace('-', '', $this->alias)) == '')
		{
			$this->alias = Factory::getDate()->format('Y-m-d-H-i-s');
		}

		return $this->alias;
	}

	/**
	 * @return boolean
	 * @throws Exception
	 * @since 1.0.0
	 */
	public function check(): bool
	{
		parent::check();

		if (!$this->access)
		{
			$this->access = 0;
		}

		if (!$this->state)
		{
			$this->state = 0;
		}

		if (!$this->ordering)
		{
			$this->ordering = 0;
		}

		return true;
	}

	/**
	 * @param   bool  $updateNulls
	 *
	 * @return bool
	 * @since 1.0.0
	 *
	 */
	public function store($updateNulls = true): bool
	{
		if (is_array($this->fittings))
		{
			$registry       = new Registry($this->fittings);
			$this->fittings = (string) $registry;
		}

		return parent::store($updateNulls);
	}
}
