<?php

namespace App\Tests\Integration;

use App\Entity\Account;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class TransferFlowTest extends WebTestCase
{
    public function testApiTransferHappyPath(): void
    {
        $client = static::createClient();

        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);

        $from = new Account('from-int', 3000);
        $to = new Account('to-int', 0);

        $em->persist($from);
        $em->persist($to);
        $em->flush();

        $payload = [
            'fromAccountId' => 'from-int',
            'toAccountId' => 'to-int',
            'amount' => 1000,
            'idempotencyKey' => 'idem-int-1',
        ];

        $client->request(
            'POST',
            '/api/transfers',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode($payload)
        );

        self::assertResponseStatusCodeSame(201);
        $data = json_decode($client->getResponse()->getContent(), true);
        self::assertSame('SUCCESS', $data['status']);

        $em->clear();
        $fromReloaded = $em->getRepository(Account::class)->find('from-int');
        $toReloaded = $em->getRepository(Account::class)->find('to-int');

        self::assertSame(2000, $fromReloaded->getBalance());
        self::assertSame(1000, $toReloaded->getBalance());

        // Fetch transfer by id
        $client->request('GET', '/api/transfers/idem-int-1');
        self::assertResponseStatusCodeSame(200);
        $transferData = json_decode($client->getResponse()->getContent(), true);
        self::assertSame('SUCCESS', $transferData['status']);
        self::assertSame('from-int', $transferData['fromAccountId']);
        self::assertSame('to-int', $transferData['toAccountId']);
        self::assertSame(1000, $transferData['amount']);
    }
}

