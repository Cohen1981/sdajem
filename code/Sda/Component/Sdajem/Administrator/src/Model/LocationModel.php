<?php

/**
 * @copyright (c) 2025 Alexander Bahlo <abahlo@hotmail.de>
 * @license       GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Sda\Component\Sdajem\Administrator\Model;

defined('_JEXEC') or die;

use Exception;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\MVC\Model\AdminModel;
use Sda\Component\Sdajem\Administrator\Library\Item\Location;
use Sda\Component\Sdajem\Administrator\Table\LocationTable;

/**
 * @package     Sda\Component\Sdajem\Administrator\Model
 * @since       1.0.0
 */
class LocationModel extends AdminModel
{
	/**
	 * The type alias for this content type.
	 *
	 * @var    string
	 * @since  1.0.0
	 */
	public $typeAlias = 'com_sdajem.location';

	/**
	 * @param   bool   $loadData
	 * @param   array  $data
	 *
	 * @return Form|false
	 * @since 1.0.0
	 *
	 */
	public function getForm($data = array(), $loadData = true): false|Form
	{
		// Get the form.
		try
		{
			$app  = Factory::getApplication();
			$form = $this->loadForm($this->typeAlias, 'location', ['control' => 'jform', 'load_data' => $loadData]);
		}
		catch (Exception $e)
		{
			$app->enqueueMessage($e->getMessage(), 'error');

			return false;
		}

		if (empty($form))
		{
			return false;
		}

		return $form;
	}

	/**
	 * Method to get the data that should be injected in the form.
	 *
	 * @return  mixed  The data for the form.
	 * @throws Exception
	 * @since   1.0.0
	 */
	protected function loadFormData(): Location
	{
		$app = Factory::getApplication();

		// Check the session for previously entered form data.
		$data = $app->getUserState('com_sdajem.edit.location.data', []);

		if (empty($data))
		{
			$data = $this->getItem();
		}

		$this->preprocessData($this->typeAlias, $data);

		return Location::createFromObject($data);
	}

	/**
	 * Prepare and sanitise the table prior to saving.
	 *
	 * @param   LocationTable  $table  The Table object
	 *
	 * @return  void
	 * @since   1.0.0
	 *
	 */
	protected function prepareTable($table): void
	{
		$table->check();
		$table->generateAlias();
	}

	/**
	 * Retrieves an item from the parent, converts it into a Location instance, and returns it.
	 *
	 * @param   int|null  $pk  The primary key of the item to retrieve.
	 *
	 * @return Location The converted Location instance.
	 * @since 1.0.0
	 *
	 */
	public function getItem($pk = null): Location
	{
		return Location::createFromObject(parent::getItem($pk));
	}
}
