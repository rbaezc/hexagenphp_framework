<?php
namespace HexaGen\Core\Console;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

class MakeProviderCommand extends Command
{
    protected function configure(): void
    {
        $this->setName('make:provider')
             ->setDescription('Generates a ServiceProvider.')
             ->addArgument('name', InputArgument::REQUIRED, 'Provider name (e.g. AuthServiceProvider)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io   = new SymfonyStyle($input, $output);
        $name = ucfirst($input->getArgument('name'));
        $dir  = \HexaGen\Core\Application::basePath() . '/src/Providers';
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        $file = "$dir/$name.php";
        if (file_exists($file)) { $io->error("$name already exists."); return Command::FAILURE; }

        file_put_contents($file, <<<PHP
        <?php
        namespace HexaGen\Providers;

        use HexaGen\Core\Kernel;
        use HexaGen\Core\ServiceProvider;
        use Symfony\Component\DependencyInjection\ContainerBuilder;

        class {$name} extends ServiceProvider
        {
            public function register(): void
            {
                // Register services in the DI container
                // \$this->kernel->getContainer()->register(MyService::class)->setPublic(true);
            }

            public function boot(): void
            {
                // The container is compiled — you can resolve services here
            }

            public function middlewares(): array { return []; }
            public function commands(): array    { return []; }
        }
        PHP);

        $io->success("Provider creado: src/Providers/$name.php");
        return Command::SUCCESS;
    }
}
