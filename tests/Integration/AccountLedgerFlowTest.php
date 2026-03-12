<?php

namespace App\Tests\Integration;

use App\Entity\Account;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class AccountLedgerFlowTest extends WebTestCase
{
    public function testAccountLedgerListsTransfers(): void
    {
        $client = static::createClient();

        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);

        $accountA = new Account('ledger-a', 5000);
        $accountB = new Account('ledger-b', 0);

        $em->persist($accountA);
        $em->persist($accountB);
        $em->flush();

        $payload = [
            'fromAccountId' => 'ledger-a',
            'toAccountId' => 'ledger-b',
            'amount' => 2000,
            'idempotencyKey' => 'ledger-transfer-1',
        ];

        $client->request(
            'POST',
            '/api/transfers',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode($payload)
        );
        self::assertResponseStatusCodeSame(201);

        // Get ledger for account A
        $client->request('GET', '/api/accounts/ledger-a/ledger');
        self::assertResponseStatusCodeSame(200);
        $dataA = json_decode($client->getResponse()->getContent(), true);
        self::assertSame('ledger-a', $dataA['accountId']);
        self::assertNotEmpty($dataA['entries']);

        $firstEntry = $dataA['entries'][0];
        self::assertSame('ledger-transfer-1', $firstEntry['transferId']);
        self::assertSame('ledger-a', $firstEntry['fromAccountId']);
        self::assertSame('ledger-b', $firstEntry['toAccountId']);
        self::assertSame(2000, $firstEntry['amount']);
    }
}

