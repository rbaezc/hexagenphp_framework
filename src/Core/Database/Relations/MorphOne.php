<?php
namespace HexaGen\Core\Database\Relations;

class MorphOne extends MorphMany
{
    protected function pick(array $items): mixed
    {
        return $items[0] ?? null;
    }
}
