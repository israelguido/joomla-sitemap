<?php

/**
 * @package     plg_system_sitemap
 * @copyright   (C) 2026 Feliz com Pouco
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

\defined('_JEXEC') or die;

use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use IsraelGuido\Plugin\System\Sitemap\Extension\Sitemap;

return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->set(
            PluginInterface::class,
            static function (Container $container): Sitemap {
                $plugin = new Sitemap((array) PluginHelper::getPlugin('system', 'sitemap'));
                $plugin->setApplication(Factory::getApplication());

                return $plugin;
            }
        );
    }
};
