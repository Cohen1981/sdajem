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

/**
 * @package     Sda\Component\Sdajem\Administrator\Library\Item
 *
 * @since       version 1.5.3
 */
class Fitting extends ItemClass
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
	 * @var string|null
	 * Represents the title or name of an entity.
	 * @since 1.5.3
	 */
	public ?string $title;

	/**
	 * @var string|null
	 * Holds the description text
	 * @since 1.5.3
	 */
	public ?string $description;

	/**
	 * @var float|null
	 * Represents the length value, which can be null if not set.
	 * @since 1.5.3
	 */
	public ?float $length;

	/**
	 * @var float|null
	 * Represents the width of a given element or component.
	 * @since 1.5.3
	 */
	public ?float $width;

	/**
	 * @var integer|null
	 * Marks the item as standard fitting.
	 * @since 1.5.3
	 */
	public ?int $standard = 0;

	/**
	 * @var integer|null
	 * Defines the type of fitting for an item.
	 * @since 1.5.3
	 */
	public ?int $fittingType;

	/**
	 * @var integer|null
	 * Represents the unique identifier for a user.
	 * @since 1.5.3
	 */
	public ?int $user_id;

	/**
	 * @var string|null
	 * Stores the image data or identifier.
	 * @since 1.5.3
	 */
	public ?string $image;

	/**
	 * @var integer|null
	 * Indicates if space is required.
	 * @since 1.5.3
	 */
	public ?int $needSpace = 1;

	/**
	 * @var User|null      the Joomla user or null
	 * @since version 2.3.0
	 */
	public ?User $user;

	/**
	 * @param   array  $data
	 *
	 * @return static
	 *
	 * @since version 2.3.0
	 */
	public static function createFromArray(array $data = []): static
	{
		$item = parent::createFromArray($data);

		$item->user = Factory::getContainer()->get(UserFactoryInterface::class)->loadUserById($item->user_id);

		return $item;
	}

	/**
	 * Constructs and returns the base query.
	 *
	 * @param   QueryInterface     $query  An instance of the query object to build upon.
	 * @param   DatabaseInterface  $db     The database connection to be used for the query.
	 *
	 * @return QueryInterface The query object with the base query applied.
	 * @since 1.5.3
	 */
	public static function getBaseQuery(QueryInterface $query, DatabaseInterface $db): QueryInterface
	{
		return $query->select(
			$db->quoteName(
				[
					'a.id',
					'a.access',
					'a.alias',
					'a.state',
					'a.ordering',
					'a.title',
					'a.description',
					'a.length',
					'a.width',
					'a.standard',
					'a.fittingType',
					'a.user_id',
					'a.image',
					'a.needSpace',
				]
			)
		)
			->from($db->quoteName('#__sdajem_fittings', 'a'));
	}
}
