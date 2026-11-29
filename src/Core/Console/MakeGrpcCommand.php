<?php
namespace HexaGen\Core\Console;

use HexaGen\Core\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * php hexaphp make:grpc Flights
 *
 * Creates, inside the slice:
 *   Proto/flights.proto                  the service contract
 *   Controller/FlightsGrpcController.php typed handler for Connect, gRPC-Web and gRPC
 * and runs protoc (when installed) to generate the message classes in generated/.
 */
class MakeGrpcCommand extends Command
{
    protected function configure(): void
    {
        $this->setName('make:grpc')
             ->setDescription('Generates a .proto contract and a typed RPC service for a slice (Connect, gRPC-Web, gRPC).')
             ->addArgument('slice', InputArgument::REQUIRED, 'The slice name (e.g. Flights)')
             ->addOption('service', null, InputOption::VALUE_REQUIRED, 'Service name (default: <Model>Service, e.g. FlightService)')
             ->addOption('no-protoc', null, InputOption::VALUE_NONE, 'Do not run protoc, only print the command');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io    = new SymfonyStyle($input, $output);
        $slice = ucfirst((string) $input->getArgument('slice'));
        if (!preg_match('/^[A-Z][A-Za-z0-9]*$/', $slice)) {
            $io->error('The slice name must be letters and digits, starting with a letter (e.g. Flights).');
            return Command::FAILURE;
        }

        $model   = MakeSliceCommand::singular($slice);
        $service = (string) ($input->getOption('service') ?: "{$model}Service");
        if (!preg_match('/^[A-Z][A-Za-z0-9]*$/', $service)) {
            $io->error('The service name must be letters and digits, starting with a capital letter.');
            return Command::FAILURE;
        }
        $package = strtolower($slice);

        $base      = Application::basePath();
        $sliceDir  = "{$base}/src/Slices/{$slice}";
        $protoFile = "{$sliceDir}/Proto/{$package}.proto";
        $ctrlFile  = "{$sliceDir}/Controller/{$slice}GrpcController.php";

        foreach ([$protoFile, $ctrlFile] as $file) {
            if (file_exists($file)) {
                $io->error('Already exists: ' . self::relative($base, $file));
                return Command::FAILURE;
            }
        }

        $hasModel = is_file("{$sliceDir}/Domain/{$model}.php");

        foreach ([dirname($protoFile), dirname($ctrlFile)] as $dir) {
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
        }
        file_put_contents($protoFile, self::proto($slice, $package, $service, $model));
        file_put_contents($ctrlFile, self::controller($slice, $package, $model, $hasModel));

        $io->success([
            'Created ' . self::relative($base, $protoFile),
            'Created ' . self::relative($base, $ctrlFile),
        ]);

        $this->generateMessages($io, $input, $base, $protoFile);
        $this->checkSetup($io, $base);

        $path = "/{$package}.{$service}/Get{$model}";
        $io->section('Try it');
        $io->text([
            'Set <info>GRPC_ENABLED=true</info> in .env, start the server and call it with Connect:',
            '',
            "  curl -X POST http://localhost:8000{$path} \\",
            "    -H 'Content-Type: application/json' -H 'Connect-Protocol-Version: 1' \\",
            "    -d '{\"id\": 1}'",
            '',
            'Docs: https://rbaezc.github.io/hexagenphp_framework/features/grpc',
        ]);

        return Command::SUCCESS;
    }

    private function generateMessages(SymfonyStyle $io, InputInterface $input, string $base, string $protoFile): void
    {
        $protoDir = self::relative($base, dirname($protoFile));
        $command  = sprintf('protoc --proto_path=%s --php_out=generated %s', $protoDir, basename($protoFile));

        $protoc = $input->getOption('no-protoc') ? null : self::findProtoc();
        if ($protoc === null) {
            $io->note([
                'Generate the message classes with protoc (https://protobuf.dev/installation/):',
                "  mkdir -p generated && {$command}",
                'Run it again whenever you change the .proto file.',
            ]);
            return;
        }

        if (!is_dir("{$base}/generated")) {
            mkdir("{$base}/generated", 0755, true);
        }
        $cmd = sprintf(
            'cd %s && %s --proto_path=%s --php_out=generated %s 2>&1',
            escapeshellarg($base),
            escapeshellarg($protoc),
            escapeshellarg($protoDir),
            escapeshellarg(basename($protoFile)),
        );
        exec($cmd, $lines, $code);

        if ($code === 0) {
            $io->text('<info>protoc</info> generated the message classes in <comment>generated/Proto/</comment>.');
        } else {
            $io->warning(array_merge(['protoc failed:'], $lines, ['Fix the .proto file and run: ' . $command]));
        }
    }

    private function checkSetup(SymfonyStyle $io, string $base): void
    {
        $missing = [];

        if (!class_exists('Google\\Protobuf\\Internal\\Message')) {
            $missing[] = 'Install the protobuf runtime:  composer require google/protobuf';
        }

        $composer = json_decode((string) @file_get_contents("{$base}/composer.json"), true) ?: [];
        if (!isset($composer['autoload']['psr-4']['Proto\\'])) {
            $missing[] = 'Autoload the generated classes: add "Proto\\\\": "generated/Proto/" to autoload.psr-4 in composer.json, then run composer dump-autoload';
        }

        if ($missing) {
            $io->warning($missing);
        }
    }

    private static function findProtoc(): ?string
    {
        $finder = DIRECTORY_SEPARATOR === '\\' ? 'where protoc 2>NUL' : 'command -v protoc 2>/dev/null';
        $path = trim((string) @shell_exec($finder));
        $path = $path === '' ? '' : strtok($path, "\r\n");

        return $path !== '' && is_file($path) ? $path : null;
    }

    private static function relative(string $base, string $path): string
    {
        $path = str_replace('\\', '/', $path);
        $base = rtrim(str_replace('\\', '/', $base), '/') . '/';
        return str_starts_with($path, $base) ? substr($path, strlen($base)) : $path;
    }

    // ── Templates ────────────────────────────────────────────────────────────

    private static function proto(string $slice, string $package, string $service, string $model): string
    {
        // Escaped for a .proto string literal: "Proto\\Flights"
        $namespace = 'Proto\\\\' . $slice;

        return strtr(<<<'PROTO'
syntax = "proto3";

// Served at /{package}.{service}/<Method> over Connect, gRPC-Web and gRPC.
// After editing this file, regenerate the PHP classes:
//   protoc --proto_path=src/Slices/{Slice}/Proto --php_out=generated {package}.proto
package {package};

option php_namespace = "{namespace}";
option php_metadata_namespace = "{namespace}\\Metadata";

service {service} {
  rpc Get{Model} (Get{Model}Request) returns ({Model}Reply);
}

message Get{Model}Request {
  int64 id = 1;
}

message {Model}Reply {
  int64 id = 1;
  string name = 2;
}

PROTO, [
            '{package}'   => $package,
            '{service}'   => $service,
            '{Model}'     => $model,
            '{Slice}'     => $slice,
            '{namespace}' => $namespace,
        ]);
    }

    private static function controller(string $slice, string $package, string $model, bool $hasModel): string
    {
        $ns = 'Proto\\' . $slice;

        $body = $hasModel
            ? <<<'PHP'
        $item = {Model}::find($request->getId());
        if ($item === null) {
            throw new RpcException(Code::NotFound, '{Model} not found');
        }

        return new {Model}Reply(['id' => $item->id, 'name' => (string) $item->name]);
PHP
            : <<<'PHP'
        if ($request->getId() <= 0) {
            throw new RpcException(Code::InvalidArgument, 'id must be positive');
        }

        return new {Model}Reply(['id' => $request->getId(), 'name' => '{Model} ' . $request->getId()]);
PHP;

        $modelUse = $hasModel ? "use HexaGen\\Slices\\{Slice}\\Domain\\{Model};\n" : '';

        return strtr(<<<'PHP'
<?php
namespace HexaGen\Slices\{Slice}\Controller;

use HexaGen\Core\Rpc\Code;
use HexaGen\Core\Rpc\RpcException;
{modelUse}use {ns}\Get{Model}Request;
use {ns}\{Model}Reply;
use Symfony\Component\HttpFoundation\Request;

/**
 * RPC service for the {Slice} slice, defined in ../Proto/{package}.proto.
 * Answers Connect, gRPC-Web and gRPC at /{package}.<Service>/<Method>.
 *
 * Each method takes the request message (and, optionally, the HTTP Request)
 * and returns the reply message. Throw RpcException for errors the client
 * should see; any other exception is reported and answered as "internal".
 */
class {Slice}GrpcController
{
    public function Get{Model}(Get{Model}Request $request, Request $http): {Model}Reply
    {
{body}
    }
}

PHP, [
            '{body}'     => strtr($body, ['{Model}' => $model]),
            '{modelUse}' => strtr($modelUse, ['{Slice}' => $slice, '{Model}' => $model]),
            '{ns}'       => $ns,
            '{Slice}'    => $slice,
            '{Model}'    => $model,
            '{package}'  => $package,
        ]);
    }
}
