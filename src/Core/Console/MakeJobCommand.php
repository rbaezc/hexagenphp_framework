<?php
namespace HexaGen\Core\Console;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

class MakeJobCommand extends Command
{
    protected function configure(): void
    {
        $this->setName('make:job')
             ->setDescription('Generates a queue job.')
             ->addArgument('name', InputArgument::REQUIRED, 'Job name (e.g. SendEmailJob)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io   = new SymfonyStyle($input, $output);
        $name = ucfirst($input->getArgument('name'));
        $dir  = \HexaGen\Core\Application::basePath() . '/src/Jobs';
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        $file = "$dir/$name.php";
        if (file_exists($file)) { $io->error("$name already exists."); return Command::FAILURE; }

        file_put_contents($file, <<<PHP
        <?php
        namespace HexaGen\Jobs;

        use HexaGen\Core\Queue\Job;

        class {$name} extends Job
        {
            public int \$tries   = 3;
            public int \$timeout = 60;

            public function __construct(
                // define the job properties here
            ) {}

            public function handle(): void
            {
                // job logic
            }

            public function failed(\Throwable \$e): void
            {
                // optional: handle permanent failure
            }
        }
        PHP);

        $io->success("Job creado: src/Jobs/$name.php");
        return Command::SUCCESS;
    }
}
