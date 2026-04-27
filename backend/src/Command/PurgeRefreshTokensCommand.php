<?php

declare(strict_types=1);

namespace App\Command;

use App\Repository\RefreshTokenRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:tokens:purge',
    description: 'Removes expired refresh tokens.',
)]
final class PurgeRefreshTokensCommand extends Command
{
    public function __construct(private readonly RefreshTokenRepository $repository)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $deleted = $this->repository->purgeExpired(new \DateTimeImmutable());
        $output->writeln(sprintf('<info>Removed %d expired refresh tokens.</info>', $deleted));

        return Command::SUCCESS;
    }
}
