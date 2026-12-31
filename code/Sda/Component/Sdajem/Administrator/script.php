<?php

use Joomla\CMS\Application\AdministratorApplication;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\Database\DatabaseInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Joomla\Filesystem\Exception\FilesystemException;
use Joomla\Filesystem\File;
use Joomla\Filesystem\Folder;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;

// phpcs:enable PSR1.Files.SideEffects

return new class () implements ServiceProviderInterface {
	public function register(Container $container)
	{
		$container->set(
			InstallerScriptInterface::class,
			new class (
				$container->get(AdministratorApplication::class),
				$container->get(DatabaseInterface::class)
			) implements InstallerScriptInterface {
				private AdministratorApplication $app;
				private DatabaseInterface $db;

				/**
				 * Minimum Joomla version to check
				 *
				 * @var    string
				 * @since  1.0.0
				 */
				private $minimumJoomlaVersion = '5.4';
				/**
				 * Minimum PHP version to check
				 *
				 * @var    string
				 * @since  1.0.0
				 */
				private $minimumPHPVersion = '8.3';

				public function __construct(AdministratorApplication $app, DatabaseInterface $db)
				{
					$this->app = $app;
					$this->db  = $db;
				}

				public function install(InstallerAdapter $adapter): bool
				{
					$this->app->enqueueMessage(Text::_('COM_SDAJEM_INSTALLERSCRIPT_INSTALL'));
					$this->setDefaultConfig($this->db);

					return true;
				}

				public function update(InstallerAdapter $adapter): bool
				{
					$this->app->enqueueMessage(Text::_('COM_SDAJEM_INSTALLERSCRIPT_UPDATE'));
					$this->deleteUnexistingFiles(false, false);
					$this->setDefaultConfig($this->db);

					return true;
				}

				public function uninstall(InstallerAdapter $adapter): bool
				{
					$this->app->enqueueMessage(Text::_('COM_SDAJEM_INSTALLERSCRIPT_UNINSTALL'));

					$folder = '/images/lagerplanung';

					$status = [
						'files_exist'     => [],
						'folders_exist'   => [],
						'files_deleted'   => [],
						'folders_deleted' => [],
						'files_errors'    => [],
						'folders_errors'  => [],
					];

					if (is_dir(JPATH_ROOT . $folder))
					{
						$this->app->enqueueMessage(Text::_('COM_SDAJEM_DELETING_FILES_ON_UNINSTALL'));
						$status['folders_exist'][] = $folder;

						if (Folder::delete(JPATH_ROOT . $folder))
						{
							$status['folders_deleted'][] = $folder;
						}
						else
						{
							$status['folders_errors'][] = \sprintf('Error on deleting file or folder %s', $folder);
						}

					}

					return true;
				}

				public function preflight(string $type, InstallerAdapter $adapter): bool
				{
					if ($type !== 'uninstall')
					{
						// Check for the minimum PHP version before continuing
						if (!empty($this->minimumPHPVersion) && version_compare(PHP_VERSION, $this->minimumPHPVersion, '<'))
						{
							Log::add(
								Text::sprintf('JLIB_INSTALLER_MINIMUM_PHP', $this->minimumPHPVersion),
								Log::WARNING,
								'jerror'
							);

							return false;
						}
						// Check for the minimum Joomla version before continuing
						if (!empty($this->minimumJoomlaVersion) && version_compare(JVERSION, $this->minimumJoomlaVersion, '<'))
						{
							Log::add(
								Text::sprintf('JLIB_INSTALLER_MINIMUM_JOOMLA', $this->minimumJoomlaVersion),
								Log::WARNING,
								'jerror'
							);

							return false;
						}
					}

					return true;
				}

				public function postflight(string $type, InstallerAdapter $adapter): bool
				{
					if ($type === 'install' || $type === 'discover_install')
					{
						$destinationFolder = JPATH_SITE . '/' . "images/lagerplanung";
						$sourceFolder      = JPATH_SITE . '/media/com_sdajem/images/lagerplanung';

						if (is_dir($sourceFolder) && !is_dir($destinationFolder))
						{
							try
							{
								$this->app->enqueueMessage(Text::_('COM_SDAJEM_SETTING_UP_PLANING_TOOL'));
								$this->app->enqueueMessage(
									Text::_('COM_SDAJEM_CREATING_FOLDER')
									. $destinationFolder
								);
								Folder::create($destinationFolder);
							}
							catch (FilesystemException $e)
							{
								$this->app->enqueueMessage($e->getMessage(), 'error');
							}
						}

						try
						{
							$this->app->enqueueMessage(
								Text::_('COM_SDAJEM_FILES_COPY') . $sourceFolder
								. ' -> '
								. $destinationFolder
							);
							Folder::copy($sourceFolder, $destinationFolder, null, true, true);
						}
						catch (FilesystemException $e)
						{
							$this->app->enqueueMessage($e->getMessage(), 'error');
						}
					}

					if ($type === 'update')
					{
						$this->deleteUnexistingFiles();
					}

					return true;
				}

				/**
				 * @param   DatabaseInterface  $db
				 *
				 *
				 * @since 2.2.1
				 */
				private function setDefaultConfig(DatabaseInterface $db)
				{
					// Get the existing params from the com_sdajem record in the #__extensions table
					$element = "com_sdajem";
					$query   = $db->createQuery();
					$query->select($db->quoteName('params'))
						->from($db->quoteName('#__extensions'))
						->where($db->quoteName('element') . ' = :element')
						->bind(':element', $element);
					$db->setQuery($query);
					$params        = $db->loadResult();
					$currentParams = json_decode($params);

					// Set up the params to be written to the db, carrying forward any existing values
					$newParams       = new \stdClass();
					$newParams->sda_use_avatar = $currentParams->sda_use_avatar ?? 0;
					$newParams->sda_avatar_field_name = $currentParams->sda_avatar_field_name ?? '';

					// splitting one parameter into two
					if (!isset($currentParams->sda_events_use_planer))
					{
						$newParams->sda_events_use_planer = $currentParams->sda_events_use_fittings ?? 0;
					}
					else
					{
						$newParams->sda_events_use_planer = $currentParams->sda_events_use_planer;
					}
					if (!isset($currentParams->use_fittings))
					{
						$newParams->use_fittings = $currentParams->sda_events_use_fittings ?? 0;
					}
					else
					{
						$newParams->use_fittings = $currentParams->use_fittings;
					}

					$newParams->sda_planing_x = $currentParams->sda_planing_x ?? 40;
					$newParams->sda_planing_y = $currentParams->sda_planing_y ?? 30;
					$newParams->sda_public_planing = $currentParams->sda_public_planing ?? 2;
					$newParams->sda_use_attending = $currentParams->sda_use_attending ?? 1;
					$newParams->sda_use_organizer = $currentParams->sda_use_organizer ?? 0;
					$newParams->sda_user_group_name = $currentParams->sda_user_group_name ?? '';
					$newParams->sda_use_host = $currentParams->sda_use_host ?? 0;
					$newParams->sda_host_category_name = $currentParams->sda_host_category_name ?? '';
					$newParams->sda_use_location = $currentParams->sda_use_location ?? 1;
					$newParams->sda_show_old_events = $currentParams->sda_show_old_events ?? 0;
					$newParams->sda_events_use_comments = $currentParams->sda_events_use_comments ?? 0;
					$newParams->sda_mail_on_new_event = $currentParams->sda_mail_on_new_event ?? 0;
					$newParams->sda_ics_open_download = $currentParams->sda_ics_open_download ?? 0;
					$newParams->sda_show_all_users = $currentParams->sda_show_all_users ?? 0;
					$newParams->send_mail_attending_cancel = $currentParams->send_mail_attending_cancel ?? 0;
					$newParams->cancel_mail_text = $currentParams->cancel_mail_text ?? 'Canceled';
					$newParams->display_name = $currentParams->display_name ?? 'username';
					$newParams->dateOffset = $currentParams->dateOffset ?? 1;

					if ($newParams != $currentParams)
					{
						$params = json_encode($newParams);
						$query  = $db->createQuery()
							->update($db->quoteName('#__extensions'))
							->set($db->quoteName('params') . ' = :params')
							->where($db->quoteName('element') . ' = :element')
							->bind(':params', $params)
							->bind(':element', $element);
						$db->setQuery($query);
						$result = $db->execute();
						if ($result)
						{
							$this->app->enqueueMessage(Text::_('COM_SDAJEM_CONFIGURATION_UPDATED'));
						}
						else
						{
							throw new \Exception(Text::_('COM_SDAJEM_ERROR_CONFIGURATION_UPDATE'));
						}
					}
				}

				/**
				 * Delete files that should not exist
				 *
				 * @param   bool  $dryRun          If set to true, will not actually delete files, but just report their status for use in CLI
				 * @param   bool  $suppressOutput  Set to true to suppress echoing any errors, and just return the $status array
				 *
				 * @return  array
				 * @since 2.0.2
				 */
				public function deleteUnexistingFiles($dryRun = false, $suppressOutput = false)
				{
					$status = [
						'files_exist'     => [],
						'folders_exist'   => [],
						'files_deleted'   => [],
						'folders_deleted' => [],
						'files_errors'    => [],
						'folders_errors'  => [],
					];

					$files = [
						// From 2.1.2 to 2.2.0
						'/components/com_sdajem/Dispatcher/Dispatcher.php',
						// From 2.2.2 to 2.2.3
						'/components/com_sdajem/tmpl/event/default_planing.php',
						'/components/com_sdajem/tmpl/events/cards.php',
						// From 2.3.0 to 2.4.0
						'/administrator/components/com_sdajem/src/Library/Collection/ComentTableItemsCollection.php',
						'/administrator/components/com_sdajem/src/Library/Collection/FittingTableItemsCollection.php',
						'/administrator/components/com_sdajem/src/Library/Collection/AttendingTableItemsCollection.php',
						'/administrator/components/com_sdajem/src/Library/Item/CommentTableItem.php',
						'/administrator/components/com_sdajem/src/Library/Item/LocationTableItem.php',
						'/administrator/components/com_sdajem/src/Library/Item/FittingTableItem.php',
						'/administrator/components/com_sdajem/src/Library/Item/EventTableItem.php',
						'/administrator/components/com_sdajem/src/Library/Item/AttendingTableItem.php',
						'/administrator/components/com_sdajem/src/Controller/FittingtypeController.php',
						'/administrator/components/com_sdajem/src/Controller/FittingtypesController.php',
						'/administrator/components/com_sdajem/forms/filter_fittingtypes.xml',
						// From 2.4.0 to 2.4.1
						'administrator/language/de-DE/com_sdajem.ini',
						'administrator/language/de-DE/com_sdajem.sys.ini',
						'administrator/language/en-GB/com_sdajem.ini',
						'administrator/language/en-GB/com_sdajem.ini',
					];

					$folders = [
						// From 2.1.2 to 2.2.0
						'/components/com_sdajem/Dispatcher'
						// From 5.x to 6.0
						//'/libraries/vendor/voku/portable-utf8/src/voku/helper/data',
					];

					$status['files_checked']   = $files;
					$status['folders_checked'] = $folders;

					foreach ($files as $file)
					{
						if (is_file(JPATH_ROOT . $file))
						{
							$status['files_exist'][] = $file;

							if ($dryRun === false)
							{
								if (File::delete(JPATH_ROOT . $file))
								{
									$status['files_deleted'][] = $file;
								}
								else
								{
									$status['files_errors'][] = \sprintf('Error on deleting file or folder %s', $file);
								}
							}
						}
					}

					foreach ($folders as $folder)
					{
						if (is_dir(JPATH_ROOT . $folder))
						{
							$status['folders_exist'][] = $folder;

							if ($dryRun === false)
							{
								if (Folder::delete(JPATH_ROOT . $folder))
								{
									$status['folders_deleted'][] = $folder;
								}
								else
								{
									$status['folders_errors'][] = \sprintf('Error on deleting file or folder %s', $folder);
								}
							}
						}
					}

					$this->fixFilenameCasing();

					if ($suppressOutput === false && \count($status['folders_errors']))
					{
						echo implode('<br>', $status['folders_errors']);
					}

					if ($suppressOutput === false && \count($status['files_errors']))
					{
						echo implode('<br>', $status['files_errors']);
					}

					return $status;
				}

				/**
				 * Renames or removes incorrectly cased files.
				 *
				 * @return  void
				 *
				 * @since   3.9.25
				 */
				protected function fixFilenameCasing()
				{
					$files = [
						// From 5.x to 6.0
					];

					foreach ($files as $old => $expected)
					{
						$oldRealpath = realpath(JPATH_ROOT . $old);

						// On Unix without incorrectly cased file.
						if ($oldRealpath === false)
						{
							continue;
						}

						$oldBasename      = basename($oldRealpath);
						$newRealpath      = realpath(JPATH_ROOT . $expected);
						$newBasename      = basename($newRealpath);
						$expectedBasename = basename($expected);

						// On Windows or Unix with only the incorrectly cased file.
						if ($newBasename !== $expectedBasename)
						{
							// Rename the file.
							File::move(JPATH_ROOT . $old, JPATH_ROOT . $old . '.tmp');
							File::move(JPATH_ROOT . $old . '.tmp', JPATH_ROOT . $expected);

							continue;
						}

						// There might still be an incorrectly cased file on other OS than Windows.
						if ($oldBasename === basename($old))
						{
							// Check if case-insensitive file system, eg on OSX.
							if (fileinode($oldRealpath) === fileinode($newRealpath))
							{
								// Check deeper because even realpath or glob might not return the actual case.
								if (!\in_array($expectedBasename, scandir(\dirname($newRealpath))))
								{
									// Rename the file.
									File::move(JPATH_ROOT . $old, JPATH_ROOT . $old . '.tmp');
									File::move(JPATH_ROOT . $old . '.tmp', JPATH_ROOT . $expected);
								}
							}
							else
							{
								// On Unix with both files: Delete the incorrectly cased file.
								if (is_file(JPATH_ROOT . $old))
								{
									File::delete(JPATH_ROOT . $old);
								}
							}
						}
					}
				}
			}
		);
	}
};