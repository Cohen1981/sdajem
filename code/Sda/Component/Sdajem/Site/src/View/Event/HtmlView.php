<?php
/**
 * @package        Sda\Component\Sdajem\Site\View
 * @subpackage     com_sdajem
 * @copyright   (C)) 2025 Survivants-d-Acre <https://www.survivants-d-acre.com>
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 * @since          1.5.3
 */

namespace Sda\Component\Sdajem\Site\View\Event;

defined('_JEXEC') or die();

use Exception;
use Joomla\CMS\Event\Content\AfterDisplayEvent;
use Joomla\CMS\Event\Content\AfterTitleEvent;
use Joomla\CMS\Event\Content\BeforeDisplayEvent;
use Joomla\CMS\Event\Content\ContentPrepareEvent;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Uri\Uri;
use Joomla\Component\Contact\Administrator\Extension\ContactComponent;
use Joomla\Registry\Registry;
use Sda\Component\Sdajem\Administrator\Library\Collection\AttendingsCollection;
use Sda\Component\Sdajem\Administrator\Library\Collection\CommentsCollection;
use Sda\Component\Sdajem\Administrator\Library\Collection\FittingsCollection;
use Sda\Component\Sdajem\Administrator\Library\Collection\FittingTableItemsCollection;
use Sda\Component\Sdajem\Administrator\Library\Enums\EventStatusEnum;
use Sda\Component\Sdajem\Administrator\Library\Interface\HtmlViewInterface;
use Sda\Component\Sdajem\Administrator\Library\Item\ContactItem;
use Sda\Component\Sdajem\Administrator\Library\Item\Event;
use Sda\Component\Sdajem\Administrator\Library\Item\Location;
use Sda\Component\Sdajem\Administrator\Library\Trait\HtmlViewTrait;
use Sda\Component\Sdajem\Site\Model\UserModel;
use stdClass;

/**
 * @method getMVCFactory()
 * @since __BUM_VERSION__
 */
class HtmlView extends BaseHtmlView implements HtmlViewInterface
{
	use HtmlViewTrait;

	/**
	 * The page parameters
	 *
	 * @var    Registry|null
	 * @since  1.0.0
	 */
	protected ?Registry $params = null;

	/**
	 * The item model state
	 *
	 * @var    Registry
	 * @since  1.0.0
	 */
	protected Registry $state;

	/**
	 * The item model
	 * @var Event|null
	 * @since 1.5.3
	 */
	protected ?Event $item = null;

	/**
	 * The Contact object of the host if set
	 * @var ContactItem|null
	 * @since 1.5.3
	 */
	protected ?ContactItem $host = null;

	/**
	 * @var string
	 * @since 1.5.3
	 */
	public string $return_page;

	/**
	 * Fittings of the users
	 * @var FittingTableItemsCollection|null
	 * @since 1.5.3
	 */
	protected ?FittingTableItemsCollection $userFittings = null;

	/**
	 * @var string
	 * @since 1.5.3
	 */
	public string $activeAccordion = 'event.location';

	/**
	 * Execute and display a template script.
	 *
	 * @param   string  $tpl  The name of the template file to parse; automatically searches through the template paths.
	 *
	 * @return  void
	 * @throws Exception
	 * @since 1.0.0
	 *
	 */
	public function display($tpl = null): void
	{
		// get the event item from the model
		$model = $this->getModel();
		$item = $this->item = $model->getItem();

		// get the app
		$app = Factory::getApplication();

		$pathway = $app->getPathway();
		$pathway->addItem($item->title);

		$state = $this->state = $model->getState();

		// set up the callContext to show the last active accordion again to active after changes
		$activeAccordion       = $app->getUserState('com_sdajem.callContext', $this->activeAccordion);
		$this->activeAccordion = $activeAccordion;
		$app->setUserState('com_sdajem.callContext', '');

		// get the component params
		$params               = $state->get('params');
		// merge the event params into the component params, so the event params take priority
		$this->params = $params->merge($item->getEventParams());

		// get the host
		if (isset($item->hostId))
		{
			/** @var ContactComponent $contactComponent */
			$contactComponent = Factory::getApplication()->bootComponent('com_contact');

			$contactModel = $contactComponent->getMVCFactory()
				->createModel('Contact', 'Administrator', ['ignore_request' => true]);

			$temp       = $contactModel->getItem($item->hostId);
			$this->host = ContactItem::createFromObject($temp);
		}

		if ($this->params->get('sda_use_attending'))
		{
			if ($this->params->get('use_fittings') || $this->params->get('sda_events_use_planer'))
			{
				$this->userFittings = $this->getModel('fittings')->getFittingsForUser();
			}
		}

		$active = Factory::getApplication()->getMenu()->getActive();

		// Override the layout only if this is not the active menu item
		// If it is the active menu item, then the view and item id will match
		if (!$active || ((!str_contains($active->link, 'view=event')) || (!str_contains($active->link, '&id=' . $this->item->id))))
		{
			if (($layout = $this->params->get('events_layout')))
			{
				$this->setLayout($layout);
			}
		}
		elseif (isset($active->query['layout']))
		{
			// We need to set the layout in case this is an alternative menu item (with an alternative layout)
			$this->setLayout($active->query['layout']);
		}

		if ($this->_layout === 'planing_modal')
		{
			$this->setLayout('planing_modal');
		}

		$contentEventArguments = [
			'context' => 'com_sdajem.event',
			'subject' => &$item,
			'params'  => &$this->params
		];

		$dispatcher = $this->getDispatcher();
		$dispatcher->dispatch('onContentPrepare', new ContentPrepareEvent('onContentPrepare', $contentEventArguments));

		// Store the events for later
		$item->event = new stdClass;

		$contentEvents = [
			'afterDisplayTitle'    => new AfterTitleEvent('onContentAfterTitle', $contentEventArguments),
			'beforeDisplayContent' => new BeforeDisplayEvent('onContentBeforeDisplay', $contentEventArguments),
			'afterDisplayContent'  => new AfterDisplayEvent('onContentAfterDisplay', $contentEventArguments),
		];

		foreach ($contentEvents as $resultKey => $event)
		{
			$results = $dispatcher->dispatch($event->getName(), $event)->getArgument('result', []);

			$item->event->{$resultKey} = $results ? trim(implode("\n", $results)) : '';
		}

		$this->return_page = base64_encode(Uri::getInstance());

		parent::display($tpl);
	}

	/**
	 * Retrieves an item based on defined criteria or conditions.
	 *
	 * @return Event The retrieved item or null if no item is found.
	 * @since 1.5.3
	 */
	public function getItem(): Event
	{
		return $this->item;
	}

	/**
	 * Get the event location
	 *
	 * @return Location|null The location object or null if not set
	 * @since 1.5.3
	 */
	public function getLocation(): ?Location
	{
		return $this->item->location;
	}

	/**
	 * Get the event attendings
	 *
	 * @return AttendingsCollection|null The attendings collection or null if not set
	 * @since 1.5.3
	 */
	public function getInterests(): ?AttendingsCollection
	{
		$this->item->interests->sort('attendeeName');
		return $this->item->interests;
	}

	/**
	 * Get the event host contact
	 *
	 * @return ContactItem|null The contact object or null if not set
	 * @since 1.5.3
	 */
	public function getHost(): ?ContactItem
	{
		return $this->host;
	}

	/**
	 * Get the event organizer
	 *
	 * @return UserModel|null The user object or null if not set
	 * @since 1.5.3
	 */
	public function getOrganizer(): ?UserModel
	{
		return $this->item->organizer;
	}

	/**
	 * Get the event fittings
	 *
	 * @return FittingsCollection|null The fittings collection or null if not set
	 * @since 1.5.3
	 */
	public function getEventFittings(): ?FittingsCollection
	{
		$this->item->eventFittings->sortByUser();
		return $this->item->eventFittings;
	}

	/**
	 * Get the event comments
	 *
	 * @return CommentsCollection|null The comments collection or null if not set
	 * @since 1.5.3
	 */
	public function getComments(): ?CommentsCollection
	{
		return $this->item->comments;
	}

	/**
	 * Get the user fittings
	 *
	 * @return FittingTableItemsCollection|null The fittings collection or null if not set
	 * @since 1.5.3
	 */
	public function getUserFittings(): ?FittingTableItemsCollection
	{
		return $this->userFittings;
	}

	/**
	 *
	 * @return  bool
	 *
	 * @since   2.3.0
	 */
	public function showFittings(): bool
	{
		$showFittings = (
			(bool) $this->params->get('use_fittings', 0)
			&& $this->getEventFittings() !== null
			&& $this->item->eventStatusEnum !== EventStatusEnum::PLANING
			&& (!$this->getIdentity()->guest)
		);
		return $showFittings;
	}

	/**
	 *
	 * @return bool
	 *
	 * @since  2.3.0
	 */
	public function showPlaner(): bool
	{
		$showPlaner = (
			(bool) $this->params->get('sda_events_use_planer', 0)
			&& (!$this->getIdentity()->guest)
			&& $this->getEventFittings()->count() > 0
			&& $this->item->eventStatusEnum !== EventStatusEnum::PLANING
		);

		return $showPlaner;
	}
}
