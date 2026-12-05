<?php
/**
 * @package        Sda\Component\Sdajem\Site\Controller
 * @subpackage     com_sdajem
 * @copyright   (C)) 2025 Survivants-d-Acre <https://www.survivants-d-acre.com>
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 * @since          1.5.3
 */

namespace Sda\Component\Sdajem\Site\Controller;

defined('_JEXEC') or die();

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Controller\FormController;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Sda\Component\Sdajem\Administrator\Library\Trait\AuthentificationTrait;

/**
 * CommentController class to manage comment-related operations.
 * @since 1.5.0
 */
class CommentController extends FormController
{
	use AuthentificationTrait;

	/**
	 * The URL view item variable.
	 *
	 * @var    string
	 * @since  __DEPLOY_VERSION__
	 */
	protected $view_item = 'commentform';

	/**
	 * @var string
	 * @since 1.5.0
	 */
	protected $view_list = 'comments';

	/**
	 * Method to add a new record.
	 * @since 1.5.0
	 */
	public function addCommentToEvent()
	{
		parent::add();

		$id = $this->input->get('eventId', null, 'int');
		$this->app->setUserState('com_sdajem.comment.sdajem_event_id', $id);
		$this->app->setUserState('com_sdajem.callContext', $this->input->get('callContext', ''));
	}

	/**
	 * @param $key
	 * @param $urlVar
	 *
	 * @return bool
	 *
	 * @throws \Exception
	 * @since version
	 */
	public function save($key = null, $urlVar = null)
	{
		$data = $this->input->post->get('jform', [], 'array');

		$data['sdajem_event_id'] = ($data['sdajem_event_id'] <> '') ? $data['sdajem_event_id'] : $this->app->getUserState('com_sdajem.comment.sdajem_event_id');
		$data['users_user_id']   = ($data['users_user_id'] <> '') ? $data['users_user_id'] : Factory::getApplication()->getIdentity()->id;
		$this->input->post->set('jform', $data);

		return parent::save($key, $urlVar);
	}

	/**
	 * Method to get a model object, loading it if required.
	 *
	 * @param   string  $prefix  The class prefix. Optional.
	 * @param   array   $config  Configuration array for model. Optional.
	 * @param   string  $name    The model name. Optional.
	 *
	 * @return  BaseDatabaseModel  The model.
	 * @since   __DEPLOY_VERSION__
	 *
	 */
	public function getModel($name = 'commentform', $prefix = '', $config = ['ignore_request' => true])
	{
		return parent::getModel($name, $prefix, ['ignore_request' => false]);
	}

	/**
	 * Method to cancel an edit.
	 *
	 * @param   string  $key  The name of the primary key of the URL variable.
	 *
	 * @return  boolean  True if access level checks pass, false otherwise.
	 * @since   __DEPLOY_VERSION__
	 *
	 */
	public function cancel($key = null)
	{
		return parent::cancel($key);
	}

	public function delete(): bool
	{
		$pks = $this->input->get('cid') ?? $this->input->get('id');
		$this->app->setUserState('com_sdajem.callContext', $this->input->get('callContext', ''));

		if (!is_array($pks))
		{
			$pks = [$pks];
		}

		$return = $this->getModel()->delete($pks);

		$this->setRedirect(Route::_($this->getReturnPage(), false));

		return $return;
	}

	/**
	 * Get the return URL.
	 * If a "return" variable has been passed in the request
	 *
	 * @return  string    The return URL.
	 * @since   __DEPLOY_VERSION__
	 */
	protected function getReturnPage()
	{
		$return = $this->input->get('return', null, 'base64');
		if (empty($return) || !Uri::isInternal(base64_decode($return)))
		{
			return Uri::base();
		}

		return base64_decode($return);
	}

	/**
	 * Executes additional logic after saving the model data.
	 * Updates the state and determines the redirection URL based on the
	 * current context.
	 *
	 * @param   BaseDatabaseModel  $model      The model being saved.
	 * @param   array              $validData  The validated data being saved.
	 *
	 * @return  void
	 * @since   1.5.0
	 */
	protected function postSaveHook(BaseDatabaseModel $model, $validData = [])
	{
		$id = $model->state->get('commentform.id');
		$model->state->set('commentform.id', $id);

		if ($this->app->getUserState('com_sdajem.callContext') == 'event.comment')
		{
			$this->input->set('layout', 'modalreturn');
		}

		$return = 'index.php?option=' . $this->option . '&view=' . $this->view_item . $this->getRedirectToItemAppend(
				$id
			);

		$this->setRedirect(Route::_($return));
	}

}
