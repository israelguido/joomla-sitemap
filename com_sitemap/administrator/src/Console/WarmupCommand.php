<?php

/**
 * @package     com_sitemap
 * @copyright   (C) 2026 Feliz com Pouco
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace IsraelGuido\Component\Sitemap\Administrator\Console;

use IsraelGuido\Component\Sitemap\Administrator\Service\SitemapService;
use Joomla\Console\Command\AbstractCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

\defined('_JEXEC') or die;

/**
 * php cli/joomla.php sitemap:warmup [--base-url=https://www.site.com.br] [--clear]
 *
 * Pré-gera índice e todas as fatias no cache em disco. Registrado pelo plg_system_sitemap.
 * Exemplo de cron (diário, 3h):
 *   0 3 * * * php /caminho/do/site/cli/joomla.php sitemap:warmup --base-url=https://www.felizcompouco.com.br
 */
final class WarmupCommand extends AbstractCommand
{
    protected static $defaultName = 'sitemap:warmup';

    protected function configure(): void
    {
        $this->setDescription('Pré-gera o cache do sitemap XML (índice e todas as páginas).');
        $this->addOption(
            'base-url',
            'b',
            InputOption::VALUE_REQUIRED,
            'URL pública do site (ex.: https://www.felizcompouco.com.br). Padrão: opção "URL base" do componente ou $live_site.'
        );
        $this->addOption('clear', 'c', InputOption::VALUE_NONE, 'Limpa todo o cache (e troca o ETag) antes de gerar.');
        $this->setHelp(
            "O CLI não tem host de requisição, então as URLs absolutas usam --base-url, a opção \"URL base\"\n"
            . "do componente ou o \$live_site do configuration.php, nesta ordem."
        );
    }

    protected function doExecute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Sitemap: warmup');

        try {
            $baseUrl = $input->getOption('base-url');
            $service = SitemapService::create(\is_string($baseUrl) && $baseUrl !== '' ? $baseUrl : null);
        } catch (\RuntimeException $e) {
            $io->error($e->getMessage());

            return 1;
        }

        if (!$service->getCache()->isEnabled()) {
            $io->warning('O cache em disco está desativado nas opções do componente: nada a pré-gerar.');

            return 0;
        }

        if ($input->getOption('clear')) {
            $io->writeln(\sprintf('Cache limpo: %d arquivo(s) removido(s).', $service->getCache()->clear()));
        }

        $io->writeln('URL base: ' . $service->getBaseUrl());

        $rows  = [];
        $start = microtime(true);
        $total = $service->warmup(static function (string $key, float $seconds) use (&$rows): void {
            $rows[] = [$key, number_format($seconds, 2, ',', '.') . ' s'];
        });

        $io->table(['Arquivo', 'Tempo'], $rows);
        $io->success(\sprintf(
            '%d arquivo(s) em cache em %s s. Índice: %s',
            $total,
            number_format(microtime(true) - $start, 2, ',', '.'),
            $service->indexUrl()
        ));

        return 0;
    }
}
