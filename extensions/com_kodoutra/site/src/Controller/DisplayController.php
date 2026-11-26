<?php

namespace Kodoutra\Component\Kodoutra\Site\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Uri\Uri;

/**
 * Своих страниц на сайте у компонента нет: форма выводится модулем.
 * Если кто-то открыл компонент напрямую, отправляем на главную.
 */
class DisplayController extends BaseController
{
    public function display($cachable = false, $urlparams = [])
    {
        $this->setRedirect(Uri::root());

        return $this;
    }
}
