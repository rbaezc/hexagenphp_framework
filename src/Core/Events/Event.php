<?php
namespace HexaGen\Core\Events;

/** Base class for all application events. */
abstract class Event
{
    public readonly float $firedAt;

    public function __construct()
    {
        $this->firedAt = microtime(true);
    }
}
