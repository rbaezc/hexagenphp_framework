<?php
namespace HexaGen\Core\Console;

use HexaGen\Core\Queue\Drivers\DatabaseQueue;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

class QueueInstallCommand extends Command
{
    protected function configure(): void
    {
        $this
            ->setName('queue:install')
            ->setDescription('Creates the jobs table in the database.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        (new DatabaseQueue())->createTable();
        $io->success('Jobs table created.');
        return Command::SUCCESS;
    }
}
