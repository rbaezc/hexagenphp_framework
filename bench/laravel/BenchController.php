<?php
namespace App\Http\Controllers;

use App\Models\Item;
use Illuminate\Http\JsonResponse;

class BenchController extends Controller
{
    // GET /json
    public function hello(): JsonResponse
    {
        return response()->json(['message' => 'Hello, World!']);
    }

    // GET /db: one row by primary key through the ORM
    public function db(): JsonResponse
    {
        return response()->json(Item::find(random_int(1, 10000)));
    }

    // GET /list: 20 rows through the ORM
    public function list(): JsonResponse
    {
        return response()->json(Item::orderBy('id')->limit(20)->get());
    }
}
