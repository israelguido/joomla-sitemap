<?php

/**
 * @package     plg_system_sitemap
 * @copyright   (C) 2026 Feliz com Pouco
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace IsraelGuido\Plugin\System\Sitemap\Extension;

use Joomla\Application\ApplicationEvents;
use Joomla\Application\Event\ApplicationEvent;
use Joomla\CMS\Application\ConsoleApplication;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Event\Model\AfterChangeStateEvent;
use Joomla\CMS\Event\Model\AfterDeleteEvent;
use Joomla\CMS\Event\Model\AfterSaveEvent;
use Joomla\CMS\Factory;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Router\Router;
use Joomla\CMS\Router\SiteRouter;
use IsraelGuido\Component\Sitemap\Administrator\Console\WarmupCommand;
use IsraelGuido\Component\Sitemap\Administrator\Service\SitemapService;
use IsraelGuido\Component\Sitemap\Site\Service\SitemapRoute;
use Joomla\Event\Event;
use Joomla\Event\SubscriberInterface;

\defined('_JEXEC') or die;

/**
 * Companion do com_sitemap:
 * - reconhece /sitemap.xml e /sitemap-{fonte}-{página}.xml na raiz do site (sem item de menu);
 * - invalida o cache da fatia afetada ao salvar, mudar estado ou excluir artigos/categorias;
 * - registra o comando CLI sitemap:warmup.
 */
final class Sitemap extends CMSPlugin implements SubscriberInterface
{
    /** Contextos que podem mudar o sitemap; os demais são ignorados sem tocar no banco. */
    private const CONTEXTS = ['com_content.article', 'com_content.form', 'com_categories.category'];

    public static function getSubscribedEvents(): array
    {
        return [
            'onAfterInitialise'               => 'onAfterInitialise',
            'onContentAfterSave'              => 'onContentAfterSave',
            'onContentChangeState'            => 'onContentChangeState',
            'onContentAfterDelete'            => 'onContentAfterDelete',
            ApplicationEvents::BEFORE_EXECUTE => 'registerCommands',
        ];
    }

    /**
     * Anexa a regra de parse das URLs do sitemap ao SiteRouter (só no frontend).
     */
    public function onAfterInitialise(Event $event): void
    {
        $app = $this->getApplication();

        if (!$app->isClient('site') || !$this->componentEnabled()) {
            return;
        }

        Factory::getContainer()->get(SiteRouter::class)->attachParseRule([SitemapRoute::class, 'parse'], Router::PROCESS_BEFORE);
    }

    public function onContentAfterSave(AfterSaveEvent $event): void
    {
        $item = $event->getItem();

        $this->invalidate($event->getContext(), [(int) ($item->id ?? 0)], $item);
    }

    public function onContentChangeState(AfterChangeStateEvent $event): void
    {
        $this->invalidate($event->getContext(), $event->getPks());
    }

    public function onContentAfterDelete(AfterDeleteEvent $event): void
    {
        $item = $event->getItem();

        $this->invalidate($event->getContext(), [(int) ($item->id ?? 0)], $item);
    }

    /**
     * Registra sitemap:warmup no CLI do Joomla (ConsoleApplication carrega plugins do grupo system).
     */
    public function registerCommands(ApplicationEvent $event): void
    {
        $app = $event->getApplication();

        if ($app instanceof ConsoleApplication && $this->componentEnabled()) {
            $app->addCommand(new WarmupCommand());
        }
    }

    /**
     * Invalida só o índice e as páginas afetadas. Erro aqui nunca deve impedir o salvamento do conteúdo.
     *
     * @param   int[]  $ids
     */
    private function invalidate(string $context, array $ids, ?object $item = null): void
    {
        if (!\in_array($context, self::CONTEXTS, true) || !$this->componentEnabled()) {
            return;
        }

        // Categorias de outros componentes (contatos, banners...) não entram no sitemap.
        if ($context === 'com_categories.category' && isset($item->extension) && $item->extension !== 'com_content') {
            return;
        }

        try {
            SitemapService::create()->invalidate($context, $ids);
        } catch (\Throwable $e) {
            Log::add('plg_system_sitemap: falha ao invalidar o cache do sitemap: ' . $e->getMessage(), Log::WARNING, 'sitemap');
        }
    }

    private function componentEnabled(): bool
    {
        return ComponentHelper::isEnabled('com_sitemap');
    }
}
