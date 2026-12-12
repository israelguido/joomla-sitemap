<?php

/**
 * @package     com_sitemap
 * @copyright   (C) 2026 Feliz com Pouco
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace IsraelGuido\Component\Sitemap\Administrator\View\Dashboard;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;
use IsraelGuido\Component\Sitemap\Administrator\Model\DashboardModel;

\defined('_JEXEC') or die;

/**
 * Tela de status do sitemap.
 */
final class HtmlView extends BaseHtmlView
{
    /** @var array<string, mixed> */
    public array $status = [];

    public ?string $error = null;

    public function display($tpl = null): void
    {
        /** @var DashboardModel $model */
        $model = $this->getModel();

        try {
            $this->status = $model->getStatus();
        } catch (\Throwable $e) {
            // Ex.: SQL inválida de uma fonte de plugin. Mostra o erro em vez de derrubar o painel.
            $this->error = $e->getMessage();
        }

        $this->addToolbar();

        parent::display($tpl);
    }

    private function addToolbar(): void
    {
        ToolbarHelper::title(Text::_('COM_SITEMAP_DASHBOARD_TITLE'), 'sitemap');

        $user = Factory::getApplication()->getIdentity();

        if ($user->authorise('core.manage', 'com_sitemap')) {
            ToolbarHelper::custom('warmup', 'refresh', '', 'COM_SITEMAP_TOOLBAR_WARMUP', false);
            ToolbarHelper::custom('clear', 'trash', '', 'COM_SITEMAP_TOOLBAR_CLEAR', false);
        }

        if ($user->authorise('core.admin', 'com_sitemap') || $user->authorise('core.options', 'com_sitemap')) {
            ToolbarHelper::preferences('com_sitemap');
        }
    }
}
