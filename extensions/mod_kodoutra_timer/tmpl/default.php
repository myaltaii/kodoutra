<?php

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/**
 * @var \Joomla\Registry\Registry $params
 * @var bool                      $available
 * @var string                    $iso
 * @var string                    $human
 * @var array                     $parts
 * @var bool                      $done
 */

if (empty($available)) {
    return;
}

$esc   = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$label = $params->get('label') ?: Text::_('MOD_KODOUTRA_TIMER_LABEL');
$after = $params->get('done_text') ?: Text::_('MOD_KODOUTRA_TIMER_DONE');
$units = [
    'days'    => 'MOD_KODOUTRA_TIMER_DAYS',
    'hours'   => 'MOD_KODOUTRA_TIMER_HOURS',
    'minutes' => 'MOD_KODOUTRA_TIMER_MINUTES',
    'seconds' => 'MOD_KODOUTRA_TIMER_SECONDS',
];
?>
<div class="ko-timer<?php echo $done ? ' is-done' : ''; ?>" data-start="<?php echo $esc($iso); ?>" data-done-text="<?php echo $esc($after); ?>">
	<p class="ko-timer__label" data-label><?php echo $esc($done ? $after : $label); ?></p>
	<div class="ko-timer__grid" role="timer" aria-label="<?php echo $esc($label); ?>">
		<?php foreach ($units as $unit => $text) : ?>
			<div class="ko-timer__cell">
				<span class="ko-timer__num" data-unit="<?php echo $unit; ?>">
					<?php echo $unit === 'days' ? (int) $parts[$unit] : sprintf('%02d', $parts[$unit]); ?>
				</span>
				<span class="ko-timer__unit"><?php echo Text::_($text); ?></span>
			</div>
		<?php endforeach; ?>
	</div>
	<p class="ko-timer__date">
		<?php echo Text::_('MOD_KODOUTRA_TIMER_START'); ?>
		<time datetime="<?php echo $esc($iso); ?>"><?php echo $esc($human); ?></time>
	</p>
</div>
