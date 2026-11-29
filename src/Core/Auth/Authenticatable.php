<?php
namespace HexaGen\Core\Auth;

/**
 * Interface the application's user model must implement.
 */
interface Authenticatable
{
    public function getAuthId(): int|string;
    public function getAuthPassword(): string;
    public function setAuthPassword(string $hashed): void;
    public function getRoles(): array;
    public function getPermissions(): array;
}
