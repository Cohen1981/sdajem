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

		if ($params->get('display_name') === 'username')
		{
			echo '<p class="card-title"><b>' . $attendeeModel->user->username . '</b></p>';
		}
		else
		{
			echo '<p class="card-title"><b>' . $attendeeModel->user->name . '</b></p>';
		}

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
	 * @param   Registry            $params    The component/ event parameters.
	 *
	 * @return void Outputs the HTML content directly to the page.
	 * @since 1.5.3
	 */
	public static function renderFittings(FittingsCollection $fittings, Registry $params)
	{
		foreach ($fittings as $fittingItem)
		{
			if (!(bool) $fittingItem->needSpace)
			{
				echo '<div class="card" style="width: 120px;">';

				echo '<div class="card-body">';

				if ($params->get('display_name') === 'username')
				{
					echo '<p class="card-title"><b>' . $fittingItem->user->username . '</b></p>';
				}
				else
				{
					echo '<p class="card-title"><b>' . $fittingItem->user->name . '</b></p>';
				}

				echo '<p class="card-text">' . $fittingItem->title . '</p>';
				echo '<p class="card-text">' . $fittingItem->description . '</p>';
				echo '</div></div>';
			}
		}
	}
}
