<?php

namespace App\Tests\Controller;

use App\DataFixtures\AppFixtures;
use App\Entity\Category;
use App\Entity\JobRequest;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class MarketplaceControllerTest extends WebTestCase
{
    private $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $container = static::getContainer();
        $entityManager = $container->get(EntityManagerInterface::class);
        $metadata = $entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($entityManager);
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);

        (new AppFixtures($container->get(UserPasswordHasherInterface::class)))->load($entityManager);
        $this->client->disableReboot();
    }

    public function testVisitorCanBrowseAndPublishAJob(): void
    {
        $crawler = $this->client->request('GET', '/');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Znajdź fachowca.');

        $crawler = $this->client->request('GET', '/zlecenia/nowe');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('form');

        $category = static::getContainer()->get(EntityManagerInterface::class)
            ->getRepository(Category::class)
            ->findOneBy(['slug' => 'remonty']);
        $form = $crawler->selectButton('Opublikuj zlecenie')->form();
        $form['job_request[title]'] = 'Montaż półek w salonie';
        $form['job_request[category]'] = (string) $category->getId();
        $form['job_request[description]'] = 'Potrzebuję rzetelnej pomocy przy montażu trzech półek na ścianie.';
        $this->client->submit($form);

        self::assertResponseRedirects();
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Montaż półek w salonie');
        self::assertSame(4, static::getContainer()->get(EntityManagerInterface::class)->getRepository(JobRequest::class)->count([]));
    }

    public function testContractorCanSubmitAnOfferForAPublishedJob(): void
    {
        $crawler = $this->client->request('GET', '/zlecenia/1/oferta');
        self::assertResponseIsSuccessful();

        $form = $crawler->selectButton('Wyślij ofertę')->form();
        $form['bid[proposedPrice]'] = '900';
        $form['bid[message]'] = 'Mogę wykonać tę pracę w uzgodnionym terminie.';
        $this->client->submit($form);

        self::assertResponseRedirects('/zlecenia/1');
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.flash-success', 'Oferta została przekazana klientowi.');
    }

    public function testJobCannotBePublishedWithAnInvertedBudgetRange(): void
    {
        $crawler = $this->client->request('GET', '/zlecenia/nowe');
        $form = $crawler->selectButton('Opublikuj zlecenie')->form();
        $form['job_request[title]'] = 'Montaż półek w salonie';
        $form['job_request[category]'] = '1';
        $form['job_request[description]'] = 'Potrzebuję rzetelnej pomocy przy montażu trzech półek na ścianie.';
        $form['job_request[budgetMin]'] = '3000';
        $form['job_request[budgetMax]'] = '1000';
        $crawler = $this->client->submit($form);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('#job_request_budgetMax_error1', 'Górna granica budżetu musi być większa lub równa dolnej.');
        self::assertSame(3, static::getContainer()->get(EntityManagerInterface::class)->getRepository(JobRequest::class)->count([]));
    }
}
