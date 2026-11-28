<?php
namespace HexaGen\Core\Database\Relations;

use HexaGen\Core\Database\Model;

/**
 * Relación polimórfica uno-a-muchos (eager loading con 1 consulta IN).
 *
 *   $this->morphMany(Comment::class, 'commentable');
 *   → comments.commentable_type = Post::class AND comments.commentable_id IN (...)
 */
class MorphMany extends Relation
{
    protected string $typeColumn;

    public function __construct(
        Model $parent,
        string $relatedClass,
        protected string $morphName,
        string $localKey = 'id',
    ) {
        $this->typeColumn = $morphName . '_type';
        parent::__construct($parent, $relatedClass, $morphName . '_id', $localKey);
    }

    public function getRelationResults(array $models): array
    {
        if (empty($models)) {
            return [];
        }

        $ids = array_values(array_unique(array_filter(
            array_map(fn($m) => $m->{$this->localKey} ?? null, $models),
            fn($v) => $v !== null
        )));
        if (empty($ids)) {
            return [];
        }

        return $this->relatedClass::query()
            ->where($this->typeColumn, get_class($models[0]))
            ->whereIn($this->foreignKey, $ids)
            ->get();
    }

    public function match(array $models, array $results, string $relationName): array
    {
        $grouped = [];
        foreach ($results as $result) {
            $grouped[$result->{$this->foreignKey}][] = $result;
        }

        foreach ($models as $model) {
            $model->{$relationName} = $this->pick($grouped[$model->{$this->localKey} ?? null] ?? []);
        }

        return $models;
    }

    /** MorphMany devuelve la lista; MorphOne el primer elemento. */
    protected function pick(array $items): mixed
    {
        return $items;
    }
}
