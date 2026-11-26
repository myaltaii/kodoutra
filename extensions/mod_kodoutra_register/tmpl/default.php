<?php

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

/**
 * Форма регистрации команды.
 *
 * Без JavaScript форма тоже работает: выводятся все поля участников сразу.
 * С JavaScript лишние пустые поля скрываются и появляются кнопки «Добавить» / «Убрать».
 *
 * @var \stdClass                 $module
 * @var \Joomla\Registry\Registry $params
 * @var bool                      $available
 * @var array                     $settings
 * @var array                     $old
 * @var array                     $errors
 * @var string                    $success
 * @var string                    $action
 * @var string                    $return
 */

$esc = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

if (empty($available)) {
    echo '<p>' . Text::_('MOD_KODOUTRA_REGISTER_NO_COMPONENT') . '</p>';

    return;
}

$min     = $settings['min'];
$max     = $settings['max'];
$members = array_slice(array_values((array) ($old['members'] ?? [])), 0, $max - 1);
$heading = $params->get('heading') ?: Text::_('MOD_KODOUTRA_REGISTER_HEADING');
$intro   = (string) $params->get('intro', '');

// Строки участников: сначала обязательные (до минимума), затем необязательные (до максимума)
$rows = [];

for ($i = 0; $i < $max - 1; $i++) {
    $rows[] = [
        'value'    => $members[$i] ?? '',
        'required' => $i < $min - 1,
    ];
}
?>
<section class="ko-section ko-register" id="register" aria-labelledby="ko-register-title">
	<div class="ko-container ko-register__inner">
		<div class="ko-register__aside">
			<h2 id="ko-register-title"><?php echo $esc($heading); ?></h2>
			<p class="ko-register__limits">
				<?php echo Text::sprintf('MOD_KODOUTRA_REGISTER_LIMITS', $min, $max); ?>
			</p>
			<?php if ($intro !== '') : ?>
				<p><?php echo $esc($intro); ?></p>
			<?php endif; ?>
		</div>

		<div class="ko-register__body">
			<?php if ($success !== '') : ?>
				<div class="ko-alert ko-alert--ok" role="status"><?php echo $esc($success); ?></div>
			<?php endif; ?>

			<?php if ($errors) : ?>
				<div class="ko-alert ko-alert--error" role="alert">
					<p><?php echo Text::_('MOD_KODOUTRA_REGISTER_ERRORS'); ?></p>
					<ul>
						<?php foreach ($errors as $error) : ?>
							<li><?php echo $esc($error); ?></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>

			<?php if (!$settings['open']) : ?>
				<div class="ko-alert"><?php echo Text::_('MOD_KODOUTRA_REGISTER_CLOSED'); ?></div>
			<?php else : ?>
				<form class="ko-form" action="<?php echo $esc($action); ?>" method="post"
					data-min="<?php echo (int) $min; ?>" data-max="<?php echo (int) $max; ?>"
					data-member-label="<?php echo $esc(Text::_('MOD_KODOUTRA_REGISTER_MEMBER_N')); ?>"
					data-duplicate-error="<?php echo $esc(Text::_('MOD_KODOUTRA_REGISTER_JS_DUPLICATE')); ?>">

					<div class="ko-field">
						<label for="ko-team"><?php echo Text::_('MOD_KODOUTRA_REGISTER_TEAM'); ?></label>
						<input id="ko-team" name="team_name" type="text" required minlength="2" maxlength="60"
							autocomplete="off" value="<?php echo $esc($old['team_name'] ?? ''); ?>">
					</div>

					<div class="ko-field-row">
						<div class="ko-field">
							<label for="ko-captain"><?php echo Text::_('MOD_KODOUTRA_REGISTER_CAPTAIN'); ?></label>
							<input id="ko-captain" name="captain_name" type="text" required minlength="2" maxlength="60"
								autocomplete="name" value="<?php echo $esc($old['captain_name'] ?? ''); ?>">
						</div>
						<div class="ko-field">
							<label for="ko-email"><?php echo Text::_('MOD_KODOUTRA_REGISTER_EMAIL'); ?></label>
							<input id="ko-email" name="email" type="email" required maxlength="190"
								autocomplete="email" value="<?php echo $esc($old['email'] ?? ''); ?>">
						</div>
					</div>

					<div class="ko-field">
						<label for="ko-contact">
							<?php echo Text::_('MOD_KODOUTRA_REGISTER_CONTACT'); ?>
							<span class="ko-optional"><?php echo Text::_('MOD_KODOUTRA_REGISTER_OPTIONAL'); ?></span>
						</label>
						<input id="ko-contact" name="contact" type="text" maxlength="100"
							placeholder="<?php echo $esc(Text::_('MOD_KODOUTRA_REGISTER_CONTACT_HINT')); ?>"
							value="<?php echo $esc($old['contact'] ?? ''); ?>">
					</div>

					<fieldset class="ko-members">
						<legend><?php echo Text::_('MOD_KODOUTRA_REGISTER_MEMBERS'); ?></legend>
						<p class="ko-members__count" aria-live="polite">
							<?php echo Text::sprintf(
								'MOD_KODOUTRA_REGISTER_COUNT',
								'<b data-count>' . (1 + max($min - 1, \count(array_filter($members, 'strlen')))) . '</b>',
								(int) $max
							); ?>
						</p>

						<div class="ko-members__list" data-members>
							<?php foreach ($rows as $i => $row) : ?>
								<div class="ko-member" data-member<?php echo $row['required'] ? '' : ' data-optional'; ?>>
									<label for="ko-member-<?php echo $i; ?>">
										<?php echo Text::sprintf('MOD_KODOUTRA_REGISTER_MEMBER_N', $i + 2); ?>
									</label>
									<input id="ko-member-<?php echo $i; ?>" name="members[]" type="text"
										minlength="2" maxlength="60"<?php echo $row['required'] ? ' required' : ''; ?>
										value="<?php echo $esc($row['value']); ?>">
									<button type="button" class="ko-member__remove" data-remove
										aria-label="<?php echo $esc(Text::_('MOD_KODOUTRA_REGISTER_REMOVE')); ?>">&times;</button>
								</div>
							<?php endforeach; ?>
						</div>

						<template data-member-template>
							<div class="ko-member" data-member>
								<label></label>
								<input name="members[]" type="text" minlength="2" maxlength="60" required>
								<button type="button" class="ko-member__remove" data-remove
									aria-label="<?php echo $esc(Text::_('MOD_KODOUTRA_REGISTER_REMOVE')); ?>">&times;</button>
							</div>
						</template>

						<button type="button" class="ko-btn ko-btn--ghost ko-members__add" data-add>
							<?php echo Text::_('MOD_KODOUTRA_REGISTER_ADD'); ?>
						</button>
					</fieldset>

					<div class="ko-field">
						<label for="ko-idea">
							<?php echo Text::_('MOD_KODOUTRA_REGISTER_IDEA'); ?>
							<span class="ko-optional"><?php echo Text::_('MOD_KODOUTRA_REGISTER_OPTIONAL'); ?></span>
						</label>
						<textarea id="ko-idea" name="idea" rows="3" maxlength="500"><?php echo $esc($old['idea'] ?? ''); ?></textarea>
					</div>

					<!-- Ловушка для ботов: люди это поле не видят -->
					<div class="ko-hp" aria-hidden="true">
						<label for="ko-website">Website</label>
						<input id="ko-website" name="website" type="text" tabindex="-1" autocomplete="off">
					</div>

					<label class="ko-check">
						<input type="checkbox" name="consent" value="1" required<?php echo empty($old['consent']) ? '' : ' checked'; ?>>
						<span><?php echo Text::_('MOD_KODOUTRA_REGISTER_CONSENT'); ?></span>
					</label>

					<p class="ko-form__error" data-form-error role="alert" hidden></p>

					<input type="hidden" name="return" value="<?php echo $esc($return); ?>">
					<?php echo HTMLHelper::_('form.token'); ?>

					<button type="submit" class="ko-btn ko-form__submit"><?php echo Text::_('MOD_KODOUTRA_REGISTER_SUBMIT'); ?></button>
				</form>
			<?php endif; ?>
		</div>
	</div>
</section>
