<?php
namespace Tests\Core;

use HexaGen\Core\Application;
use HexaGen\Core\Config;
use HexaGen\Core\Console\MakeControllerCommand;
use HexaGen\Core\Console\MakeModelCommand;
use HexaGen\Core\Kernel;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class BasePathProbeController
{
    public function index(): Response
    {
        return new Response('probe-ok');
    }
}

/**
 * The framework must work from vendor/: .env, config/, src/Slices/ and the
 * generators all resolve against the application root, not the framework's folder.
 */
final class ApplicationBasePathTest extends TestCase
{
    private string $app;

    protected function setUp(): void
    {
        $this->app = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'hg-app-' . bin2hex(random_bytes(4));
        mkdir($this->app . '/config', 0777, true);
        mkdir($this->app . '/src/Slices/Probe', 0777, true);

        file_put_contents($this->app . '/.env', "HG_BASEPATH_PROBE=from-app-env\n");
        file_put_contents($this->app . '/config/app.php', "<?php return ['name' => 'Probe App'];");
        file_put_contents($this->app . '/config/telemetry.php', "<?php return ['enabled' => false];");
        file_put_contents($this->app . '/src/Slices/Probe/Routes.php', <<<'PHP'
<?php
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Routing\Route;

return function (RouteCollection $routes) {
    $routes->add('probe', new Route('/probe', [
        '_controller' => [\Tests\Core\BasePathProbeController::class, 'index'],
    ], [], [], '', [], ['GET']));
};
PHP);

        Application::setBasePath($this->app);
        Config::flush();
    }

    protected function tearDown(): void
    {
        Application::setBasePath('');
        Config::flush();
        putenv('HG_BASEPATH_PROBE');
        unset($_ENV['HG_BASEPATH_PROBE'], $_SERVER['HG_BASEPATH_PROBE']);
        $this->removeDir($this->app);
    }

    public function test_defaults_to_the_root_composer_package(): void
    {
        Application::setBasePath('');

        $this->assertSame(realpath(dirname(__DIR__, 2)), Application::basePath());
        $this->assertSame(realpath(dirname(__DIR__, 2)), realpath(Application::frameworkPath()));
    }

    public function test_paths_resolve_against_the_base_path(): void
    {
        $this->assertSame($this->app, Application::basePath());
        $this->assertSame($this->app . DIRECTORY_SEPARATOR . 'config', Application::configPath());
        $this->assertSame($this->app . DIRECTORY_SEPARATOR . 'src/Slices', Application::slicesPath());
        $this->assertSame('Probe App', Config::get('app.name'));
    }

    public function test_kernel_loads_env_and_slices_from_the_app(): void
    {
        $kernel = new Kernel();
        $kernel->boot();

        $this->assertSame('from-app-env', getenv('HG_BASEPATH_PROBE'));

        $response = $kernel->handle(Request::create('/probe'));
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('probe-ok', $response->getContent());
    }

    public function test_generators_write_inside_the_app(): void
    {
        (new CommandTester(new MakeModelCommand()))->execute(['name' => 'Ticket']);
        $this->assertFileExists($this->app . '/src/Models/Ticket.php');

        (new CommandTester(new MakeControllerCommand()))->execute(['name' => 'TicketsController', '--slice' => 'Probe']);
        $file = $this->app . '/src/Slices/Probe/Controller/TicketsController.php';
        $this->assertFileExists($file);
        $this->assertStringContainsString('namespace HexaGen\Slices\Probe\Controller;', file_get_contents($file));
    }

    private function removeDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($items as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }
        rmdir($dir);
    }
}
