<?php
/**
 * @package        Sda\Component\Sdajem\Site
 * @subpackage     com_sdajem
 * @copyright      (C) 2026 Survivants-d-Acre <https://survivants-d-acre.com>
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 * @since          2.4.1
 */

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Sda\Component\Sdajem\Site\Model\AttendingModel;
use Sda\Component\Sdajem\Administrator\Library\Enums\EventStatus;
use Sda\Component\Sdajem\Administrator\Library\Enums\AttendingStatus;
use Joomla\Component\Content\Administrator\Helper\ContentHelper;
use Sda\Component\Sdajem\Site\Helper\SdaUserHelper;

defined('_JEXEC') or die();

/** @var \Sda\Component\Sdajem\Site\View\Calendar\HtmlView $this */
$wa = $this->getDocument()->getWebAssetManager();
$wa->getRegistry()->addExtensionRegistryFile('com_sdajem');
$wa->useStyle('com_sdajem.sdajem');
$wa->useStyle('com_sdajem.sda_calendar');
$wa->useScript('bootstrap.popover');
$wa->useScript('form.validate');

// Bootstrap 5 Popovers initialisieren
$wa->addInlineScript("
    document.addEventListener('DOMContentLoaded', function () {
        const popoverTriggerList = document.querySelectorAll('[data-bs-toggle=\"popover\"]');
        [...popoverTriggerList].map(el => new bootstrap.Popover(el, {
            html: true,
            trigger: 'hover focus',
            placement: 'top'
        }));
    });
");

$currentUser    = $this->getIdentity();
$canDo          = ContentHelper::getActions('com_sdajem');
$events         = $this->getItems();
$todayStr       = date('Y-m-d');
$preparedEvents = [];
$period         = [];

foreach ($events as $event) {
    if (empty($event->startDateTime)) {
        continue;
    }

    $startDt = $event->startDateTime instanceof \DateTimeInterface
            ? $event->startDateTime
            : new DateTime($event->startDateTime);

    $endDt = !empty($event->endDateTime)
            ? ($event->endDateTime instanceof \DateTimeInterface ? $event->endDateTime : new DateTime($event->endDateTime))
            : $startDt;

    $preparedEvents[] = [
            'raw'      => $event,
            'startDt'  => $startDt,
            'endDt'    => $endDt,
            'startStr' => $startDt->format('Y-m-d'),
            'endStr'   => $endDt->format('Y-m-d'),
    ];

    // Alle betroffenen Jahre und Monate von Start bis Ende erfassen
    $cursor    = new DateTime($startDt->format('Y-m-01'));
    $endPeriod = new DateTime($endDt->format('Y-m-01'));

    while ($cursor <= $endPeriod) {
        $y = (int) $cursor->format('Y');
        $m = (int) $cursor->format('n');

        $period[$y][$m] = $m;
        $cursor->modify('+1 month');
    }
}

// Termine einmalig chronologisch vorsortieren
usort($preparedEvents, static function ($left, $right) {
    return [$left['startStr'], $left['endStr']] <=> [$right['startStr'], $right['endStr']];
});

// Jahre und Monate chronologisch sortieren
ksort($period);
foreach ($period as &$months) {
    ksort($months);
}
unset($months);
?>

<!--New Buttons-->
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

</div>

<?php foreach ($period as $year => $months): ?>
    <?php foreach ($months as $month): ?>
        <?php
        $firstDay       = new DateTime(sprintf('%04d-%02d-01', $year, $month));
        $daysInMonth    = (int) $firstDay->format('t');
        $startDayOfWeek = (int) $firstDay->format('N'); // 1 (Mo) bis 7 (So)

        $monthStartStr = $firstDay->format('Y-m-d');
        $monthEndStr   = sprintf('%04d-%02d-%02d', $year, $month, $daysInMonth);

        // Nur Events behalten, die diesen Monat berühren, und lokal auf Tracks verteilen
        $trackEndDates = [];
        $monthTracks   = [];

        foreach ($preparedEvents as $item) {
            if ($item['endStr'] < $monthStartStr || $item['startStr'] > $monthEndStr) {
                continue;
            }

            $track = 0;
            while (isset($trackEndDates[$track]) && $trackEndDates[$track] >= $item['startStr']) {
                $track++;
            }

            $trackEndDates[$track] = $item['endStr'];
            $monthTracks[$track][] = $item;
        }
        ?>

        <div class="container mt-5">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white text-center">
                    <h4 class="mb-0"><?= HTMLHelper::_('date', "$year-$month-01", 'F') . ' ' . $year ?></h4>
                </div>

                <div class="sda-calendar-grid">
                    <!-- Wochentage -->
                    <div class="sda-calendar-header"><?= Text::_('MON'); ?></div>
                    <div class="sda-calendar-header"><?= Text::_('TUE'); ?></div>
                    <div class="sda-calendar-header"><?= Text::_('WED'); ?></div>
                    <div class="sda-calendar-header"><?= Text::_('THU'); ?></div>
                    <div class="sda-calendar-header"><?= Text::_('FRI'); ?></div>
                    <div class="sda-calendar-header text-muted"><?= Text::_('SAT'); ?></div>
                    <div class="sda-calendar-header text-danger"><?= Text::_('SUN'); ?></div>

                    <!-- 1. Leere Zellen vor dem 1. Tag -->
                    <?php for ($i = 1; $i < $startDayOfWeek; $i++): ?>
                        <div class="sda-calendar-day empty"></div>
                    <?php endfor; ?>

                    <!-- 2. Alle Tage des Monats -->
                    <?php
                    $currentDayOfWeek = $startDayOfWeek;

                    for ($day = 1; $day <= $daysInMonth; $day++):
                        $currentDateStr = sprintf('%04d-%02d-%02d', $year, $month, $day);
                        $isToday        = ($currentDateStr === $todayStr);
                        ?>
                        <div class="sda-calendar-day <?= $isToday ? 'today' : '' ?>">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="<?= $isToday ? 'badge bg-warning text-dark' : 'fw-semibold text-muted' ?>">
                                    <?= $day ?>
                                </span>
                            </div>

                            <?php foreach ($monthTracks as $trackEvents): ?>
                                <?php
                                $item = null;

                                foreach ($trackEvents as $trackEvent) {
                                    if ($currentDateStr >= $trackEvent['startStr'] && $currentDateStr <= $trackEvent['endStr']) {
                                        $item = $trackEvent;
                                        break;
                                    }
                                }

                                if ($item === null): ?>
                                    <div class="sda-event-bar" style="visibility: hidden" aria-hidden="true">&nbsp;</div>
                                    <?php continue; ?>
                                <?php endif; ?>

                                <?php
                                /** @var Sda\Component\Sdajem\Administrator\Library\Item\Event $event */
                                $event   = $item['raw'];
                                $isStart = ($item['startStr'] === $currentDateStr);
                                $isEnd   = ($item['endStr'] === $currentDateStr);

                                // Klassen für durchgehende Balken
                                $barClasses   = ['sda-event-bar'];
                                $barClasses[] = $event->eventStatusEnum->getStatusColorClass();
                                $barClasses[] = $isStart ? 'sda-event-start' : 'sda-event-cont-left';
                                $barClasses[] = $isEnd   ? 'sda-event-end'   : 'sda-event-cont-right';

                                // Titel am Starttag, Montag oder Monatsersten anzeigen
                                $showTitle = ($isStart || $currentDayOfWeek === 1 || $day === 1);
                                $spanDays  = 1;

                                if ($showTitle) {
                                    $daysLeftInWeek  = 8 - $currentDayOfWeek;
                                    $daysLeftInMonth = ($daysInMonth - $day) + 1;

                                    $currentDt  = new DateTimeImmutable($currentDateStr);
                                    $eventEndDt = new DateTimeImmutable($item['endStr']);
                                    $daysToEnd  = (int) $currentDt->diff($eventEndDt)->format('%a') + 1;

                                    $spanDays = min($daysLeftInWeek, $daysLeftInMonth, $daysToEnd);
                                }

                                // Popover-Inhalt mit Datum & Uhrzeit aufbereiten
                                $popoverTitle = htmlspecialchars($event->title, ENT_QUOTES, 'UTF-8');
                                $timeRange    = $event->getStart() . ' – ' . $event->getEnd();
                                $popoverBody  = htmlspecialchars($timeRange, ENT_QUOTES, 'UTF-8');

                                if (isset($event->organizer)) {
                                    $popoverBody .= '<br><small>' . Text::_('COM_SDAJEM_FIELD_ORGANIZER_LABEL') . ': ';
                                    $popoverBody .= htmlspecialchars(SdaUserHelper::getDisplayName($event->organizer->user), ENT_QUOTES, 'UTF-8') . '</small>';
                                }

                                if (isset($event->registerUntil))
                                {
                                    $popoverBody .= '<br><small>' . Text::_('COM_SDAJEM_FIELD_ATTENDINGS_UNTIL') . ': ' . htmlspecialchars($event->registerUntil->format('d.m.Y'), ENT_QUOTES, 'UTF-8') . '</small>';
                                }

                                if (isset($event->location))
                                {
                                    $popoverBody .= '<br><small>' . Text::_('COM_SDAJEM_LOCATION') . ': ' . htmlspecialchars($event->location->title, ENT_QUOTES, 'UTF-8') . '</small>';
                                }

                                if (!empty($event->description)) {
                                    $popoverBody .= '<br><small>' . htmlspecialchars(strip_tags($event->description), ENT_QUOTES, 'UTF-8') . '</small>';
                                }
                                ?>

                                <a href="<?= Route::_('index.php?option=com_sdajem&view=event&id=' . $event->slug); ?>">
                                    <div class="<?= implode(' ', $barClasses) ?>"
                                         tabindex="0"
                                         data-bs-toggle="popover"
                                         data-bs-title="<?= $popoverTitle ?>"
                                         data-bs-content="<?= $popoverBody ?>">
                                        <?php if ($showTitle): ?>
                                            <span class="sda-event-title" style="--span-days: <?= $spanDays ?>;">
                                                <?= $popoverTitle ?>
                                            </span>
                                        <?php endif; ?>
                                        &nbsp;
                                    </div>
                                </a>
                                <?php endforeach; ?>
                            </div>

                            <?php
                            $currentDayOfWeek = ($currentDayOfWeek % 7) + 1;
                        endfor;
                        ?>

                        <!-- 3. Restliche Zellen der letzten Woche auffüllen -->
                        <?php if ($currentDayOfWeek !== 1): ?>
                            <?php for ($i = $currentDayOfWeek; $i <= 7; $i++): ?>
                                <div class="sda-calendar-day empty"></div>
                            <?php endfor; ?>
                        <?php endif; ?>
                    </div>

            </div>
        </div>
    <?php endforeach; ?>
<?php endforeach; ?>
