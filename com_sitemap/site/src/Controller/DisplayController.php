<?php

/**
 * @package     com_sitemap
 * @copyright   (C) 2026 Feliz com Pouco
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace IsraelGuido\Component\Sitemap\Site\Controller;

use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Exception\RouteNotFoundException;

\defined('_JEXEC') or die;

/**
 * Despacha /sitemap.xml (view=index) e /sitemap-{fonte}-{página}.xml (view=urlset).
 */
final class DisplayController extends BaseController
{
    protected $default_view = 'index';

    public function display($cachable = false, $urlparams = [])
    {
        $viewName = $this->input->getCmd('view', $this->default_view);

        if (!\in_array($viewName, ['index', 'urlset'], true)) {
            throw new RouteNotFoundException('Sitemap não encontrado.', 404);
        }

        // Sempre a XmlView, mesmo em index.php?option=com_sitemap sem format=xml: a view envia a resposta e encerra.
        $view = $this->getView($viewName, 'xml', '', ['base_path' => $this->basePath]);
        $view->setModel($this->getModel(ucfirst($viewName), 'Site', ['ignore_request' => true]), true);
        $view->display();

        return $this;
    }
}
