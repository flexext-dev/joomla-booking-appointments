<?php
/**
 * @package     FlexExt.Booking
 * @copyright   (C) 2026 FlexExt. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace FlexExt\Component\Booking\Administrator\Controller;

\defined('_JEXEC') or die;

use FlexExt\Component\Booking\Administrator\Helper\BookingHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Joomla\Database\ParameterType;

class AppointmentsController extends BaseController
{
    public function setStatus(): void
    {
        $this->checkToken();
        if (!$this->app->getIdentity()->authorise('core.edit.state', 'com_flexext_booking')) {
            $this->setRedirect(Route::_('index.php?option=com_flexext_booking&view=appointments', false), Text::_('JERROR_ALERTNOAUTHOR'), 'error');

            return;
        }

        $id     = $this->input->post->getInt('id', 0);
        $status = $this->input->post->getCmd('new_status', '');
        if ($id > 0 && in_array($status, ['pending', 'confirmed', 'cancelled'], true)) {
            $db  = BookingHelper::getDb();
            $upd = $db->getQuery(true)
                ->update($db->quoteName('#__flexext_booking_appointments'))
                ->set($db->quoteName('status') . ' = :st')
                ->where($db->quoteName('id') . ' = :id')
                ->bind(':st', $status, ParameterType::STRING)
                ->bind(':id', $id, ParameterType::INTEGER);
            $db->setQuery($upd)->execute();
            $this->setMessage(Text::_('COM_FLEXEXT_BOOKING_MSG_STATUS_UPDATED'), 'message');
        }

        $this->setRedirect(Route::_('index.php?option=com_flexext_booking&view=appointments', false));
    }

    public function delete(): void
    {
        $this->checkToken();
        if (!$this->app->getIdentity()->authorise('core.delete', 'com_flexext_booking')) {
            $this->setRedirect(Route::_('index.php?option=com_flexext_booking&view=appointments', false), Text::_('JERROR_ALERTNOAUTHOR'), 'error');

            return;
        }

        $id = $this->input->post->getInt('id', 0);
        if ($id > 0) {
            $db  = BookingHelper::getDb();
            $del = $db->getQuery(true)
                ->delete($db->quoteName('#__flexext_booking_appointments'))
                ->where($db->quoteName('id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER);
            $db->setQuery($del)->execute();
            $this->setMessage(Text::_('COM_FLEXEXT_BOOKING_MSG_DELETED'), 'message');
        }

        $this->setRedirect(Route::_('index.php?option=com_flexext_booking&view=appointments', false));
    }

    public function exportCsv(): void
    {
        if (!Session::checkToken('get')) {
            $this->setRedirect(Route::_('index.php?option=com_flexext_booking&view=appointments', false), Text::_('JINVALID_TOKEN'), 'error');

            return;
        }
        if (!$this->app->getIdentity()->authorise('core.manage', 'com_flexext_booking')) {
            $this->setRedirect(Route::_('index.php?option=com_flexext_booking&view=appointments', false), Text::_('JERROR_ALERTNOAUTHOR'), 'error');

            return;
        }

        $db    = BookingHelper::getDb();
        $query = $db->getQuery(true)
            ->select(['a.*', $db->quoteName('s.title', 'service_title')])
            ->from($db->quoteName('#__flexext_booking_appointments', 'a'))
            ->leftJoin($db->quoteName('#__flexext_booking_services', 's') . ' ON ' . $db->quoteName('s.id') . ' = ' . $db->quoteName('a.service_id'))
            ->order($db->quoteName('a.booking_date') . ' DESC, ' . $db->quoteName('a.start_time') . ' DESC');
        $db->setQuery($query);
        $rows = $db->loadAssocList() ?: [];

        $lines   = [];
        $lines[] = ['Reference', 'Service', 'Date', 'Start', 'End', 'Customer Name', 'Email', 'Phone', 'Status', 'Notes', 'Created'];
        foreach ($rows as $r) {
            $lines[] = [
                BookingHelper::sanitizeCsvCell((string) $r['booking_ref']),
                BookingHelper::sanitizeCsvCell((string) ($r['service_title'] ?? '')),
                BookingHelper::sanitizeCsvCell((string) $r['booking_date']),
                BookingHelper::sanitizeCsvCell((string) $r['start_time']),
                BookingHelper::sanitizeCsvCell((string) $r['end_time']),
                BookingHelper::sanitizeCsvCell((string) $r['customer_name']),
                BookingHelper::sanitizeCsvCell((string) $r['customer_email']),
                BookingHelper::sanitizeCsvCell((string) $r['customer_phone']),
                BookingHelper::sanitizeCsvCell((string) $r['status']),
                BookingHelper::sanitizeCsvCell((string) ($r['notes'] ?? '')),
                BookingHelper::sanitizeCsvCell((string) $r['created']),
            ];
        }

        $csv = '';
        foreach ($lines as $line) {
            $escaped = array_map(static fn(string $cell): string => '"' . str_replace('"', '""', $cell) . '"', $line);
            $csv .= implode(',', $escaped) . "\r\n";
        }

        $this->app->setHeader('Content-Type', 'text/csv; charset=utf-8', true);
        $this->app->setHeader('Content-Disposition', 'attachment; filename="flexext-appointments-' . gmdate('Y-m-d') . '.csv"', true);
        $this->app->setHeader('X-Content-Type-Options', 'nosniff', true);
        $this->app->sendHeaders();
        echo chr(239) . chr(187) . chr(191) . $csv;
        $this->app->close();
    }
}
