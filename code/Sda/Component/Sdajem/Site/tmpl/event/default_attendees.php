<?php
/**
 * @package        Sda\Component\Sdajem\Site
 * @subpackage     com_sdajem
 * @copyright   (C)) 2025 Survivants-d-Acre <https://www.survivants-d-acre.com>
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 * @since          1.5.3
 */

defined('_JEXEC') or die();

use Joomla\CMS\Helper\ContentHelper;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Sda\Component\Sdajem\Site\Helper\EventHtmlHelper;
use Sda\Component\Sdajem\Site\Model\EventAttendeeModel;
use Sda\Component\Sdajem\Site\View\Event\HtmlView;

/** @var HtmlView $this */

$interests = $this->getInterests();

$wa = $this->getDocument()->getWebAssetManager();
$wa->getRegistry()->addExtensionRegistryFile('com_sdajem');
$wa->registerAndUseScript('com_sdajem.checkbox', 'com_sdajem/checkbox.js');

$canDo   = ContentHelper::getActions('com_sdajem', 'attendings');
$user    = $this->getIdentity();
$params = $this->getParams();
$params->set('callContext', 'event.attending');

$event = $this->getItem();

?>
<div id="attendings" class="sda_row">
    <h5><?php echo Text::_('COM_SDAJEM_ATTENDESS'); ?></h5>
    <div class="sda_row">
        <?php if (isset($interests)) : ?>
            <?php if (!$user->guest) : ?>
                <div class="sda_attendee_container">
                    <?php foreach ($interests as $i => $attending) : ?>
                        <?php if ($attending->users_user_id) : ?>
                            <?php EventHtmlHelper::renderAttendee(new EventAttendeeModel($attending), $params); ?>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <div class="sda_row">
        <?= HTMLHelper::_('form.token'); ?>
        <?php echo HTMLHelper::_('sdajemIcon.register', $event, $this->getUserFittings(), $params); ?>
    </div>

    <?php if ($this->showFittings()) : ?>
    <div class="sda_row">
        <h5><?php echo Text::_('COM_SDAJEM_EQUIPMENT'); ?></h5>
        <div class="sda_row sda_attendee_container">
        <?php EventHtmlHelper::renderFittings($event->interests); ?>
        </div>
        <div class="sda_row buttonContainer">
            <button class='btn me-2 btn-primary col-auto d-none d-sm-inline-block'
                    type='button'
                    data-close-on-message
                    data-reload-on-close
                    data-joomla-dialog='{"popupType": "iframe","width":"90vw", "height": "90vh", "src":"?option=com_sdajem&tmpl=component&view=fittings&layout=modal&eventId=<?php echo $event->id; ?>&callContext=event.attending"}'>
                <?php echo Text::_('COM_SDAJEM_ADD_EVENT_FITTING'); ?>
            </button>
        </div>
    </div>
    <?php endif; ?>

</div>
