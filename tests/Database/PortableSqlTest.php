<?php
namespace Tests\Database;

use HexaGen\Core\Console\MakeSliceCommand;
use HexaGen\Core\Database\QueryBuilder;
use HexaGen\Core\Database\Schema\Blueprint;

/**
 * SQL que debe comportarse igual en todos los motores. PortableSqlPostgresTest
 * y PortableSqlMysqlTest corren los mismos casos.
 */
class PortableSqlTest extends DatabaseTestCase
{
    protected array $tables = ['hg_like_posts', 'hg_slice_items'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->schema->create('hg_like_posts', function (Blueprint $t) {
            $t->id();
            $t->string('title');
        });
        foreach (['Post uno', 'post dos', 'POST tres', 'Otro_1', 'Otro 2', 'Precio 50%'] as $title) {
            $this->posts()->insert(['title' => $title]);
        }
    }

    private function posts(): QueryBuilder
    {
        return new QueryBuilder($this->pdo, 'hg_like_posts');
    }

    private function titles(QueryBuilder $q): array
    {
        $titles = array_column($q->orderBy('id')->get(), 'title');
        return $titles;
    }

    public function test_where_like_no_distingue_mayusculas_por_defecto(): void
    {
        $this->assertSame(['Post uno', 'post dos', 'POST tres'], $this->titles($this->posts()->whereLike('title', 'post%')));
    }

    public function test_where_like_case_sensitive(): void
    {
        $this->assertSame(['post dos'], $this->titles($this->posts()->whereLike('title', 'post%', true)));
        $this->assertSame(['Post uno'], $this->titles($this->posts()->whereLike('title', 'P_st%', true)));
    }

    public function test_comodin_guion_bajo_y_literales_glob(): void
    {
        // '_' es comodín de un carácter; '*' y '?' son literales en todos los motores.
        $this->assertSame(['Otro_1', 'Otro 2'], $this->titles($this->posts()->whereLike('title', 'otro_%')));
        $this->assertSame([], $this->titles($this->posts()->whereLike('title', 'Otro*', true)));
        $this->assertSame(['Precio 50%'], $this->titles($this->posts()->whereLike('title', 'Precio%', true)));
    }

    public function test_where_not_like_y_or_where_like(): void
    {
        $this->assertSame(['Otro_1', 'Otro 2', 'Precio 50%'], $this->titles($this->posts()->whereNotLike('title', 'post%')));
        $this->assertSame(
            ['post dos', 'Precio 50%'],
            $this->titles($this->posts()->whereLike('title', 'post d%')->orWhereLike('title', 'precio%'))
        );
    }

    public function test_make_slice_crea_la_tabla_en_el_motor_configurado(): void
    {
        $this->assertTrue(MakeSliceCommand::createTable($this->pdo, 'hg_slice_items'));
        $this->assertFalse(MakeSliceCommand::createTable($this->pdo, 'hg_slice_items'), 'no la recrea');

        (new QueryBuilder($this->pdo, 'hg_slice_items'))->insert(['name' => 'a', 'created_at' => '2026-11-28 10:00:00']);
        (new QueryBuilder($this->pdo, 'hg_slice_items'))->insert(['name' => 'b', 'created_at' => '2026-11-28 10:00:01']);

        $rows = (new QueryBuilder($this->pdo, 'hg_slice_items'))->orderBy('id')->get();
        $this->assertSame([1, 2], array_map('intval', array_column($rows, 'id')), 'id autoincremental');
    }
}
