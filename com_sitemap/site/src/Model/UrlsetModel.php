<?php

/**
 * @package     com_sitemap
 * @copyright   (C) 2026 Feliz com Pouco
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace IsraelGuido\Component\Sitemap\Site\Model;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\BaseModel;
use IsraelGuido\Component\Sitemap\Administrator\Service\SitemapDocument;
use IsraelGuido\Component\Sitemap\Administrator\Service\SitemapService;

\defined('_JEXEC') or die;

/**
 * Uma página (<urlset>) de uma fonte: /sitemap-{source}-{page}.xml.
 */
final class UrlsetModel extends BaseModel
{
    private ?SitemapService $service = null;

    public function getService(): SitemapService
    {
        return $this->service ??= SitemapService::create();
    }

    /**
     * @throws  \Joomla\CMS\Router\Exception\RouteNotFoundException  Fonte desconhecida ou página fora do intervalo.
     */
    public function getDocument(): SitemapDocument
    {
        $input = Factory::getApplication()->getInput();

        return $this->getService()->urlsetDocument($input->getCmd('source', ''), $input->getInt('page', 0));
    }
}
