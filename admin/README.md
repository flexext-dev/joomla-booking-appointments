# FlexExt Booking & Appointments (`com_flexext_booking`)

Lightweight, hardened, native Joomla 4, 5, and 6 PSR-4 MVC appointment scheduling and booking calendar component.

## Features
- Native Joomla 4, 5 & 6 PSR-4 MVC architecture (`FlexExt\Component\Booking`) — zero Backward Compatibility plugin, zero jQuery
- Configurable service, duration, buffer time, working days, working hours, slot step, and max advance booking horizon
- Real-time AJAX slot availability with atomic database double-booking protection
- Automatic customer confirmation & admin notification emails via Joomla MailerFactory
- RFC 5545 `.ics` calendar invite download and cryptographically signed self-cancellation link (zero IDOR)
- Security hardened: 100% parameterized SQL queries, CSRF tokens, IP rate limiting, honeypot anti-spam, formula-safe CSV export
- WCAG 2.2 AA Light, Dark, and Auto color themes with EN & PL language packs

## License
GNU General Public License v2.0 or later.
