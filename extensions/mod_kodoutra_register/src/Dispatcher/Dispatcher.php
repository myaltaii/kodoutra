<?php

namespace Kodoutra\Module\Register\Site\Dispatcher;

\defined('_JEXEC') or die;

use Joomla\CMS\Dispatcher\AbstractModuleDispatcher;
use Joomla\CMS\Uri\Uri;
use Kodoutra\Component\Kodoutra\Administrator\Helper\SettingsHelper;

/**
 * Готовит данные для формы регистрации: лимиты команды, ответ после отправки.
 */
class Dispatcher extends AbstractModuleDispatcher
{
    /** Тот же ключ сессии, что и в RegistrationController компонента. */
    private const STATE = 'com_kodoutra.registration';

    protected function getLayoutData(): array
    {
        $data = parent::getLayoutData();
        $app  = $this->getApplication();

        // Без компонента форме некуда отправлять заявки
        $data['available'] = class_exists(SettingsHelper::class);

        if (!$data['available']) {
            return $data;
        }

        $data['settings'] = SettingsHelper::get();
        $data['old']      = (array) $app->getUserState(self::STATE . '.data', []);
        $data['errors']   = (array) $app->getUserState(self::STATE . '.errors', []);
        $data['success']  = (string) $app->getUserState(self::STATE . '.success', '');

        // Сообщение показываем один раз
        $app->setUserState(self::STATE . '.data', null);
        $app->setUserState(self::STATE . '.errors', null);
        $app->setUserState(self::STATE . '.success', null);

        $data['action'] = Uri::root(true) . '/index.php?option=com_kodoutra&task=registration.submit';
        $data['return'] = base64_encode(Uri::getInstance()->toString(['scheme', 'host', 'port', 'path', 'query']));

        $app->getDocument()->getWebAssetManager()->registerAndUseScript(
            'mod_kodoutra_register',
            'media/mod_kodoutra_register/js/register.js',
            [],
            ['defer' => true]
        );

        return $data;
    }
}
