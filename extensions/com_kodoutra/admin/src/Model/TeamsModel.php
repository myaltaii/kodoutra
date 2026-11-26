<?php

namespace Kodoutra\Component\Kodoutra\Administrator\Model;

\defined('_JEXEC') or die;

use Joomla\CMS\MVC\Model\ListModel;

/**
 * Список зарегистрированных команд (новые сверху, с постраничным выводом).
 */
class TeamsModel extends ListModel
{
    protected function getListQuery()
    {
        $db    = $this->getDatabase();
        $query = method_exists($db, 'createQuery') ? $db->createQuery() : $db->getQuery(true);

        $query->select($db->quoteName([
                'id', 'team_name', 'captain_name', 'email', 'contact',
                'members', 'member_count', 'idea', 'created',
            ]))
            ->from($db->quoteName('#__kodoutra_teams'))
            ->order($db->quoteName('created') . ' DESC');

        return $query;
    }
}
