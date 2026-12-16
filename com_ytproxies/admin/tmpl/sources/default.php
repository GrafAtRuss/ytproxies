<?php

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;

/** @var \GrafAtRuss\Component\Ytproxies\Administrator\View\Sources\HtmlView $this */

HTMLHelper::_('behavior.multiselect');

$listOrder = $this->escape($this->state->get('list.ordering'));
$listDirn = $this->escape($this->state->get('list.direction'));
?>
<form action="<?php echo Route::_('index.php?option=com_ytproxies&view=sources'); ?>" method="post" name="adminForm" id="adminForm">
    <div class="row">
        <div class="col-md-12">
            <div id="j-main-container" class="j-main-container">
                <?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>
                <?php if ($this->items === []) : ?>
                    <div class="alert alert-info"><?php echo Text::_('JGLOBAL_NO_MATCHING_RESULTS'); ?></div>
                <?php else : ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
                                <th class="w-1 text-center"><?php echo HTMLHelper::_('searchtools.sort', 'JSTATUS', 'a.enabled', $listDirn, $listOrder); ?></th>
                                <th><?php echo HTMLHelper::_('searchtools.sort', 'JGLOBAL_TITLE', 'a.title', $listDirn, $listOrder); ?></th>
                                <th><?php echo Text::_('COM_YTPROXIES_PROTOCOL'); ?></th>
                                <th><?php echo HTMLHelper::_('searchtools.sort', 'COM_YTPROXIES_LAST_FETCH', 'a.last_fetch', $listDirn, $listOrder); ?></th>
                                <th><?php echo Text::_('COM_YTPROXIES_LAST_STATUS'); ?></th>
                                <th class="w-1"><?php echo HTMLHelper::_('searchtools.sort', 'JGRID_HEADING_ID', 'a.id', $listDirn, $listOrder); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($this->items as $i => $item) : ?>
                                <tr>
                                    <td class="text-center"><?php echo HTMLHelper::_('grid.id', $i, $item->id); ?></td>
                                    <td class="text-center">
                                        <?php echo HTMLHelper::_('jgrid.published', $item->enabled, $i, 'sources.', true); ?>
                                    </td>
                                    <td>
                                        <a href="<?php echo Route::_('index.php?option=com_ytproxies&task=source.edit&id=' . (int) $item->id); ?>">
                                            <?php echo $this->escape($item->title); ?>
                                        </a>
                                        <div class="small"><?php echo $this->escape($item->url); ?></div>
                                    </td>
                                    <td><?php echo $this->escape(strtoupper((string) $item->protocol)); ?> / <?php echo $this->escape($item->format); ?></td>
                                    <td>
                                        <?php echo $item->last_fetch ? HTMLHelper::_('date', $item->last_fetch, 'Y-m-d H:i') : '—'; ?>
                                        <div class="small"><?php echo Text::sprintf('COM_YTPROXIES_LINES', (int) $item->last_lines); ?></div>
                                    </td>
                                    <td class="ytp-error"><?php echo $this->escape($item->last_status); ?></td>
                                    <td><?php echo (int) $item->id; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php echo $this->pagination->getListFooter(); ?>
                <?php endif; ?>
                <input type="hidden" name="task" value="">
                <input type="hidden" name="boxchecked" value="0">
                <?php echo HTMLHelper::_('form.token'); ?>
            </div>
        </div>
    </div>
</form>
