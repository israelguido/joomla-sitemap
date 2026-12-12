<?php

/**
 * @package     com_sitemap
 * @copyright   (C) 2026 Feliz com Pouco
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace IsraelGuido\Component\Sitemap\Administrator\Controller;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use IsraelGuido\Component\Sitemap\Administrator\Service\SitemapService;

\defined('_JEXEC') or die;

/**
 * Painel de status e ações de cache (limpar / pré-aquecer).
 */
final class DisplayController extends BaseController
{
    protected $default_view = 'dashboard';

    /**
     * Apaga o cache em disco e troca o salt do ETag.
     */
    public function clear(): void
    {
        $this->checkToken();
        $this->assertCanManage();

        $removed = SitemapService::create()->getCache()->clear();

        $this->setRedirect($this->dashboardUrl(), Text::plural('COM_SITEMAP_CACHE_CLEARED_N', $removed));
    }

    /**
     * Gera índice e todas as páginas no cache em disco.
     */
    public function warmup(): void
    {
        $this->checkToken();
        $this->assertCanManage();

        try {
            $service = SitemapService::create();

            if (!$service->getCache()->isEnabled()) {
                $this->setRedirect($this->dashboardUrl(), Text::_('COM_SITEMAP_CACHE_DISABLED_WARMUP'), 'warning');

                return;
            }

            $start = microtime(true);
            $files = $service->warmup();

            $this->setRedirect(
                $this->dashboardUrl(),
                Text::sprintf('COM_SITEMAP_WARMUP_DONE', $files, number_format(microtime(true) - $start, 2, ',', '.'))
            );
        } catch (\Throwable $e) {
            $this->setRedirect($this->dashboardUrl(), Text::sprintf('COM_SITEMAP_WARMUP_FAILED', $e->getMessage()), 'error');
        }
    }

    private function assertCanManage(): void
    {
        if (!$this->app->getIdentity()->authorise('core.manage', 'com_sitemap')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
    }

    private function dashboardUrl(): string
    {
        return Route::_('index.php?option=com_sitemap&view=dashboard', false);
    }
}
