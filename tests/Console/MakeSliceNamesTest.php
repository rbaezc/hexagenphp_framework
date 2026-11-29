<?php
namespace Tests\Console;

use HexaGen\Core\Console\MakeSliceCommand;
use HexaGen\Core\Database\Model;
use PHPUnit\Framework\TestCase;

final class MakeSliceNamesTest extends TestCase
{
    public static function names(): array
    {
        // slice name => [model, table]
        return [
            'Flights'    => ['Flights', 'Flight', 'flights'],
            'Hotels'     => ['Hotels', 'Hotel', 'hotels'],
            'Services'   => ['Services', 'Service', 'services'],
            'Categories' => ['Categories', 'Category', 'categorys'],
            'Boxes'      => ['Boxes', 'Box', 'boxes'],
            'Classes'    => ['Classes', 'Class', 'classes'],
            'Matches'    => ['Matches', 'Match', 'matches'],
            'Status'     => ['Status', 'Status', 'statuses'],
            'Inventory'  => ['Inventory', 'Inventory', 'inventorys'],
            'Keys'       => ['Keys', 'Key', 'keys'],
            'OrderItems' => ['OrderItems', 'OrderItem', 'order_items'],
        ];
    }

    /** @dataProvider names */
    public function test_slice_table_matches_the_generated_model(string $slice, string $model, string $table): void
    {
        $this->assertSame($model, MakeSliceCommand::singular($slice));
        $this->assertSame($table, Model::tableNameFor($model));
    }
}
