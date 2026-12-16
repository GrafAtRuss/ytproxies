<?php

\defined('_JEXEC') or die;

use GrafAtRuss\Component\Ytproxies\Administrator\Helper\YtproxiesHelper;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;

/** @var \GrafAtRuss\Component\Ytproxies\Administrator\View\Proxies\HtmlView $this */

HTMLHelper::_('behavior.multiselect');

$listOrder = $this->escape($this->state->get('list.ordering'));
$listDirn = $this->escape($this->state->get('list.direction'));
?>
<form action="<?php echo Route::_('index.php?option=com_ytproxies&view=proxies'); ?>" method="post" name="adminForm" id="adminForm">
    <div class="row">
        <div class="col-md-12">
            <div id="j-main-container" class="j-main-container">
                <?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>
                <?php if ($this->items === []) : ?>
                    <div class="alert alert-info"><?php echo Text::_('JGLOBAL_NO_MATCHING_RESULTS'); ?></div>
                <?php else : ?>
                    <table class="table" id="proxiesList">
                        <thead>
                            <tr>
                                <td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
                                <th><?php echo HTMLHelper::_('searchtools.sort', 'COM_YTPROXIES_STATUS', 'a.status', $listDirn, $listOrder); ?></th>
                                <th><?php echo HTMLHelper::_('searchtools.sort', 'COM_YTPROXIES_PROTOCOL', 'a.protocol', $listDirn, $listOrder); ?></th>
                                <th><?php echo HTMLHelper::_('searchtools.sort', 'COM_YTPROXIES_HOST', 'a.host', $listDirn, $listOrder); ?></th>
                                <th><?php echo HTMLHelper::_('searchtools.sort', 'COM_YTPROXIES_LATENCY', 'a.latency_ms', $listDirn, $listOrder); ?></th>
                                <th><?php echo Text::_('COM_YTPROXIES_HTTP'); ?></th>
                                <th><?php echo HTMLHelper::_('searchtools.sort', 'COM_YTPROXIES_FAILS', 'a.fail_streak', $listDirn, $listOrder); ?></th>
                                <th><?php echo HTMLHelper::_('searchtools.sort', 'COM_YTPROXIES_LAST_CHECK', 'a.last_check', $listDirn, $listOrder); ?></th>
                                <th class="w-1"><?php echo HTMLHelper::_('searchtools.sort', 'JGRID_HEADING_ID', 'a.id', $listDirn, $listOrder); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($this->items as $i => $item) : ?>
                                <?php $url = YtproxiesHelper::endpointUrl((string) $item->protocol, (string) $item->host, (int) $item->port); ?>
                                <tr>
                                    <td class="text-center"><?php echo HTMLHelper::_('grid.id', $i, $item->id); ?></td>
                                    <td><span class="ytp-badge ytp-<?php echo $this->escape($item->status); ?>"><?php echo Text::_('COM_YTPROXIES_STATUS_' . strtoupper((string) $item->status)); ?></span></td>
                                    <td><?php echo $this->escape(strtoupper((string) $item->protocol)); ?></td>
                                    <td>
                                        <a href="<?php echo Route::_('index.php?option=com_ytproxies&task=proxy.edit&id=' . (int) $item->id); ?>">
                                            <?php echo $this->escape($url); ?>
                                        </a>
                                        <?php if ($item->country !== '') : ?>
                                            <span class="ytp-country"><?php echo $this->escape($item->country); ?></span>
                                        <?php endif; ?>
                                        <?php if ($item->last_error !== '' && $item->status !== 'alive') : ?>
                                            <div class="ytp-error"><?php echo $this->escape($item->last_error); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $item->latency_ms === null ? '—' : (int) $item->latency_ms . ' ms'; ?></td>
                                    <td><?php echo $item->http_code === null ? '—' : (int) $item->http_code; ?></td>
                                    <td><?php echo (int) $item->fail_streak; ?></td>
                                    <td><?php echo $item->last_check ? HTMLHelper::_('date', $item->last_check, 'Y-m-d H:i') : '—'; ?></td>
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
