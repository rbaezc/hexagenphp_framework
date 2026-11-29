<?php
namespace HexaGen\Core\Rpc;

/**
 * gRPC status codes, shared by gRPC, gRPC-Web and Connect.
 * https://grpc.github.io/grpc/core/md_doc_statuscodes.html
 */
enum Code: int
{
    case Ok                 = 0;
    case Canceled           = 1;
    case Unknown            = 2;
    case InvalidArgument    = 3;
    case DeadlineExceeded   = 4;
    case NotFound           = 5;
    case AlreadyExists      = 6;
    case PermissionDenied   = 7;
    case ResourceExhausted  = 8;
    case FailedPrecondition = 9;
    case Aborted            = 10;
    case OutOfRange         = 11;
    case Unimplemented      = 12;
    case Internal           = 13;
    case Unavailable        = 14;
    case DataLoss           = 15;
    case Unauthenticated    = 16;

    /** Name used by the Connect protocol ("invalid_argument"). */
    public function connectName(): string
    {
        return strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $this->name));
    }

    /** HTTP status for a Connect unary error, as defined by the Connect protocol. */
    public function httpStatus(): int
    {
        return match ($this) {
            self::Ok                 => 200,
            self::Canceled           => 499,
            self::InvalidArgument,
            self::FailedPrecondition,
            self::OutOfRange         => 400,
            self::Unauthenticated    => 401,
            self::PermissionDenied   => 403,
            self::NotFound           => 404,
            self::AlreadyExists,
            self::Aborted            => 409,
            self::ResourceExhausted  => 429,
            self::Unimplemented      => 501,
            self::Unavailable        => 503,
            self::DeadlineExceeded   => 504,
            self::Unknown,
            self::Internal,
            self::DataLoss           => 500,
        };
    }

    /** Code for an HTTP error returned before the service ran (a middleware, for example). */
    public static function fromHttpStatus(int $status): self
    {
        return match (true) {
            $status === 400 => self::InvalidArgument,
            $status === 401 => self::Unauthenticated,
            $status === 403, $status === 419 => self::PermissionDenied,
            $status === 404 => self::Unimplemented,
            $status === 409 => self::Aborted,
            $status === 413 => self::ResourceExhausted,
            $status === 429 => self::ResourceExhausted,
            $status === 501 => self::Unimplemented,
            $status === 502, $status === 503 => self::Unavailable,
            $status === 504 => self::DeadlineExceeded,
            default         => self::Unknown,
        };
    }
}
