<?php

namespace App\Controller;

use App\Entity\Account;
use App\Service\AccountService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

class AccountController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly AccountService $accountService,
    ) {
    }

    #[Route('/api/accounts', name: 'create_account', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true) ?? [];
        $id = $data['id'] ?? bin2hex(random_bytes(16));
        $initial = (int)($data['initialBalance'] ?? 0);

        $account = new Account($id, $initial);
        $this->em->persist($account);
        $this->em->flush();

        return $this->json(['id' => $id, 'balance' => $initial], 201);
    }

    #[Route('/api/accounts/{id}', name: 'get_account', methods: ['GET'])]
    public function get(string $id): JsonResponse
    {
        $balance = $this->accountService->getBalanceWithCache($id);

        return $this->json(['id' => $id, 'balance' => $balance]);
    }

    #[Route('/api/accounts/{id}/ledger', name: 'get_account_ledger', methods: ['GET'])]
    public function ledger(Request $request, string $id): JsonResponse
    {
        $limit = (int)($request->query->get('limit', 50));
        $offset = (int)($request->query->get('offset', 0));

        $entries = $this->accountService->getLedger($id, $limit, $offset);

        return $this->json([
            'accountId' => $id,
            'limit' => $limit,
            'offset' => $offset,
            'entries' => $entries,
        ]);
    }
}

