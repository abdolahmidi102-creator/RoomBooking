<?php

namespace App\Tests\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class RoleAccessTest extends WebTestCase
{
    private ?EntityManagerInterface $entityManager = null;

    protected function tearDown(): void
    {
        if ($this->entityManager?->isOpen()) {
            (new SchemaTool($this->entityManager))->dropSchema($this->entityManager->getMetadataFactory()->getAllMetadata());
            $this->entityManager->close();
        }

        parent::tearDown();
    }

    public function testAnonymousVisitorsAreRedirectedFromStaffPages(): void
    {
        $client = static::createClient();
        $client->request('GET', '/admin');
        self::assertResponseRedirects('/login');

        $client->request('GET', '/employee/reservations');
        self::assertResponseRedirects('/login');
    }

    public function testClientCannotOpenStaffPagesOrRoomManagement(): void
    {
        $client = $this->loginAs('ROLE_USER');

        $client->request('GET', '/admin');
        self::assertResponseStatusCodeSame(403);

        $client->request('GET', '/employee/reservations');
        self::assertResponseStatusCodeSame(403);

        $client->request('GET', '/rooms/new');
        self::assertResponseStatusCodeSame(403);
    }

    public function testEmployeeCanOpenRoomManagement(): void
    {
        $client = $this->loginAs('ROLE_EMPLOYEE');
        $client->request('GET', '/rooms/new');

        self::assertResponseIsSuccessful();
    }

    private function loginAs(string $role): KernelBrowser
    {
        $client = static::createClient();
        $client->disableReboot();
        $this->entityManager = static::getContainer()->get('doctrine')->getManager();
        $this->entityManager->getConfiguration()->setUseSchemaEditorApi(true);
        (new SchemaTool($this->entityManager))->createSchema($this->entityManager->getMetadataFactory()->getAllMetadata());

        $user = (new User())->setFirstName('Test')->setLastName('Account')
            ->setEmail(strtolower($role).'-'.bin2hex(random_bytes(4)).'@example.test')
            ->setPassword('test-hash')->setRoles([$role]);
        $this->entityManager->persist($user);
        $this->entityManager->flush();
        $client->loginUser($user);

        return $client;
    }
}
