<?php

/**
 * @package     com_sitemap
 * @copyright   (C) 2026 Feliz com Pouco
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace Joomla\Component\Sitemap\Site\View\Index;

use Joomla\CMS\MVC\View\AbstractView;
use Joomla\Component\Sitemap\Site\Model\IndexModel;
use Joomla\Component\Sitemap\Site\View\XmlResponseTrait;

\defined('_JEXEC') or die;

/**
 * /sitemap.xml
 */
final class XmlView extends AbstractView
{
    use XmlResponseTrait;

    public function display($tpl = null)
    {
        /** @var IndexModel $model */
        $model = $this->getModel();

        $this->respond($model->getDocument(), $model->getService()->getCache());
    }
}
