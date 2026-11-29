<?php
namespace HexaGen\Core\Console;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

class StartServerCommand extends Command
{
    protected function configure(): void
    {
        $this
            ->setName('server:start')
            ->setDescription('Starts FrankenPHP in worker mode.')
            ->addOption('host', null, InputOption::VALUE_OPTIONAL, 'The host to listen on.', '127.0.0.1')
            ->addOption('port', 'p', InputOption::VALUE_OPTIONAL, 'The port to listen on.', '8080')
            ->addOption('no-watch', null, InputOption::VALUE_NONE, 'Disable hot reloading (watch mode).');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        
        $host = $input->getOption('host');
        $port = $input->getOption('port');
        $noWatch = $input->getOption('no-watch');
        
        $isWindows = PHP_OS_FAMILY === 'Windows';
        $binName = $isWindows ? 'frankenphp.exe' : 'frankenphp';
        
        $projectDir = \HexaGen\Core\Application::basePath();
        $frankenphpBin = $projectDir . DIRECTORY_SEPARATOR . $binName;

        // 1. Check if bin exists in project root
        if (!file_exists($frankenphpBin)) {
            // 2. Check if bin exists globally in system PATH
            $checkCmd = $isWindows ? 'where frankenphp' : 'which frankenphp';
            @exec($checkCmd, $outputLines, $returnCode);
            
            if ($returnCode === 0 && !empty($outputLines)) {
                // Found globally!
                $frankenphpBin = trim($outputLines[0]);
            } else {
                // Not found. Offer automatic download!
                $io->warning('The FrankenPHP executable was not found in the project or in your PATH.');
                $confirm = $io->confirm('Download the official FrankenPHP build for your platform now?', true);
                
                if ($confirm) {
                    $io->info('Downloading and installing FrankenPHP...');
                    if ($isWindows) {
                        $installCmd = 'powershell -Command "$env:FRANKENPHP_INSTALL = \'' . $projectDir . '\'; irm https://frankenphp.dev/install.ps1 | iex"';
                    } else {
                        $installCmd = 'cd ' . escapeshellarg($projectDir) . ' && curl -L https://frankenphp.dev/install.sh | sh';
                    }
                    
                    $io->text("Running the official install script...");
                    passthru($installCmd, $installExitCode);
                    
                    if ($installExitCode === 0 && file_exists($frankenphpBin)) {
                        $io->success('FrankenPHP was downloaded and set up.');
                    } else {
                        $io->error('The download failed or the file could not be saved. You can download it manually from https://frankenphp.dev');
                        return Command::FAILURE;
                    }
                } else {
                    $io->error('FrankenPHP is required to run the server in worker mode. Aborting.');
                    return Command::FAILURE;
                }
            }
        }

        $io->title('HexaGen PHP Framework - Servidor de Desarrollo');
        $io->text("Starting FrankenPHP in worker mode...");
        $io->text("Host: <info>http://$host:$port</info>");
        $io->text("Worker Script: <info>public/index.php</info>");
        $io->text("Hot-Reloading (Watch): " . ($noWatch ? '<comment>Off</comment>' : '<info>On (watching .php and .env changes)</info>'));
        $io->newLine();

        $listen = "$host:$port";
        $root = "public";
        $worker = "public/index.php";

        // Build command array
        $cmd = [
            escapeshellarg($frankenphpBin),
            'php-server',
            '--listen', escapeshellarg($listen),
            '--root', escapeshellarg($root),
            '--worker', escapeshellarg($worker),
        ];

        if (!$noWatch) {
            $cmd[] = '--watch';
        }

        $commandString = implode(' ', $cmd);
        $io->note("Ejecutando: $commandString");

        chdir($projectDir);
        
        // Execute blocking server process
        passthru($commandString, $exitCode);

        return $exitCode;
    }
}
