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

/**
 * @package     Sda\Component\Sdajem\Administrator\Library\Item
 *
 * @since       version 1.5.3
 */
class Fitting extends FittingTableItem
{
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
}
