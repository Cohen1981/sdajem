<?php
/**
 * @package        Sda\Component\Sdajem\Site\Model
 * @subpackage     com_sdajem
 * @copyright   (C)) 2025 Survivants-d-Acre <https://www.survivants-d-acre.com>
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Sda\Component\Sdajem\Site\Model;

use Exception;
use Joomla\CMS\Factory;
use Joomla\CMS\Table\Table;
use Sda\Component\Sdajem\Administrator\Library\Item\FittingTableItem;
use Sda\Component\Sdajem\Administrator\Model\FittingModel;
use function defined;

// phpcs:disable PSR1.Files.SideEffects
defined('_JEXEC') or die;

// phpcs:enable PSR1.Files.SideEffects

/**
 * @since 1.1.5
 */
class FittingformModel extends FittingModel
{
	public $typeAlias = 'com_sdajem.fitting';
	/**
	 * @var string
	 * @since 1.1.5
	 */
	protected $formName = 'form';

	/**
	 * Get the return URL.
	 *
	 * @return  string  The return URL.
	 * @since   __DEPLOY_VERSION__
	 */
	public function getReturnPage()
	{
		return base64_encode($this->getState('return_page'));
	}

	/**
	 * Method to get event data.
	 *
	 * @param   int  $pk  The id of the event.
	 *
	 * @return  mixed  Event item data object on success, false on failure.
	 * @throws  Exception
	 * @since   __DEPLOY_VERSION__
	 *
	 */
	public function getItem($pk = null): FittingTableItem
	{
		$pk = (int) (!empty($pk)) ? $pk : $this->getState('fitting.id');

		return parent::getItem($pk);
	}

	/**
	 * Method to auto-populate the model state.
	 * Note. Calling getState in this method will result in recursion.
	 *
	 * @return  void
	 * @throws  Exception
	 * @since   __DEPLOY_VERSION__
	 */
	protected function populateState()
	{
		$app = Factory::getApplication();

		// Load state from the request.
		$pk = $app->input->getInt('id');
		$this->setState('fitting.id', $pk);
		$return = $app->input->get('return', null, 'base64');
		$this->setState('return_page', base64_decode($return));

		// Load the parameters.
		$params = $app->getParams();
		$this->setState('params', $params);
		$this->setState('layout', $app->input->getString('layout'));
	}

	/**
	 * Method to get a table object, load it if necessary.
	 *
	 * @param   string  $name     The table name. Optional.
	 * @param   string  $prefix   The class prefix. Optional.
	 * @param   array   $options  Configuration array for model. Optional.
	 *
	 * @return  Table  A Table object
	 * @throws  Exception
	 * @since   __DEPLOY_VERSION__
	 *
	 */
	public function getTable($name = 'Fitting', $prefix = 'Administrator', $options = [])
	{
		return parent::getTable($name, $prefix, $options);
	}
}
