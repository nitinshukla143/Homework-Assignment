<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'ledger_entries')]
class LedgerEntry
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'bigint')]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 64)]
    private string $transferId;

    #[ORM\Column(type: 'string', length: 36)]
    private string $fromAccountId;

    #[ORM\Column(type: 'string', length: 36)]
    private string $toAccountId;

    #[ORM\Column(type: 'bigint')]
    private int $amount;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    public function __construct(
        string $transferId,
        string $fromAccountId,
        string $toAccountId,
        int $amount
    ) {
        $this->transferId = $transferId;
        $this->fromAccountId = $fromAccountId;
        $this->toAccountId = $toAccountId;
        $this->amount = $amount;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getTransferId(): string
    {
        return $this->transferId;
    }

    public function getFromAccountId(): string
    {
        return $this->fromAccountId;
    }

    public function getToAccountId(): string
    {
        return $this->toAccountId;
    }

    public function getAmount(): int
    {
        return $this->amount;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}

