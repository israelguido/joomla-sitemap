<?php

/**
 * @package     pkg_sitemap
 * @copyright   (C) 2026 Feliz com Pouco
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;
use Joomla\Database\DatabaseInterface;
use Joomla\Filesystem\Folder;

/**
 * Script do pacote: valida requisitos, ativa o plugin na instalação e limpa o cache na desinstalação.
 */
return new class () implements InstallerScriptInterface {
    private const MIN_PHP    = '8.3.0';
    private const MIN_JOOMLA = '6.0.0';

    public function install(InstallerAdapter $adapter): bool
    {
        return true;
    }

    public function update(InstallerAdapter $adapter): bool
    {
        return true;
    }

    public function uninstall(InstallerAdapter $adapter): bool
    {
        $dir = JPATH_ROOT . '/cache/com_sitemap';

        if (is_dir($dir)) {
            Folder::delete($dir);
        }

        return true;
    }

    public function preflight(string $type, InstallerAdapter $adapter): bool
    {
        if ($type === 'uninstall') {
            return true;
        }

        if (version_compare(PHP_VERSION, self::MIN_PHP, '<') || version_compare(JVERSION, self::MIN_JOOMLA, '<')) {
            Factory::getApplication()->enqueueMessage(
                \sprintf('pkg_sitemap requer PHP %s+ e Joomla %s+.', self::MIN_PHP, self::MIN_JOOMLA),
                'error'
            );

            return false;
        }

        return true;
    }

    /**
     * Sem o plugin ativo /sitemap.xml não é roteado na raiz: ativa na primeira instalação.
     */
    public function postflight(string $type, InstallerAdapter $adapter): bool
    {
        if ($type !== 'install' && $type !== 'discover_install') {
            return true;
        }

        $db    = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->update($db->quoteName('#__extensions'))
            ->set($db->quoteName('enabled') . ' = 1')
            ->where($db->quoteName('type') . ' = ' . $db->quote('plugin'))
            ->where($db->quoteName('folder') . ' = ' . $db->quote('system'))
            ->where($db->quoteName('element') . ' = ' . $db->quote('sitemap'));

        $db->setQuery($query)->execute();

        return true;
    }
};
