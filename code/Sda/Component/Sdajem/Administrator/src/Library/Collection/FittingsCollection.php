<?php
/**
 * @copyright (c) 2025 Alexander Bahlo <abahlo@hotmail.de>
 * @license       GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Sda\Component\Sdajem\Administrator\Library\Collection;

use Sda\Component\Sdajem\Administrator\Library\Interface\CollectionInterface;
use Sda\Component\Sdajem\Administrator\Library\Item\Fitting;
use Sda\Component\Sdajem\Administrator\Library\Trait\ItemsTrait;

/**
 * @since         1.5.3
 * @template-implements \IteratorAggregate<int, Fitting>
 * Represents a collection of event table items, extending the functionality of the ArrayObject class.
 */
class FittingsCollection extends \ArrayObject implements CollectionInterface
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
	public function __construct(array|null $items = [])
	{
		parent::__construct($items);

		if (!empty($items))
		{
			foreach ($items as $item)
			{
				$this->items[] = Fitting::createFromObject($item);
			}
		}
	}

	/**
	 * Sorts the items for a given user field
	 * @param   string  $sortField
	 *
	 *
	 * @since   2.3.0
	 */
	public function sortByUser(string $sortField = 'username')
	{
		usort($this->items, fn($x, $y) => $x->user->$sortField <=> $y->user->$sortField);
	}
}
