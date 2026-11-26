<?php

/**
 * Шаблон лендинга «Код до утра».
 *
 * Тексты разделов лежат в материале Joomla (правятся из админки),
 * форма регистрации — модуль в позиции register, контакты — в параметрах шаблона.
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;

/** @var \Joomla\CMS\Document\HtmlDocument $this */

$app      = Factory::getApplication();
$params   = $app->getTemplate(true)->params;
$media    = 'media/templates/site/' . $this->template;
$esc      = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$sitename = $app->get('sitename');
$home     = Uri::root(true) . '/';
$email    = trim((string) $params->get('contact_email', ''));
$telegram = ltrim(trim((string) $params->get('contact_telegram', '')), '@');
$note     = trim((string) $params->get('contact_note', ''));

$wa = $this->getWebAssetManager();
$wa->registerAndUseStyle('template.kodoutra', $media . '/css/template.css');
$wa->registerAndUseScript('template.kodoutra', $media . '/js/template.js', [], ['defer' => true]);

$this->setMetaData('viewport', 'width=device-width, initial-scale=1');
$this->setMetaData('theme-color', '#ffffff');
$this->addHeadLink(Uri::root(true) . '/' . $media . '/images/favicon.svg', 'icon', 'rel', ['type' => 'image/svg+xml']);

$nav = [
    '#about'    => 'TPL_KODOUTRA_NAV_ABOUT',
    '#program'  => 'TPL_KODOUTRA_NAV_PROGRAM',
    '#price'    => 'TPL_KODOUTRA_NAV_PRICE',
    '#faq'      => 'TPL_KODOUTRA_NAV_FAQ',
    '#contacts' => 'TPL_KODOUTRA_NAV_CONTACTS',
];
?>
<!DOCTYPE html>
<html lang="<?php echo $this->language; ?>" dir="<?php echo $this->direction; ?>">
<head>
	<jdoc:include type="metas" />
	<jdoc:include type="styles" />
	<jdoc:include type="scripts" />
</head>
<body class="ko-body">
	<script>document.body.classList.add('has-js');</script>
	<a class="ko-skip" href="#main"><?php echo Text::_('TPL_KODOUTRA_SKIP'); ?></a>

	<header class="ko-header">
		<div class="ko-container ko-header__inner">
			<a class="ko-brand" href="<?php echo $esc($home); ?>">
				<img src="<?php echo $esc(Uri::root(true) . '/' . $media . '/images/logo.svg'); ?>" alt="" width="32" height="32">
				<span><?php echo $esc($sitename); ?></span>
			</a>

			<button class="ko-burger" type="button" aria-expanded="false" aria-controls="ko-nav"
				aria-label="<?php echo $esc(Text::_('TPL_KODOUTRA_MENU')); ?>">
				<span></span>
			</button>

			<nav class="ko-nav" id="ko-nav" aria-label="<?php echo $esc(Text::_('TPL_KODOUTRA_MENU')); ?>">
				<?php if ($this->countModules('menu')) : ?>
					<jdoc:include type="modules" name="menu" style="none" />
				<?php else : ?>
					<ul>
						<?php foreach ($nav as $href => $key) : ?>
							<li><a href="<?php echo $href; ?>"><?php echo Text::_($key); ?></a></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
				<a class="ko-btn ko-btn--small" href="#register"><?php echo Text::_('TPL_KODOUTRA_CTA'); ?></a>
			</nav>
		</div>
	</header>

	<main id="main" class="ko-main">
		<jdoc:include type="message" />
		<jdoc:include type="component" />
		<jdoc:include type="modules" name="register" style="none" />
	</main>

	<footer class="ko-footer" id="contacts">
		<div class="ko-container ko-footer__inner">
			<div class="ko-footer__contacts">
				<h2><?php echo Text::_('TPL_KODOUTRA_CONTACTS'); ?></h2>
				<?php if ($note !== '') : ?>
					<p><?php echo $esc($note); ?></p>
				<?php endif; ?>
				<ul>
					<?php if ($email !== '') : ?>
						<li><a href="mailto:<?php echo $esc($email); ?>"><?php echo $esc($email); ?></a></li>
					<?php endif; ?>
					<?php if ($telegram !== '') : ?>
						<li><a href="https://t.me/<?php echo $esc(rawurlencode($telegram)); ?>" rel="noopener" target="_blank">Telegram: @<?php echo $esc($telegram); ?></a></li>
					<?php endif; ?>
				</ul>
			</div>

			<jdoc:include type="modules" name="footer" style="none" />

			<p class="ko-footer__copy">&copy; <?php echo date('Y'); ?> <?php echo $esc($sitename); ?></p>
		</div>
	</footer>
</body>
</html>
