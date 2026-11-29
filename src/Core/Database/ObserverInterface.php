<?php
namespace HexaGen\Core\Database;

/**
 * Defines a model's lifecycle hooks.
 * Implement only the methods you need.
 *
 * Registro:
 *   User::observe(UserObserver::class);
 */
interface ObserverInterface
{
    public function creating(Model $model): void;
    public function created(Model $model): void;
    public function updating(Model $model): void;
    public function updated(Model $model): void;
    public function saving(Model $model): void;
    public function saved(Model $model): void;
    public function deleting(Model $model): void;
    public function deleted(Model $model): void;
}
