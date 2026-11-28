<?php
namespace HexaGen\Core\Database\Relations;

use HexaGen\Core\Database\Model;

/**
 * Relación "a través de" un modelo intermedio (eager loading con 2 consultas IN).
 *
 *   Country → Airline (airlines.country_id) → Flight (flights.airline_id)
 *   $this->hasManyThrough(Flight::class, Airline::class, 'country_id', 'airline_id');
 *
 * - firstKey:       columna del modelo intermedio que apunta al padre.
 * - secondKey:      columna del modelo final que apunta al intermedio.
 * - localKey:       clave del padre (por defecto id).
 * - secondLocalKey: clave del modelo intermedio (por defecto id).
 */
class HasManyThrough extends Relation
{
    public function __construct(
        Model $parent,
        string $relatedClass,
        protected string $throughClass,
        protected string $firstKey,
        protected string $secondKey,
        string $localKey = 'id',
        protected string $secondLocalKey = 'id',
    ) {
        parent::__construct($parent, $relatedClass, $secondKey, $localKey);
    }

    public function getRelationResults(array $models): array
    {
        $parentIds = array_values(array_unique(array_filter(
            array_map(fn($m) => $m->{$this->localKey} ?? null, $models),
            fn($v) => $v !== null
        )));
        if (empty($parentIds)) {
            return [];
        }

        $throughRows = $this->throughClass::query()->whereIn($this->firstKey, $parentIds)->get();
        if (empty($throughRows)) {
            return [];
        }

        // through id → parent id
        $throughToParent = [];
        foreach ($throughRows as $row) {
            $throughToParent[$row->{$this->secondLocalKey}] = $row->{$this->firstKey};
        }

        $results = $this->relatedClass::query()
            ->whereIn($this->secondKey, array_keys($throughToParent))
            ->get();

        foreach ($results as $result) {
            $result->__through_parent_id = $throughToParent[$result->{$this->secondKey}] ?? null;
        }

        return $results;
    }

    public function match(array $models, array $results, string $relationName): array
    {
        $grouped = [];
        foreach ($results as $result) {
            $grouped[$result->__through_parent_id][] = $result;
            unset($result->__through_parent_id);
        }

        foreach ($models as $model) {
            $model->{$relationName} = $this->pick($grouped[$model->{$this->localKey} ?? null] ?? []);
        }

        return $models;
    }

    /** HasManyThrough devuelve la lista; HasOneThrough el primer elemento. */
    protected function pick(array $items): mixed
    {
        return $items;
    }
}
