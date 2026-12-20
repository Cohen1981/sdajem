<?php
/**
 * @copyright (c) 2025 Alexander Bahlo <abahlo@hotmail.de>
 * @license       GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Sda\Component\Sdajem\Administrator\Library\Item;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\QueryInterface;
use Joomla\Registry\Registry;
use Sda\Component\Sdajem\Administrator\Library\Collection\AttendingsCollection;
use Sda\Component\Sdajem\Administrator\Library\Collection\CommentsCollection;
use Sda\Component\Sdajem\Administrator\Library\Collection\FittingsCollection;
use Sda\Component\Sdajem\Administrator\Library\Enums\EventStatus;
use Sda\Component\Sdajem\Administrator\Model\AttendingsModel;
use Sda\Component\Sdajem\Administrator\Model\CommentsModel;
use Sda\Component\Sdajem\Administrator\Model\FittingsModel;
use Sda\Component\Sdajem\Site\Model\LocationModel;
use Sda\Component\Sdajem\Site\Model\UserModel;

/**
 * @package     Sda\Component\Sdajem\Site\Model\Item
 * @since       1.4.0
 * For programming convenience, the class gives type hinting for the class properties.
 * For frontend use there are additional fields with information from foreign tables
 */
class Event extends ItemClass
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
	 * @var string|null
	 * @since 1.5.3
	 * Creation datetime of this item
	 */
	public ?string $created;

	/**
	 * @var integer|null
	 * @since 1.5.3
	 * User id of creator
	 */
	public ?int $created_by;

	/**
	 * @var integer|null
	 * @since 1.5.3
	 * Joomla publishing state
	 */
	public ?int $published = 1;

	/**
	 * @var string|null
	 * @since 1.5.3
	 * Stores the publish-up date and time in string format
	 */
	public ?string $publish_up;

	/**
	 * @var string|null
	 * @since 1.5.3
	 * Represents the date and time when the content will stop being published.
	 */
	public ?string $publish_down;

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
	 * @var string|null
	 * @since 1.5.3
	 * Stores the event title
	 */
	public ?string $title;

	/**
	 * @var string|null
	 * @since 1.5.3
	 * Holds the description or details of the event.
	 */
	public ?string $description;

	/**
	 * @var string|null
	 * @since 1.5.3
	 * Stores the external URL to the event as a string.
	 */
	public ?string $url;

	/**
	 * @var string|null
	 * @since 1.5.3
	 * Holds the URL or path to the image resource
	 */
	public ?string $image;

	/**
	 * @var integer|null
	 * @since 1.5.3
	 * Represents the unique identifier for the sdajem location.
	 */
	public ?int $sdajem_location_id;

	/**
	 * @var integer|null
	 * @since 1.5.3
	 * Represents the identifier of the host. Foreign key to #__contact_details
	 */
	public ?int $hostId;

	/**
	 * @var integer|null
	 * @since 1.5.3
	 * Represents the unique identifier for the organizer. Foreign key to #__users
	 */
	public ?int $organizerId;

	/**
	 * @var string|null
	 * @since 1.5.3
	 * Represents the start date and time.
	 */
	public ?string $startDateTime;

	/**
	 * @var string|null
	 * @since 1.5.3
	 * Represents the end date and time.
	 */
	public ?string $endDateTime;

	/**
	 * @var integer|null
	 * @since 1.5.3
	 * Indicates if the event is an all-day event. 1 if true
	 */
	public ?int $allDayEvent;

	/**
	 * @var integer|null
	 * @since 1.5.3
	 * Represents the status of an event, which can be translated and set with the EventStatusEnum.
	 */
	public ?int $eventStatus = EventStatus::PLANNING->value;

	/**
	 * @var integer
	 * @since 1.5.3
	 * Indicates whether the event has been cancelled. Cancelled events will be shown on ListView.
	 */
	public int $isCancelled = 0;

	/**
	 * @var string|array|null
	 * @since 1.5.3
	 * Holds configuration parameters for the event. For example, if users can register for the event.
	 */
	public string|array|null $params;

	/**
	 * @var string|null
	 * @since 1.5.3
	 * Holds the SVG content as a string or null if not set
	 */
	public ?string $svg;

	/**
	 * @var string|null
	 * @since 1.5.3
	 * Stores the registration expiration time or date
	 */
	public ?string $registerUntil;

	/**
	 * @var string|null
	 * accessLevel
	 * The access level of the event.
	 * @since 2.1.0
	 */
	public ?string $accessLevel;

	// Additional properties

	/**
	 * @var EventStatus|null
	 * Enum for the event status. For convenience set at construction of this class.
	 * @since 1.4.0
	 */
	public ?EventStatus $eventStatusEnum;

	/**
	 * @var Registry|null
	 * Registry for the event parameters. For convenience set at construction of this class.
	 * @since 1.4.0
	 */
	public ?Registry $paramsRegistry;

	/**
	 * @var Location|null
	 * location
	 * The location of the event.
	 * @since 2.1.0
	 */
	public ?Location $location;

	/**
	 * @var UserModel|null
	 * organizer
	 * The organizer of the event.
	 * @since 2.1.0
	 */
	public ?UserModel $organizer;

	/**
	 * @var CommentsCollection|null
	 * commens to the event
	 * @since version 2.1.0
	 */
	public ?CommentsCollection $comments;

	/**
	 * @var array|null
	 * Array of SVGs for the event.
	 * @since 1.5.3
	 */
	public ?array $svgs = [];

	/**
	 * @var AttendingsCollection|null
	 * interests/ attendings to the event
	 * @since version 2.1.0
	 */
	public ?AttendingsCollection $interests;

	/**
	 * @var FittingsCollection|null
	 * fittings for the event
	 * @since version 2.1.0
	 */
	public ?FittingsCollection $eventFittings;

	/**
	 * Retrieves the start date and time of an event.
	 *
	 * @param   bool  $iCal  Indicates if the date and time should be formatted for iCal.
	 *
	 * @return string     The formatted start date and time. The format is 'd-m-Y' if it is an all-day event
	 *                    and 'd-m-Y H:i' otherwise.
	 * @since 1.5.3
	 */
	public function getStart(bool $iCal = false): string
	{
		if ($this->allDayEvent)
		{
			if ($iCal)
			{
				return HTMLHelper::date($this->startDateTime, 'Ymd');
			}
			else
			{
				return HTMLHelper::date($this->startDateTime, 'd.m.Y');
			}
		}
		elseif ($iCal)
		{
			return HTMLHelper::date($this->startDateTime, 'Ymd\THi') . '00Z';
		}
		else
		{
			return HTMLHelper::date($this->startDateTime, 'd.m.Y H:i');
		}
	}

	/**
	 *
	 * @return Registry|null    the parameters of the event or null
	 *
	 * @since 2.2.3
	 */
	public function getEventParams(): ?Registry
	{
		if (isset($this->params))
		{
			if (is_array($this->params))
			{
				return new Registry($this->params);
			}
			else
			{
				return new Registry(json_decode($this->params));
			}
		}
		else
		{
			return null;
		}
	}

	/**
	 * Retrieves the end date and time of an event.
	 *
	 * @param   bool  $iCal  Indicates if the date and time should be formatted for iCal.
	 *
	 * @return string The formatted end date and time. The format is 'd-m-Y' if it is an all-day event
	 *                and 'd-m-Y H:i' otherwise.
	 * @since 1.5.3
	 */
	public function getEnd(bool $iCal = false): string
	{
		if ($this->allDayEvent)
		{
			if ($iCal)
			{
				$endDate = date_add(
					date_create($this->endDateTime),
					date_interval_create_from_date_string('1 day')
				);

				return $endDate->format('Ymd');
			}
			else
			{
				return HTMLHelper::date($this->endDateTime, 'd.m.Y');
			}
		}
		elseif ($iCal)
		{
			return HTMLHelper::date($this->endDateTime, 'Ymd\THi') . '00Z';
		}
		else
		{
			return HTMLHelper::date($this->endDateTime, 'd.m.Y H:i');
		}
	}

	/**
	 * Constructs and retrieves the base query for fetching event data.
	 *
	 * @param   QueryInterface     $query  The query object to be populated with selections and source table.
	 * @param   DatabaseInterface  $db     The database interface used for quoting table and column names.
	 *
	 * @return QueryInterface The modified query object with specified selections and source table for events.
	 * @since 1.0.0
	 */
	public static function getBaseQuery(QueryInterface $query, DatabaseInterface $db): QueryInterface
	{
		$query->select(
			$db->quoteName(
				[
					'a.id',
					'a.access',
					'a.alias',
					'a.created',
					'a.created_by',
					'a.published',
					'a.publish_up',
					'a.publish_down',
					'a.state',
					'a.ordering',
					'a.title',
					'a.description',
					'a.url',
					'a.startDateTime',
					'a.endDateTime',
					'a.allDayEvent',
					'a.sdajem_location_id',
					'a.image',
					'a.eventStatus',
					'a.organizerId',
					'a.registerUntil',
					'a.hostId',
					'a.isCancelled',
					'a.params',
					'a.svg',
				]
			)
		);
		$query->from($db->quoteName('#__sdajem_events', 'a'));

		// Join over the asset groups.
		$query->select($db->quoteName('ag.title', 'accessLevel'))
			->join(
				'LEFT',
				$db->quoteName('#__viewlevels', 'ag') . ' ON ' . $db->quoteName(
					'ag.id'
				) . ' = ' . $db->quoteName('a.access')
			);

		return $query;
	}

	/**
	 * @param   array  $data  the event data as an array
	 *
	 * @return self
	 * @throws \Exception
	 * @since 1.4.0
	 *
	 */
	public static function createFromArray(array $data = []): static
	{
		$item = parent::createFromArray($data);

		$params = ComponentHelper::getParams('com_sdajem');

		$item->eventStatusEnum = (isset($data['eventStatus'])) ? EventStatus::from($data['eventStatus']) : EventStatus::from($item->eventStatus);
		$item->paramsRegistry  = (isset($data['params'])) ? new Registry($data['params']) : new Registry($item->params);

		if (isset($data['location']))
		{
			$item->location = new Location($data['location']);
		}
		else
		{
			$locMod = new LocationModel();

			if (isset($data['sdajem_location_id']))
			{
				$item->location = $locMod->getItem($data['sdajem_location_id']);
			}
			elseif (isset($item->sdajem_location_id))
			{
				$locMod->getItem($item->sdajem_location_id);
			}
		}

		if (isset($data['organizerId']))
		{
			$item->organizer = new UserModel($data['organizerId']);
		}
		elseif (isset($item->organizerId))
		{
			$item->organizer = new UserModel($item->organizerId);
		}

		if ($params->get('sda_events_use_comments'))
		{
			$commentsModel  = new CommentsModel();
			$item->comments = $commentsModel->getCommentsToEvent($item->id);
		}

		if ($params->get('sda_use_attending') && isset($item->id))
		{
			$attendingsModel = new AttendingsModel();
			$item->interests = $attendingsModel->getAttendingsToEvent($item->id);

			if ($params->get('use_fittings') || $params->get('sda_events_use_planer'))
			{
				$fittingsModel       = new FittingsModel();
				$item->eventFittings = $fittingsModel->getFittingsForEvent($item->id);
			}
		}

		$item->svgs = (isset($data['svg'])) ? (array) json_decode($data['svg']) : [];

		return $item;
	}
}
