<?php

namespace App\Service;

use App\Entity\Account;
use App\Entity\LedgerEntry;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

class TransferService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly CacheInterface $redisCache,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function transfer(
        string $fromAccountId,
        string $toAccountId,
        int $amount,
        string $idempotencyKey
    ): array {
        if ($fromAccountId === $toAccountId) {
            throw new \InvalidArgumentException('Cannot transfer to same account');
        }

        $cacheKey = sprintf('transfer:%s', $idempotencyKey);
        $cached = $this->redisCache->get($cacheKey, function (ItemInterface $item) {
            $item->expiresAfter(0);
            return null;
        });

        if (is_array($cached)) {
            return $cached;
        }

        $conn = $this->em->getConnection();
        $conn->beginTransaction();

        try {
            $accountRepo = $this->em->getRepository(Account::class);

            /** @var Account|null $from */
            $from = $accountRepo->find($fromAccountId, LockMode::PESSIMISTIC_WRITE);
            /** @var Account|null $to */
            $to = $accountRepo->find($toAccountId, LockMode::PESSIMISTIC_WRITE);

            if (!$from || !$to) {
                throw new \RuntimeException('Account not found');
            }

            $from->debit($amount);
            $to->credit($amount);

            $ledger = new LedgerEntry(
                transferId: $idempotencyKey,
                fromAccountId: $fromAccountId,
                toAccountId: $toAccountId,
                amount: $amount
            );

            $this->em->persist($ledger);
            $this->em->flush();
            $conn->commit();

            $this->updateAccountCache($from);
            $this->updateAccountCache($to);

            $result = [
                'status' => 'SUCCESS',
                'transferId' => $idempotencyKey,
                'fromAccountId' => $fromAccountId,
                'toAccountId' => $toAccountId,
                'amount' => $amount,
            ];

            $this->redisCache->get($cacheKey, function (ItemInterface $item) use ($result) {
                $item->expiresAfter(3600);
                return $result;
            });

            return $result;
        } catch (\Throwable $e) {
            $this->logger->error('Transfer failed', [
                'from' => $fromAccountId,
                'to' => $toAccountId,
                'amount' => $amount,
                'idempotencyKey' => $idempotencyKey,
                'exception' => $e,
            ]);

            try {
                $conn->rollBack();
            } catch (\Throwable) {
            }

            throw $e;
        }
    }

    public function getTransfer(string $transferId): ?array
    {
        $cacheKey = sprintf('transfer:%s', $transferId);

        $cached = $this->redisCache->get($cacheKey, function (ItemInterface $item) {
            $item->expiresAfter(0);
            return null;
        });

        if (is_array($cached)) {
            return $cached;
        }

        $repo = $this->em->getRepository(LedgerEntry::class);
        /** @var LedgerEntry|null $entry */
        $entry = $repo->findOneBy(['transferId' => $transferId]);

        if (!$entry) {
            return null;
        }

        $result = [
            'status' => 'SUCCESS',
            'transferId' => $entry->getTransferId(),
            'fromAccountId' => $entry->getFromAccountId(),
            'toAccountId' => $entry->getToAccountId(),
            'amount' => $entry->getAmount(),
            'createdAt' => $entry->getCreatedAt()->format(\DateTimeInterface::ATOM),
        ];

        $this->redisCache->get($cacheKey, function (ItemInterface $item) use ($result) {
            $item->expiresAfter(3600);
            return $result;
        });

        return $result;
    }

    private function updateAccountCache(Account $account): void
    {
        $key = sprintf('account:%s:balance', $account->getId());
        $this->redisCache->delete($key);
        $this->redisCache->get($key, function (ItemInterface $item) use ($account) {
            $item->expiresAfter(300);
            return $account->getBalance();
        });
    }
}

