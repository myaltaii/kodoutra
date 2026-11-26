<?php

/**
 * Переопределение вывода материала для лендинга.
 *
 * Убраны служебные блоки Joomla (автор, дата, рейтинг): разделы лендинга
 * сами задают свою разметку. Заголовок материала выводится, только если
 * в тексте нет своего <h1>, чтобы на странице не было двух главных заголовков.
 */

\defined('_JEXEC') or die;

/** @var \Joomla\Component\Content\Site\View\Article\HtmlView $this */

$item      = $this->item;
$showTitle = $this->params->get('show_title') && stripos((string) $item->text, '<h1') === false;
?>
<article class="ko-article">
	<?php if ($showTitle) : ?>
		<div class="ko-container">
			<h1 class="ko-article__title"><?php echo $this->escape($item->title); ?></h1>
		</div>
	<?php endif; ?>

	<?php echo $item->event->afterDisplayTitle; ?>
	<?php echo $item->event->beforeDisplayContent; ?>

	<?php echo $item->text; ?>

	<?php echo $item->event->afterDisplayContent; ?>
</article>
