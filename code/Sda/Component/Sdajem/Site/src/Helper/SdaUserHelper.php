<?php
/**
 * @package         Sda\Component\Sdajem\Site\Helper
 * @subpackage      com_sdajem
 * @copyright       (C)) 2025 Survivants-d-Acre <https://www.survivants-d-acre.com>
 * @license         GNU General Public License version 2 or later; see LICENSE.txt
 * @since           2.3.0
 */
namespace Sda\Component\Sdajem\Site\Helper;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\User\User;

abstract class SdaUserHelper
{
	/**
	 * @param   User  $user The Joomla! user Object
	 *
	 * @return  string|null the username or name depending on the component configuration
	 *
	 * @since   2.3.0
	 */
	public static function getDisplayName(User $user)
	{
		$params = ComponentHelper::getParams('com_sdajem');

		return ($params->get('display_name', 'username') == 'username') ? $user->username : $user->name;
	}
}