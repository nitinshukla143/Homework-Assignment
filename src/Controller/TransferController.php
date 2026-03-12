<?php

namespace App\Controller;

use App\Service\TransferService;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

class TransferController extends AbstractController
{
    public function __construct(
        private readonly TransferService $transferService,
        private readonly LoggerInterface $logger,
    ) {
    }

    #[Route('/api/transfers', name: 'create_transfer', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true) ?? [];

        $from = $data['fromAccountId'] ?? null;
        $to = $data['toAccountId'] ?? null;
        $amount = $data['amount'] ?? null;
        $idempotencyKey = $data['idempotencyKey'] ??
            $request->headers->get('Idempotency-Key');

        if (!$from || !$to || !$amount || !$idempotencyKey) {
            return $this->json(['error' => 'Missing required fields'], 400);
        }

        try {
            $result = $this->transferService->transfer(
                $from,
                $to,
                (int)$amount,
                (string)$idempotencyKey
            );

            return $this->json($result, 201);
        } catch (\DomainException $e) {
            return $this->json(['error' => $e->getMessage()], 422);
        } catch (\RuntimeException $e) {
            $this->logger->warning('Business error during transfer', ['exception' => $e]);
            return $this->json(['error' => 'Transfer failed'], 409);
        } catch (\Throwable $e) {
            $this->logger->critical('Unexpected transfer error', ['exception' => $e]);
            return $this->json(['error' => 'Internal server error'], 500);
        }
    }

    #[Route('/api/transfers/{transferId}', name: 'get_transfer', methods: ['GET'])]
    public function get(string $transferId): JsonResponse
    {
        $transfer = $this->transferService->getTransfer($transferId);

        if (!$transfer) {
            return $this->json(['error' => 'Transfer not found'], 404);
        }

        return $this->json($transfer, 200);
    }
}

