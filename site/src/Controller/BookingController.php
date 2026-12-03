<?php
/**
 * @package     FlexExt.Booking
 * @copyright   (C) 2026 FlexExt. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace FlexExt\Component\Booking\Site\Controller;

\defined('_JEXEC') or die;

use FlexExt\Component\Booking\Administrator\Helper\BookingHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;

class BookingController extends BaseController
{
    public function slots(): void
    {
        $date    = trim($this->input->getString('date', ''));
        $service = BookingHelper::getPrimaryService(true);

        $payload = [
            'ok'    => (bool) $service,
            'date'  => $date,
            'slots' => $service ? BookingHelper::getAvailableSlots($service, $date) : [],
        ];

        $this->app->setHeader('Content-Type', 'application/json; charset=utf-8', true);
        $this->app->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate', true);
        $this->app->sendHeaders();
        echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $this->app->close();
    }

    public function submit(): void
    {
        $isAjax = strtolower($this->input->getCmd('format', '')) === 'json';

        if (!Session::checkToken('post')) {
            if ($isAjax) {
                $this->sendJson(['ok' => false, 'error' => Text::_('JINVALID_TOKEN')], 403);

                return;
            }
            $this->setRedirect(Route::_('index.php?option=com_flexext_booking&view=booking', false), Text::_('JINVALID_TOKEN'), 'error');

            return;
        }

        $res = BookingHelper::createAppointment([
            'booking_date'   => $this->input->post->getString('booking_date', ''),
            'start_time'     => $this->input->post->getString('start_time', ''),
            'customer_name'  => $this->input->post->getString('customer_name', ''),
            'customer_email' => $this->input->post->getString('customer_email', ''),
            'customer_phone' => $this->input->post->getString('customer_phone', ''),
            'notes'          => $this->input->post->getString('notes', ''),
            'website'        => $this->input->post->getString('website', ''),
        ]);

        if ($isAjax) {
            if (!empty($res['ok'])) {
                $apt    = $res['appointment'];
                $icsUrl = Route::_('index.php?option=com_flexext_booking&task=booking.ics&ref=' . rawurlencode((string) $apt['booking_ref']) . '&token=' . rawurlencode((string) $apt['cancel_token']), false);
                $this->sendJson([
                    'ok'           => true,
                    'booking_ref'  => $apt['booking_ref'],
                    'booking_date' => $apt['booking_date'],
                    'start_time'   => $apt['start_time'],
                    'end_time'     => $apt['end_time'],
                    'status'       => $apt['status'],
                    'ics_url'      => $icsUrl,
                    'message'      => Text::_('COM_FLEXEXT_BOOKING_MSG_BOOKED'),
                ]);

                return;
            }
            $this->sendJson(['ok' => false, 'error' => (string) ($res['error'] ?? Text::_('COM_FLEXEXT_BOOKING_ERR_SAVE'))], 422);

            return;
        }

        if (!empty($res['ok'])) {
            $apt = $res['appointment'];
            $this->setMessage(
                sprintf(Text::_('COM_FLEXEXT_BOOKING_MSG_BOOKED_REF'), $apt['booking_ref'], $apt['booking_date'], $apt['start_time']),
                'message'
            );
        } else {
            $this->setMessage((string) ($res['error'] ?? Text::_('COM_FLEXEXT_BOOKING_ERR_SAVE')), 'error');
        }

        $this->setRedirect(Route::_('index.php?option=com_flexext_booking&view=booking', false));
    }

    public function ics(): void
    {
        $ref   = $this->input->getString('ref', '');
        $token = $this->input->getString('token', '');
        $apt   = BookingHelper::findByRefAndToken($ref, $token);
        $svc   = BookingHelper::getPrimaryService(false);

        if (!$apt || !$svc) {
            $this->app->setHeader('status', '404', true);
            $this->app->sendHeaders();
            echo 'Booking not found.';
            $this->app->close();

            return;
        }

        $ics  = BookingHelper::buildIcs($apt, $svc);
        $safe = preg_replace('/[^A-Za-z0-9\-]/', '', (string) $apt['booking_ref']) ?: 'appointment';

        $this->app->setHeader('Content-Type', 'text/calendar; charset=utf-8', true);
        $this->app->setHeader('Content-Disposition', 'attachment; filename="' . $safe . '.ics"', true);
        $this->app->setHeader('X-Content-Type-Options', 'nosniff', true);
        $this->app->sendHeaders();
        echo $ics;
        $this->app->close();
    }

    public function cancel(): void
    {
        $ref   = $this->input->getString('ref', '');
        $token = $this->input->getString('token', '');
        $ok    = BookingHelper::cancelByToken($ref, $token);

        if ($ok) {
            $this->setMessage(Text::_('COM_FLEXEXT_BOOKING_MSG_CANCELLED'), 'message');
        } else {
            $this->setMessage(Text::_('COM_FLEXEXT_BOOKING_ERR_CANCEL_INVALID'), 'error');
        }

        $this->setRedirect(Route::_('index.php?option=com_flexext_booking&view=booking', false));
    }

    /**
     * @param array<string, mixed> $data
     */
    private function sendJson(array $data, int $httpCode = 200): void
    {
        if ($httpCode !== 200) {
            $this->app->setHeader('status', (string) $httpCode, true);
        }
        $this->app->setHeader('Content-Type', 'application/json; charset=utf-8', true);
        $this->app->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate', true);
        $this->app->sendHeaders();
        echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $this->app->close();
    }
}
