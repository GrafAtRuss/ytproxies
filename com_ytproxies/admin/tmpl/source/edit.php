<?php

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Router\Route;

/** @var \GrafAtRuss\Component\Ytproxies\Administrator\View\Source\HtmlView $this */

HTMLHelper::_('behavior.formvalidator');
?>
<form action="<?php echo Route::_('index.php?option=com_ytproxies&layout=edit&id=' . (int) $this->item->id); ?>" method="post" name="adminForm" id="source-form" class="form-validate">
    <div class="form-horizontal">
        <?php echo $this->form->renderFieldset('details'); ?>
    </div>
    <input type="hidden" name="task" value="">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
