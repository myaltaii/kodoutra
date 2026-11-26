<?php

namespace Kodoutra\Module\Timer\Site\Dispatcher;

\defined('_JEXEC') or die;

use Joomla\CMS\Dispatcher\AbstractModuleDispatcher;
use Joomla\CMS\HTML\HTMLHelper;
use Kodoutra\Component\Kodoutra\Administrator\Helper\SettingsHelper;

/**
 * Таймер до старта. Дата берётся из параметров компонента «Код до утра»,
 * поэтому таймер и форма регистрации всегда согласованы.
 */
class Dispatcher extends AbstractModuleDispatcher
{
    protected function getLayoutData(): array
    {
        $data = parent::getLayoutData();

        $data['available'] = class_exists(SettingsHelper::class);

        if (!$data['available']) {
            return $data;
        }

        $start = SettingsHelper::get()['start'];
        $left  = max(0, $start->toUnix() - time());

        $data['iso']   = $start->format('Y-m-d\TH:i:s\Z');
        $data['human'] = HTMLHelper::_('date', $start->toSql(), 'd.m.Y, H:i');

        // Начальные значения считаем на сервере: таймер виден даже без JavaScript
        $data['parts'] = [
            'days'    => intdiv($left, 86400),
            'hours'   => intdiv($left % 86400, 3600),
            'minutes' => intdiv($left % 3600, 60),
            'seconds' => $left % 60,
        ];
        $data['done'] = $left === 0;

        $this->getApplication()->getDocument()->getWebAssetManager()->registerAndUseScript(
            'mod_kodoutra_timer',
            'media/mod_kodoutra_timer/js/timer.js',
            [],
            ['defer' => true]
        );

        return $data;
    }
}
