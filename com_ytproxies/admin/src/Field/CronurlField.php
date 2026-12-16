<?php

namespace GrafAtRuss\Component\Ytproxies\Administrator\Field;

\defined('_JEXEC') or die;

use GrafAtRuss\Component\Ytproxies\Administrator\Helper\YtproxiesHelper;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;

class CronurlField extends FormField
{
    protected $type = 'Cronurl';

    protected function getInput(): string
    {
        $key = (string) $this->form->getValue('cron_key');

        if ($key === '') {
            $key = (string) YtproxiesHelper::params()->get('cron_key', '');
        }

        $root = YtproxiesHelper::root();
        $tasks = [
            'cron.run' => 'COM_YTPROXIES_RUN_NOW',
            'cron.collect' => 'COM_YTPROXIES_COLLECT_NOW',
            'cron.check' => 'COM_YTPROXIES_CHECK_NOW',
        ];

        $html = '<div class="ytp-cron-urls">';

        foreach ($tasks as $task => $label) {
            $url = $root . 'index.php?option=com_ytproxies&task=' . rawurlencode($task) . '&key=' . rawurlencode($key);
            $html .= '<div class="mb-2">';
            $html .= '<div class="small text-muted">' . Text::_($label) . '</div>';
            $html .= '<input type="text" class="form-control" readonly="readonly" value="'
                . htmlspecialchars($url, ENT_QUOTES, 'UTF-8')
                . '" data-ytp-task="' . htmlspecialchars($task, ENT_QUOTES, 'UTF-8')
                . '" onclick="this.select()">';
            $html .= '</div>';
        }

        $html .= '<script>(function(){var key=document.getElementById("jform_cron_key");if(!key){return;}var root='
            . json_encode($root, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP)
            . ';key.addEventListener("input",function(){document.querySelectorAll("[data-ytp-task]").forEach(function(el){el.value=root+"index.php?option=com_ytproxies&task="+encodeURIComponent(el.getAttribute("data-ytp-task"))+"&key="+encodeURIComponent(key.value);});});})();</script>';
        $html .= '</div>';

        return $html;
    }
}
