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
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;

$wa = Factory::getApplication()->getDocument()->getWebAssetManager();
$wa->registerAndUseStyle('com_flexext_booking.admin', Uri::root(true) . '/media/com_flexext_booking/css/booking.css', [], ['version' => '1.0.0']);

$token     = Session::getFormToken();
$exportUrl = Route::_('index.php?option=com_flexext_booking&task=appointments.exportCsv&' . $token . '=1');
$svcUrl    = Route::_('index.php?option=com_flexext_booking&view=service');
$listUrl   = Route::_('index.php?option=com_flexext_booking&view=appointments');
?>
<div class="flx-bk-admin">
    <div class="flx-bk-nav">
        <a class="flx-bk-tab is-active" href="<?php echo $listUrl; ?>"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_MENU_APPOINTMENTS'), ENT_QUOTES, 'UTF-8'); ?></a>
        <a class="flx-bk-tab" href="<?php echo $svcUrl; ?>"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_MENU_SERVICE'), ENT_QUOTES, 'UTF-8'); ?></a>
        <a class="flx-bk-tab flx-bk-tab-export" href="<?php echo $exportUrl; ?>"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_EXPORT_CSV'), ENT_QUOTES, 'UTF-8'); ?></a>
    </div>

    <div class="flx-bk-stats">
        <div class="flx-bk-stat">
            <span class="flx-bk-stat-lbl"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_STAT_UPCOMING'), ENT_QUOTES, 'UTF-8'); ?></span>
            <strong class="flx-bk-stat-val"><?php echo (int) $this->stats['upcoming']; ?></strong>
        </div>
        <div class="flx-bk-stat">
            <span class="flx-bk-stat-lbl"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_STAT_CONFIRMED'), ENT_QUOTES, 'UTF-8'); ?></span>
            <strong class="flx-bk-stat-val"><?php echo (int) $this->stats['confirmed']; ?></strong>
        </div>
        <div class="flx-bk-stat">
            <span class="flx-bk-stat-lbl"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_STAT_PENDING'), ENT_QUOTES, 'UTF-8'); ?></span>
            <strong class="flx-bk-stat-val"><?php echo (int) $this->stats['pending']; ?></strong>
        </div>
        <div class="flx-bk-stat">
            <span class="flx-bk-stat-lbl"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_STAT_TOTAL'), ENT_QUOTES, 'UTF-8'); ?></span>
            <strong class="flx-bk-stat-val"><?php echo (int) $this->stats['total']; ?></strong>
        </div>
    </div>

    <form method="get" action="<?php echo Route::_('index.php'); ?>" class="flx-bk-filterbar">
        <input type="hidden" name="option" value="com_flexext_booking" />
        <input type="hidden" name="view" value="appointments" />
        <input type="search" name="search" class="flx-bk-input" value="<?php echo htmlspecialchars($this->search, ENT_QUOTES, 'UTF-8'); ?>" placeholder="<?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_SEARCH_PLACEHOLDER'), ENT_QUOTES, 'UTF-8'); ?>" />
        <select name="status" class="flx-bk-select" aria-label="<?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_COL_STATUS'), ENT_QUOTES, 'UTF-8'); ?>">
            <option value=""><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_FILTER_ALL'), ENT_QUOTES, 'UTF-8'); ?></option>
            <option value="confirmed"<?php echo $this->filterStatus === 'confirmed' ? ' selected' : ''; ?>><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_STATUS_CONFIRMED'), ENT_QUOTES, 'UTF-8'); ?></option>
            <option value="pending"<?php echo $this->filterStatus === 'pending' ? ' selected' : ''; ?>><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_STATUS_PENDING'), ENT_QUOTES, 'UTF-8'); ?></option>
            <option value="cancelled"<?php echo $this->filterStatus === 'cancelled' ? ' selected' : ''; ?>><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_STATUS_CANCELLED'), ENT_QUOTES, 'UTF-8'); ?></option>
        </select>
        <button type="submit" class="flx-bk-btn"><?php echo htmlspecialchars(Text::_('JSEARCH_FILTER_SUBMIT'), ENT_QUOTES, 'UTF-8'); ?></button>
    </form>

    <div class="flx-bk-table-wrap">
        <table class="flx-bk-table">
            <thead>
                <tr>
                    <th><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_COL_REF'), ENT_QUOTES, 'UTF-8'); ?></th>
                    <th><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_COL_DATE'), ENT_QUOTES, 'UTF-8'); ?></th>
                    <th><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_COL_CUSTOMER'), ENT_QUOTES, 'UTF-8'); ?></th>
                    <th><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_COL_STATUS'), ENT_QUOTES, 'UTF-8'); ?></th>
                    <th><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_COL_ACTIONS'), ENT_QUOTES, 'UTF-8'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($this->items)) : ?>
                    <tr>
                        <td colspan="5" class="flx-bk-empty-cell"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_NO_APPOINTMENTS'), ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                <?php else : ?>
                    <?php foreach ($this->items as $item) :
                        $st = (string) $item['status'];
                        ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars((string) $item['booking_ref'], ENT_QUOTES, 'UTF-8'); ?></strong><br>
                                <small class="flx-bk-muted"><?php echo htmlspecialchars((string) ($item['service_title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></small>
                            </td>
                            <td>
                                <strong><?php echo htmlspecialchars((string) $item['booking_date'], ENT_QUOTES, 'UTF-8'); ?></strong><br>
                                <small class="flx-bk-muted"><?php echo htmlspecialchars($item['start_time'] . ' – ' . $item['end_time'], ENT_QUOTES, 'UTF-8'); ?></small>
                            </td>
                            <td>
                                <strong><?php echo htmlspecialchars((string) $item['customer_name'], ENT_QUOTES, 'UTF-8'); ?></strong><br>
                                <small class="flx-bk-muted"><?php echo htmlspecialchars((string) $item['customer_email'], ENT_QUOTES, 'UTF-8'); ?><?php echo $item['customer_phone'] !== '' ? ' · ' . htmlspecialchars((string) $item['customer_phone'], ENT_QUOTES, 'UTF-8') : ''; ?></small>
                            </td>
                            <td>
                                <span class="flx-bk-pill flx-bk-pill-<?php echo htmlspecialchars($st, ENT_QUOTES, 'UTF-8'); ?>">
                                    <?php echo htmlspecialchars(strtoupper($st), ENT_QUOTES, 'UTF-8'); ?>
                                </span>
                            </td>
                            <td class="flx-bk-row-actions">
                                <?php if ($st !== 'confirmed') : ?>
                                    <form method="post" action="<?php echo Route::_('index.php?option=com_flexext_booking&task=appointments.setStatus'); ?>" class="flx-bk-inline-form">
                                        <input type="hidden" name="id" value="<?php echo (int) $item['id']; ?>" />
                                        <input type="hidden" name="new_status" value="confirmed" />
                                        <?php echo HTMLHelper::_('form.token'); ?>
                                        <button type="submit" class="flx-bk-btn-sm"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_ACT_CONFIRM'), ENT_QUOTES, 'UTF-8'); ?></button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($st !== 'cancelled') : ?>
                                    <form method="post" action="<?php echo Route::_('index.php?option=com_flexext_booking&task=appointments.setStatus'); ?>" class="flx-bk-inline-form">
                                        <input type="hidden" name="id" value="<?php echo (int) $item['id']; ?>" />
                                        <input type="hidden" name="new_status" value="cancelled" />
                                        <?php echo HTMLHelper::_('form.token'); ?>
                                        <button type="submit" class="flx-bk-btn-sm flx-bk-btn-alt"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_ACT_CANCEL'), ENT_QUOTES, 'UTF-8'); ?></button>
                                    </form>
                                <?php endif; ?>
                                <form method="post" action="<?php echo Route::_('index.php?option=com_flexext_booking&task=appointments.delete'); ?>" class="flx-bk-inline-form">
                                    <input type="hidden" name="id" value="<?php echo (int) $item['id']; ?>" />
                                    <?php echo HTMLHelper::_('form.token'); ?>
                                    <button type="submit" class="flx-bk-btn-sm flx-bk-btn-danger"><?php echo htmlspecialchars(Text::_('JACTION_DELETE'), ENT_QUOTES, 'UTF-8'); ?></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="flx-bk-pro-banner">
        <div>
            <h3><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_PRO_BANNER_TITLE'), ENT_QUOTES, 'UTF-8'); ?></h3>
            <p><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_PRO_BANNER_DESC'), ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <a class="flx-bk-btn" href="https://flexext.dev/en-gb/product/joomla-booking-appointments-pro" target="_blank" rel="noopener noreferrer"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_PRO_BANNER_CTA'), ENT_QUOTES, 'UTF-8'); ?></a>
    </div>
</div>
