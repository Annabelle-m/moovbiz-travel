<?php

namespace App\Security\Command;

use App\Security\Repository\RefreshTokenRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/** À planifier (cron, 1 fois par jour) : minimisation des données (RGPD) + table légère. */
#[AsCommand(name: 'app:auth:purge-tokens', description: 'Supprime les refresh tokens expirés ou révoqués depuis plus de 30 jours.')]
final class PurgeRefreshTokensCommand extends Command
{
    public function __construct(private RefreshTokenRepository $repo)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $now = new \DateTimeImmutable();
        $count = $this->repo->purge($now, $now->modify('-30 days'));
        $io->success(sprintf('%d refresh token(s) supprimé(s).', $count));

        return Command::SUCCESS;
    }
}
