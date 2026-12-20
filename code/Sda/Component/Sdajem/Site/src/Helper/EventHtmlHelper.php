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

use Joomla\Registry\Registry;
use Sda\Component\Sdajem\Administrator\Library\Collection\AttendingsCollection;
use Sda\Component\Sdajem\Site\Model\EventAttendeeModel;
use Joomla\CMS\Language\Text;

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
		echo '<div class="card">';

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
	 * @param   AttendingsCollection  $attendings  The fitting object containing image, title, and description properties.
	 *
	 * @return void Outputs the HTML content directly to the page.
	 * @since 1.5.3
	 */
	public static function renderFittings(AttendingsCollection $attendings)
	{
		foreach ($attendings as $attendee)
		{
			if (!empty($attendee->fittingItems) && count($attendee->fittingItems) > 0)
			{
				$cardStart = '<div class="card">';
				$cardStart .= '<div class="card-body">';
				$cardStart .= '<p class="card-title"><b>' . SdaUserHelper::getDisplayName($attendee->attendee) . '</b></p>';
				$cardStart .= '<div class="card-text">';

				$text = '';

				foreach ($attendee->fittingItems as $fittingItem)
				{

					if (!(bool) $fittingItem->needSpace)
					{
						$text .= '<p>' . $fittingItem->title;

						if ($fittingItem->description != '')
						{
							$text .= '&nbsp;<i class="fa fa-info-circle" aria-hidden="true">&nbsp;</i>';
							$text .= '<span class="card-tooltip">' . $fittingItem->description;

							if ($fittingItem->user->id !== $attendee->attendee->id)
							{
								$text .= '<br>' . Text::_('COM_SDAJEM_OWNER') . ':&nbsp;' . SdaUserHelper::getDisplayName($fittingItem->user);
							}

							$text .= '</span></p>';
						}
					}
				}

				if ($text !== '')
				{
					echo $cardStart . $text . '</div></div></div>';
				}
			}
		}
	}
}
