<?php

\defined('_JEXEC') or die;

use GrafAtRuss\Component\Ytproxies\Administrator\Helper\YtproxiesHelper;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** @var \GrafAtRuss\Component\Ytproxies\Administrator\View\Dashboard\HtmlView $this */

$counts = $this->counts;
$cronRun = YtproxiesHelper::cronUrl('cron.run');
$cronCollect = YtproxiesHelper::cronUrl('cron.collect');
$cronCheck = YtproxiesHelper::cronUrl('cron.check');
$feed = YtproxiesHelper::feedUrl();
$api = YtproxiesHelper::joomlaApiUrl();
?>
<div class="ytp-wrap">
    <div class="ytp-cards">
        <div class="ytp-card">
            <span class="ytp-label"><?php echo Text::_('COM_YTPROXIES_STATUS_ALIVE'); ?></span>
            <strong><?php echo (int) ($counts['alive'] ?? 0); ?></strong>
        </div>
        <div class="ytp-card">
            <span class="ytp-label"><?php echo Text::_('COM_YTPROXIES_STATUS_NEW'); ?></span>
            <strong><?php echo (int) ($counts['new'] ?? 0); ?></strong>
        </div>
        <div class="ytp-card">
            <span class="ytp-label"><?php echo Text::_('COM_YTPROXIES_STATUS_DEAD'); ?></span>
            <strong><?php echo (int) ($counts['dead'] ?? 0); ?></strong>
        </div>
        <div class="ytp-card">
            <span class="ytp-label"><?php echo Text::_('COM_YTPROXIES_SOURCES'); ?></span>
            <strong><?php echo (int) ($this->sources['enabled'] ?? 0); ?>/<?php echo (int) ($this->sources['total'] ?? 0); ?></strong>
        </div>
    </div>

    <form action="<?php echo Route::_('index.php?option=com_ytproxies&view=dashboard'); ?>" method="post" class="ytp-actions">
        <button type="submit" class="btn btn-primary" name="task" value="display.run"><?php echo Text::_('COM_YTPROXIES_RUN_NOW'); ?></button>
        <button type="submit" class="btn btn-outline-primary" name="task" value="display.collect"><?php echo Text::_('COM_YTPROXIES_COLLECT_NOW'); ?></button>
        <button type="submit" class="btn btn-outline-primary" name="task" value="display.check"><?php echo Text::_('COM_YTPROXIES_CHECK_NOW'); ?></button>
        <?php echo HTMLHelper::_('form.token'); ?>
    </form>

    <p class="ytp-note"><?php echo Text::_('COM_YTPROXIES_CRON_HINT'); ?></p>

    <h3><?php echo Text::_('COM_YTPROXIES_CRON_URLS'); ?></h3>
    <?php foreach (['run' => $cronRun, 'collect' => $cronCollect, 'check' => $cronCheck] as $label => $url) : ?>
        <div class="ytp-url">
            <span class="ytp-url-label"><?php echo $this->escape($label); ?></span>
            <code id="ytp-<?php echo $this->escape($label); ?>"><?php echo $this->escape($url); ?></code>
            <button type="button" class="btn btn-sm btn-secondary" data-ytp-copy="#ytp-<?php echo $this->escape($label); ?>" data-ytp-done="<?php echo $this->escape(Text::_('COM_YTPROXIES_COPIED')); ?>">
                <?php echo Text::_('COM_YTPROXIES_COPY'); ?>
            </button>
        </div>
    <?php endforeach; ?>

    <h3><?php echo Text::_('COM_YTPROXIES_API_URLS'); ?></h3>
    <div class="ytp-url">
        <span class="ytp-url-label">GET feed</span>
        <code id="ytp-feed"><?php echo $this->escape($feed); ?></code>
        <button type="button" class="btn btn-sm btn-secondary" data-ytp-copy="#ytp-feed" data-ytp-done="<?php echo $this->escape(Text::_('COM_YTPROXIES_COPIED')); ?>">
            <?php echo Text::_('COM_YTPROXIES_COPY'); ?>
        </button>
    </div>
    <div class="ytp-url">
        <span class="ytp-url-label">Joomla API</span>
        <code id="ytp-api"><?php echo $this->escape($api); ?></code>
        <button type="button" class="btn btn-sm btn-secondary" data-ytp-copy="#ytp-api" data-ytp-done="<?php echo $this->escape(Text::_('COM_YTPROXIES_COPIED')); ?>">
            <?php echo Text::_('COM_YTPROXIES_COPY'); ?>
        </button>
    </div>
    <p class="ytp-note"><?php echo Text::_('COM_YTPROXIES_API_HINT'); ?></p>

    <?php if (!\function_exists('curl_multi_init')) : ?>
        <div class="alert alert-error"><?php echo Text::_('COM_YTPROXIES_NO_CURL'); ?></div>
    <?php endif; ?>

    <h3><?php echo Text::_('COM_YTPROXIES_RECENT_RUNS'); ?></h3>
    <?php if ($this->runs === []) : ?>
        <div class="alert alert-info"><?php echo Text::_('COM_YTPROXIES_NO_RUNS'); ?></div>
    <?php else : ?>
        <table class="table">
            <thead>
                <tr>
                    <th><?php echo Text::_('COM_YTPROXIES_STARTED'); ?></th>
                    <th><?php echo Text::_('COM_YTPROXIES_MODE'); ?></th>
                    <th><?php echo Text::_('COM_YTPROXIES_PARSED'); ?></th>
                    <th><?php echo Text::_('COM_YTPROXIES_CHECKED'); ?></th>
                    <th><?php echo Text::_('COM_YTPROXIES_STATUS_ALIVE'); ?></th>
                    <th><?php echo Text::_('COM_YTPROXIES_STATUS_DEAD'); ?></th>
                    <th><?php echo Text::_('COM_YTPROXIES_RESULT'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($this->runs as $run) : ?>
                    <tr>
                        <td><?php echo HTMLHelper::_('date', $run->started, 'Y-m-d H:i'); ?></td>
                        <td><?php echo $this->escape($run->mode); ?></td>
                        <td><?php echo (int) $run->parsed; ?></td>
                        <td><?php echo (int) $run->checked; ?></td>
                        <td><?php echo (int) $run->alive; ?></td>
                        <td><?php echo (int) $run->dead; ?></td>
                        <td>
                            <?php if ((int) $run->ok) : ?>
                                <span class="ytp-badge ytp-alive">OK</span>
                            <?php else : ?>
                                <span class="ytp-badge ytp-dead" title="<?php echo $this->escape($run->message); ?>"><?php echo $this->escape($run->message ?: 'error'); ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
