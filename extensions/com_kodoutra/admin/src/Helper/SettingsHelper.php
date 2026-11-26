<?php

namespace Kodoutra\Component\Kodoutra\Administrator\Helper;

\defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Date\Date;

/**
 * Настройки хакатона из «Параметров» компонента.
 * Одно место для даты старта и размера команды: их читают форма, таймер и админка.
 */
final class SettingsHelper
{
    /** 20:00 по Москве в UTC. Используется, пока настройки не сохранены. */
    public const DEFAULT_START = '2027-03-27 17:00:00';

    /**
     * @return array{min: int, max: int, start: Date, open: bool}
     */
    public static function get(): array
    {
        $params = ComponentHelper::getParams('com_kodoutra');

        $min = max(1, (int) $params->get('min_members', 2));
        $max = max($min, (int) $params->get('max_members', 4));

        try {
            $start = new Date((string) $params->get('start_at', self::DEFAULT_START) ?: self::DEFAULT_START, 'UTC');
        } catch (\Exception $e) {
            $start = new Date(self::DEFAULT_START, 'UTC');
        }

        $now = new Date('now', 'UTC');

        return [
            'min'   => $min,
            'max'   => $max,
            'start' => $start,
            'open'  => $now < $start,
        ];
    }
}
