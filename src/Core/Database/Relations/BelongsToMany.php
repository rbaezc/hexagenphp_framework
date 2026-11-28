<?php
namespace HexaGen\Core\Database\Relations;

use HexaGen\Core\Database\Grammar;
use HexaGen\Core\Database\Model;

/**
 * Many-to-many relation via a pivot table.
 *
 * Uso en el modelo:
 *   protected function roles(): BelongsToMany {
 *       return $this->belongsToMany(Role::class, 'role_user', 'user_id', 'role_id');
 *   }
 *
 * - foreignKey: columna del pivote que apunta al modelo padre (user_id).
 * - relatedKey: columna del pivote que apunta al modelo relacionado (role_id).
 */
class BelongsToMany extends Relation
{
    public function __construct(
        Model  $parent,
        string $relatedClass,
        private string $pivotTable,
        string $foreignKey,
        private string $relatedKey,
    ) {
        // localKey = clave primaria del padre (no la columna del pivote).
        parent::__construct($parent, $relatedClass, $foreignKey, $parent->getRouteKeyName());
    }

    public function getRelationResults(array $parentModels): array
    {
        $ids = array_values(array_unique(array_filter(
            array_map(fn($m) => $m->{$this->localKey} ?? null, $parentModels),
            fn($v) => $v !== null
        )));
        if (empty($ids)) {
            return [];
        }

        $related   = $this->relatedClass;
        $relatedPk = (new $related())->getRouteKeyName();
        $pdo       = $related::getPdo();

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare(
            'SELECT r.*, p.' . $this->q($pdo, $this->foreignKey) . ' AS __pivot_parent_id'
            . ' FROM ' . $this->q($pdo, $related::getTableName()) . ' r'
            . ' INNER JOIN ' . $this->q($pdo, $this->pivotTable) . ' p'
            . ' ON p.' . $this->q($pdo, $this->relatedKey) . ' = r.' . $this->q($pdo, $relatedPk)
            . ' WHERE p.' . $this->q($pdo, $this->foreignKey) . " IN ($placeholders)"
        );
        $stmt->execute($ids);

        return array_map(fn($row) => $related::hydrate($row), $stmt->fetchAll(\PDO::FETCH_ASSOC));
    }

    public function match(array $parentModels, array $results, string $relation): array
    {
        $map = [];
        foreach ($results as $related) {
            $map[$related->__pivot_parent_id][] = $related;
            unset($related->__pivot_parent_id);
        }
        foreach ($parentModels as $model) {
            $model->$relation = $map[$model->{$this->localKey} ?? null] ?? [];
        }
        return $parentModels;
    }

    public function attach(int|string $parentId, int|string $relatedId): void
    {
        $pdo = $this->parent::getPdo();
        $pdo->prepare(Grammar::insertIgnore(Grammar::driver($pdo), $this->pivotTable, [$this->foreignKey, $this->relatedKey]))
            ->execute([$parentId, $relatedId]);
    }

    public function detach(int|string $parentId, int|string $relatedId): void
    {
        $pdo = $this->parent::getPdo();
        $pdo->prepare(
            'DELETE FROM ' . $this->q($pdo, $this->pivotTable)
            . ' WHERE ' . $this->q($pdo, $this->foreignKey) . ' = ? AND ' . $this->q($pdo, $this->relatedKey) . ' = ?'
        )->execute([$parentId, $relatedId]);
    }

    private function q(\PDO $pdo, string $identifier): string
    {
        return Grammar::wrapFor($pdo, $identifier);
    }
}
