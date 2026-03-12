<?php

namespace App\Tests\Service;

use App\Entity\Account;
use App\Entity\LedgerEntry;
use App\Service\TransferService;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ObjectRepository;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

class TransferServiceTest extends TestCase
{
    public function testSuccessfulTransferUpdatesBalancesAndCreatesLedger(): void
    {
        $from = new Account('from', 2000);
        $to = new Account('to', 1000);

        $accountRepo = $this->createMock(ObjectRepository::class);
        $accountRepo->method('find')->willReturnMap([
            ['from', 4, $from],
            ['to', 4, $to],
        ]);

        $em = $this->createMock(EntityManagerInterface::class);
        $em->method('getRepository')->willReturn($accountRepo);

        $conn = $this->createMock(Connection::class);
        $conn->expects($this->once())->method('beginTransaction');
        $conn->expects($this->once())->method('commit');
        $em->method('getConnection')->willReturn($conn);

        $em->expects($this->once())
            ->method('persist')
            ->with($this->isInstanceOf(LedgerEntry::class));

        $em->expects($this->once())->method('flush');

        $cache = $this->createMock(CacheInterface::class);
        $cache->method('get')->willReturnCallback(function ($key, $callback) {
            $item = $this->createMock(ItemInterface::class);
            return $callback($item);
        });

        $service = new TransferService($em, $cache, new NullLogger());

        $result = $service->transfer('from', 'to', 500, 'idem-123');

        $this->assertSame('SUCCESS', $result['status']);
        $this->assertSame(1500, $from->getBalance());
        $this->assertSame(1500, $to->getBalance());
    }
}

