<?php

/**
 * @package     com_sitemap
 * @copyright   (C) 2026 Feliz com Pouco
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace IsraelGuido\Component\Sitemap\Administrator\Extension;

use Joomla\CMS\Component\Router\RouterServiceInterface;
use Joomla\CMS\Component\Router\RouterServiceTrait;
use Joomla\CMS\Extension\BootableExtensionInterface;
use Joomla\CMS\Extension\MVCComponent;
use Psr\Container\ContainerInterface;

\defined('_JEXEC') or die;

/**
 * Classe do componente.
 *
 * MVCComponent já implementa MVCFactoryServiceInterface (o componente FORNECE a MVCFactory).
 * MVCFactoryAwareInterface é para objetos que RECEBEM a factory e tem assinatura incompatível de setMVCFactory(),
 * por isso não é implementada aqui.
 */
final class SitemapComponent extends MVCComponent implements BootableExtensionInterface, RouterServiceInterface
{
    use RouterServiceTrait;

    /**
     * Nada a inicializar: o serviço é montado sob demanda (SitemapService::create) para não pesar
     * em requisições que não usam o sitemap.
     */
    public function boot(ContainerInterface $container): void
    {
    }
}
