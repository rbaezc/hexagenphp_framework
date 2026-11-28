<?php
namespace HexaGen\Core\Database\Relations;

use HexaGen\Core\Database\Model;

/**
 * Inversa polimórfica: carga el "dueño" según {name}_type / {name}_id.
 * Hace una consulta IN por cada tipo distinto presente en los modelos.
 *
 * Solo se cargan tipos que sean subclases de Model, para que un valor
 * manipulado en la columna _type no pueda instanciar clases arbitrarias.
 */
class MorphTo extends Relation
{
    public function __construct(
        Model $parent,
        protected string $morphType,
        protected string $morphId,
        string $ownerKey = 'id',
    ) {
        parent::__construct($parent, Model::class, $morphId, $ownerKey);
    }

    public function getRelationResults(array $models): array
    {
        $idsByType = [];
        foreach ($models as $model) {
            $type = $model->{$this->morphType} ?? null;
            $id   = $model->{$this->morphId} ?? null;
            if ($type !== null && $id !== null) {
                $idsByType[$type][$id] = true;
            }
        }

        $results = [];
        foreach ($idsByType as $type => $ids) {
            if (!is_string($type) || !class_exists($type) || !is_subclass_of($type, Model::class)) {
                continue;
            }
            foreach ($type::query()->whereIn($this->localKey, array_keys($ids))->get() as $owner) {
                $results[] = $owner;
            }
        }

        return $results;
    }

    public function match(array $models, array $results, string $relationName): array
    {
        $map = [];
        foreach ($results as $owner) {
            $map[get_class($owner)][$owner->{$this->localKey}] = $owner;
        }

        foreach ($models as $model) {
            $type = $model->{$this->morphType} ?? null;
            $id   = $model->{$this->morphId} ?? null;
            $model->{$relationName} = ($type !== null && $id !== null) ? ($map[$type][$id] ?? null) : null;
        }

        return $models;
    }
}
