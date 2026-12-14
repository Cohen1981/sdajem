<?php
/**
 * @package        Sda\Component\Sdajem\Site\Helper
 * @subpackage     com_sdajem
 * @copyright   (C)) 2025 Survivants-d-Acre <https://www.survivants-d-acre.com>
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 * @since          1.5.3
 */

namespace Sda\Component\Sdajem\Site\Helper;

defined('_JEXEC') or die();

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\Registry\Registry;
use Sda\Component\Sdajem\Administrator\Library\Collection\AttendingsCollection;
use Sda\Component\Sdajem\Administrator\Library\Collection\FittingsCollection;
use Sda\Component\Sdajem\Administrator\Library\Item\Attending;
use Sda\Component\Sdajem\Administrator\Library\Item\Fitting;
use Sda\Component\Sdajem\Site\Model\EventAttendeeModel;

/**
 * @since   1.5.3
 */
abstract class EventHtmlHelper
{
	/**
	 * Renders an attendee's information in the form of a styled card.
	 *
	 * @param   EventAttendeeModel  $attendeeModel  An object representing the attendee, containing user and event-related data.
	 * @param   string|null         $fieldName      Optional field name to display specific user data from the attendee model.
	 *
	 * @return void This method directly outputs the rendered HTML content.
	 * @since 1.5.3
	 */
	public static function renderAttendee(EventAttendeeModel $attendeeModel, Registry $params)
	{
		$fieldName = $params->get('sda_avatar_field_name');
		echo '<div class="card" style="width: 120px;">';

		if (!is_null($fieldName))
		{
			echo '<div class="img-cont">';
			echo $attendeeModel->userData[$fieldName]->value;
			echo '</div>';
		}

		echo '<div class="card-body">';

		echo '<p class="card-title"><b>' . SdaUserHelper::getDisplayName($attendeeModel->user) . '</b></p>';

		if (!$attendeeModel->is_interest)
		{
			echo '<p class="card-text">' . $attendeeModel->status->getAttendingStatusBadge() . '</p>';
		}
		else
		{
			echo '<p class="card-text">' . $attendeeModel->status->getInterestStatusBadge() . '</p>';
		}

		echo '</div></div>';
	}

	/**
	 * Renders a fitting object as a styled card with an image, title, and description.
	 *
	 * @param   FittingsCollection  $fittings  The fitting object containing image, title, and description properties.
	 * @param   Registry|null       $params    The component/ event parameters.
	 *
	 * @return void Outputs the HTML content directly to the page.
	 * @since 1.5.3
	 */
	public static function renderFittings(FittingsCollection $fittings)
	{
		$currUser = '';
		$count = 0;
		foreach ($fittings as $fittingItem)
		{
			if (!(bool) $fittingItem->needSpace)
			{
				if ($currUser != $fittingItem->user->username)
				{
					if ($count != 0)
					{
						echo '</div></div>';
					}
					echo '<div class="card" style="width: 120px;">';

					echo '<div class="card-body">';

					echo '<p class="card-title"><b>' . SdaUserHelper::getDisplayName($fittingItem->user) . '</b></p>';

					echo '<div class="card-text">' . $fittingItem->title;

					if ($fittingItem->description != '')
					{
						echo '&nbsp;<i class="fa fa-info-circle" aria-hidden="true">&nbsp;</i>';
						echo '<p class="card-tooltip">' . $fittingItem->description . '</p>';
					}

					echo '</div>';

					$currUser = $fittingItem->user->username;
					$count++;
				}
				else
				{
					echo '<div class="line"></div>';
					echo '<div class="card-text">' . $fittingItem->title;

					if ($fittingItem->description != '')
					{
						echo '&nbsp;<i class="fa fa-info-circle" aria-hidden="true">&nbsp;</i>';
						echo '<p class="card-tooltip">' . $fittingItem->description . '</p>';
					}

					echo '</div>';
				}
			}
		}
		if ($count != 0)
		{
			echo '</div></div>';
		}
	}
}
