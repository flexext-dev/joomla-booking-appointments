<?php
/**
 * @package     FlexExt.Booking
 * @copyright   (C) 2026 FlexExt. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace FlexExt\Component\Booking\Site\View\Booking;

\defined('_JEXEC') or die;

use FlexExt\Component\Booking\Administrator\Helper\BookingHelper;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\Registry\Registry;

class HtmlView extends BaseHtmlView
{
    /** @var array<string, mixed>|null */
    public ?array $service = null;

    public Registry $params;

    public string $minDate = '';

    public string $maxDate = '';

    public function display($tpl = null): void
    {
        $this->params  = ComponentHelper::getParams('com_flexext_booking');
        $this->service = BookingHelper::getPrimaryService(true);

        $tz            = new \DateTimeZone(Factory::getApplication()->get('offset', 'UTC'));
        $today         = new \DateTimeImmutable('today', $tz);
        $maxDays       = $this->service ? max(1, (int) $this->service['max_advance_days']) : 60;
        $this->minDate = $today->format('Y-m-d');
        $this->maxDate = $today->modify('+' . $maxDays . ' days')->format('Y-m-d');

        parent::display($tpl);
    }
}
