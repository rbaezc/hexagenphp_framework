<?php
namespace HexaGen\Core\Http;

use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * Turns a model into a controlled JSON representation.
 * Extend this class and override toArray() to choose which fields to expose.
 *
 * Usage:
 *   class UserResource extends ApiResource {
 *       public function toArray(): array {
 *           return ['id' => $this->id, 'name' => $this->name];
 *       }
 *   }
 *
 *   return (new UserResource($user))->response();
 *   return UserResource::collection($users)->response();
 */
abstract class ApiResource
{
    public function __construct(protected mixed $resource) {}

    abstract public function toArray(): array;

    public function response(int $status = 200, array $headers = []): JsonResponse
    {
        return new JsonResponse(['data' => $this->toArray()], $status, $headers);
    }

    public static function collection(array $resources): ResourceCollection
    {
        return new ResourceCollection($resources, static::class);
    }

    /** Magic getter — reads the model's properties directly from the resource. */
    public function __get(string $name): mixed
    {
        return $this->resource->$name ?? null;
    }

    public function __isset(string $name): bool
    {
        return isset($this->resource->$name);
    }
}
