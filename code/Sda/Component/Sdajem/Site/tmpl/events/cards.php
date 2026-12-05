<?php

/**
 * @package     Joomla.Site
 * @subpackage  com_sdajem
 * @copyright   Copyright (C) 2005 - 2020 Open Source Matters, Inc. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Joomla\Component\Content\Administrator\Helper\ContentHelper;
use Joomla\Registry\Registry;
use Sda\Component\Sdajem\Administrator\Library\Enums\EventStatusEnum;
use Sda\Component\Sdajem\Administrator\Library\Enums\IntAttStatusEnum;
use Sda\Component\Sdajem\Site\Model\AttendingModel;
use Sda\Component\Sdajem\Site\View\Events\HtmlView;

/** @var HtmlView $this */

$items = $this->getItems();
$state = $this->getState();

$wa = $this->getDocument()->getWebAssetManager();
$wa->useScript('bootstrap.dropdown');
$wa->useScript('bootstrap.collapse');
$wa->useScript('table.columns');
$wa->useScript('form.validate');
$wa->getRegistry()->addExtensionRegistryFile('com_sdajem');
$wa->registerAndUseStyle('sdajem', 'com_sdajem/sdajem.css');
$canChange = true;
$canDo     = ContentHelper::getActions('com_sdajem');
$listOrder = $this->escape($state->get('list.ordering'));
$listDirn  = $this->escape($state->get('list.direction'));
$saveOrder = $listOrder == 'a.ordering';

if ($saveOrder && !empty($items))
{
    $saveOrderingUrl = '?option=com_sdajem&task=events.saveOrderAjax&tmpl=component&'
            . Session::getFormToken() . '=1';
}

$params                   = ComponentHelper::getParams('com_sdajem');
$currentUser              = $this->getIdentity();
$userAuthorizedViewLevels = $currentUser->getAuthorisedViewLevels();

if ($currentUser->guest)
{
    $icsDownloadable = $params->get('sda_ics_open_download', false);
}
else
{
    $icsDownloadable = true;
}

?>
<div class="sdajem_content_container">

    <!--Header with general controls and search-->
    <div class="accordion" id="accordionEvents">
        <div class="accordion-item">
            <h5 class="accordion-header" id="headingControls">
                <button class="accordion-button sda_events_accordion collapsed"
                        type="button"
                        data-bs-toggle="collapse"
                        data-bs-target="#collapseControls"
                        aria-expanded="true"
                        aria-controls="collapseControls">
                    <h5><?php
                        echo Text::_('COM_SDAJEM_CONTROLS'); ?></h5>
                </button>
            </h5>

            <div id="collapseControls"
                 class="accordion-collapse collapse"
                 aria-labelledby="headingControls"
                 data-bs-parent="#accordionEvents">
                <div class="accordion-body clearfix row justify-content-between align-content-center">
                    <!-- Joomla searchtools -->
                    <div class="col">
                        <form action="<?php
                        echo Route::_('?view=events'); ?>"
                              method="post"
                              name="adminForm1"
                              id="adminForm1">
                            <?php
                            echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>
                        </form>
                    </div>

                    <?php
                    if ($canDo->get('core.delete')) : ?>
                        <!-- Show the delete buttons on events  -->
                        <div class="col-auto align-content-center">
                            <div class="btn btn-danger"
                                 type="button"
                                 data-bs-toggle="collapse"
                                 data-bs-target=".multi-collapse"
                                 aria-expanded="false"
                                 aria-controls=""
                            >
                                <?php
                                echo Text::_('COM_SDAJEM_DELETE_TOGGLE'); ?>
                            </div>
                        </div>
                    <?php
                    endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!--New Buttons and Template switch-->
    <div class="row justify-content-between sda-padding-top-bottom">
        <!-- New button -->
        <?php
        if ($canDo->get('core.create')) :
            ?>
            <div class="col-sm-3">
                <form action="<?php
                echo Route::_('?view=events'); ?>"
                      method="post"
                      name="adminForm"
                      id="adminForm"
                >
                    <button type="button"
                            class="btn btn-primary"
                            onclick="Joomla.submitbutton('event.add', 'adminForm')"
                    >
                        <span class="fas fa-plus-circle" aria-hidden="true"></span>
                        <?php
                        echo Text::_('COM_SDAJEM_EVENT_ADD'); ?>
                        <span class="fa fa-calendar-plus-o" aria-hidden="true"></span>
                    </button>
                    <input type="hidden" name="task" value/>
                    <input type="hidden" name="return" value="<?php
                    echo $this->return_page; ?>"/>
                    <?php
                    echo HTMLHelper::_('form.token'); ?>
                </form>
            </div>
        <?php
        endif; ?>

        <!-- Template switch -->
        <div class="col-auto align-content-center">
            <?php
            $checked = ($currentUser->getParam('events_tpl', 'default') === 'default') ? '' : 'checked';
            ?>
            <form action="<?php
            echo Route::_('?view=events'); ?>" method="post" name="tplForm" id="tplForm">
                <div class="form-check form-switch float-right">
                    <input class="form-check-input"
                           type="checkbox"
                           value=""
                           id="default_tpl"
                           switch
                           onclick="Joomla.submitbutton('event.changeTpl', 'tplForm')" <?php
                    echo $checked; ?>
                    <label class="form-check-label" for="default_tpl">
                        <?php
                        echo Text::_('COM_SDAJEM_EVENTS_TPL_TABLE'); ?>
                    </label>
                </div>
                <input type="hidden" name="task" value/>
                <input type="hidden" name="return" value="<?php
                echo $this->return_page; ?>"/>
                <input type="hidden" name="currTmpl" value="<?php echo $this->getLayout(); ?>"/>
                <?php
                echo HTMLHelper::_('form.token'); ?>
            </form>
        </div>

    </div>

    <!--Events list-->
    <div class="col-md-12">
        <div id="j-main-container" class="j-main-container">
            <!-- no events -->
            <?php
            if ($items->count() == 0) :
                ?>
                <div class="alert alert-info">
                    <?php
                    echo Text::_('SDAJEM_NO_CONFIRMED_EVENTS'); ?>
                </div>
            <?php
            else :
                ?>
                <?php
                foreach ($items as $event) :
                    ?>
                    <!-- event cards -->
                    <div class="card">
                        <!-- card header -->
                        <div class="card-header row justify-content-between">
                            <!-- col1 title and date -->
                            <div class="col">
                                <a href="<?php
                                echo Route::_(
                                        'index.php?option=com_sdajem&view=event&id='
                                        . $event->slug
                                ); ?>">
                                    <h5>
                                        <p>
                                            <?php
                                            echo $event->title; ?>
                                        </p>
                                        <div class="row">
                                            <span class="fa fa-calendar col-auto" aria-hidden="true"></span>
                                            <div class="col">
                                                <?php
                                                echo $event->getStart();
                                                echo ' - ';
                                                echo $event->getEnd();
                                                ?>
                                            </div>
                                        </div>
                                    </h5>
                                </a>
                            </div>

                            <!-- col2 event status and edit -->
                            <?php
                            if (!$currentUser->guest) :
                                ?>
                                <div class="col-auto align-content-center">

                                    <!-- Event status -->
                                    <?php
                                    if ($currentUser->id == $event->organizerId || $canDo->get('core.manage')) :
                                        ?>
                                        <div class="row pb-1">
                                            <?php
                                            $class = $event->eventStatusEnum->getStatusColorClass();
                                            ?>
                                            <button type="button" class="btn btn-sm <?php
                                            echo $class; ?> dropdown-toggle" data-bs-toggle="dropdown"
                                                    aria-expanded="false">
                                                <?php
                                                echo Text::_($event->eventStatusEnum->getStatusLabel()); ?>
                                            </button>
                                            <ul class="dropdown-menu">

                                                <?php
                                                foreach (EventStatusEnum::cases() as $status) :
                                                    ?>
                                                    <?php
                                                    if ($status != $event->eventStatusEnum) :
                                                        ?>
                                                        <li><?php
                                                            echo HTMLHelper::_(
                                                                    'sdajemIcon.switchEventStatus',
                                                                    $event,
                                                                    $status
                                                            ); ?></li>
                                                    <?php
                                                    endif; ?>
                                                <?php
                                                endforeach; ?>
                                            </ul>

                                        </div>
                                    <?php
                                    else :
                                        ?>
                                        <div class="row">
                                            <?php
                                            echo $event->eventStatusEnum->getStatusBadge(); ?>
                                        </div>
                                    <?php
                                    endif; ?>

                                    <!-- edit button -->
                                    <?php
                                    if ($canDo->get('core.edit') || ($canDo->get(
                                                            'core.edit.own'
                                                    ) && $event->created_by == $currentUser->id)) :
                                        ?>

                                        <div class="icons row">
                                            <?php
                                            $linkParams = new Registry();
                                            $linkParams->set('view', 'event');
                                            $linkParams->set('text', 'COM_SDAJEM_EDIT_EVENT');
                                            echo HTMLHelper::_('sdajemIcon.editLink', $event, $linkParams);
                                            ?>
                                        </div>

                                    <?php
                                    endif; ?>

                                </div>
                            <?php
                            endif; ?>
                        </div>

                        <!-- card body -->
                        <div class="card-body row justify-content-between">
                            <a class="col-sm row justify-content-between align-content-center no-decor" href="<?php
                            echo Route::_('index.php?option=com_sdajem&view=event&id=' . $event->slug); ?>">

                                <!-- register until-->
                                <?php
                                if ($event->registerUntil) :
                                    ?>
                                    <div class="col-1">
                                        <span class="fa fa-calendar-times-o" aria-hidden="true">&nbsp;</span>
                                    </div>

                                    <div class="col-11">
                                        <?php
                                        echo Text::_('COM_SDAJEM_REGISTER_UNTIL') . ': ' . HTMLHelper::date(
                                                        $event->registerUntil,
                                                        'd.m.Y',
                                                        true
                                                );
                                        ?>
                                    </div>
                                <?php endif ?>

                                <!-- organizer -->
                                <?php if (isset($event->organizer->user->name)) : ?>
                                    <div class="col-1">&nbsp;</div>
                                    <div class="col-11">
                                        <?php echo Text::_('COM_SDAJEM_ORGANIZIG') . ': ' . $event->organizer->user->username ?>
                                    </div>
                                <?php endif ?>

                                <!-- location -->
                                <?php
                                if ($params->get('sda_use_location')) :
                                    ?>
                                    <div class="col-1">
                                        <span class="fas fa-map-marker-alt " aria-hidden="true"></span>
                                    </div>
                                    <div class="col-11">
                                        <?php
                                        echo ' ' . $this->escape($event->location->postalCode) . ' ' . $this->escape(
                                                        $event->location->title
                                                ); ?>
                                    </div>
                                <?php
                                endif; ?>

                                <!-- feedbacks-->
                                <?php
                                if (!$currentUser->guest)
                                {
                                    echo '<div class="col-1"><span class="fa fa-users" aria-hidden="true"></span>&nbsp;</div>';
                                    echo '<div class="col-11">';
                                    if ($event->eventStatusEnum <> EventStatusEnum::PLANING)
                                    {
                                        echo $event->interests->countFeedback() . ' ' . Text::_(
                                                        'COM_SDAJEM_FEEDBACK_COUNT'
                                                ) . '<br>';
                                        echo $event->interests->countAttendingStatus(IntAttStatusEnum::POSITIVE) . ' ' . Text::_(
                                                        'COM_SDAJEM_ATTENDEE_COUNT'
                                                ) . ' / ' . $event->interests->countAttendingStatus(IntAttStatusEnum::GUEST) . ' ' . Text::_(
                                                        'COM_SDAJEM_GUEST_COUNT'
                                                );
                                    }
                                    else
                                    {
                                        echo $event->interests->countFeedback(true) . ' ' . Text::_(
                                                        'COM_SDAJEM_FEEDBACK_COUNT'
                                                ) . '<br>';
                                        if (
                                                $canDo->get('core.manage') ||
                                                ($canDo->get('core.edit.own') && $event->created_by == $currentUser->id)
                                        )
                                        {
                                            echo $event->interests->countAttendingStatus(IntAttStatusEnum::POSITIVE, true) . ' ' . Text::_(
                                                            'COM_SDAJEM_INTEREST_COUNT'
                                                    ) . ' / ' . $event->interests->countAttendingStatus(IntAttStatusEnum::GUEST, true) . ' ' . Text::_(
                                                            'COM_SDAJEM_GUEST_COUNT'
                                                    );
                                        }
                                    }
                                    echo '</div>';
                                }
                                ?>

                                <!-- own feedback-->
                                <?php
                                if ($params->get('sda_use_attending') && !$currentUser->guest) :
                                    ?>

                                    <div class="col-1">
                                        <span class="fa fa-user" aria-hidden="true"></span>&nbsp;
                                    </div>
                                    <div class="col-11">
                                        <?php
                                        $attending = AttendingModel::getAttendingToEvent($currentUser->id, $event->id);
                                        ?>
                                        <div>
                                            <?php
                                            if ($event->eventStatusEnum == EventStatusEnum::PLANING->value) :
                                                ?>

                                                <?php
                                                echo $attending->statusEnum->getInterestStatusBadge(); ?>

                                            <?php
                                            else :
                                                ?>

                                                <?php
                                                if ($attending->is_interest)
                                                {
                                                    echo $attending->statusEnum->getInterestStatusBadge() . ' ';
                                                }
                                                else
                                                {
                                                    echo $attending->statusEnum->getAttendingStatusBadge();
                                                }
                                                ?>

                                            <?php
                                            endif; ?>
                                        </div>
                                    </div>
                                <?php
                                endif; ?>

                                <?php
                                if ($params->get('sda_events_use_comments') && !$currentUser->guest) :
                                    ?>
                                    <div class="col-1">
                                        <span class="fa fa-comments-o" aria-hidden="true"></span>&nbsp;
                                    </div>
                                    <div class="col-11">
                                        <?php
                                        echo $event->comments->count()
                                        ?>
                                    </div>
                                <?php
                                endif; ?>

                            </a>
                            <?php if ($icsDownloadable) : ?>
                                <div class="col-sm-auto">
                                    <a class='btn btn-secondary'
                                       href='<?php echo Route::_(
                                               '/files/' . $event->alias
                                               . '.ics'
                                       ); ?>'>
                                        <span class="fa fa-download"
                                              aria-hidden="true"></span>
                                        <?php echo Text::_(
                                                'COM_SDAJEM_DOWNLOAD_ICS'
                                        ); ?>
                                    </a>
                                </div>
                            <?php endif; ?>

                            <?php
                            if ($canDo->get('core.delete')) :
                                ?>
                                <div class="collapse multi-collapse col-sm-auto" id="cdelete<?php
                                echo $event->id; ?>">
                                    <form action="<?php
                                    echo Route::_('?view=events'); ?>" method="post" name="eventForm<?php
                                    echo $event->id; ?>" id="eventForm<?php
                                    echo $event->id; ?>">

                                        <div class="btn btn-danger"
                                             onclick="Joomla.submitbutton('event.delete','eventForm<?php
                                             echo $event->id; ?>')">
                                            <span class="fas fa-trash" aria-hidden="true"></span>
                                            <?php
                                            echo Text::_('COM_SDAJEM_EVENT_DELETE'); ?>
                                            <span class="fa fa-calendar-minus-o" aria-hidden="true"></span>
                                        </div>

                                        <input type="hidden" name="id" value="<?php
                                        echo $event->id; ?>"/>
                                        <input type="hidden" name="task" value=""/>
                                        <input type="hidden" name="return" value="<?php
                                        echo $this->return_page; ?>"/>
                                        <?php
                                        echo HTMLHelper::_('form.token'); ?>
                                    </form>
                                </div>
                            <?php
                            endif; ?>

                        </div>
                    </div>

                <?php
                endforeach; ?>
            <?php
            endif; ?>
        </div>
    </div>
</div>
