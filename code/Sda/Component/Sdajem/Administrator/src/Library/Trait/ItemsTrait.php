<?php
/**
 * @copyright (c) 2025 Alexander Bahlo <abahlo@hotmail.de>
 * @license       GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Sda\Component\Sdajem\Administrator\Library\Trait;

use ArrayIterator;

/**
 * @package Sda\Component\Sdajem\Administrator\Trait
 * @since   1.4.0
 * For programming convenience only
 */
trait ItemsTrait
{
	/**
	 * @var array The array containing the typed items
	 * @since 1.5.3
	 */
	private array $items = [];

	/**
	 * @return ArrayIterator
	 * @since 1.5.3
	 */
	public function getIterator(): ArrayIterator
	{
		return new ArrayIterator($this->items);
	}

	/**
	 * @return integer
	 * @since 1.5.3
	 */
	public function count(): int
	{
		return count($this->items);
	}

	/**
	 * sorts the items for a given field
	 * @param   string  $sortField
	 *
	 * @since   2.3.0
	 */
	public function sort(string $sortField = 'id')
	{
		usort($this->items, fn($x, $y) => $x->$sortField <=> $y->$sortField);
	}
}
