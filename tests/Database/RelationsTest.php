<?php
namespace Tests\Database;

require_once __DIR__ . '/Fixtures/RelationModels.php';

use HexaGen\Core\Database\Schema\Blueprint;
use Tests\Database\Fixtures\{RAirline, RComment, RCountry, RFlight, RPassenger, RProfile};

/**
 * Eager loading (with()) de todas las relaciones del ORM.
 * RelationsPostgresTest corre los mismos casos en PostgreSQL.
 */
class RelationsTest extends DatabaseTestCase
{
    protected array $tables = [
        'hg_r_airline_passenger', 'hg_r_comments', 'hg_r_profiles', 'hg_r_flights',
        'hg_r_passengers', 'hg_r_airlines', 'hg_r_countries',
    ];

    private RCountry $country;
    private RAirline $airline;
    private RAirline $other;

    protected function setUp(): void
    {
        parent::setUp();

        $s = $this->schema;
        $s->create('hg_r_countries', fn(Blueprint $t) => [$t->id(), $t->string('name')]);
        $s->create('hg_r_airlines', fn(Blueprint $t) => [$t->id(), $t->unsignedBigInteger('country_id'), $t->string('name')]);
        $s->create('hg_r_flights', fn(Blueprint $t) => [$t->id(), $t->unsignedBigInteger('airline_id'), $t->string('code')]);
        $s->create('hg_r_profiles', fn(Blueprint $t) => [$t->id(), $t->unsignedBigInteger('airline_id'), $t->string('motto')]);
        $s->create('hg_r_passengers', fn(Blueprint $t) => [$t->id(), $t->string('name')]);
        $s->create('hg_r_airline_passenger', function (Blueprint $t) {
            $t->unsignedBigInteger('airline_id');
            $t->unsignedBigInteger('passenger_id');
            $t->primary(['airline_id', 'passenger_id']);
        });
        $s->create('hg_r_comments', fn(Blueprint $t) => [
            $t->id(), $t->string('commentable_type'), $t->unsignedBigInteger('commentable_id'), $t->string('body'),
        ]);

        $this->country = RCountry::create(['name' => 'México']);
        $empty         = RCountry::create(['name' => 'Vacío']);
        $this->airline = RAirline::create(['country_id' => $this->country->id, 'name' => 'Aero']);
        $this->other   = RAirline::create(['country_id' => $empty->id, 'name' => 'Sin vuelos']);

        RFlight::create(['airline_id' => $this->airline->id, 'code' => 'AE1']);
        RFlight::create(['airline_id' => $this->airline->id, 'code' => 'AE2']);
        RProfile::create(['airline_id' => $this->airline->id, 'motto' => 'Volamos']);
    }

    public function test_has_many_y_belongs_to(): void
    {
        $airlines = RAirline::query()->with('flights')->orderBy('id')->get();
        $this->assertCount(2, $airlines[0]->flights);
        $this->assertSame([], $airlines[1]->flights);

        $flight = RFlight::query()->with('airline')->first();
        $this->assertSame($this->airline->id, $flight->airline->id);
    }

    public function test_has_one(): void
    {
        $airlines = RAirline::query()->with('profile')->orderBy('id')->get();
        $this->assertSame('Volamos', $airlines[0]->profile->motto);
        $this->assertNull($airlines[1]->profile);
    }

    public function test_belongs_to_many_usa_la_clave_primaria_del_padre(): void
    {
        $ana = RPassenger::create(['name' => 'Ana']);
        $bo  = RPassenger::create(['name' => 'Bo']);
        $rel = $this->airline->passengers();
        $rel->attach($this->airline->id, $ana->id);
        $rel->attach($this->airline->id, $bo->id);
        $rel->attach($this->airline->id, $bo->id); // duplicado: insert ignore

        $airlines = RAirline::query()->with('passengers')->orderBy('id')->get();
        $names = array_map(fn($p) => $p->name, $airlines[0]->passengers);
        sort($names);
        $this->assertSame(['Ana', 'Bo'], $names);
        $this->assertSame([], $airlines[1]->passengers);
        $this->assertObjectNotHasProperty('__pivot_parent_id', $airlines[0]->passengers[0]);

        $rel->detach($this->airline->id, $ana->id);
        $airline = RAirline::query()->with('passengers')->where('id', $this->airline->id)->first();
        $this->assertCount(1, $airline->passengers);
    }

    public function test_has_many_through_y_has_one_through(): void
    {
        $countries = RCountry::query()->with(['flights', 'firstFlight'])->orderBy('id')->get();

        $codes = array_map(fn($f) => $f->code, $countries[0]->flights);
        sort($codes);
        $this->assertSame(['AE1', 'AE2'], $codes);
        $this->assertInstanceOf(RFlight::class, $countries[0]->firstFlight);
        $this->assertSame([], $countries[1]->flights);
        $this->assertNull($countries[1]->firstFlight);
    }

    public function test_morph_many_morph_one_y_morph_to(): void
    {
        $flight = RFlight::query()->first();
        RComment::create(['commentable_type' => RAirline::class, 'commentable_id' => $this->airline->id, 'body' => 'a1']);
        RComment::create(['commentable_type' => RAirline::class, 'commentable_id' => $this->airline->id, 'body' => 'a2']);
        // Mismo id numérico pero otro tipo: no debe mezclarse.
        RComment::create(['commentable_type' => RFlight::class, 'commentable_id' => $flight->id, 'body' => 'f1']);
        // Tipo manipulado: no es un Model, no se instancia.
        RComment::create(['commentable_type' => \ArrayObject::class, 'commentable_id' => 1, 'body' => 'x']);

        $airlines = RAirline::query()->with(['comments', 'lastComment'])->orderBy('id')->get();
        $this->assertCount(2, $airlines[0]->comments);
        $this->assertInstanceOf(RComment::class, $airlines[0]->lastComment);
        $this->assertSame([], $airlines[1]->comments);
        $this->assertNull($airlines[1]->lastComment);

        $comments = RComment::query()->with('commentable')->orderBy('id')->get();
        $this->assertInstanceOf(RAirline::class, $comments[0]->commentable);
        $this->assertSame($this->airline->id, $comments[0]->commentable->id);
        $this->assertInstanceOf(RFlight::class, $comments[2]->commentable);
        $this->assertNull($comments[3]->commentable);
    }
}
