<?php
/**
 * @copyright (c) 2025 Alexander Bahlo <abahlo@hotmail.de>
 * @license       GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Sda\Component\Sdajem\Administrator\View\Event;

defined('_JEXEC') or die();

use Exception;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Helper\ContentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\Registry\Registry;
use Sda\Component\Sdajem\Administrator\Library\Interface\HtmlViewInterface;
use Sda\Component\Sdajem\Administrator\Library\Item\Event;
use Sda\Component\Sdajem\Administrator\Library\Trait\HtmlViewTrait;
use Sda\Component\Sdajem\Administrator\Model\EventModel;

/**
 * @package     Sda\Component\Sdajem\Administrator\View\Event
 * @since       1.0
 */
class HtmlView extends BaseHtmlView implements HtmlViewInterface
{
	use HtmlViewTrait;

	/**
	 * The \JForm object
	 *
	 * @var  Form
	 * @since 1.0.0
	 */
	protected mixed $form;

	/**
	 * The active item
	 *
	 * @var  Event
	 * @since 1.5.3
	 */
	protected Event $item;

	/**
	 * Display the view.
	 *
	 * @param   string  $tpl  The name of the template file to parse; automatically searches through the template paths.
	 *
	 * @throws Exception
	 * @since   1.0.0
	 *
	 */
	public function display($tpl = null): void
	{
		/** @var EventModel $model */
		$model      = $this->getModel();
		$this->form = $model->getForm();
		$this->item = $model->getItem();

		$this->addToolbar();

		$this->state = $model->getState();

		$itemParams           = new Registry($this->item->params);
		$params               = $this->params = $this->state->get('params');

		$this->state->set('params', $params->merge($itemParams));

		$this->dateOffset = (int) $this->state->get('params')->get('dateOffset', 0);

		$usePlaner = $this->state->get('params')->get('sda_events_use_planer');
		$useFitting = $this->state->get('params')->get('use_fittings');

		$this->form->setFieldAttribute('sda_events_use_planer', 'default', $usePlaner, 'params');
		$this->form->setFieldAttribute('use_fittings', 'default', $useFitting, 'params');

		parent::display($tpl);
	}

	/**
	 * Add the page title and toolbar.
	 *
	 * @return  void
	 * @throws Exception
	 * @since   1.0.0
	 */
	protected function addToolbar(): void
	{
		Factory::getApplication()->input->set('hidemainmenu', true);

		$user   = Factory::getApplication()->getIdentity();
		$userId = $user->id;

		$isNew = ($this->item->id == 0);

		ToolbarHelper::title(
			$isNew ? Text::_('COM_SDAJEM_EVENT_NEW') : Text::_('COM_SDAJEM_EVENT_EDIT'),
			'address event'
		);

		// Since we don't track these assets at the item level, use the category id.
		$canDo = ContentHelper::getActions('com_sdajem');

		// Build the actions for new and existing records.
		if ($isNew)
		{
			// For new records, check the create permission.
			if ($canDo->get('core.create'))
			{
				ToolbarHelper::apply('event.apply');
				ToolbarHelper::saveGroup(
					[
						['save', 'event.save'],
						['save2new', 'event.save2new']
					],
					'btn-success'
				);
			}

			ToolbarHelper::cancel('event.cancel');
		}
		else
		{
			// Since it's an existing record, check the edit permission, or fall back to edit own if the owner.
			$itemEditable   = $canDo->get('core.edit') || ($canDo->get(
						'core.edit.own'
					) && $this->item->created_by == $userId);
			$toolbarButtons = [];

			// Can't save the record if it's not editable
			if ($itemEditable)
			{
				ToolbarHelper::apply('event.apply');
				$toolbarButtons[] = ['save', 'event.save'];

				// We can save this record, but check the create permission to see if we can return to make a new one.
				if ($canDo->get('core.create'))
				{
					$toolbarButtons[] = ['save2new', 'event.save2new'];
				}
			}

			// If checked out, we can still save
			if ($canDo->get('core.create'))
			{
				$toolbarButtons[] = ['save2copy', 'event.save2copy'];
			}

			ToolbarHelper::saveGroup(
				$toolbarButtons,
				'btn-success'
			);

			ToolbarHelper::cancel('event.cancel', 'JTOOLBAR_CLOSE');
		}
	}

	/**
	 *
	 * @return Event
	 *
	 * @since 1.5.3
	 */
	public function getItem(): Event
	{
		return $this->item;
	}
}
