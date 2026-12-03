<?php
/**
 * @package     FlexExt.Booking
 * @copyright   (C) 2026 FlexExt. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace FlexExt\Component\Booking\Administrator\Helper;

\defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Mail\MailerFactoryInterface;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

class BookingHelper
{
    public static function getDb(): DatabaseInterface
    {
        return Factory::getContainer()->get(DatabaseInterface::class);
    }

    /**
     * Fetch the active primary service (Free edition: 1 service/calendar).
     *
     * @return array<string, mixed>|null
     */
    public static function getPrimaryService(bool $onlyPublished = false): ?array
    {
        $db    = self::getDb();
        $query = $db->getQuery(true)
            ->select('*')
            ->from($db->quoteName('#__flexext_booking_services'))
            ->order($db->quoteName('ordering') . ' ASC, ' . $db->quoteName('id') . ' ASC')
            ->setLimit(1);

        if ($onlyPublished) {
            $state = 1;
            $query->where($db->quoteName('state') . ' = :state')
                ->bind(':state', $state, ParameterType::INTEGER);
        }

        $db->setQuery($query);
        $row = $db->loadAssoc();

        return is_array($row) ? $row : null;
    }

    /**
     * Save primary service settings from Administrator.
     *
     * @param  array<string, mixed> $input
     */
    public static function savePrimaryService(array $input): int
    {
        $db       = self::getDb();
        $existing = self::getPrimaryService(false);

        $title       = mb_substr(trim((string) ($input['title'] ?? 'Initial Consultation')), 0, 190) ?: 'Initial Consultation';
        $slug        = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $title) ?? 'service', '-')) ?: 'service';
        $description = trim((string) ($input['description'] ?? ''));
        $duration    = max(10, min(480, (int) ($input['duration_min'] ?? 30)));
        $buffer      = max(0, min(120, (int) ($input['buffer_min'] ?? 10)));
        $price       = max(0.0, round((float) ($input['price'] ?? 0), 2));
        $currency    = strtoupper(preg_replace('/[^A-Z]/', '', (string) ($input['currency'] ?? 'USD')) ?? 'USD');
        $currency    = strlen($currency) === 3 ? $currency : 'USD';

        $rawDays = $input['work_days'] ?? ['1', '2', '3', '4', '5'];
        if (!is_array($rawDays)) {
            $rawDays = explode(',', (string) $rawDays);
        }
        $cleanDays = [];
        foreach ($rawDays as $d) {
            $di = (int) $d;
            if ($di >= 1 && $di <= 7) {
                $cleanDays[$di] = (string) $di;
            }
        }
        ksort($cleanDays);
        $workDays = !empty($cleanDays) ? implode(',', $cleanDays) : '1,2,3,4,5';

        $workStart = self::sanitizeTime((string) ($input['work_start'] ?? '09:00'), '09:00');
        $workEnd   = self::sanitizeTime((string) ($input['work_end'] ?? '17:00'), '17:00');
        if (self::timeToMinutes($workEnd) <= self::timeToMinutes($workStart)) {
            $workEnd = '17:00';
            if (self::timeToMinutes($workStart) >= self::timeToMinutes($workEnd)) {
                $workStart = '09:00';
            }
        }

        $slotStep   = max(10, min(120, (int) ($input['slot_step_min'] ?? 30)));
        $maxAdvance = max(1, min(365, (int) ($input['max_advance_days'] ?? 60)));
        $state      = (int) ($input['state'] ?? 1) === 1 ? 1 : 0;

        $record = (object) [
            'title'            => $title,
            'slug'             => $slug,
            'description'      => $description,
            'duration_min'     => $duration,
            'buffer_min'       => $buffer,
            'price'            => number_format($price, 2, '.', ''),
            'currency'         => $currency,
            'work_days'        => $workDays,
            'work_start'       => $workStart,
            'work_end'         => $workEnd,
            'slot_step_min'    => $slotStep,
            'max_advance_days' => $maxAdvance,
            'state'            => $state,
        ];

        if ($existing) {
            $record->id = (int) $existing['id'];
            $db->updateObject('#__flexext_booking_services', $record, 'id');

            return (int) $existing['id'];
        }

        $record->ordering = 1;
        $db->insertObject('#__flexext_booking_services', $record, 'id');

        return (int) $record->id;
    }

    /**
     * Compute available time slots for a service on a given YYYY-MM-DD date.
     *
     * @param  array<string, mixed> $service
     * @return array<int, array{start: string, end: string}>
     */
    public static function getAvailableSlots(array $service, string $date): array
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return [];
        }

        $tz    = new \DateTimeZone(Factory::getApplication()->get('offset', 'UTC'));
        $today = new \DateTimeImmutable('today', $tz);
        $now   = new \DateTimeImmutable('now', $tz);

        try {
            $target = new \DateTimeImmutable($date, $tz);
        } catch (\Exception $e) {
            return [];
        }

        $maxDays = max(1, (int) ($service['max_advance_days'] ?? 60));
        $maxDate = $today->modify('+' . $maxDays . ' days');

        if ($target < $today || $target > $maxDate) {
            return [];
        }

        $dayOfWeek = (int) $target->format('N');
        $allowed   = array_map('intval', array_filter(explode(',', (string) ($service['work_days'] ?? '1,2,3,4,5'))));
        if (!in_array($dayOfWeek, $allowed, true)) {
            return [];
        }

        $startMin = self::timeToMinutes((string) ($service['work_start'] ?? '09:00'));
        $endMin   = self::timeToMinutes((string) ($service['work_end'] ?? '17:00'));
        $duration = max(10, (int) ($service['duration_min'] ?? 30));
        $buffer   = max(0, (int) ($service['buffer_min'] ?? 10));
        $step     = max(10, (int) ($service['slot_step_min'] ?? 30));

        // Load existing active bookings on this date
        $db        = self::getDb();
        $serviceId = (int) $service['id'];
        $cancelled = 'cancelled';
        $query     = $db->getQuery(true)
            ->select([$db->quoteName('start_time'), $db->quoteName('end_time')])
            ->from($db->quoteName('#__flexext_booking_appointments'))
            ->where($db->quoteName('service_id') . ' = :sid')
            ->where($db->quoteName('booking_date') . ' = :bdate')
            ->where($db->quoteName('status') . ' <> :cancelled')
            ->bind(':sid', $serviceId, ParameterType::INTEGER)
            ->bind(':bdate', $date, ParameterType::STRING)
            ->bind(':cancelled', $cancelled, ParameterType::STRING);

        $db->setQuery($query);
        $booked = $db->loadAssocList() ?: [];

        $blockedRanges = [];
        foreach ($booked as $b) {
            $bs = self::timeToMinutes((string) $b['start_time']);
            $be = self::timeToMinutes((string) $b['end_time']) + $buffer;
            $blockedRanges[] = [$bs, $be];
        }

        $isToday   = ($target->format('Y-m-d') === $today->format('Y-m-d'));
        $nowMin    = $isToday ? (((int) $now->format('H') * 60) + (int) $now->format('i') + 15) : -1;
        $available = [];

        for ($m = $startMin; ($m + $duration) <= $endMin; $m += $step) {
            if ($isToday && $m < $nowMin) {
                continue;
            }
            $slotEndWithBuf = $m + $duration + $buffer;
            $conflict       = false;
            foreach ($blockedRanges as [$bs, $be]) {
                if ($m < $be && $slotEndWithBuf > $bs) {
                    $conflict = true;
                    break;
                }
            }
            if (!$conflict) {
                $available[] = [
                    'start' => self::minutesToTime($m),
                    'end'   => self::minutesToTime($m + $duration),
                ];
            }
        }

        return $available;
    }

    /**
     * Atomically validate, rate-limit, insert appointment, and send email notifications.
     *
     * @param  array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public static function createAppointment(array $payload): array
    {
        $service = self::getPrimaryService(true);
        if (!$service) {
            return ['ok' => false, 'error' => Text::_('COM_FLEXEXT_BOOKING_ERR_NO_SERVICE')];
        }

        // Anti-spam honeypot
        if (trim((string) ($payload['website'] ?? '')) !== '') {
            return ['ok' => false, 'error' => Text::_('COM_FLEXEXT_BOOKING_ERR_SPAM')];
        }

        $date  = trim((string) ($payload['booking_date'] ?? ''));
        $start = self::sanitizeTime((string) ($payload['start_time'] ?? ''), '');
        $name  = mb_substr(trim((string) ($payload['customer_name'] ?? '')), 0, 150);
        $email = mb_substr(trim((string) ($payload['customer_email'] ?? '')), 0, 190);
        $phone = mb_substr(trim((string) ($payload['customer_phone'] ?? '')), 0, 60);
        $notes = mb_substr(trim((string) ($payload['notes'] ?? '')), 0, 1000);

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $start === '') {
            return ['ok' => false, 'error' => Text::_('COM_FLEXEXT_BOOKING_ERR_REQUIRED')];
        }

        $db     = self::getDb();
        $ip     = (string) Factory::getApplication()->getInput()->server->getString('REMOTE_ADDR', '0.0.0.0');
        $ipHash = hash('sha256', $ip . '|' . Factory::getApplication()->get('secret', 'flx'));

        // Rate limit: max 5 bookings per 15 minutes per IP hash
        $cutoff = gmdate('Y-m-d H:i:s', time() - 900);
        $rlQ    = $db->getQuery(true)
            ->select('COUNT(*)')
            ->from($db->quoteName('#__flexext_booking_appointments'))
            ->where($db->quoteName('ip_hash') . ' = :iph')
            ->where($db->quoteName('created') . ' >= :cutoff')
            ->bind(':iph', $ipHash, ParameterType::STRING)
            ->bind(':cutoff', $cutoff, ParameterType::STRING);
        $db->setQuery($rlQ);
        if ((int) $db->loadResult() >= 5) {
            return ['ok' => false, 'error' => Text::_('COM_FLEXEXT_BOOKING_ERR_RATE_LIMIT')];
        }

        $db->transactionStart();
        try {
            $slots = self::getAvailableSlots($service, $date);
            $match = null;
            foreach ($slots as $s) {
                if ($s['start'] === $start) {
                    $match = $s;
                    break;
                }
            }
            if ($match === null) {
                $db->transactionRollback();

                return ['ok' => false, 'error' => Text::_('COM_FLEXEXT_BOOKING_ERR_SLOT_TAKEN')];
            }

            $params        = ComponentHelper::getParams('com_flexext_booking');
            $defaultStatus = (string) $params->get('default_status', 'confirmed') === 'pending' ? 'pending' : 'confirmed';
            $ref           = 'FLX-BK-' . strtoupper(bin2hex(random_bytes(3)));
            $cancelToken   = bin2hex(random_bytes(16));

            $row = (object) [
                'service_id'     => (int) $service['id'],
                'booking_ref'    => $ref,
                'customer_name'  => $name,
                'customer_email' => $email,
                'customer_phone' => $phone,
                'booking_date'   => $date,
                'start_time'     => $match['start'],
                'end_time'       => $match['end'],
                'notes'          => $notes,
                'status'         => $defaultStatus,
                'cancel_token'   => $cancelToken,
                'ip_hash'        => $ipHash,
                'created'        => gmdate('Y-m-d H:i:s'),
            ];
            $db->insertObject('#__flexext_booking_appointments', $row, 'id');
            $db->transactionCommit();
        } catch (\Throwable $e) {
            $db->transactionRollback();

            return ['ok' => false, 'error' => Text::_('COM_FLEXEXT_BOOKING_ERR_SAVE')];
        }

        $appointment = (array) $row;
        self::sendNotifications($appointment, $service);

        return [
            'ok'          => true,
            'appointment' => $appointment,
            'service'     => $service,
        ];
    }

    /**
     * Cancel an appointment strictly by matching booking_ref + cryptographic cancel_token (anti-IDOR).
     */
    public static function cancelByToken(string $ref, string $token): bool
    {
        $ref   = trim($ref);
        $token = trim($token);
        if ($ref === '' || strlen($token) < 16) {
            return false;
        }

        $db    = self::getDb();
        $query = $db->getQuery(true)
            ->select('*')
            ->from($db->quoteName('#__flexext_booking_appointments'))
            ->where($db->quoteName('booking_ref') . ' = :ref')
            ->bind(':ref', $ref, ParameterType::STRING)
            ->setLimit(1);
        $db->setQuery($query);
        $row = $db->loadAssoc();

        if (!is_array($row) || !hash_equals((string) $row['cancel_token'], $token)) {
            return false;
        }

        $status = 'cancelled';
        $id     = (int) $row['id'];
        $upd    = $db->getQuery(true)
            ->update($db->quoteName('#__flexext_booking_appointments'))
            ->set($db->quoteName('status') . ' = :st')
            ->where($db->quoteName('id') . ' = :id')
            ->bind(':st', $status, ParameterType::STRING)
            ->bind(':id', $id, ParameterType::INTEGER);
        $db->setQuery($upd)->execute();

        return true;
    }

    /**
     * Find appointment strictly by ref + token for .ics download.
     *
     * @return array<string, mixed>|null
     */
    public static function findByRefAndToken(string $ref, string $token): ?array
    {
        $ref   = trim($ref);
        $token = trim($token);
        if ($ref === '' || strlen($token) < 16) {
            return null;
        }

        $db    = self::getDb();
        $query = $db->getQuery(true)
            ->select('*')
            ->from($db->quoteName('#__flexext_booking_appointments'))
            ->where($db->quoteName('booking_ref') . ' = :ref')
            ->bind(':ref', $ref, ParameterType::STRING)
            ->setLimit(1);
        $db->setQuery($query);
        $row = $db->loadAssoc();

        if (!is_array($row) || !hash_equals((string) $row['cancel_token'], $token)) {
            return null;
        }

        return $row;
    }

    /**
     * Build a standards-compliant RFC 5545 .ics calendar invite.
     *
     * @param  array<string, mixed> $appointment
     * @param  array<string, mixed> $service
     */
    public static function buildIcs(array $appointment, array $service): string
    {
        $tz    = new \DateTimeZone(Factory::getApplication()->get('offset', 'UTC'));
        $dtS   = new \DateTimeImmutable($appointment['booking_date'] . ' ' . $appointment['start_time'] . ':00', $tz);
        $dtE   = new \DateTimeImmutable($appointment['booking_date'] . ' ' . $appointment['end_time'] . ':00', $tz);
        $utc   = new \DateTimeZone('UTC');
        $start = $dtS->setTimezone($utc)->format('Ymd\THis\Z');
        $end   = $dtE->setTimezone($utc)->format('Ymd\THis\Z');
        $stamp = gmdate('Ymd\THis\Z');
        $uid   = preg_replace('/[^A-Za-z0-9\-]/', '', (string) $appointment['booking_ref']) . '@flexext-booking';

        $escIcs = static fn(string $s): string => str_replace(['\\', ',', ';', "\r\n", "\n"], ['\\\\', '\,', '\;', '\n', '\n'], $s);
        $title  = $escIcs((string) ($service['title'] ?? 'Appointment'));
        $desc   = $escIcs('Booking Ref: ' . $appointment['booking_ref'] . ' | Status: ' . $appointment['status']);

        return implode("\r\n", [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//FlexExt//Booking & Appointments//EN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:' . $uid,
            'DTSTAMP:' . $stamp,
            'DTSTART:' . $start,
            'DTEND:' . $end,
            'SUMMARY:' . $title,
            'DESCRIPTION:' . $desc,
            'END:VEVENT',
            'END:VCALENDAR',
            '',
        ]);
    }

    /**
     * Send customer confirmation email and admin alert email via Joomla MailerFactory.
     *
     * @param  array<string, mixed> $appointment
     * @param  array<string, mixed> $service
     */
    public static function sendNotifications(array $appointment, array $service): void
    {
        $app    = Factory::getApplication();
        $params = ComponentHelper::getParams('com_flexext_booking');
        $from   = (string) $app->get('mailfrom', '');
        $sender = (string) $app->get('fromname', $app->get('sitename', 'Website'));

        if ($from === '') {
            return;
        }

        $cancelUrl = Uri::root() . ltrim(
            Route::_('index.php?option=com_flexext_booking&task=booking.cancel&ref=' . rawurlencode((string) $appointment['booking_ref']) . '&token=' . rawurlencode((string) $appointment['cancel_token']), false),
            '/'
        );
        $icsUrl = Uri::root() . ltrim(
            Route::_('index.php?option=com_flexext_booking&task=booking.ics&ref=' . rawurlencode((string) $appointment['booking_ref']) . '&token=' . rawurlencode((string) $appointment['cancel_token']), false),
            '/'
        );

        try {
            $mailerFactory = Factory::getContainer()->get(MailerFactoryInterface::class);

            if ((int) $params->get('send_customer_email', 1) === 1 && filter_var($appointment['customer_email'], FILTER_VALIDATE_EMAIL)) {
                $mail = $mailerFactory->createMailer();
                $mail->setSender([$from, $sender]);
                $mail->addRecipient((string) $appointment['customer_email']);
                $mail->setSubject(sprintf(Text::_('COM_FLEXEXT_BOOKING_MAIL_CUST_SUBJ'), $service['title'], $appointment['booking_ref']));
                $body = sprintf(
                    Text::_('COM_FLEXEXT_BOOKING_MAIL_CUST_BODY'),
                    $appointment['customer_name'],
                    $service['title'],
                    $appointment['booking_date'],
                    $appointment['start_time'] . ' - ' . $appointment['end_time'],
                    $appointment['booking_ref'],
                    strtoupper((string) $appointment['status']),
                    $icsUrl,
                    $cancelUrl
                );
                $mail->setBody($body);
                $mail->Send();
            }

            $adminEmail = trim((string) $params->get('admin_email', '')) ?: $from;
            if ((int) $params->get('send_admin_email', 1) === 1 && filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
                $mailAdmin = $mailerFactory->createMailer();
                $mailAdmin->setSender([$from, $sender]);
                $mailAdmin->addRecipient($adminEmail);
                $mailAdmin->setSubject(sprintf(Text::_('COM_FLEXEXT_BOOKING_MAIL_ADMIN_SUBJ'), $appointment['booking_ref'], $appointment['booking_date']));
                $bodyAdmin = sprintf(
                    Text::_('COM_FLEXEXT_BOOKING_MAIL_ADMIN_BODY'),
                    $service['title'],
                    $appointment['booking_date'],
                    $appointment['start_time'] . ' - ' . $appointment['end_time'],
                    $appointment['customer_name'],
                    $appointment['customer_email'],
                    $appointment['customer_phone'] ?: '-',
                    $appointment['notes'] ?: '-',
                    strtoupper((string) $appointment['status'])
                );
                $mailAdmin->setBody($bodyAdmin);
                $mailAdmin->Send();
            }
        } catch (\Throwable $e) {
            // Mail server transport issue must not roll back a committed appointment
        }
    }

    public static function sanitizeCsvCell(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }

        return $value;
    }

    public static function sanitizeTime(string $time, string $fallback): string
    {
        if (preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', trim($time))) {
            return trim($time);
        }

        return $fallback;
    }

    public static function timeToMinutes(string $time): int
    {
        $parts = explode(':', $time);
        if (count($parts) < 2) {
            return 0;
        }

        return ((int) $parts[0] * 60) + (int) $parts[1];
    }

    public static function minutesToTime(int $minutes): string
    {
        $h = intdiv($minutes, 60) % 24;
        $m = $minutes % 60;

        return sprintf('%02d:%02d', $h, $m);
    }
}
