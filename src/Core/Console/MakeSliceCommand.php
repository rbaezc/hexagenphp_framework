<?php
namespace HexaGen\Core\Console;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

class MakeSliceCommand extends Command
{
    protected function configure(): void
    {
        $this
            ->setName('make:slice')
            ->setDescription('Generates the structure of a clean vertical slice.')
            ->addArgument('name', InputArgument::REQUIRED, 'The slice name (e.g. Flights)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $name = ucfirst($input->getArgument('name'));
        
        $modelName = self::singular($name);

        $projectDir = \HexaGen\Core\Application::basePath();
        $slicesDir = $projectDir . '/src/Slices/' . $name;

        if (is_dir($slicesDir)) {
            $io->error(sprintf('The slice "%s" already exists in %s', $name, $slicesDir));
            return Command::FAILURE;
        }

        $io->info(sprintf('Creating slice "%s" in %s...', $name, $slicesDir));

        // Create directory structure
        $folders = [
            $slicesDir,
            $slicesDir . '/Controller',
            $slicesDir . '/Domain',
        ];

        foreach ($folders as $folder) {
            if (!is_dir($folder)) {
                mkdir($folder, 0755, true);
            }
        }

        // 1. Controller Template
        $controllerContent = <<<PHP
<?php
namespace HexaGen\Slices\\{$name}\Controller;

use HexaGen\Core\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use HexaGen\Slices\\{$name}\Domain\\{$modelName};

class {$name}Controller extends AbstractController
{
    public function index(Request \$request): Response
    {
        return \$this->json([
            'message' => 'Hello from the {$name} vertical slice!',
            'items' => {$modelName}::all()
        ]);
    }
    
    public function create(Request \$request): Response
    {
        \$item = new {$modelName}();
        \$item->name = \$request->request->get('name', 'Sample item ' . rand(1, 100));
        \$item->created_at = date('Y-m-d H:i:s');
        \$item->save();
        
        return \$this->json([
            'success' => true,
            'message' => 'Record inserted with HexaORM into the {$name} table',
            'item' => \$item
        ], 201);
    }
}
PHP;
        file_put_contents($slicesDir . '/Controller/' . $name . 'Controller.php', $controllerContent);

        // 2. Domain/Model Template
        $modelContent = <<<PHP
<?php
namespace HexaGen\Slices\\{$name}\Domain;

use HexaGen\Core\Database\Model;

class {$modelName} extends Model
{
    // By default the table name follows the pluralization rules (e.g. flights, hotels)
    // protected static string \$table = 'custom_table';
    
    public ?int \$id = null;
    public ?string \$name = null;
    public ?string \$created_at = null;
}
PHP;
        file_put_contents($slicesDir . '/Domain/' . $modelName . '.php', $modelContent);

        // 3. Routes Template
        $routesContent = <<<PHP
<?php
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Routing\Route;
use HexaGen\Slices\\{$name}\Controller\\{$name}Controller;

return function (RouteCollection \$routes) {
    // GET /{$name} -> list
    \$routes->add('{$name}_index', new Route('/' . strtolower('{$name}'), [
        '_controller' => [{$name}Controller::class, 'index']
    ], [], [], '', [], ['GET']));

    // POST /{$name}/create -> create
    \$routes->add('{$name}_create', new Route('/' . strtolower('{$name}') . '/create', [
        '_controller' => [{$name}Controller::class, 'create']
    ], [], [], '', [], ['POST', 'GET'])); // GET supported for easy browser test
};
PHP;
        file_put_contents($slicesDir . '/Routes.php', $routesContent);

        // 4. Services Template
        $servicesContent = <<<PHP
<?php
use Symfony\Component\DependencyInjection\ContainerBuilder;

return function (ContainerBuilder \$container) {
    // Define slice-specific dependencies here
    // \$container->register(MySliceService::class, MySliceService::class);
};
PHP;
        file_put_contents($slicesDir . '/Services.php', $servicesContent);

        // 5. Automatic SQLite Table Creation (Developer Convenience)
        try {
            $dbConn = new \HexaGen\Core\Database\DatabaseConnection();
            $pdo = $dbConn->getPdo();

            // Same table name the generated model will look for
            $tableName = \HexaGen\Core\Database\Model::tableNameFor($modelName);

            // Validate identifier before using in DDL (only alphanumeric + underscore allowed)
            if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $tableName)) {
                $io->warning("Invalid table name '$tableName'. Skipping automatic table creation.");
            } elseif (self::createTable($pdo, $tableName)) {
                $driver = \HexaGen\Core\Database\Grammar::driver($pdo);
                $io->info("Database ($driver): created table '$tableName' for the slice.");
            }
        } catch (\Throwable $e) {
            $io->note('The table was not created automatically (' . $e->getMessage() . '). Create it with a migration.');
        }

        $io->success(sprintf('Vertical slice "%s" generated (model singularized as "%s").', $name, $modelName));
        return Command::SUCCESS;
    }

    /**
     * Basic English singular for the model name: Categories -> Category,
     * Boxes -> Box, Classes -> Class, Services -> Service, Flights -> Flight.
     */
    public static function singular(string $name): string
    {
        if (preg_match('/[^aeiou]ies$/i', $name)) {
            return substr($name, 0, -3) . 'y';
        }
        if (preg_match('/(ss|x|z|ch|sh)es$/i', $name)) {
            return substr($name, 0, -2);
        }
        if (preg_match('/[^su]s$/i', $name)) {
            return substr($name, 0, -1);
        }
        return $name;
    }

    /**
     * Creates the slice table with the Schema Builder (SQLite, MySQL/MariaDB or
     * PostgreSQL). Returns false if the table already existed.
     */
    public static function createTable(\PDO $pdo, string $tableName): bool
    {
        $schema = new \HexaGen\Core\Database\Schema\Schema($pdo);
        if ($schema->hasTable($tableName)) {
            return false;
        }
        $schema->create($tableName, function (\HexaGen\Core\Database\Schema\Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamp('created_at');
        });
        return true;
    }
}
