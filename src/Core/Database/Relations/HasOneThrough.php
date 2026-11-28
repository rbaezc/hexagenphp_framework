<?php
namespace HexaGen\Core\Database\Relations;

class HasOneThrough extends HasManyThrough
{
    protected function pick(array $items): mixed
    {
        return $items[0] ?? null;
    }
}
