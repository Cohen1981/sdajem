<?php
/**
 * @package        Sda\Component\Sdajem\Administrator\Library\Item
 * @subpackage     com_sdajem
 * @copyright   (C)) 2025 Survivants-d-Acre <https://www.survivants-d-acre.com>
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 * @since          1.5.3
 */

namespace Sda\Component\Sdajem\Administrator\Library\Item;

use Joomla\CMS\Factory;
use Joomla\CMS\User\User;
use Joomla\CMS\User\UserFactoryInterface;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\QueryInterface;
use Sda\Component\Sdajem\Administrator\Library\Collection\FittingsCollection;
use Sda\Component\Sdajem\Administrator\Library\Enums\IntAttStatus;
use Sda\Component\Sdajem\Administrator\Model\FittingsModel;

/**
 * @package     Sda\Component\Sdajem\Administrator\Library\Item
 *
 * @since       version 1.5.3
 */
class Attending extends ItemClass
{
	/**
	 * @var integer|null
	 * @since 1.5.3
	 * The primary Key of the table
	 */
	public ?int $id;

	/**
	 * @var integer|null
	 * @since 1.5.3
	 * Stores the joomla access level
	 */
	public ?int $access = 1;

	/**
	 * @var string|null
	 * @since 1.5.3
	 * The joomla alias for an item
	 */
	public ?string $alias;

	/**
	 * @var integer|null
	 * @since 1.5.3
	 * Represents the state or status of an entity.
	 */
	public ?int $state = 1;

	/**
	 * @var integer|null
	 * @since 1.5.3
	 * Specifies the ordering of items.
	 */
	public ?int $ordering = 0;

	/**
	 * @var integer|null
	 * @since 1.5.3
	 * Foreign key to the event table
	 */
	public ?int $event_id;

	/**
	 * @var integer|null
	 * @since 1.5.3
	 * Foreign key to the Users table
	 */
	public ?int $users_user_id;

	/**
	 * @var integer|null
	 * @since 1.5.3
	 * Represents the status of an attendance, which can be translated and set with the IntAttStatusEnum.
	 */
	public ?int $status = IntAttStatus::NA->value;

	/**
	 * @var string|null
	 * @since 1.5.3
	 * Stringified array of fittings
	 */
	public ?string $fittings = '';

	/**
	 * @var integer|null
	 * @since 1.5.3
	 * Represents if the user is interested in the event or attending.
	 */
	public ?int $is_interest;

	// additional properties
	/**
	 * @var string|null
	 * @since version 1.5.3
	 */
	public ?string $eventTitle;

	/**
	 * @var string|null
	 * @since version 2.0.0
	 */
	public ?string $eventAlias = '';

	/**
	 * @var int|null
	 * @since version 1.5.3
	 */
	public ?int $eventStatus;

	/**
	 * @var string|null
	 * @since version 1.5.3
	 */
	public ?string $startDateTime;

	/**
	 * @var string|null
	 * @since version 1.5.3
	 */
	public ?string $endDateTime;

	/**
	 * The User Object
	 * @var User|null
	 * @since version 2.3.0
	 */
	public ?User $attendee;

	/**
	 * All equipment the Attendee is taking to the event
	 * @var null|FittingsCollection
	 * @since version  1.5.3
	 */
	public ?FittingsCollection $fittingItems;

	/**
	 * @var IntAttStatus|null
	 * The user attending status to the event
	 * @since version 1.5.3
	 */
	public ?IntAttStatus $statusEnum;

	/**
	 * @param   array  $data  The item data as an array
	 *
	 * @return $this
	 *
	 * @since 1.5.3
	 */
	public static function createFromArray(array $data = []): static
	{
		if (empty($data))
		{
			$item = new static;
		}
		else
		{
			$item = parent::createFromArray($data);
		}

		if (!empty($item->fittings))
		{
			$fittingsModel = new FittingsModel();
			$item->fittingItems = $fittingsModel->getFittingsForIds(json_decode($item->fittings, true));
		}
		else
		{
			$item->fittingItems = null;
		}

		if (isset($item->users_user_id))
		{
			$item->attendee = Factory::getContainer()->get(UserFactoryInterface::class)->loadUserById($item->users_user_id);
		}

		$item->statusEnum = ($item->status) ? IntAttStatus::from($item->status) : IntAttStatus::NA;

		return $item;
	}

	/**
	 * @param   QueryInterface     $query
	 * @param   DatabaseInterface  $db
	 *
	 * @return  QueryInterface
	 *
	 * @since   2.0.0
	 */
	public static function getBaseQuery(QueryInterface $query, DatabaseInterface $db): QueryInterface
	{
		$query->select(
			$db->quoteName(
				[
					'a.id',
					'a.access',
					'a.alias',
					'a.state',
					'a.ordering',
					'a.event_id',
					'a.users_user_id',
					'a.status',
					'a.fittings',
					'a.is_interest'
				]
			)
		);
		$query->from($db->quoteName('#__sdajem_attendings', 'a'));

		// Join event
		$query->select($db->quoteName('e.title', 'eventTitle'))
			->select($db->quoteName('e.alias', 'eventAlias'))
			->select($db->quoteName('e.eventStatus', 'eventStatus'))
			->select($db->quoteName('e.startDateTime', 'startDateTime'))
			->select($db->quoteName('e.endDateTime', 'endDateTime'))
			->join(
				'LEFT',
				$db->quoteName('#__sdajem_events', 'e') . ' ON ' . $db->quoteName('e.id') . '=' . $db->quoteName('a.event_id')
			);

		// Join over User as attendee
		$query->select($db->quoteName('at.username', 'attendeeName'))
			->join(
				'LEFT',
				$db->quoteName('#__users', 'at') . ' ON ' . $db->quoteName('at.id') . ' = ' . $db->quoteName('a.users_user_id')
			);

		return $query;
	}
}
