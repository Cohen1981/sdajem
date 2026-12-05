<?php

/**
 * @copyright (c) 2025 Alexander Bahlo <abahlo@hotmail.de>
 * @license       GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Sda\Component\Sdajem\Administrator\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Application\SiteApplication;
use Joomla\CMS\Categories\CategoryServiceInterface;
use Joomla\CMS\Categories\CategoryServiceTrait;
use Joomla\CMS\Component\Router\RouterServiceInterface;
use Joomla\CMS\Component\Router\RouterServiceTrait;
use Joomla\CMS\Extension\BootableExtensionInterface;
use Joomla\CMS\Extension\MVCComponent;
use Joomla\CMS\HTML\HTMLRegistryAwareTrait;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Sda\Component\Sdajem\Administrator\Service\HTML\Icon;

/**
 * The SdajemComponent class represents a custom component that extends the MVCComponent.
 * It implements BootableExtensionInterface and CategoryServiceInterface to provide
 * functionality for bootstrapping and category-related operations.
 * This class utilizes the CategoryServiceTrait and HTMLRegistryAwareTrait traits
 * to enhance its capabilities for category handling and HTML service registration.
 *
 * @since 1.0.0
 */
class SdajemComponent extends MVCComponent implements BootableExtensionInterface, CategoryServiceInterface, RouterServiceInterface
{
	use CategoryServiceTrait;
	use HTMLRegistryAwareTrait;
	use RouterServiceTrait;

	/**
	 * Booting the extension. This is the function to set up the environment of the extension like
	 * registering new class loaders, etc.
	 * If required, some initial set up can be done from services of the container, eg.
	 * registering HTML services.
	 *
	 * @param   ContainerInterface  $container  The container
	 *
	 * @return  void
	 * @throws NotFoundExceptionInterface
	 * @throws ContainerExceptionInterface
	 * @since   1.0.0
	 *
	 */
	public function boot(ContainerInterface $container)
	{
		$this->getRegistry()->register('sdajemIcon', new Icon($container->get(SiteApplication::class)));
	}

	/**
	 * @param   string|null  $section  The section
	 *
	 * @return string
	 * @since 1.0.0
	 *
	 */
	protected function getStateColumnForSection(string|null $section = null): string
	{
		return 'published';
	}
}
