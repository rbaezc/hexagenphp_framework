<?php
/**
 * Modelos de prueba para RelationsTest / ModelSerializationTest.
 * Se cargan con require_once (varios modelos en un archivo, fuera de PSR-4).
 */
namespace Tests\Database\Fixtures;

use HexaGen\Core\Database\Model;

class RCountry extends Model
{
    protected static string $table = 'hg_r_countries';
    protected static array $fillable = ['name'];
    public ?int $id = null;
    public ?string $name = null;

    public function flights()    { return $this->hasManyThrough(RFlight::class, RAirline::class, 'country_id', 'airline_id'); }
    public function firstFlight() { return $this->hasOneThrough(RFlight::class, RAirline::class, 'country_id', 'airline_id'); }
}

class RAirline extends Model
{
    protected static string $table = 'hg_r_airlines';
    protected static array $fillable = ['country_id', 'name'];
    public ?int $id = null;
    public ?int $country_id = null;
    public ?string $name = null;

    public function flights()    { return $this->hasMany(RFlight::class, 'airline_id'); }
    public function profile()    { return $this->hasOne(RProfile::class, 'airline_id'); }
    public function passengers() { return $this->belongsToMany(RPassenger::class, 'hg_r_airline_passenger', 'airline_id', 'passenger_id'); }
    public function comments()   { return $this->morphMany(RComment::class, 'commentable'); }
    public function lastComment() { return $this->morphOne(RComment::class, 'commentable'); }
}

class RFlight extends Model
{
    protected static string $table = 'hg_r_flights';
    protected static array $fillable = ['airline_id', 'code'];
    public ?int $id = null;
    public ?int $airline_id = null;
    public ?string $code = null;

    public function airline()  { return $this->belongsTo(RAirline::class, 'airline_id'); }
    public function comments() { return $this->morphMany(RComment::class, 'commentable'); }
}

class RProfile extends Model
{
    protected static string $table = 'hg_r_profiles';
    protected static array $fillable = ['airline_id', 'motto'];
    public ?int $id = null;
    public ?int $airline_id = null;
    public ?string $motto = null;
}

class RPassenger extends Model
{
    protected static string $table = 'hg_r_passengers';
    protected static array $fillable = ['name'];
    public ?int $id = null;
    public ?string $name = null;
}

class RComment extends Model
{
    protected static string $table = 'hg_r_comments';
    protected static array $fillable = ['commentable_type', 'commentable_id', 'body'];
    public ?int $id = null;
    public ?string $commentable_type = null;
    public ?int $commentable_id = null;
    public ?string $body = null;

    public function commentable() { return $this->morphTo(); }
}

class RDocument extends Model
{
    protected static string $table = 'hg_r_documents';
    protected static array $fillable = ['title', 'meta', 'tags', 'secret', 'password'];
    protected array $casts  = ['meta' => 'array', 'tags' => 'json', 'secret' => 'encrypted'];
    protected array $hidden = ['password'];
    public ?int $id = null;
    public ?string $title = null;
    public mixed $meta = null;
    public mixed $tags = null;
    public mixed $secret = null;
    public ?string $password = null;
}
