<?php
/**
 * @copyright (c) 2025 Alexander Bahlo <abahlo@hotmail.de>
 * @license       GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Sda\Component\Sdajem\Administrator\Library\Collection;

use Sda\Component\Sdajem\Administrator\Library\Interface\CollectionInterface;
use Sda\Component\Sdajem\Administrator\Library\Item\AttendingTableItem;
use Sda\Component\Sdajem\Administrator\Library\Trait\ItemsTrait;

/**
 * @since         1.5.3
 * @template-implements \IteratorAggregate<int, AttendingTableItem>
 * Represents a collection of event table items, extending the functionality of the ArrayObject class.
 */
class AttendingTableItemsCollection extends \ArrayObject implements CollectionInterface
{
	use ItemsTrait;

	/**
	 * the constructor
	 *
	 * @param   array|null  $items  The items to add to the collection
	 *
	 * @since 1.5.3
	 *
	 */
	public function __construct(array|null $items = null)
	{
		parent::__construct($items);

		foreach ($items as $item)
		{
			$this->items[] = AttendingTableItem::createFromObject($item);
		}
	}
}
