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
$wa->registerAndUseStyle('com_flexext_booking.site', Uri::root(true) . '/media/com_flexext_booking/css/booking.css', [], ['version' => '1.0.0']);
$wa->registerAndUseScript('com_flexext_booking.site', Uri::root(true) . '/media/com_flexext_booking/js/booking.js', [], ['defer' => true, 'version' => '1.0.0']);

$themeMode = in_array((string) $this->params->get('theme_mode', 'auto'), ['auto', 'light', 'dark'], true)
    ? (string) $this->params->get('theme_mode', 'auto')
    : 'auto';
$privacyUrl = trim((string) $this->params->get('privacy_url', ''));
$slotsUrl   = Route::_('index.php?option=com_flexext_booking&task=booking.slots&format=json', false);
$submitUrl  = Route::_('index.php?option=com_flexext_booking&task=booking.submit&format=json', false);
?>
<section class="flx-bk-wrap" data-flx-booking="1" data-flx-theme="<?php echo htmlspecialchars($themeMode, ENT_QUOTES, 'UTF-8'); ?>" data-slots-url="<?php echo htmlspecialchars($slotsUrl, ENT_QUOTES, 'UTF-8'); ?>" data-submit-url="<?php echo htmlspecialchars($submitUrl, ENT_QUOTES, 'UTF-8'); ?>" data-lbl-loading="<?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_LOADING_SLOTS'), ENT_QUOTES, 'UTF-8'); ?>" data-lbl-noslots="<?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_NO_SLOTS'), ENT_QUOTES, 'UTF-8'); ?>" data-lbl-select-slot="<?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_ERR_SELECT_SLOT'), ENT_QUOTES, 'UTF-8'); ?>" data-lbl-ics="<?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_DOWNLOAD_ICS'), ENT_QUOTES, 'UTF-8'); ?>">
    <?php if (!$this->service) : ?>
        <div class="flx-bk-alert flx-bk-alert-warn"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_ERR_NO_SERVICE'), ENT_QUOTES, 'UTF-8'); ?></div>
    <?php else :
        $svc = $this->service;
        $priceFmt = (float) $svc['price'] > 0
            ? number_format((float) $svc['price'], 2) . ' ' . htmlspecialchars((string) $svc['currency'], ENT_QUOTES, 'UTF-8')
            : htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_COMPLIMENTARY'), ENT_QUOTES, 'UTF-8');
        ?>
        <header class="flx-bk-header">
            <h1 class="flx-bk-title"><?php echo htmlspecialchars((string) $svc['title'], ENT_QUOTES, 'UTF-8'); ?></h1>
            <?php if (!empty($svc['description'])) : ?>
                <p class="flx-bk-desc"><?php echo htmlspecialchars((string) $svc['description'], ENT_QUOTES, 'UTF-8'); ?></p>
            <?php endif; ?>
            <div class="flx-bk-meta">
                <span class="flx-bk-chip"><?php echo (int) $svc['duration_min']; ?> <?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_MIN'), ENT_QUOTES, 'UTF-8'); ?></span>
                <span class="flx-bk-chip"><?php echo $priceFmt; ?></span>
            </div>
        </header>

        <div class="flx-bk-feedback" data-flx-bk-feedback="1" role="status" aria-live="polite" hidden></div>

        <form method="post" action="<?php echo Route::_('index.php?option=com_flexext_booking&task=booking.submit'); ?>" class="flx-bk-form" data-flx-bk-form="1">
            <div class="flx-bk-step">
                <h2 class="flx-bk-step-title">1. <?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_STEP_DATE'), ENT_QUOTES, 'UTF-8'); ?></h2>
                <div class="flx-bk-field">
                    <label for="flx-bk-date"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_SELECT_DATE'), ENT_QUOTES, 'UTF-8'); ?></label>
                    <input
                        id="flx-bk-date"
                        type="date"
                        name="booking_date"
                        class="flx-bk-input"
                        min="<?php echo htmlspecialchars($this->minDate, ENT_QUOTES, 'UTF-8'); ?>"
                        max="<?php echo htmlspecialchars($this->maxDate, ENT_QUOTES, 'UTF-8'); ?>"
                        value="<?php echo htmlspecialchars($this->minDate, ENT_QUOTES, 'UTF-8'); ?>"
                        required
                        data-flx-bk-date="1"
                    />
                </div>

                <div class="flx-bk-slots-block">
                    <span class="flx-bk-slots-label"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_SELECT_TIME'), ENT_QUOTES, 'UTF-8'); ?></span>
                    <input type="hidden" name="start_time" value="" data-flx-bk-time="1" required />
                    <div class="flx-bk-slots-grid" data-flx-bk-slots="1" role="radiogroup" aria-label="<?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_SELECT_TIME'), ENT_QUOTES, 'UTF-8'); ?>"></div>
                </div>
            </div>

            <div class="flx-bk-step">
                <h2 class="flx-bk-step-title">2. <?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_STEP_DETAILS'), ENT_QUOTES, 'UTF-8'); ?></h2>
                <div class="flx-bk-grid2">
                    <div class="flx-bk-field">
                        <label for="flx-bk-name"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_FIELD_NAME'), ENT_QUOTES, 'UTF-8'); ?> *</label>
                        <input id="flx-bk-name" type="text" name="customer_name" class="flx-bk-input" required maxlength="150" autocomplete="name" />
                    </div>
                    <div class="flx-bk-field">
                        <label for="flx-bk-email"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_FIELD_EMAIL'), ENT_QUOTES, 'UTF-8'); ?> *</label>
                        <input id="flx-bk-email" type="email" name="customer_email" class="flx-bk-input" required maxlength="190" autocomplete="email" />
                    </div>
                </div>
                <div class="flx-bk-field">
                    <label for="flx-bk-phone"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_FIELD_PHONE'), ENT_QUOTES, 'UTF-8'); ?></label>
                    <input id="flx-bk-phone" type="tel" name="customer_phone" class="flx-bk-input" maxlength="60" autocomplete="tel" />
                </div>
                <div class="flx-bk-field">
                    <label for="flx-bk-notes"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_FIELD_NOTES'), ENT_QUOTES, 'UTF-8'); ?></label>
                    <textarea id="flx-bk-notes" name="notes" rows="3" class="flx-bk-textarea" maxlength="1000"></textarea>
                </div>

                <div class="flx-bk-hp" aria-hidden="true">
                    <label for="flx-bk-website">Website</label>
                    <input id="flx-bk-website" type="text" name="website" tabindex="-1" autocomplete="off" />
                </div>

                <?php if ($privacyUrl !== '') : ?>
                    <label class="flx-bk-consent">
                        <input type="checkbox" name="privacy_accept" value="1" required />
                        <span>
                            <?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_PRIVACY_CONSENT'), ENT_QUOTES, 'UTF-8'); ?>
                            <a href="<?php echo htmlspecialchars($privacyUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_PRIVACY_LINK'), ENT_QUOTES, 'UTF-8'); ?></a>
                        </span>
                    </label>
                <?php endif; ?>

                <?php echo HTMLHelper::_('form.token'); ?>

                <div class="flx-bk-form-actions">
                    <button type="submit" class="flx-bk-btn flx-bk-submit" data-flx-bk-submit="1"><?php echo htmlspecialchars(Text::_('COM_FLEXEXT_BOOKING_CONFIRM_BTN'), ENT_QUOTES, 'UTF-8'); ?></button>
                </div>
            </div>
        </form>
    <?php endif; ?>
</section>
