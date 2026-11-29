<?php
namespace Tests\Database;

require_once __DIR__ . '/Fixtures/RelationModels.php';

use HexaGen\Core\Database\Schema\Blueprint;
use Tests\Database\Fixtures\RDocument;

/**
 * Casts al guardar y $hidden al serializar.
 * ModelSerializationPostgresTest corre los mismos casos en PostgreSQL (columna JSONB).
 */
class ModelSerializationTest extends DatabaseTestCase
{
    protected array $tables = ['hg_r_documents'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->schema->create('hg_r_documents', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->json('meta')->nullable();
            $t->json('tags')->nullable();
            $t->text('secret')->nullable();
            $t->string('password')->nullable();
        });
    }

    public function test_create_codifica_casts_array_y_json(): void
    {
        $doc = RDocument::create(['title' => 'a', 'meta' => ['k' => 1], 'tags' => ['x', 'y']]);

        $row = $this->pdo->query('SELECT meta, tags FROM hg_r_documents WHERE id = ' . (int) $doc->id)->fetch();
        $this->assertSame(['k' => 1], json_decode($row['meta'], true));
        $this->assertSame(['x', 'y'], json_decode($row['tags'], true));

        $found = RDocument::find($doc->id);
        $this->assertSame(['k' => 1], $found->getAttribute('meta'));
        $this->assertSame(['k' => 1], $found->toArray()['meta']);
    }

    public function test_update_con_array_y_asignacion_directa(): void
    {
        $doc = RDocument::create(['title' => 'a']);
        $doc->update(['meta' => ['v' => 2]]);
        $this->assertSame(['v' => 2], RDocument::find($doc->id)->getAttribute('meta'));

        $found = RDocument::find($doc->id);
        $found->tags = ['z'];
        $found->save();
        $this->assertSame(['z'], RDocument::find($doc->id)->getAttribute('tags'));
    }

    public function test_encrypted_no_se_cifra_dos_veces_al_volver_a_guardar(): void
    {
        $doc = RDocument::create(['title' => 'a', 'secret' => 'shh']);
        $stored = $this->pdo->query('SELECT secret FROM hg_r_documents')->fetchColumn();
        $this->assertNotSame('shh', $stored);

        $found = RDocument::find($doc->id);
        $found->title = 'b';
        $found->save();

        $this->assertSame('shh', RDocument::find($doc->id)->getAttribute('secret'));
    }

    public function test_to_array_y_to_json_respetan_hidden(): void
    {
        $doc = RDocument::create(['title' => 'a', 'password' => 'HASH']);
        $found = RDocument::find($doc->id);

        $this->assertArrayNotHasKey('password', $found->toArray());
        $this->assertStringNotContainsString('HASH', $found->toJson());
        foreach (['casts', 'hidden', 'visible', 'appends', 'storedAttributes'] as $internal) {
            $this->assertArrayNotHasKey($internal, $found->toArray());
        }
    }

    public function test_json_responses_with_models_respect_hidden(): void
    {
        RDocument::create(['title' => 'a', 'password' => 'HASH', 'secret' => 'shh', 'meta' => ['k' => 1]]);
        $found = RDocument::find(1);

        // What a controller does with $this->json([...]): the model goes through json_encode().
        $responses = [
            'model'      => new \Symfony\Component\HttpFoundation\JsonResponse($found),
            'array'      => new \Symfony\Component\HttpFoundation\JsonResponse(['items' => RDocument::all()]),
            'collection' => new \Symfony\Component\HttpFoundation\JsonResponse(new \HexaGen\Core\Support\Collection([$found])),
            'paginator'  => RDocument::query()->paginate(10)->toJson(),
        ];

        foreach ($responses as $case => $response) {
            $body = $response->getContent();
            $this->assertStringNotContainsString('HASH', $body, $case);
            $this->assertStringNotContainsString('"hidden"', $body, $case);
            $this->assertStringContainsString('"shh"', $body, "{$case}: casts are applied");
            $this->assertStringContainsString('"meta":{"k":1}', $body, "{$case}: casts are applied");
        }
    }
}
