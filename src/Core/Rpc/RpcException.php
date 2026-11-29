<?php
namespace HexaGen\Core\Rpc;

/**
 * Throw it from a service method to answer with a specific status code.
 * The message IS sent to the client, so keep it safe to show:
 *
 *     throw new RpcException(Code::NotFound, 'Flight not found');
 *
 * Any other exception is reported and answered with INTERNAL and a generic message.
 */
class RpcException extends \RuntimeException
{
    public function __construct(public readonly Code $rpcCode, string $message = '', ?\Throwable $previous = null)
    {
        parent::__construct($message, $rpcCode->value, $previous);
    }
}
