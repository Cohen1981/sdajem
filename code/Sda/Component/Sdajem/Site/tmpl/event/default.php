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
use Joomla\CMS\Router\Route;
use Joomla\Registry\Registry;
use Sda\Component\Sdajem\Administrator\Library\Enums\EventStatusEnum;
use Sda\Component\Sdajem\Site\View\Event\HtmlView;

/** @var HtmlView $this */

$wa = $this->getDocument()->getWebAssetManager();

$wa->getRegistry()->addExtensionRegistryFile('com_sdajem');
$wa->useStyle('com_sdajem.sdajem');
$wa->useScript('com_sdajem.checkbox');
$wa->useScript('com_sdajem.jumpToAnchor');

$wa->useScript('bootstrap.dropdown');
$wa->useScript('bootstrap.collapse');
$wa->useScript('joomla.dialog-autocreate');

$canDo = ContentHelper::getActions('com_sdajem', 'event');
$user  = $this->getIdentity();

$event = $this->getItem();

try
{
    $canEdit = $canDo->get('core.edit') || ($canDo->get('core.edit.own') && $event->created_by == $user->id);
}
catch (Exception $e)
{
    $canEdit = false;
}

$tparams = $this->getParams();

$organizer = (($this->getOrganizer()) ?? null);

$host = (($this->getHost()) ?? null);

$uAdressString = null;

if ($user->guest)
{
    $icsDownloadable = $tparams->get('sda_ics_open_download', false);
}
else
{
    $icsDownloadable = true;
}

?>
<div class="sdajem_content_container">
    <input type="hidden" id="activeAccordion" class="d-none" value="<?php echo $this->activeAccordion; ?>"/>

    <!-- Event head -->
    <div class="sda_row">
        <div class="sda_event_head">
            <div>
                <h3>
                    <?php echo $this->escape($event->title); ?>
                </h3>
                <h4>
                    <?php
                    echo $event->getStart();
                    echo ' - ';
                    echo $event->getEnd();
                    ?>
                </h4>
                <?php if (!$user->guest) : ?>
                    <h5>
                        <?php if ($user->id == $event->organizerId || $canDo->get('core.manage')) : ?>

                            <?php
                            $class = $event->eventStatusEnum->getStatusColorClass();
                            ?>
                            <button type="button" class="btn btn-sm <?php echo $class; ?> dropdown-toggle"
                                    data-bs-toggle="dropdown" aria-expanded="false">
                                <?php echo Text::_($event->eventStatusEnum->getStatusLabel()); ?>
                            </button>
                            <ul class="dropdown-menu">

                                <?php foreach (EventStatusEnum::cases() as $status) : ?>
                                    <?php if ($status != $event->eventStatus) : ?>
                                        <li><?php echo HTMLHelper::_('sdajemIcon.switchEventStatus', $event, $status); ?></li>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </ul>

                        <?php else: ?>

                            <?php echo $event->eventStatusEnum->getStatusBadge(); ?>

                        <?php endif; ?>
                    </h5>
                <?php endif; ?>
                <?php if ($tparams->get('sda_use_organizer') && isset($organizer) && !$user->guest) : ?>
                    <h6><?php echo Text::_('COM_SDAJEM_FIELD_ORGANIZER_LABEL'); ?>
                        : <?php
                        if ($tparams->get('display_name') === 'username')
                        {
                            echo $organizer->user->username;
                        }
                        else
                        {
                            echo $organizer->user->name;
                        }
                        ?></h6>
                <?php endif; ?>
            </div>
            <div>
                <?php if ($canEdit) : ?>
                    <div class="icons">
                        <?php
                        $linkParams = new Registry();
                        $linkParams->set('view', 'event');
                        $linkParams->set('text', 'COM_SDAJEM_EDIT_EVENT');
                        echo HTMLHelper::_('sdajemIcon.editLink', $event, $linkParams);
                        ?>
                    </div>
                <?php endif; ?>
                <?php if ($icsDownloadable) : ?>
                    <div>
                        <a class='btn btn-secondary' href='<?php echo Route::_(
                                '/files/' . $event->alias . '.ics'
                        ); ?>'>
                            <span class="fa fa-download"
                                  aria-hidden="true"></span>
                            <?php echo Text::_('COM_SDAJEM_DOWNLOAD_ICS'); ?>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="sda_row clearfix">
        <?php if ($event->image) : ?>
            <div class="sdajem_teaser_image">
                <?php echo HTMLHelper::image($event->image, '', ['class' => 'float-start pe-2']); ?>
            </div>
        <?php endif; ?>
        <?php if ($event->url) : ?>
            <a href="<?php echo $event->url; ?>" target="_blank"><?php echo Text::_('COM_SDAJEM_EVENT_URL'); ?></a>
        <?php endif; ?>
        <p><?php echo $event->description; ?></p>
    </div>

    <!-- Accordions start -->
    <div class="accordion" id="accordionEvent">

        <!-- Location start -->
        <?php if (isset($event->sdajem_location_id)) : ?>
            <?php
            $status    = ($this->activeAccordion === 'event.location') ? 'show' : '';
            $collapsed = ($this->activeAccordion === 'event.location') ? '' : 'collapsed';
            ?>
            <div class="accordion-item">
                <div class="accordion-header" id="headingLocation">
                    <button class="accordion-button <?php echo $collapsed; ?>" type="button" data-bs-toggle="collapse"
                            data-bs-target="#collapseLocation" aria-expanded="true" aria-controls="collapseLocation">
                        <h5>
                            <?php
                            echo Text::_('COM_SDAJEM_LOCATION') . ': ';
                            echo $event->location->title;
                            ?>
                        </h5>
                    </button>
                </div>

                <div id="collapseLocation" class="accordion-collapse collapse <?php echo $status; ?>"
                     aria-labelledby="headingLocation" data-bs-parent="#accordionEvent">

                    <?php
                    echo $this->loadTemplate('location');
                    ?>

                </div>
            </div>
        <?php endif; ?>
        <!-- Location end -->

        <?php if (isset($event->hostId) && $tparams->get('sda_use_host')) : ?>
            <?php
            $status    = ($this->activeAccordion === 'event.host') ? 'show' : '';
            $collapsed = ($this->activeAccordion === 'event.host') ? '' : 'collapsed';
            ?>
            <div class="accordion-item">
                <div class="accordion-header" id="headingHost">
                    <button class="accordion-button <?php echo $collapsed; ?>" type="button" data-bs-toggle="collapse"
                            data-bs-target="#collapseHost" aria-expanded="true" aria-controls="collapseHost">
                        <h5><?php echo Text::_('COM_SDAJEM_FIELD_HOST_LABEL'); ?>: <?php echo $host->name; ?></h5>
                    </button>
                </div>
                <div id="collapseHost" class="accordion-collapse collapse <?php echo $status; ?>"
                     aria-labelledby="headingHost" data-bs-parent="#accordionEvent">
                    <?php echo $this->loadTemplate('host'); ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($tparams->get('sda_use_attending') && !$user->guest): ?>
            <?php
            $status    = ($this->activeAccordion === 'event.attending') ? 'show' : '';
            $collapsed = ($this->activeAccordion === 'event.attending') ? '' : 'collapsed';
            ?>
            <div class="accordion-item">
                <div class="accordion-header" id="headingAttendings">
                    <button class="accordion-button <?php echo $collapsed; ?>" type="button" data-bs-toggle="collapse"
                            data-bs-target="#collapseAttendings" aria-expanded="true"
                            aria-controls="collapseAttendings">
                        <h5><?php echo Text::_('COM_SDAJEM_FIELD_ATTENDINGS_LABEL'); ?>&nbsp;</h5>
                        <?php
                        if ($event->registerUntil)
                            echo ' (' . Text::_('COM_SDAJEM_FIELD_ATTENDINGS_UNTIL') . ' ' . HTMLHelper::date($event->registerUntil, 'd.m.Y') . ') <br>';
                        ?>
                    </button>
                </div>
                <div id="collapseAttendings" class="accordion-collapse collapse <?php echo $status; ?>"
                     aria-labelledby="headingAttendings" data-bs-parent="#accordionEvent">
                    <div class="accordion-body">
                        <section id='event.attending'></section>
                        <?php
                        echo $this->loadTemplate('attendees');
                        ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($tparams->get('sda_events_use_planer') && !$user->guest && $this->getEventFittings()->count() > 0): ?>
            <?php
            $status    = ($this->activeAccordion === 'event.planing') ? 'show' : '';
            $collapsed = ($this->activeAccordion === 'event.planing') ? '' : 'collapsed';
            ?>

            <div class="accordion-item d-none d-sm-block">
                <div class="accordion-header" id="headingPlaningArea">
                    <button class="accordion-button <?php echo $collapsed; ?>" type="button" data-bs-toggle="collapse"
                            data-bs-target="#collapsePlaningArea" aria-expanded="true"
                            aria-controls="collapsePlaningArea">
                        <h5><?php echo Text::_('COM_SDAJEM_PLANING_AREA_LABEL'); ?></h5>
                    </button>
                </div>
                <div id="collapsePlaningArea" class="accordion-collapse collapse <?php echo $status; ?>"
                     aria-labelledby="headingPlaningArea" data-bs-parent="#accordionEvent">
                    <div class="accordion-body">
                        <section id='event.planing'></section>

                        <?php echo $this->loadTemplate('plan'); ?>

                    </div>
                </div>
            </div>
            <div class="accordion-item d-sm-none">
                <button class="accordion-button collapsed" type="button"
                        data-joomla-dialog='{"popupType": "iframe", "width":"90vw", "height": "90vh", "src":"?option=com_sdajem&view=event&tmpl=component&layout=planing_modal&id=<?php echo $event->id; ?>"}'>
                    <?php echo Text::_('COM_SDAJEM_PLANING_AREA_LABEL'); ?>
                </button>
            </div>

        <?php endif; ?>

        <?php if ($tparams->get('sda_events_use_comments') && !$user->guest): ?>
            <?php
            $status    = ($this->activeAccordion === 'event.comment') ? 'show' : '';
            $collapsed = ($this->activeAccordion === 'event.comment') ? '' : 'collapsed';
            ?>
            <div class="accordion-item">
                <div class="accordion-header" id="headingCommentArea">
                    <button class="accordion-button <?php echo $collapsed; ?>" type="button" data-bs-toggle="collapse"
                            data-bs-target="#collapseCommentArea" aria-expanded="true"
                            aria-controls="collapseCommentArea">
                        <h5><?php echo Text::_('COM_SDAJEM_COMMENT_AREA_LABEL') . ' '; ?></h5>&nbsp;
                        <?php echo ' (' . $this->getComments()->count() . ')'; ?>
                    </button>
                </div>
                <div id="collapseCommentArea" class="accordion-collapse collapse <?php echo $status; ?>"
                     aria-labelledby="headingCommentArea" data-bs-parent="#accordionEvent">
                    <div class="accordion-body">
                        <section id="event.comment"></section>

                        <?php echo $this->loadTemplate('comments'); ?>

                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
