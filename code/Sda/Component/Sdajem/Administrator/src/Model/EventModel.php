<?php
/**
 * @copyright (c) 2025 Alexander Bahlo <abahlo@hotmail.de>
 * @license       GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Sda\Component\Sdajem\Administrator\Model;

use Exception;
use Joomla\CMS\Access\Access;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Mail\MailerFactoryInterface;
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\CMS\User\UserFactoryInterface;
use Joomla\Filesystem\Exception\FilesystemException;
use Joomla\Filesystem\File;
use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use Sda\Component\Sdajem\Administrator\Library\Item\EventTableItem;
use Sda\Component\Sdajem\Administrator\Table\EventTable;
use Sda\Component\Sdajem\Site\Model\AttendingModel;
use stdClass;
use function defined;

// phpcs:disable PSR1.Files.SideEffects
defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * @package     Sda\Component\Sdajem\Administrator\Model
 * @since       1.0.0
 */
class EventModel extends AdminModel
{
	/**
	 * @var    string
	 * The type alias for this content type.
	 * @since  1.0.0
	 */
	public $typeAlias = 'com_sdajem.event';

	/**
	 * @param   boolean  $loadData  If true, the form is loaded with data from the database. Default is true.
	 * @param   array    $data      The data to populate the form with. Default is an empty array.
	 *
	 * @return Form|false
	 * @throws Exception
	 * @since 1.0.0
	 *
	 */
	public function getForm($data = array(), $loadData = true): Form|false
	{
		// Get the form.
		try
		{
			$form = $this->loadForm($this->typeAlias, 'event', ['control' => 'jform', 'load_data' => $loadData]);
		}
		catch (Exception $e)
		{
			Factory::getApplication()->enqueueMessage($e->getMessage(), 'error');

			return false;
		}

		if (empty($form))
		{
			return false;
		}

		return $form;
	}

	/**
	 * Method to get a single record.
	 *
	 * @param   int|null  $pk  The id of the primary key.
	 *
	 * @return  EventTableItem
	 * @since 1.0.0
	 */
	public function getItem($pk = null): EventTableItem
	{
		return EventTableItem::createFromObject(parent::getItem($pk));
	}

	/**
	 * Method to get the data that should be injected in the form.
	 *
	 * @return  EventTableItem  The data for the form.
	 * @throws Exception
	 * @since   1.0.0
	 */
	protected function loadFormData(): EventTableItem
	{
		$app = Factory::getApplication();

		// Check the session for previously entered form data.
		$data = $app->getUserState('com_sdajem.edit.event.data', []);

		if (empty($data))
		{
			$data = $this->getItem();
		}

		$this->preprocessData($this->typeAlias, $data);

		if (is_array($data))
		{
			$data = ArrayHelper::toObject($data, stdClass::class);
		}

		return EventTableItem::createFromObject($data);
	}


	/**
	 * Prepare and sanitise the table prior to saving.
	 *
	 * @param   EventTable  $table  The Table object
	 *
	 * @return  void
	 * @throws Exception
	 * @since   1.0.0
	 *
	 */
	protected function prepareTable($table): void
	{
		$table->check();
		$table->generateAlias();
	}

	/**
	 * Method to delete one or more records.
	 *
	 * @param   array|int[]  &$pks  Array of primary key IDs to delete.
	 *
	 * @return  bool  True on success, false on failure.
	 * @throws Exception
	 * @since 1.0.0
	 */
	public function delete(&$pks): bool
	{
		$pks = ArrayHelper::toInteger((array) $pks);

		foreach ($pks as $pk)
		{
			// delete the ics file
			$eventItem = $this->getItem($pk);

			try
			{
				File::delete(
					JPATH_SITE . '/files/' . $eventItem->alias . '.ics'
				);
			}
			catch (FilesystemException $e)
			{
				echo $e->getCode() . ': ' . $e->getMessage() . ' - ' . Text::sprintf(
						'FILES_JOOMLA_ERROR_FILE_FOLDER', $eventItem->alias
					) . '<br>';
			}
		}

		return parent::delete($pks);
	}

	/**
	 * Saves a given data record.
	 *
	 * @param   mixed  $data  The data to be saved.
	 *
	 * @return  bool    True on success, false on failure.
	 * @throws Exception
	 * @since 1.7.2
	 */
	public function save($data): bool
	{
		// try to get an id from the post data
		$table = $this->getTable();
		$key   = $table->getKeyName();
		$pk    = $data[$key] ?? (int) $this->getState($this->getName() . '.id');

		// if an id is found
		if ($pk > 0)
		{
			// get the event item and old start year
			$event     = $this->getItem();
			$startYear = date('Y', strtotime($event->startDateTime));

			// if the start year has changed we handle the event as a new event
			if ((int) date('Y', strtotime($data['startDateTime'])) === (int) $startYear + 1)
			{
				// delete all old attendings to the event
				$attendingsModel = new AttendingsModel();
				$attendings      = $attendingsModel->getAttendingIdsToEvent($event->id);

				if ($attendings)
				{
					$attendingModel = new AttendingModel();
					$delStatus      = $attendingModel->delete($attendings);
				}

				// clear the svg data
				$data['svg'] = '';

				// set the edit as new flag
				$editAsNew = true;
			}
		}

		$return = parent::save($data);

		if ($return)
		{
			$id        = ($this->state->get('eventform.id')) ?? $this->state->get('event.id');
			$eventItem = $this->getItem($id);
			$this->makeIcal($eventItem);

			$new = ($this->state->get('eventform.new')) ?? $this->state->get('event.new');

			// update the new flag if editAsNew is set
			$new = (isset($editAsNew)) ? $editAsNew : $new;

			// get the component params
			$componentParams = ComponentHelper::getParams('com_sdajem');

			// send mail if new event and mail setting is enabled
			if ($new && $componentParams->get('sda_mail_on_new_event'))
			{
				$this->sendMail($eventItem, $componentParams);
			}
		}

		return $return;
	}

	/**
	 * Generates an iCalendar (.ics) file for a given event and writes it to the filesystem.
	 *
	 * @param   EventTableItem  $event  The event object containing the data required to generate the iCalendar file.
	 *
	 * @return void
	 * @since 1.7.2
	 *
	 */
	private function makeIcal(EventTableItem $event): void
	{
		$kb_ical = fopen(JPATH_SITE . '/files/' . $event->alias . '.ics', 'w') or die('Datei kann nicht gespeichert werden!');

		$kb_current_time = HTMLHelper::date('now', 'Ymd\THi\Z') . '00';

		$locationString = '';

		if ($event->sdajem_location_id)
		{
			$location = (new LocationModel)->getItem($event->sdajem_location_id);

			if (!empty($location->latlng))
			{
				$locationString = urlencode($location->latlng);
			}
			else
			{
				$locationString = $locationString . (!empty($location->street)) ? $location->street : '';
				$locationString .= (!empty($location->postalCode)) ? ', ' . $location->postalCode : '';
				$locationString .= (!empty($location->city)) ? ' ' . $location->city : '';
			}
		}

		$eol = "\r\n";

		$kb_ics_content =
			'BEGIN:VCALENDAR' . $eol .
			'VERSION:2.0' . $eol .
			'PRODID:https://www.survivants-d-acre.de' . $eol .
			'METHOD:REQUEST' . $eol .
			'CALSCALE:GREGORIAN' . $eol .
			'BEGIN:VTIMEZONE' . $eol .
			'TZID:Europe/Berlin' . $eol .
			'BEGIN:DAYLIGHT' . $eol .
			'TZOFFSETFROM:+0100' . $eol .
			'TZOFFSETTO:+0200' . $eol .
			'TZNAME:CEST' . $eol .
			'DTSTART:19700329T020000' . $eol .
			'RRULE:FREQ=YEARLY;INTERVAL=1;BYDAY=-1SU;BYMONTH=3' . $eol .
			'END:DAYLIGHT' . $eol .
			'BEGIN:STANDARD' . $eol .
			'TZOFFSETFROM:+0200' . $eol .
			'TZOFFSETTO:+0100' . $eol .
			'TZNAME:CET' . $eol .
			'DTSTART:19701025T030000' . $eol .
			'RRULE:FREQ=YEARLY;INTERVAL=1;BYDAY=-1SU;BYMONTH=10' . $eol .
			'END:STANDARD' . $eol .
			'END:VTIMEZONE' . $eol .
			'BEGIN:VEVENT' . $eol .
			'DTSTART;TZID=Europe/Berlin:' . $event->getStart(true) . $eol .
			'DTEND;TZID=Europe/Berlin:' . $event->getEnd(true) . $eol .
			'LOCATION:' . $locationString . $eol .
			'DTSTAMP:' . $kb_current_time . $eol .
			'SUMMARY:' . $event->title . $eol .
			'URL;VALUE=URI:' . $event->url . $eol .
			'DESCRIPTION:' . $event->description . $eol .
			'UID:' . $event->id . '-' . $event->getStart(true) . '-'
			. $event->getEnd(true) . $eol .
			'END:VEVENT' . $eol .
			'END:VCALENDAR';

		fwrite($kb_ical, $kb_ics_content);

		fclose($kb_ical);
	}

	/**
	 * Sends an email notification about a newly saved event to a group of recipients.
	 *
	 * @param   EventTableItem  $event            The event object containing the relevant event data.
	 * @param   Registry        $componentParams  Configuration parameters from the component,
	 *                                            including the user group for email recipients.
	 *
	 * @return void
	 * @throws Exception
	 * @since 1.7.3
	 */
	private function sendMail(EventTableItem $event, Registry $componentParams
	): void
	{
		$mailer = Factory::getContainer()->get(MailerFactoryInterface::class)
			->createMailer();

		// Define necessary variables
		$subject = Text::_('NEW_EVENT_SAVED') . ': '
			. $event->title . ' '
			. $event->getStart()
			. ' - ' . $event->getEnd();
		$body    = Text::_('COM_SDAJEM_FIELD_REGISTERUNTIL_LABEL') . ': '
			. HTMLHelper::date($event->registerUntil, 'd.m.Y');

		$recipientsUsers = Access::getUsersByGroup(
			$componentParams->get('sda_usergroup_mail')
		);
		$userFactory     = Factory::getContainer()->get(
			UserFactoryInterface::class
		);

		foreach ($recipientsUsers as $recipientUser)
		{
			$user = $userFactory->loadUserById($recipientUser);

			// the creator of the event should not receive the email
			if ($user->id !== $event->created_by)
			{
				$mailer->addRecipient(
					$userFactory->loadUserById($recipientUser)->email
				);
			}
		}

		// Set subject, and body of the email
		$mailer
			->isHTML(true)
			->setSubject($subject)
			->setBody($body);

		// Set plain text alternative body (for email clients that don't support HTML)
		$mailer->AltBody = strip_tags($body);

		// Send the email and check for success or failure
		try
		{
			$send = $mailer->Send(); // Attempt to send the email

			if ($send !== true)
			{
				Factory::getApplication()->enqueueMessage(
					'Error: ' . $send->__toString()
				); // Display error message if sending fails
			}
			else
			{
				Factory::getApplication()->enqueueMessage(
					Text::_('SDA_EMAIL_EVENT_SUCCESS'), 'info'
				);
			}
		}
		catch (Exception $e)
		{
			if ($e->getCode() == 2)
			{
				Factory::getApplication()->enqueueMessage(
					$e->getMessage(), 'info'
				);
			}
			else
			{
				Factory::getApplication()->enqueueMessage(
					$e->getCode() . ': ' . $e->getMessage(), 'error'
				);
			}
		}
	}
}
