<?php

namespace Kodoutra\Component\Kodoutra\Administrator\View\Teams;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Kodoutra\Component\Kodoutra\Administrator\Helper\SettingsHelper;

/**
 * Страница «Команды» в админке.
 */
class HtmlView extends BaseHtmlView
{
    /** @var array Заявки текущей страницы */
    public $items = [];

    /** @var \Joomla\CMS\Pagination\Pagination */
    public $pagination;

    /** @var array Настройки хакатона */
    public $settings = [];

    public function display($tpl = null)
    {
        $model            = $this->getModel();
        $this->items      = $model->getItems() ?: [];
        $this->pagination = $model->getPagination();
        $this->settings   = SettingsHelper::get();

        $this->addToolbar();

        parent::display($tpl);
    }

    protected function addToolbar(): void
    {
        $user = Factory::getApplication()->getIdentity();

        ToolbarHelper::title(Text::_('COM_KODOUTRA_TEAMS_TITLE'), 'users');

        if ($user->authorise('core.delete', 'com_kodoutra')) {
            ToolbarHelper::deleteList('COM_KODOUTRA_CONFIRM_DELETE', 'teams.delete');
        }

        if ($user->authorise('core.admin', 'com_kodoutra') || $user->authorise('core.options', 'com_kodoutra')) {
            ToolbarHelper::preferences('com_kodoutra');
        }
    }
}
