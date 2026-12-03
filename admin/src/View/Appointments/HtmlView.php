<?php
/**
 * @package     FlexExt.Booking
 * @copyright   (C) 2026 FlexExt. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace FlexExt\Component\Booking\Administrator\View\Appointments;

\defined('_JEXEC') or die;

use FlexExt\Component\Booking\Administrator\Helper\BookingHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\Database\ParameterType;

class HtmlView extends BaseHtmlView
{
    /** @var array<int, array<string, mixed>> */
    public array $items = [];

    /** @var array<string, int> */
    public array $stats = [];

    public string $filterStatus = '';

    public string $search = '';

    public function display($tpl = null): void
    {
        $app                = Factory::getApplication();
        $this->filterStatus = $app->getInput()->getCmd('status', '');
        $this->search       = trim($app->getInput()->getString('search', ''));

        $db    = BookingHelper::getDb();
        $query = $db->getQuery(true)
            ->select(['a.*', $db->quoteName('s.title', 'service_title')])
            ->from($db->quoteName('#__flexext_booking_appointments', 'a'))
            ->leftJoin($db->quoteName('#__flexext_booking_services', 's') . ' ON ' . $db->quoteName('s.id') . ' = ' . $db->quoteName('a.service_id'))
            ->order($db->quoteName('a.booking_date') . ' DESC, ' . $db->quoteName('a.start_time') . ' DESC')
            ->setLimit(200);

        if (in_array($this->filterStatus, ['pending', 'confirmed', 'cancelled'], true)) {
            $query->where($db->quoteName('a.status') . ' = :st')
                ->bind(':st', $this->filterStatus, ParameterType::STRING);
        }

        if ($this->search !== '') {
            $like = '%' . $this->search . '%';
            $query->where('(' . $db->quoteName('a.booking_ref') . ' LIKE :s1 OR ' . $db->quoteName('a.customer_name') . ' LIKE :s2 OR ' . $db->quoteName('a.customer_email') . ' LIKE :s3)')
                ->bind(':s1', $like, ParameterType::STRING)
                ->bind(':s2', $like, ParameterType::STRING)
                ->bind(':s3', $like, ParameterType::STRING);
        }

        $db->setQuery($query);
        $this->items = $db->loadAssocList() ?: [];

        $today = gmdate('Y-m-d');
        $stQ   = $db->getQuery(true)
            ->select([
                'COUNT(*) AS total',
                'SUM(CASE WHEN ' . $db->quoteName('status') . ' = ' . $db->quote('confirmed') . ' THEN 1 ELSE 0 END) AS confirmed',
                'SUM(CASE WHEN ' . $db->quoteName('status') . ' = ' . $db->quote('pending') . ' THEN 1 ELSE 0 END) AS pending',
                'SUM(CASE WHEN ' . $db->quoteName('booking_date') . ' >= :td AND ' . $db->quoteName('status') . ' <> ' . $db->quote('cancelled') . ' THEN 1 ELSE 0 END) AS upcoming',
            ])
            ->from($db->quoteName('#__flexext_booking_appointments'))
            ->bind(':td', $today, ParameterType::STRING);
        $db->setQuery($stQ);
        $rawStats    = $db->loadAssoc() ?: [];
        $this->stats = [
            'total'     => (int) ($rawStats['total'] ?? 0),
            'confirmed' => (int) ($rawStats['confirmed'] ?? 0),
            'pending'   => (int) ($rawStats['pending'] ?? 0),
            'upcoming'  => (int) ($rawStats['upcoming'] ?? 0),
        ];

        ToolbarHelper::title(Text::_('COM_FLEXEXT_BOOKING_TITLE_APPOINTMENTS'), 'calendar');
        if ($app->getIdentity()->authorise('core.admin', 'com_flexext_booking')) {
            ToolbarHelper::preferences('com_flexext_booking');
        }

        parent::display($tpl);
    }
}
