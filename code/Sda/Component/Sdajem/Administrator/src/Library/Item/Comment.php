<?php
/**
 * @copyright (c) 2025 Alexander Bahlo <abahlo@hotmail.de>
 * @license       GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Sda\Component\Sdajem\Administrator\Library\Item;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\QueryInterface;
use Sda\Component\Sdajem\Site\Model\UserModel;

/**
 * @package     Sda\Component\Sdajem\Site\Model\Item
 * For programming convenience, the class gives type hinting for the class properties.
 * @since       1.4.0
 */
class Comment extends ItemClass
{
	/**
	 * @var integer|null
	 * @since 1.5.3
	 * The primary Key of the table
	 */
	public ?int $id;

	/**
	 * @var integer|null
	 * Represents the unique identifier for a user.
	 * @since 1.5.3
	 */
	public ?int $users_user_id;

	/**
	 * @var integer|null
	 * Holds the unique identifier for the sdajem event
	 * @since 1.5.3
	 */
	public ?int $sdajem_event_id;

	/**
	 * @var string|null
	 * Holds the comment text
	 * @since 1.5.3
	 */
	public ?string $comment;

	/**
	 * @var string|null
	 * Stores the timestamp value.
	 * @since 1.5.3
	 */
	public ?string $timestamp;

	/**
	 * @var string|null
	 * Stores the read status of the comment.
	 * @since 1.5.3
	 */
	public ?string $commentReadBy;
	/**
	 * The user who wrote the comment.
	 * @var UserModel|null
	 * @since 1.5.3
	 */
	public ?UserModel $commentUser;

	/**
	 * Creates an instance of the class using the provided array data.
	 *
	 * @param   array  $data  The array containing data to populate the class properties.
	 *
	 * @return static Returns an instance of the class populated with the provided data.
	 * @throws \Exception
	 * @since 1.5.3
	 */
	public static function createFromArray(array $data = []): static
	{
		$item = parent::createFromArray($data);

		if (isset($item->users_user_id))
		{
			$item->commentUser = new UserModel($item->users_user_id);
		}

		return $item;
	}

	/**
	 * Constructs and returns a base query for retrieving event data from the database.
	 * For extending the query us c. as referer to the comment table.
	 *
	 * @param   QueryInterface     $query  The query object to build upon.
	 * @param   DatabaseInterface  $db     The database connection object.
	 *
	 * @return \JDatabaseQuery          The modified query object with the constructed query.
	 * @since 1.5.3
	 */
	public static function getBaseQuery(QueryInterface $query, DatabaseInterface $db): QueryInterface
	{
		$query->select(
			$db->quoteName(
				[
					'c.id',
					'c.sdajem_event_id',
					'c.users_user_id',
					'c.comment',
					'c.timestamp',
					'c.commentReadBy',
				]
			)
		);
		$query->from($db->quoteName('#__sdajem_comments', 'c'));

		return $query;
	}
}
