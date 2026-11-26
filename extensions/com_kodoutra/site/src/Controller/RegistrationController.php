<?php

namespace Kodoutra\Component\Kodoutra\Site\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Mail\MailHelper;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Kodoutra\Component\Kodoutra\Administrator\Helper\SettingsHelper;

/**
 * Приём формы регистрации команды.
 *
 * Адрес: index.php?option=com_kodoutra&task=registration.submit (только POST).
 * Все проверки делаются здесь, на сервере: проверки в браузере можно обойти.
 */
class RegistrationController extends BaseController
{
    /** Ключ, под которым ответ формы хранится в сессии до следующей страницы. */
    public const STATE = 'com_kodoutra.registration';

    private const NAME_MIN    = 2;
    private const NAME_MAX    = 60;
    private const EMAIL_MAX   = 190;
    private const CONTACT_MAX = 100;
    private const IDEA_MAX    = 500;

    public function submit(): void
    {
        $return = $this->getReturnUrl();

        // Защита от CSRF: форма должна прийти с нашего сайта с токеном сессии
        if (!$this->checkToken('post', false)) {
            $this->finish($return, [], [Text::_('COM_KODOUTRA_ERR_TOKEN')]);

            return;
        }

        $input = $this->input->post;

        // Ловушка для ботов: это поле скрыто от людей, его заполняют только боты
        if ($input->getString('website', '') !== '') {
            $this->finish($return, [], [], Text::_('COM_KODOUTRA_SUCCESS'));

            return;
        }

        $settings = SettingsHelper::get();
        $data     = [
            'team_name'    => $this->clean($input->getString('team_name', '')),
            'captain_name' => $this->clean($input->getString('captain_name', '')),
            'email'        => $this->clean($input->getString('email', '')),
            'contact'      => $this->clean($input->getString('contact', '')),
            'members'      => [],
            'idea'         => $this->clean($input->getString('idea', '')),
            'consent'      => $input->getInt('consent', 0) === 1,
        ];

        foreach ((array) $input->get('members', [], 'array') as $name) {
            $name = \is_string($name) ? $this->clean($name) : '';

            if ($name !== '') {
                $data['members'][] = $name;
            }
        }

        $errors = $this->validate($data, $settings);

        if (!$errors && $this->teamExists($data['team_name'])) {
            $errors[] = Text::_('COM_KODOUTRA_ERR_TEAM_TAKEN');
        }

        if ($errors) {
            $this->finish($return, $data, $errors);

            return;
        }

        $everyone = array_merge([$data['captain_name']], $data['members']);
        $row      = (object) [
            'team_name'    => $data['team_name'],
            'captain_name' => $data['captain_name'],
            'email'        => $data['email'],
            'contact'      => $data['contact'],
            'members'      => json_encode($everyone, JSON_UNESCAPED_UNICODE),
            'member_count' => \count($everyone),
            'idea'         => $data['idea'],
            'created'      => Factory::getDate()->toSql(),
        ];

        try {
            Factory::getContainer()->get(DatabaseInterface::class)->insertObject('#__kodoutra_teams', $row, 'id');
        } catch (\RuntimeException $e) {
            // Две одинаковые заявки одновременно: сработал уникальный индекс в базе
            $error = $this->teamExists($data['team_name'])
                ? Text::_('COM_KODOUTRA_ERR_TEAM_TAKEN')
                : Text::_('COM_KODOUTRA_ERR_SAVE');

            $this->log('Registration failed: ' . $e->getMessage(), Log::ERROR);
            $this->finish($return, $data, [$error]);

            return;
        }

        $this->log(sprintf('Team registered: id=%d, members=%d', $row->id, $row->member_count), Log::INFO);
        $this->finish($return, [], [], Text::sprintf('COM_KODOUTRA_SUCCESS_TEAM', $data['team_name']));
    }

    /**
     * Проверка всех полей. Возвращает список понятных человеку ошибок.
     */
    private function validate(array $data, array $settings): array
    {
        $errors = [];
        $length = static fn (string $value): int => mb_strlen($value, 'UTF-8');
        $isName = static fn (string $value): bool => $length($value) >= self::NAME_MIN && $length($value) <= self::NAME_MAX;

        if (!$settings['open']) {
            return [Text::_('COM_KODOUTRA_ERR_CLOSED')];
        }

        if (!$isName($data['team_name'])) {
            $errors[] = Text::sprintf('COM_KODOUTRA_ERR_TEAM_NAME', self::NAME_MIN, self::NAME_MAX);
        }

        if (!$isName($data['captain_name'])) {
            $errors[] = Text::sprintf('COM_KODOUTRA_ERR_CAPTAIN', self::NAME_MIN, self::NAME_MAX);
        }

        if ($length($data['email']) > self::EMAIL_MAX || !MailHelper::isEmailAddress($data['email'])) {
            $errors[] = Text::_('COM_KODOUTRA_ERR_EMAIL');
        }

        if ($length($data['contact']) > self::CONTACT_MAX) {
            $errors[] = Text::sprintf('COM_KODOUTRA_ERR_CONTACT', self::CONTACT_MAX);
        }

        if ($length($data['idea']) > self::IDEA_MAX) {
            $errors[] = Text::sprintf('COM_KODOUTRA_ERR_IDEA', self::IDEA_MAX);
        }

        foreach ($data['members'] as $name) {
            if (!$isName($name)) {
                $errors[] = Text::sprintf('COM_KODOUTRA_ERR_MEMBER_NAME', self::NAME_MIN, self::NAME_MAX);
                break;
            }
        }

        // Главная проверка варианта: капитан + участники должны уложиться в лимит
        $count = 1 + \count($data['members']);

        if ($count < $settings['min'] || $count > $settings['max']) {
            $errors[] = Text::sprintf('COM_KODOUTRA_ERR_COUNT', $settings['min'], $settings['max'], $count);
        }

        $names = array_map(
            static fn (string $name): string => mb_strtolower($name, 'UTF-8'),
            array_merge([$data['captain_name']], $data['members'])
        );

        if (\count(array_unique($names)) !== \count($names)) {
            $errors[] = Text::_('COM_KODOUTRA_ERR_DUPLICATE');
        }

        if (!$data['consent']) {
            $errors[] = Text::_('COM_KODOUTRA_ERR_CONSENT');
        }

        return $errors;
    }

    private function teamExists(string $teamName): bool
    {
        $db    = Factory::getContainer()->get(DatabaseInterface::class);
        $query = method_exists($db, 'createQuery') ? $db->createQuery() : $db->getQuery(true);

        $query->select('COUNT(*)')
            ->from($db->quoteName('#__kodoutra_teams'))
            ->where($db->quoteName('team_name') . ' = :name')
            ->bind(':name', $teamName, ParameterType::STRING);

        return (int) $db->setQuery($query)->loadResult() > 0;
    }

    /** Убирает лишние пробелы и управляющие символы. */
    private function clean(string $value): string
    {
        $value = preg_replace('/[\p{Cc}\p{Cf}]+/u', ' ', $value) ?? '';
        $value = preg_replace('/\s+/u', ' ', $value) ?? '';

        return trim($value);
    }

    /**
     * Куда вернуть посетителя. Разрешены только адреса нашего же сайта,
     * чтобы форму нельзя было использовать для перенаправления на чужой сайт.
     */
    private function getReturnUrl(): string
    {
        $return = base64_decode($this->input->post->getBase64('return', ''), true);

        if (!\is_string($return) || $return === '' || !Uri::isInternal($return)) {
            $return = Uri::root();
        }

        $uri = new Uri($return);
        $uri->setFragment('register');

        return $uri->toString();
    }

    /** Сохраняет результат в сессии и возвращает посетителя к форме. */
    private function finish(string $return, array $data, array $errors, string $success = ''): void
    {
        $this->app->setUserState(self::STATE . '.data', $errors ? $data : null);
        $this->app->setUserState(self::STATE . '.errors', $errors ?: null);
        $this->app->setUserState(self::STATE . '.success', $success ?: null);

        $this->setRedirect($return);
    }

    /** Журнал заявок: administrator/logs (или путь из настроек) / kodoutra_registrations.php */
    private function log(string $message, int $priority): void
    {
        static $ready = false;

        if (!$ready) {
            Log::addLogger(['text_file' => 'kodoutra_registrations.php'], Log::ALL, ['kodoutra']);
            $ready = true;
        }

        Log::add($message, $priority, 'kodoutra');
    }
}
