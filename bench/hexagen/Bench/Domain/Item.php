<?php
namespace HexaGen\Slices\Bench\Domain;

use HexaGen\Core\Database\Model;

class Item extends Model
{
    protected static string $table = 'items';

    public ?int $id = null;
    public ?string $name = null;
    public ?int $price = null;
    public ?string $created_at = null;
}
