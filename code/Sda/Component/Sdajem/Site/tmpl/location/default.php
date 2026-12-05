<?php
/**
 * @package        Sda\Component\Sdajem\Site
 * @subpackage     com_sdajem
 * @copyright   (C)) 2025 Survivants-d-Acre <https://www.survivants-d-acre.com>
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 * @since          1.5.3
 */

use Joomla\CMS\Helper\ContentHelper;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\Registry\Registry;
use Sda\Component\Sdajem\Site\Model\UserModel;
use Sda\Component\Sdajem\Site\View\Location\HtmlView;

defined('_JEXEC') or die();

/** @var HtmlView $this */

$wa = $this->getDocument()->getWebAssetManager();
$wa->registerAndUseStyle('sdajem', 'com_sdajem/sdajem.css');

$item = $this->getItem();

$canDo = ContentHelper::getActions('com_sdajem', 'location');
$user  = $this->getIdentity();

try
{
    $canEdit = $canDo->get('core.edit') || ($canDo->get('core.edit.own') && $item->created_by == $user->id);
}
catch (Exception $e)
{
    $canEdit = false;
}

$params = $item->params;

if ($item->latlng)
{
    $lAddressString = urlencode($item->latlng);
}
else
{
    $lAddressString = urlencode($item->street) . "+" . urlencode($item->postalCode) . "+" . urlencode($item->city);
}

$uAdressString = null;

if (!$user->guest)
{
    $userModel     = new UserModel($user->id);
    $uAdressString = '';

    if (isset($userModel->profile['address1']))
    {
        $uAdressString = $uAdressString . urlencode($userModel->profile['address1']);
    }

    if (isset($userModel->profile['postal_code']))
    {
        $uAdressString = $uAdressString . '+' . urlencode($userModel->profile['postal_code']);
    }

    if (isset($userModel->profile['city']))
    {
        $uAdressString = $uAdressString . '+' . urlencode($userModel->profile['city']);
    }
}

?>

<div class="clearfix">

    <?php if ($canEdit) : ?>
        <div class="icons float-end">
            <?php
            $linkParams = new Registry();
            $linkParams->set('view', 'location');
            $linkParams->set('text', 'COM_SDAJEM_EDIT_LOCATION');
            echo HTMLHelper::_('sdajemIcon.editLink', $item, $linkParams);
            ?>
        </div>
    <?php endif; ?>
    <h1><?php echo $item->title; ?></h1>
    <p><?php echo $item->street; ?></p>
    <p><?php echo $item->postalCode; ?></p>
    <p><?php echo $item->city; ?></p>
    <p><?php echo $item->description; ?></p>
    <p><?php echo $item->latlng; ?></p>
    <p>
        <a href="https://www.google.de/maps?q=<?php echo $lAddressString; ?>"
           class="me-2" target="_blank">
            <i class="fas fa-map-marked-alt" aria-hidden="true"></i>
            <?php echo Text::_('COM_SDAJEM_LOCATION_SHOW_ON_MAP'); ?>
        </a>

        <?php if ($uAdressString): ?>
            <a href="https://www.google.de/maps?saddr=<?php echo $uAdressString; ?>&daddr=<?php echo $lAddressString; ?>"
               class="me-2" target="_blank">
                <i class="fas fa-route" aria-hidden="true"></i>
                <?php echo Text::_('COM_SDAJEM_LOCATION_SHOW_ROUTE'); ?>
            </a>
        <?php endif; ?>
    </p>

    <?php if ($item->image): ?>
        <div class="sdajem_teaser_image">
            <?php echo HTMLHelper::image($item->image, '', ['class' => 'float-start pe-2']); ?>
        </div>
    <?php endif; ?>
</div>
