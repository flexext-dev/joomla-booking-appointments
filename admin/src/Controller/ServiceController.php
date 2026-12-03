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

class ServiceController extends BaseController
{
    public function save(): void
    {
        $this->checkToken();
        if (!$this->app->getIdentity()->authorise('core.edit', 'com_flexext_booking')) {
            $this->setRedirect(Route::_('index.php?option=com_flexext_booking&view=service', false), Text::_('JERROR_ALERTNOAUTHOR'), 'error');

            return;
        }

        $post = [
            'title'            => $this->input->post->getString('title', ''),
            'description'      => $this->input->post->getString('description', ''),
            'duration_min'     => $this->input->post->getInt('duration_min', 30),
            'buffer_min'       => $this->input->post->getInt('buffer_min', 10),
            'price'            => $this->input->post->getFloat('price', 0.0),
            'currency'         => $this->input->post->getCmd('currency', 'USD'),
            'work_days'        => $this->input->post->get('work_days', [], 'array'),
            'work_start'       => $this->input->post->getString('work_start', '09:00'),
            'work_end'         => $this->input->post->getString('work_end', '17:00'),
            'slot_step_min'    => $this->input->post->getInt('slot_step_min', 30),
            'max_advance_days' => $this->input->post->getInt('max_advance_days', 60),
            'state'            => $this->input->post->getInt('state', 1),
        ];

        BookingHelper::savePrimaryService($post);
        $this->setMessage(Text::_('COM_FLEXEXT_BOOKING_MSG_SERVICE_SAVED'), 'message');
        $this->setRedirect(Route::_('index.php?option=com_flexext_booking&view=service', false));
    }
}
