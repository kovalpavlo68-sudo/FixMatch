<?php

namespace App\Tests\Controller;

use App\DataFixtures\AppFixtures;
use App\Entity\Category;
use App\Entity\ContractorProfile;
use App\Entity\JobRequest;
use App\Entity\User;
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

        $this->loginAs('klient@fixmatch.test');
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
        $this->loginAs('fachowiec@fixmatch.test');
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
        $this->loginAs('klient@fixmatch.test');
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

    public function testAnonymousUserMustLogInBeforeCreatingAJob(): void
    {
        $this->client->request('GET', '/zlecenia/nowe');

        self::assertResponseRedirects('/logowanie');
    }

    public function testClientCannotSubmitAContractorOffer(): void
    {
        $this->loginAs('klient@fixmatch.test');
        $this->client->request('GET', '/zlecenia/1/oferta');

        self::assertResponseStatusCodeSame(403);
    }

    public function testRegistrationHashesPasswordAndCreatesContractorProfile(): void
    {
        $crawler = $this->client->request('GET', '/rejestracja');
        $form = $crawler->selectButton('Utwórz konto →')->form();
        $form['registration[firstName]'] = 'Jan';
        $form['registration[lastName]'] = 'Fachowiec';
        $form['registration[email]'] = 'jan@example.test';
        $form['registration[accountType]'] = 'contractor';
        $form['registration[displayName]'] = 'Jan — Naprawy';
        $form['registration[city]'] = 'Kraków';
        $form['registration[description]'] = 'Naprawy i drobne prace domowe.';
        $form['registration[plainPassword][first]'] = 'bezpieczne123';
        $form['registration[plainPassword][second]'] = 'bezpieczne123';
        $this->client->submit($form);

        self::assertResponseRedirects('/logowanie');
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $user = $entityManager->getRepository(User::class)->findOneBy(['email' => 'jan@example.test']);
        self::assertInstanceOf(User::class, $user);
        self::assertTrue($user->hasRole('ROLE_CONTRACTOR'));
        self::assertNotSame('bezpieczne123', $user->getPassword());
        self::assertInstanceOf(
            ContractorProfile::class,
            $entityManager->getRepository(ContractorProfile::class)->findOneBy(['user' => $user]),
        );
    }

    public function testClientRegistrationHidesContractorFieldsAndDoesNotCreateAProfile(): void
    {
        $crawler = $this->client->request('GET', '/rejestracja');
        self::assertSelectorExists('[data-contractor-fields][hidden]');

        $form = $crawler->selectButton('Utwórz konto →')->form();
        $form['registration[firstName]'] = 'Anna';
        $form['registration[lastName]'] = 'Klientka';
        $form['registration[email]'] = 'anna@example.test';
        $form['registration[accountType]'] = 'client';
        $form['registration[plainPassword][first]'] = 'bezpieczne123';
        $form['registration[plainPassword][second]'] = 'bezpieczne123';
        $this->client->submit($form);

        self::assertResponseRedirects('/logowanie');
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $user = $entityManager->getRepository(User::class)->findOneBy(['email' => 'anna@example.test']);
        self::assertInstanceOf(User::class, $user);
        self::assertTrue($user->hasRole('ROLE_CLIENT'));
        self::assertNull($entityManager->getRepository(ContractorProfile::class)->findOneBy(['user' => $user]));
    }

    public function testContractorRegistrationRequiresANameAndServiceDescription(): void
    {
        $crawler = $this->client->request('GET', '/rejestracja');
        $form = $crawler->selectButton('Utwórz konto →')->form();
        $form['registration[firstName]'] = 'Jan';
        $form['registration[lastName]'] = 'Fachowiec';
        $form['registration[email]'] = 'jan@example.test';
        $form['registration[accountType]'] = 'contractor';
        $form['registration[city]'] = 'Kraków';
        $form['registration[plainPassword][first]'] = 'bezpieczne123';
        $form['registration[plainPassword][second]'] = 'bezpieczne123';
        $crawler = $this->client->submit($form);

        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('Podaj nazwę fachowca lub firmy.', $crawler->filter('body')->text());
        self::assertStringContainsString('Podaj opis usług.', $crawler->filter('body')->text());
        self::assertNull(static::getContainer()->get(EntityManagerInterface::class)
            ->getRepository(User::class)->findOneBy(['email' => 'jan@example.test']));
    }

    public function testRegisteredUserCanLogInAndLogOut(): void
    {
        $crawler = $this->client->request('GET', '/logowanie');
        $form = $crawler->selectButton('Zaloguj się →')->form();
        $form['_username'] = 'klient@fixmatch.test';
        $form['_password'] = 'demo1234';
        $this->client->submit($form);

        self::assertResponseRedirects('/konto');
        $crawler = $this->client->followRedirect();
        self::assertSelectorTextContains('h1', 'Witaj, Anna!');
        self::assertSelectorTextContains('.account-name', 'Anna Nowak');

        $logout = $crawler->selectButton('Wyloguj')->form();
        $this->client->submit($logout);
        self::assertResponseRedirects('/');
    }

    public function testContractorCanViewTheirAccountDashboard(): void
    {
        $this->loginAs('fachowiec@fixmatch.test');

        $this->client->request('GET', '/konto');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Witaj, Marek!');
        self::assertSelectorTextContains('.dashboard-panel', 'Marek — Fachowe Wykończenia');
        self::assertSelectorExists('a[href="/zlecenia"]');
    }

    private function loginAs(string $email): void
    {
        $user = static::getContainer()->get(EntityManagerInterface::class)
            ->getRepository(User::class)
            ->findOneBy(['email' => $email]);
        self::assertInstanceOf(User::class, $user);
        $this->client->loginUser($user);
    }
}
