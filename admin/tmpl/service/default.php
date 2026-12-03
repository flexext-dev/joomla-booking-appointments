<?php
/**
 * @package     FlexExt.Booking
 * @copyright   (C) 2026 FlexExt. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

$wa = Factory::getApplication()->getDocument()->getWebAssetManager();
$wa->registerAndUseStyle('com_flexext_booking.admin', Uri::root(true) . '/media/com_flexext_booking/css/booking.css', [], ['version' => '1.0.0']);

$s        = $this->service;
$workDays = array_map('intval', array_filter(explode(',', (string) ($s['work_days'] ?? '1,2,3,4,5'))));
$dayNames = [
    1 => Text::_('MONDAY'),
    2 => Text::_('TUESDAY'),
    3 => Text::_('WEDNESDAY'),
    4 => Text::_('THURSDAY'),
    5 => Text::_('FRIDAY'),
    6 => Text::_('SATURDAY'),
    7 => Text::_('SUNDAY'),
];
?>
<div class="flx-bk-admin">
    <div class="flx-bk-nav">
        <a class="flx-bk-tab" href="<?php echo Route::_('index.php?option=com_flexext_booking&view=appointments'); ?>"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_MENU_APPOINTMENTS'), ENT_QUOTES, 'UTF-8'); ?></a>
        <a class="flx-bk-tab is-active" href="<?php echo Route::_('index.php?option=com_flexext_booking&view=service'); ?>"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_MENU_SERVICE'), ENT_QUOTES, 'UTF-8'); ?></a>
    </div>

    <form method="post" action="<?php echo Route::_('index.php?option=com_flexext_booking&task=service.save'); ?>" class="flx-bk-card">
        <h2 class="flx-bk-card-title"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_TITLE_SERVICE'), ENT_QUOTES, 'UTF-8'); ?></h2>

        <div class="flx-bk-grid2">
            <div class="flx-bk-field">
                <label for="flx-svc-title"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_SVC_TITLE'), ENT_QUOTES, 'UTF-8'); ?></label>
                <input id="flx-svc-title" type="text" name="title" class="flx-bk-input" required value="<?php echo htmlspecialchars((string) $s['title'], ENT_QUOTES, 'UTF-8'); ?>" />
            </div>
            <div class="flx-bk-field">
                <label for="flx-svc-state"><?php echo htmlspecialchars(Text::_('JSTATUS'), ENT_QUOTES, 'UTF-8'); ?></label>
                <select id="flx-svc-state" name="state" class="flx-bk-select">
                    <option value="1"<?php echo (int) $s['state'] === 1 ? ' selected' : ''; ?>><?php echo htmlspecialchars(Text::_('JPUBLISHED'), ENT_QUOTES, 'UTF-8'); ?></option>
                    <option value="0"<?php echo (int) $s['state'] === 0 ? ' selected' : ''; ?>><?php echo htmlspecialchars(Text::_('JUNPUBLISHED'), ENT_QUOTES, 'UTF-8'); ?></option>
                </select>
            </div>
        </div>

        <div class="flx-bk-field">
            <label for="flx-svc-desc"><?php echo htmlspecialchars(Text::_('JGLOBAL_DESCRIPTION'), ENT_QUOTES, 'UTF-8'); ?></label>
            <textarea id="flx-svc-desc" name="description" rows="3" class="flx-bk-textarea"><?php echo htmlspecialchars((string) ($s['description'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></textarea>
        </div>

        <div class="flx-bk-grid4">
            <div class="flx-bk-field">
                <label for="flx-svc-dur"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_SVC_DURATION'), ENT_QUOTES, 'UTF-8'); ?></label>
                <input id="flx-svc-dur" type="number" name="duration_min" min="10" max="480" class="flx-bk-input" value="<?php echo (int) $s['duration_min']; ?>" />
            </div>
            <div class="flx-bk-field">
                <label for="flx-svc-buf"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_SVC_BUFFER'), ENT_QUOTES, 'UTF-8'); ?></label>
                <input id="flx-svc-buf" type="number" name="buffer_min" min="0" max="120" class="flx-bk-input" value="<?php echo (int) $s['buffer_min']; ?>" />
            </div>
            <div class="flx-bk-field">
                <label for="flx-svc-step"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_SVC_STEP'), ENT_QUOTES, 'UTF-8'); ?></label>
                <input id="flx-svc-step" type="number" name="slot_step_min" min="10" max="120" class="flx-bk-input" value="<?php echo (int) $s['slot_step_min']; ?>" />
            </div>
            <div class="flx-bk-field">
                <label for="flx-svc-adv"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_SVC_MAX_DAYS'), ENT_QUOTES, 'UTF-8'); ?></label>
                <input id="flx-svc-adv" type="number" name="max_advance_days" min="1" max="365" class="flx-bk-input" value="<?php echo (int) $s['max_advance_days']; ?>" />
            </div>
        </div>

        <div class="flx-bk-grid4">
            <div class="flx-bk-field">
                <label for="flx-svc-start"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_SVC_WORK_START'), ENT_QUOTES, 'UTF-8'); ?></label>
                <input id="flx-svc-start" type="time" name="work_start" class="flx-bk-input" value="<?php echo htmlspecialchars((string) $s['work_start'], ENT_QUOTES, 'UTF-8'); ?>" />
            </div>
            <div class="flx-bk-field">
                <label for="flx-svc-end"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_SVC_WORK_END'), ENT_QUOTES, 'UTF-8'); ?></label>
                <input id="flx-svc-end" type="time" name="work_end" class="flx-bk-input" value="<?php echo htmlspecialchars((string) $s['work_end'], ENT_QUOTES, 'UTF-8'); ?>" />
            </div>
            <div class="flx-bk-field">
                <label for="flx-svc-price"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_SVC_PRICE'), ENT_QUOTES, 'UTF-8'); ?></label>
                <input id="flx-svc-price" type="number" step="0.01" min="0" name="price" class="flx-bk-input" value="<?php echo htmlspecialchars((string) $s['price'], ENT_QUOTES, 'UTF-8'); ?>" />
            </div>
            <div class="flx-bk-field">
                <label for="flx-svc-cur"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_SVC_CURRENCY'), ENT_QUOTES, 'UTF-8'); ?></label>
                <input id="flx-svc-cur" type="text" maxlength="3" name="currency" class="flx-bk-input" value="<?php echo htmlspecialchars((string) $s['currency'], ENT_QUOTES, 'UTF-8'); ?>" />
            </div>
        </div>

        <fieldset class="flx-bk-days-set">
            <legend><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_SVC_WORK_DAYS'), ENT_QUOTES, 'UTF-8'); ?></legend>
            <div class="flx-bk-days">
                <?php foreach ($dayNames as $num => $lbl) : ?>
                    <label class="flx-bk-day-chip">
                        <input type="checkbox" name="work_days[]" value="<?php echo $num; ?>"<?php echo in_array($num, $workDays, true) ? ' checked' : ''; ?> />
                        <span><?php echo htmlspecialchars($lbl, ENT_QUOTES, 'UTF-8'); ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>

        <?php echo HTMLHelper::_('form.token'); ?>
        <div class="flx-bk-form-actions">
            <button type="submit" class="flx-bk-btn"><?php echo htmlspecialchars(Text::_('JSAVE'), ENT_QUOTES, 'UTF-8'); ?></button>
        </div>
    </form>
</div>
