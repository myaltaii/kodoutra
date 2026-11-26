<?php

namespace Kodoutra\Component\Kodoutra\Administrator\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Joomla\Database\DatabaseInterface;

/**
 * Действия над списком команд в админке.
 */
class TeamsController extends BaseController
{
    /** Удаление отмеченных заявок (кнопка «Удалить»). */
    public function delete(): void
    {
        $this->checkToken();

        $redirect = Route::_('index.php?option=com_kodoutra&view=teams', false);

        if (!$this->app->getIdentity()->authorise('core.delete', 'com_kodoutra')) {
            $this->setRedirect($redirect, Text::_('JLIB_APPLICATION_ERROR_DELETE_NOT_PERMITTED'), 'error');

            return;
        }

        $ids = array_values(array_filter(array_map('intval', (array) $this->input->get('cid', [], 'array'))));

        if (!$ids) {
            $this->setRedirect($redirect, Text::_('JGLOBAL_NO_ITEM_SELECTED'), 'warning');

            return;
        }

        $db    = Factory::getContainer()->get(DatabaseInterface::class);
        $query = method_exists($db, 'createQuery') ? $db->createQuery() : $db->getQuery(true);
        $query->delete($db->quoteName('#__kodoutra_teams'))
            ->whereIn($db->quoteName('id'), $ids);
        $db->setQuery($query)->execute();

        $this->setRedirect($redirect, Text::sprintf('COM_KODOUTRA_TEAMS_DELETED', \count($ids)));
    }
}
