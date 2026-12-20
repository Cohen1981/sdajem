<?php

/**
 * @copyright (c) 2025 Alexander Bahlo <abahlo@hotmail.de>
 * @license       GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Sda\Component\Sdajem\Administrator\Service\HTML;

use Exception;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\Registry\Registry;
use Sda\Component\Sdajem\Administrator\Library\Collection\FittingsCollection;
use Sda\Component\Sdajem\Administrator\Library\Enums\EventStatus;
use Sda\Component\Sdajem\Administrator\Library\Enums\IntAttStatus;
use Sda\Component\Sdajem\Administrator\Library\Interface\ItemInterface;
use Sda\Component\Sdajem\Administrator\Library\Item\Attending;
use Sda\Component\Sdajem\Administrator\Library\Item\Event;
use Sda\Component\Sdajem\Site\Helper\RouteHelper;
use Sda\Component\Sdajem\Site\Model\AttendingModel;
use function defined;

// phpcs:disable PSR1.Files.SideEffects
defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Represents various utilities to generate and display HTML icons for different items like events,
 * locations, attending, and registering related to a Joomla component.
 *
 * Provides methods for generating HTML for editing or interaction buttons (icons) for entities.
 * @since 1.5.3
 */
class Icon
{
	/**
	 * The application
	 *
	 * @var    CMSApplication $application
	 * @since  __DEPLOY_VERSION__
	 */
	private CMSApplication $application;

	/**
	 * Service constructor
	 *
	 * @param   CMSApplication  $application  The application
	 *
	 * @since   __DEPLOY_VERSION__
	 *
	 */
	public function __construct(CMSApplication $application)
	{
		$this->application = $application;
	}

	/**
	 * @param   IntAttStatus  $status   the status of the attending
	 * @param   bool          $planing  if true uses button text for interest
	 *
	 * @return string   the html button
	 *
	 * @since 2.0.1
	 */
	private static function getButton(IntAttStatus $status, bool $planing = false): string
	{
		$button = '<button type="button" class="sda_button_spacer btn ' . $status->getButtonClass()
			. '" onclick="Joomla.submitbutton(\'' . $status->getAction() . '\')">'
			. '<span class="icon-spacer ' . $status->getIcon() . '" aria-hidden="true"></span>';

		if ($planing)
		{
			$button .= Text::_($status->getInterestButtonLabel()) . '</button>';
		}
		else
		{
			$button .= Text::_($status->getAttendingButtonLabel()) . '</button>';
		}

		return $button;
	}

	/**
	 * @param   Event                             $event     The event information
	 * @param   FittingsCollection|null  $fittings  The fittings
	 * @param   Registry|null                     $params    The item parameters
	 * @param   array                             $attribs   The attributes for the link
	 *
	 * @return string
	 * @throws Exception
	 * @since 1.0.0
	 */
	public static function register(
		Event                           $event,
		FittingsCollection|null         $fittings,
		Registry|null                   $params = null,
		array                           $attribs = [],
	): string
	{
		$user = Factory::getApplication()->getIdentity();
		$uri  = Uri::getInstance();

		// Ignore if in a popup window.
		if ($params && $params->get('popup'))
		{
			return '';
		}

		// Ignore if the state is negative (trashed).
		if ($event->published < 0)
		{
			return '';
		}

		if (!isset($event->slug))
		{
			$event->slug = "";
		}

		$url = Route::_('?option=com_sdajem');

		$text = '<form action="' . $url . '" method="post" id="adminForm" name="adminForm">';
		$text .= '<input type="hidden" name="event_id" value="' . $event->id . '"/>'
			. '<input type="hidden" name="return" value="' . base64_encode($uri) . '"/>'
			. '<input type="hidden" name="task" value=""/>';

		if (isset($params['callContext']))
		{
			$text .= '<input type="hidden" name="callContext" value="' . $params['callContext'] . '"/>';
		}

		$text .= HTMLHelper::_('form.token');

		// Get the user's attending status for the event.'
		$interest = AttendingModel::getAttendingToEvent($user->id, $event->id);

		if ($interest->statusEnum != IntAttStatus::NA)
		{
			$text .= '<input type="hidden" name="attendingId" value="' . $interest->id . '"/>';
		}
		else
		{
			$interest             = new Attending;
			$interest->statusEnum = IntAttStatus::NA;
		}

		$canRegister = $event->eventStatusEnum->getCanRegister();

		// check if there is a deadline for registration
		if ($canRegister
			&& isset($event->registerUntil))
		{
			$registerUntil = date('Y-m-d', strtotime($event->registerUntil));
			$now           = date('Y-m-d');
			$canRegister   = $registerUntil >= $now;
		}

		// Iterate over the IntAttStatusEnum cases and generate buttons for each status depending on the event status.
		foreach (IntAttStatus::cases() as $status)
		{
			// If the status is NA, skip it. There is no button for NA.
			if ($status == IntAttStatus::NA)
			{
				continue;
			}

			// If the status is negative and the current interest status is not negative, show the button.
			if ($status == IntAttStatus::NEGATIVE
				&& $status != $interest->statusEnum)
			{
				$text .= Icon::getButton($status);
				continue;
			}

			// Depending on the event status we show different buttons
			switch ($event->eventStatusEnum)
			{
				case EventStatus::INTEREST:
					// If the status is not the same as the current interest status and in Time, show the button.
					if ($status != $interest->statusEnum
						&& $canRegister)
					{
						$text .= Icon::getButton($status, true);
					}
					break;

				case EventStatus::PLANNING:
					// if deadline is reached there is no other possibility except cancel
					if (!$canRegister)
					{
						break;
					}

					if ($status != $interest->statusEnum
						|| $interest->is_interest)
					{
						$text .= Icon::getButton($status);
					}
					break;
			}
		}

		$params = ComponentHelper::getParams('com_sdajem');
		$params = $params->merge($event->getEventParams());

		// set up a few variables for easier testing
		$useFittings        = (bool) $params->get('use_fittings');
		$usePlaner          = (bool) $params->get('sda_events_use_planer');
		$showFittings       = ($useFittings || $usePlaner);
		$allowedEventStatus = ($event->eventStatusEnum != EventStatus::CONFIRMED && $event->eventStatusEnum != EventStatus::INTEREST);
		$allowedIntStatus   = ($interest->statusEnum != IntAttStatus::POSITIVE ||  $interest->is_interest);

		if ($showFittings
			&& isset($fittings)
			&& $allowedEventStatus
			&& $allowedIntStatus
			&& $canRegister
		)
		{
			$text .= '<div class="sda_row"> <div class="sda_attendee_container">';

			foreach ($fittings as $i => $fitting)
			{
				if (
					($useFittings && !$fitting->needSpace)
					|| ($usePlaner && $fitting->needSpace)
				)
				{
					$text .= '<div class="card">';
					$text .= HTMLHelper::image($fitting->image, '');
					$text .= '<div class="card-body">';
					$text .= '<h5 class="card-title">' . $fitting->title . '</h5>';
					$text .= '<p class="card-text">' . $fitting->description . '</p>';
					$text .= '<input type="checkbox" name="fittings[]" value="' . $fitting->id . '"';

					if ($fitting->standard == 1)
					{
						$text .= ' checked="true"/>';
					}
					else
					{
						$text .= '/>';
					}

					$text .= '</div></div>';
				}
			}

			$text .= '</div></div>';
		}

		$text .= '</form>';

		return $text;
	}


	/**
	 * Switches the status of an event and generates the corresponding action link
	 *
	 * @param   Event        $event    The event object containing event information including the ID
	 * @param   EventStatus  $action   The specific event status action to perform
	 * @param   array        $attribs  Additional HTML attributes for the generated link
	 *
	 * @return  string  The rendered HTML link for switching the event status
	 * @since   1.2.0
	 *
	 */
	public static function switchEventStatus(Event       $event,
	                                         EventStatus $action, array $attribs = []
	)
	{
		$uri = Uri::getInstance();

		// Set the link class
		// $attribs['class'] = 'sda_button_spacer btn btn-light';
		$attribs['class'] = 'dropdown-item';

		$eventUrl = '?option=com_sdajem&view=events';
		$url      = $eventUrl . '&task=' . $action->getEventAction() . '&eventId=' . $event->id . '&return=' . base64_encode($uri);

		$icon = $action->getIcon();

		$text             = '<span class="hasTooltip fa fa-' . $icon . '" title="'
			. HTMLHelper::tooltipText(
				Text::_($action->getStatusLabel()),
				'',
				0,
				0
			) . '">&nbsp;</span><span class="icon-text">' . Text::_($action->getStatusLabel()) . '</span> ';
		$attribs['title'] = Text::_($action->getStatusLabel());

		return HTMLHelper::_('link', Route::_($url), $text, $attribs);
	}

	/**
	 * Generates an edit link for a given item with provided parameters.
	 *
	 * @param   ItemInterface  $item    The item for which the edit link is generated.
	 * @param   Registry|null  $params  An optional set of parameters for generating the edit link.
	 *                                  Needed parameters are:
	 *                                  - text: The text to be displayed for the edit link.
	 *                                  - view: The view to be used for the edit link which translates to the Controller in the task parameter.
	 *
	 * @return  string  The generated edit link HTML markup or an empty string if not applicable.
	 * @throws Exception
	 * @since   1.7.2
	 *
	 */
	public static function editLink(ItemInterface $item, Registry|null $params = null)
	{
		$uri     = Uri::getInstance();
		$overlib = '';

		// Ignore if in a popup window.
		if ($params && $params->get('popup') && isset($params['view']) && isset($params['text']))
		{
			return '';
		}

		// Ignore if the state is negative (trashed).
		if (!isset($item->published))
		{
			if ($item->published < 0)
			{
				return '';
			}
		}
		elseif ($item->published == 0)
		{
			$overlib = Text::_('JUNPUBLISHED');
		}
		else
		{
			$overlib = Text::_('JPUBLISHED');
		}

		if (empty($item->slug))
		{
			$item->slug = $item->id;
		}

		$itemUrl = RouteHelper::getRoute($item->slug, $params['view']);
		$url     = 'index.php' .
			$itemUrl .
			'&task=' . $params['view'] . '.edit&id=' .
			$item->slug .
			'&return=' . base64_encode($uri);

		if (!isset($item->created))
		{
			$date = HTMLHelper::_('date', 'now');
		}
		else
		{
			$date = HTMLHelper::_('date', $item->created);
		}

		if (!isset($created_by_alias) && !isset($item->created_by))
		{
			$author = '';
		}
		else
		{
			$author = Factory::getApplication()->getIdentity($item->created_by)->name;
		}

		$overlib          .= '&lt;br /&gt;';
		$overlib          .= $date;
		$overlib          .= '&lt;br /&gt;';
		$overlib          .= Text::sprintf('COM_FOOS_WRITTEN_BY', htmlspecialchars($author, ENT_COMPAT, 'UTF-8'));
		$icon             = $item->published ? 'edit' : 'eye-slash';
		$currentTimestamp = Factory::getDate()->format('Y-m-d H:i:s');

		if ((($item->publish_up > $currentTimestamp) && $item->publish_up != null)
			|| (($item->publish_down < $currentTimestamp) && $item->publish_down != null))
		{
			$icon = 'eye-slash';
		}

		$text             = '<span class="hasTooltip fa fa-' . $icon . '" title="'
			. HTMLHelper::tooltipText(Text::_($params['text']), $overlib, 0, 0) . '"></span> ';
		$text             .= Text::_('JGLOBAL_EDIT');
		$attribs['title'] = Text::_($params['text']);

		return HTMLHelper::_('link', Route::_($url), $text, $attribs);
	}
}
