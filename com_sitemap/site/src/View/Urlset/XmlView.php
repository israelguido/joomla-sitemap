<?php

/**
 * @package     com_sitemap
 * @copyright   (C) 2026 Feliz com Pouco
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace IsraelGuido\Component\Sitemap\Site\View\Urlset;

use Joomla\CMS\MVC\View\AbstractView;
use IsraelGuido\Component\Sitemap\Site\Model\UrlsetModel;
use IsraelGuido\Component\Sitemap\Site\View\XmlResponseTrait;

\defined('_JEXEC') or die;

/**
 * /sitemap-{fonte}-{página}.xml
 */
final class XmlView extends AbstractView
{
    use XmlResponseTrait;

    public function display($tpl = null)
    {
        /** @var UrlsetModel $model */
        $model = $this->getModel();

        $this->respond($model->getDocument(), $model->getService()->getCache());
    }
}
