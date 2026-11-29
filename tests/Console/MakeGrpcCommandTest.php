<?php
namespace HexaGen\Slices\OrderItems\Controller {
    /** Service for the case-insensitive slice lookup test. */
    final class OrderItemsGrpcController
    {
        public function GetOrderItem(string $message): string
        {
            return $message;
        }
    }
}

namespace Tests\Console {

    use HexaGen\Core\Application;
    use HexaGen\Core\Console\MakeGrpcCommand;
    use HexaGen\Core\Rpc\ServiceInvoker;
    use PHPUnit\Framework\TestCase;
    use Symfony\Component\Console\Tester\CommandTester;

    final class MakeGrpcCommandTest extends TestCase
    {
        private string $app;

        protected function setUp(): void
        {
            $this->app = sys_get_temp_dir() . '/hexagen-make-grpc-' . bin2hex(random_bytes(4));
            mkdir($this->app . '/src/Slices', 0755, true);
            file_put_contents($this->app . '/composer.json', '{"autoload":{"psr-4":{"HexaGen\\\\":"src/"}}}');
            Application::setBasePath($this->app);
            // Wide output so long lines (the protoc command) are not wrapped on narrow CI consoles.
            putenv('COLUMNS=240');
        }

        protected function tearDown(): void
        {
            Application::setBasePath('');
            putenv('COLUMNS');
            $it = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($this->app, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::CHILD_FIRST,
            );
            foreach ($it as $file) {
                $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
            }
            rmdir($this->app);
        }

        private function make(array $input): CommandTester
        {
            $tester = new CommandTester(new MakeGrpcCommand());
            $tester->execute($input + ['--no-protoc' => true]);
            return $tester;
        }

        public function test_creates_the_proto_and_a_typed_controller(): void
        {
            $tester = $this->make(['slice' => 'Flights']);

            $this->assertSame(0, $tester->getStatusCode());

            $proto = file_get_contents($this->app . '/src/Slices/Flights/Proto/flights.proto');
            $this->assertStringContainsString('package flights;', $proto);
            $this->assertStringContainsString('option php_namespace = "Proto\\\\Flights";', $proto);
            $this->assertStringContainsString('service FlightService {', $proto);
            $this->assertStringContainsString('rpc GetFlight (GetFlightRequest) returns (FlightReply);', $proto);

            $controller = $this->app . '/src/Slices/Flights/Controller/FlightsGrpcController.php';
            $code = file_get_contents($controller);
            $this->assertStringContainsString('namespace HexaGen\\Slices\\Flights\\Controller;', $code);
            $this->assertStringContainsString('use Proto\\Flights\\GetFlightRequest;', $code);
            $this->assertStringContainsString('public function GetFlight(GetFlightRequest $request, Request $http): FlightReply', $code);
            $this->assertStringNotContainsString('Domain\\Flight;', $code, 'no model in this slice');
            $this->assertValidPhp($controller);

            $display = $tester->getDisplay();
            $this->assertStringContainsString('protoc --proto_path=src/Slices/Flights/Proto --php_out=generated flights.proto', $display);
            $this->assertStringContainsString('/flights.FlightService/GetFlight', $display);
            $this->assertStringContainsString('"Proto\\\\": "generated/Proto/"', $display, 'warns about the missing autoload entry');
        }

        public function test_uses_the_slice_model_when_there_is_one(): void
        {
            mkdir($this->app . '/src/Slices/Flights/Domain', 0755, true);
            file_put_contents($this->app . '/src/Slices/Flights/Domain/Flight.php', '<?php');

            $this->make(['slice' => 'Flights', '--service' => 'Schedule']);

            $code = file_get_contents($this->app . '/src/Slices/Flights/Controller/FlightsGrpcController.php');
            $this->assertStringContainsString('use HexaGen\\Slices\\Flights\\Domain\\Flight;', $code);
            $this->assertStringContainsString('Flight::find($request->getId())', $code);
            $this->assertStringContainsString("Code::NotFound, 'Flight not found'", $code);
            $this->assertStringContainsString('service Schedule {', file_get_contents($this->app . '/src/Slices/Flights/Proto/flights.proto'));
        }

        public function test_refuses_to_overwrite_and_rejects_bad_names(): void
        {
            $this->assertSame(0, $this->make(['slice' => 'Flights'])->getStatusCode());
            $this->assertSame(1, $this->make(['slice' => 'Flights'])->getStatusCode());
            $this->assertSame(1, $this->make(['slice' => 'Bad-Name'])->getStatusCode());
            $this->assertSame(1, $this->make(['slice' => 'Hotels', '--service' => 'bad name'])->getStatusCode());
        }

        public function test_multi_word_slices_keep_their_case_in_php(): void
        {
            $this->make(['slice' => 'OrderItems']);

            $proto = file_get_contents($this->app . '/src/Slices/OrderItems/Proto/orderitems.proto');
            $this->assertStringContainsString('package orderitems;', $proto);
            $this->assertStringContainsString('"Proto\\\\OrderItems"', $proto);
            $this->assertStringContainsString('service OrderItemService', $proto);
            $this->assertValidPhp($this->app . '/src/Slices/OrderItems/Controller/OrderItemsGrpcController.php');
        }

        public function test_lowercase_proto_package_finds_the_slice(): void
        {
            mkdir($this->app . '/src/Slices/OrderItems');

            [$instance, $method] = (new ServiceInvoker())->resolve('/orderitems.OrderItemService/GetOrderItem');

            $this->assertInstanceOf(\HexaGen\Slices\OrderItems\Controller\OrderItemsGrpcController::class, $instance);
            $this->assertSame('GetOrderItem', $method);
        }

        private function assertValidPhp(string $file): void
        {
            exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($file) . ' 2>&1', $out, $code);
            $this->assertSame(0, $code, implode("\n", $out));
        }
    }
}
