<?php

namespace Kodoutra\Component\Kodoutra\Administrator\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\BaseController;

/**
 * Админка компонента: по умолчанию открывается список команд.
 */
class DisplayController extends BaseController
{
    protected $default_view = 'teams';
}
