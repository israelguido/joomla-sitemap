<?php

/**
 * @package     com_sitemap
 * @copyright   (C) 2026 Feliz com Pouco
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace IsraelGuido\Component\Sitemap\Site\Model;

use Joomla\CMS\MVC\Model\BaseModel;
use IsraelGuido\Component\Sitemap\Administrator\Service\SitemapDocument;
use IsraelGuido\Component\Sitemap\Administrator\Service\SitemapService;

\defined('_JEXEC') or die;

/**
 * Índice principal: <sitemapindex> com uma entrada por página de cada fonte.
 */
final class IndexModel extends BaseModel
{
    private ?SitemapService $service = null;

    public function getService(): SitemapService
    {
        return $this->service ??= SitemapService::create();
    }

    public function getDocument(): SitemapDocument
    {
        return $this->getService()->indexDocument();
    }
}
