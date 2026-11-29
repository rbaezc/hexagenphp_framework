<?php
namespace HexaGen\Slices\Bench\Controller;

use HexaGen\Core\Controller\AbstractController;
use HexaGen\Slices\Bench\Domain\Item;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class BenchController extends AbstractController
{
    // GET /json
    public function hello(Request $request): Response
    {
        return $this->json(['message' => 'Hello, World!']);
    }

    // GET /db: one row by primary key through the ORM
    public function db(Request $request): Response
    {
        return $this->json(Item::find(random_int(1, 10000)));
    }

    // GET /list: 20 rows through the ORM
    public function list(Request $request): Response
    {
        return $this->json(Item::query()->orderBy('id')->limit(20)->get());
    }
}
