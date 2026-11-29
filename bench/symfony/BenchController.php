<?php
namespace App\Controller;

use App\Entity\Item;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

class BenchController extends AbstractController
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    // GET /json
    #[Route('/json', methods: ['GET'])]
    public function hello(): JsonResponse
    {
        return $this->json(['message' => 'Hello, World!']);
    }

    // GET /db: one row by primary key through the ORM
    #[Route('/db', methods: ['GET'])]
    public function db(): JsonResponse
    {
        return $this->json(self::row($this->em->find(Item::class, random_int(1, 10000))));
    }

    // GET /list: 20 rows through the ORM
    #[Route('/list', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $items = $this->em->getRepository(Item::class)->findBy([], ['id' => 'ASC'], 20);

        return $this->json(array_map(self::row(...), $items));
    }

    private static function row(Item $item): array
    {
        return [
            'id'         => $item->id,
            'name'       => $item->name,
            'price'      => $item->price,
            'created_at' => $item->createdAt->format('Y-m-d H:i:s'),
        ];
    }
}
