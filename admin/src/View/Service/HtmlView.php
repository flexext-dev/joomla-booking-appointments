<?php
/**
 * @package     FlexExt.Booking
 * @copyright   (C) 2026 FlexExt. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace FlexExt\Component\Booking\Administrator\View\Service;

\defined('_JEXEC') or die;

use FlexExt\Component\Booking\Administrator\Helper\BookingHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

class HtmlView extends BaseHtmlView
{
    /** @var array<string, mixed> */
    public array $service = [];

    public function display($tpl = null): void
    {
        $this->service = BookingHelper::getPrimaryService(false) ?: [
            'id'               => 0,
            'title'            => 'Initial Consultation',
            'description'      => '',
            'duration_min'     => 30,
            'buffer_min'       => 10,
            'price'            => '0.00',
            'currency'         => 'USD',
            'work_days'        => '1,2,3,4,5',
            'work_start'       => '09:00',
            'work_end'         => '17:00',
            'slot_step_min'    => 30,
            'max_advance_days' => 60,
            'state'            => 1,
        ];

        ToolbarHelper::title(Text::_('COM_FLEXEXT_BOOKING_TITLE_SERVICE'), 'clock');
        if (Factory::getApplication()->getIdentity()->authorise('core.admin', 'com_flexext_booking')) {
            ToolbarHelper::preferences('com_flexext_booking');
        }

        parent::display($tpl);
    }
}
