<?php
/**
 * @package        Sda\Component\Sdajem\Site
 * @subpackage     com_sdajem
 * @copyright   (C)) 2025 Survivants-d-Acre <https://www.survivants-d-acre.com>
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 * @since          1.5.3
 */

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;

/** @var \Sda\Component\Sdajem\Site\View\Event\HtmlView $this */

$wa = $this->getDocument()->getWebAssetManager();
$wa->getRegistry()->addExtensionRegistryFile('com_sdajem');
$wa->useScript('com_sdajem.plan');
$wa->useStyle('com_sdajem.sdajem');
$wa->useStyle('com_sdajem.planing');
$wa->getRegistry()->addExtensionRegistryFile('vendor');
$wa->useScript('jquery');
$tparams = $this->getParams();

$boxX = $tparams->get('sda_planing_x');
$boxY = $tparams->get('sda_planing_y');

$event         = $this->getItem();
$eventFittings = $this->getEventFittings();
?>

<div id="planingTool">
    <div class="well">

        <div class="buttonContainer">
            <button id="toSvg" class="btn me-2 btn-primary col-auto"><?php echo Text::_('COM_SDAJEM_TO_SVG') ?></button>
            <button id="save"
                    class="btn me-2 btn-primary col-auto"><?php echo Text::_('COM_SDAJEM_PLANING_SAVE') ?></button>
            <button class='btn me-2 btn-primary col-auto d-none d-sm-inline-block'
                    type='button'
                    data-close-on-message
                    data-reload-on-close
                    data-joomla-dialog='{"popupType": "iframe","width":"90vw", "height": "90vh", "src":"?option=com_sdajem&tmpl=component&view=fittings&layout=modal&eventId=<?php echo $event->id; ?>&callContext=event.planing"}'>
                <?php echo Text::_('COM_SDAJEM_ADD_EVENT_FITTING'); ?>
            </button>
        </div>

        <div class="buttonContainer d-none d-sm-block">
            <form id="saveBoxForm" name="saveBoxForm" method="post" action="" class="row">
                <div class='form-floating col-auto col-sm-4'>
                    <input type='number' id='boxX' name='boxX' class="form-control" value="<?php echo $boxX; ?>"/>
                    <label for="boxX"><?php echo Text::_('COM_SDAJEM_PLANING_BOX_X'); ?></label>
                </div>
                <div class='form-floating col-auto col-sm-4'>
                    <input type='number' id='boxY' name='boxY' class='form-control' value="<?php echo $boxY; ?>"/>
                    <label for="boxY"><?php echo Text::_('COM_SDAJEM_PLANING_BOX_Y'); ?></label>
                </div>
                <input type="hidden" name="option" value="com_sdajem"/>
                <input type="hidden" name="task" value=""/>
                <input type="hidden" name="eventId" value="<?php echo $event->id; ?>"/>
                <input type="hidden" name="return" value="<?php echo $this->return_page ?>"/>
                <input type="hidden" name="callContext" value="event.planing">
                <?php echo HTMLHelper::_('form.token'); ?>
                <button id="saveBox" class="btn me-2 btn-primary col-auto"
                        onclick="Joomla.submitbutton('event.saveBoxForm', 'saveBoxForm')"><?php echo Text::_('COM_SDAJEM_SAVE_PLANING_BOX'); ?></button>
            </form>
        </div>

        <div id="messages">
            <button id="message_close" onclick="document.getElementById('messages').hidden = true;">
                <i class="fas fa-times" aria-hidden="true"></i>
            </button>
        </div>

    </div>

    <?php
    $listHtml = '';
    // Set up draw area
    echo "<svg id=\"main_svg\"
	     xmlns=\"http://www.w3.org/2000/svg\"
         viewBox=\"0 0 $boxX $boxY\"
        width='99%'
	    >";

    echo "<rect x=\"0\" y=\"0\" width=\"$boxX\" height=\"$boxY\" fill=\"white\" />";

    echo "<text x='-0.5' y='1.2' style='font-size:0.4pt; fill:black' transform=\"rotate(-45)\">m/m</text>";

    for ($runX = 0; $runX < $boxX; $runX++)
    {
        echo "<line x1=\"$runX\" y1=\"0\" x2=\"$runX\" y2=\"$boxY\" stroke='blue' stroke-width='0.1' stroke-opacity='0.1' />";

        if ($runX > 1)
        {
            echo "<line x1=\"$runX\" y1=\"0\" x2=\"$runX\" y2=\"1\" stroke='black' stroke-width='0.1' />";
            echo "<text x='" . ($runX + 0.2) . "' y=\"0.8\" style='font-size:0.4pt; fill:black'>" . ($runX) . '</text>';
        }
    }

    for ($runY = 0; $runY < $boxY; $runY++)
    {
        echo "<line x1=\"0\" y1=\"$runY\" x2=\"$boxX\" y2=\"$runY\" stroke='blue' stroke-width='0.1' stroke-opacity='0.1' />";

        if ($runY > 1)
        {
            echo "<line x1=\"0\" y1=\"$runY\" x2=\"1\" y2=\"$runY\" stroke='black' stroke-width='0.1' />";
            echo "<text x='0.2' y='" . ($runY + 0.8) . "' style='font-size:0.4pt; fill:black'>" . ($runY) . '</text>';
        }
    }

    $svgString = '';
    // Do we have a saved setup

    if (count($event->svgs) > 0)
    {
        foreach ($event->svgs as $element)
        {
            echo $element;
            $svgString = $svgString . $element;
        }
    }

    // Do we have fittings
    if (isset($eventFittings))
    {
        $by = 0;

        // Store base x
        $bx = 0;

        // Store elements max width
        $wx = 0;

        foreach ($eventFittings as $fitting)
        {
            if ((bool) $fitting->needSpace)
            {
                if ($by + $fitting->width > $boxY)
                {
                    $by = 0;
                    $bx = $wx + 1;
                }

                if (!str_contains($svgString, 'img_' . $fitting->id))
                {
                    echo "<svg id=\"index_$fitting->id\" class='dragMe confine' width=\"$fitting->length\" height=\"$fitting->width\" x=\"$bx\" y=\"$by\">";
                    echo "<g id=\"g_index_$fitting->id\" class='rotateMe'>";

                    if ($fitting->image)
                    {
                        echo "<image id='img_" . $fitting->id .
                                "' href='" . Uri::base() . HTMLHelper::cleanImageURL($fitting->image)->url .
                                "' name='fitting' class='draggable confine' width='" . $fitting->length .
                                "' height='" . $fitting->width . "'/>";
                    }
                    else
                    {
                        echo "<rect id='img_" . $fitting->id .
                                "' name='fitting' class='draggable confine' x='" .
                                $bx . "' y='" . $by .
                                "' width='" . $fitting->length .
                                "' height='" . $fitting->width . "' fill='green' fill-opacity='0.5' />";
                    }
                    echo "<text x='" . ($fitting->length / 2) - 1 . "' y='" . $fitting->width / 2 . "' style='font-size:0.5pt;' opacity='1.0'>";
                    if ($tparams->get('display_name') === 'username')
                    {
                        echo $fitting->user->username;
                    }
                    else
                    {
                        echo $fitting->user->name;
                    }
                    echo'</text>';
                    echo "<text class='rotator' x='" .
                            ($fitting->length / 2) .
                            "' y='" .
                            ($fitting->width + 1) .
                            "' style='font-size:0.5pt;' opacity='1.0'>&#x21BB;</text>";
                    echo "<text class='delete' x='" .
                            ($fitting->length) - 1 .
                            "' y='1' style='font-size:0.5pt;' opacity='1.0' color='red'>X</text>'";
                    echo '</g>';
                    echo '</svg>';
                }

                $wx = ($wx < $fitting->width) ? $fitting->width : $wx;
                $by = $by + $fitting->width + 2;
            }
        }
    }
    echo '</svg>';
    ?>
    <input type="hidden" id="boxX" value="<?php echo $boxX; ?>"/>
    <input type="hidden" id="boxY" value="<?php echo $boxY; ?>"/>
    <input type='hidden' id='callContext' value='event.planing'/>
    <input type="hidden" id="eventId" name="eventId" value="<?php echo $event->id; ?>"/>

</div>
