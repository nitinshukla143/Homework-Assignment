<?php

namespace App\Service;

use App\Entity\Account;
use App\Entity\LedgerEntry;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

class AccountService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly CacheInterface $redisCache,
    ) {
    }

    public function getBalanceWithCache(string $accountId): int
    {
        $key = sprintf('account:%s:balance', $accountId);

        return $this->redisCache->get($key, function (ItemInterface $item) use ($accountId) {
            $item->expiresAfter(60);

            $account = $this->em->getRepository(Account::class)->find($accountId);
            if (!$account) {
                throw new \RuntimeException('Account not found');
            }

            return $account->getBalance();
        });
    }

    /**
     * Returns recent ledger entries involving the account (as debit or credit).
     */
    public function getLedger(string $accountId, int $limit = 50, int $offset = 0): array
    {
        $repo = $this->em->getRepository(LedgerEntry::class);

        $qb = $repo->createQueryBuilder('l')
            ->where('l.fromAccountId = :id OR l.toAccountId = :id')
            ->setParameter('id', $accountId)
            ->orderBy('l.createdAt', 'DESC')
            ->setFirstResult($offset)
            ->setMaxResults($limit);

        /** @var LedgerEntry[] $entries */
        $entries = $qb->getQuery()->getResult();

        $result = [];
        foreach ($entries as $entry) {
            $result[] = [
                'transferId' => $entry->getTransferId(),
                'fromAccountId' => $entry->getFromAccountId(),
                'toAccountId' => $entry->getToAccountId(),
                'amount' => $entry->getAmount(),
                'createdAt' => $entry->getCreatedAt()->format(\DateTimeInterface::ATOM),
            ];
        }

        return $result;
    }
}

