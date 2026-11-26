<?php

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** @var \Kodoutra\Component\Kodoutra\Administrator\View\Teams\HtmlView $this */

HTMLHelper::_('behavior.multiselect');

$settings = $this->settings;
$total    = $this->pagination->total ?? \count($this->items);
?>
<form action="<?php echo Route::_('index.php?option=com_kodoutra&view=teams'); ?>" method="post" name="adminForm" id="adminForm">
	<div class="alert alert-info">
		<?php echo Text::sprintf(
			'COM_KODOUTRA_TEAMS_SUMMARY',
			HTMLHelper::_('date', $settings['start']->toSql(), Text::_('DATE_FORMAT_LC5')),
			$settings['min'],
			$settings['max'],
			(int) $total
		); ?>
		<strong><?php echo Text::_($settings['open'] ? 'COM_KODOUTRA_REGISTRATION_OPEN' : 'COM_KODOUTRA_REGISTRATION_CLOSED'); ?></strong>
	</div>

	<?php if (empty($this->items)) : ?>
		<div class="alert alert-secondary"><?php echo Text::_('COM_KODOUTRA_NO_TEAMS'); ?></div>
	<?php else : ?>
		<table class="table table-striped" id="teamsList">
			<caption class="visually-hidden"><?php echo Text::_('COM_KODOUTRA_TEAMS_TITLE'); ?></caption>
			<thead>
				<tr>
					<td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
					<th scope="col"><?php echo Text::_('COM_KODOUTRA_COL_TEAM'); ?></th>
					<th scope="col"><?php echo Text::_('COM_KODOUTRA_COL_MEMBERS'); ?></th>
					<th scope="col"><?php echo Text::_('COM_KODOUTRA_COL_CONTACTS'); ?></th>
					<th scope="col"><?php echo Text::_('COM_KODOUTRA_COL_IDEA'); ?></th>
					<th scope="col" class="w-10"><?php echo Text::_('COM_KODOUTRA_COL_CREATED'); ?></th>
				</tr>
			</thead>
			<tbody>
			<?php foreach ($this->items as $i => $item) :
				$members = json_decode((string) $item->members, true);
				$members = \is_array($members) ? $members : [];
				?>
				<tr>
					<td class="text-center"><?php echo HTMLHelper::_('grid.id', $i, $item->id); ?></td>
					<th scope="row"><?php echo $this->escape($item->team_name); ?></th>
					<td>
						<span class="badge bg-info"><?php echo (int) $item->member_count; ?></span>
						<?php echo $this->escape(implode(', ', $members)); ?>
					</td>
					<td>
						<?php echo $this->escape($item->captain_name); ?><br>
						<a href="mailto:<?php echo $this->escape($item->email); ?>"><?php echo $this->escape($item->email); ?></a>
						<?php if ($item->contact !== '') : ?><br><?php echo $this->escape($item->contact); ?><?php endif; ?>
					</td>
					<td><?php echo $this->escape($item->idea); ?></td>
					<td><?php echo HTMLHelper::_('date', $item->created, Text::_('DATE_FORMAT_LC5')); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>

		<?php echo $this->pagination->getListFooter(); ?>
	<?php endif; ?>

	<input type="hidden" name="task" value="">
	<input type="hidden" name="boxchecked" value="0">
	<?php echo HTMLHelper::_('form.token'); ?>
</form>
