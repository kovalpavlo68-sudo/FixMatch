<?php

namespace App\Tests\Controller;

use App\DataFixtures\AppFixtures;
use App\Entity\Attachment;
use App\Entity\Bid;
use App\Entity\Category;
use App\Entity\ContractorProfile;
use App\Entity\Conversation;
use App\Entity\JobRequest;
use App\Entity\Message;
use App\Entity\PortfolioAttachment;
use App\Entity\PortfolioItem;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;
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

        self::assertResponseRedirects('/zlecenia');
        $crawler = $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.flash-success', 'Twoje zlecenie zostało opublikowane.');
        self::assertSelectorTextContains('.job-card', 'Montaż półek w salonie');
        self::assertSame('Montaż półek w salonie', trim($crawler->filter('.job-card h3')->first()->text()));

        $crawler = $this->client->click($crawler->selectLink('Montaż półek w salonie')->link());
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Montaż półek w salonie');
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        self::assertSame(4, $entityManager->getRepository(JobRequest::class)->count([]));
        self::assertSame('published', $entityManager->getRepository(JobRequest::class)
            ->findOneBy(['title' => 'Montaż półek w salonie'])->getStatus());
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

        self::assertResponseRedirects();
        self::assertMatchesRegularExpression('#^/wiadomosci/\d+$#', $this->client->getResponse()->headers->get('Location'));
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.chat-message', 'Mogę wykonać tę pracę w uzgodnionym terminie.');
        self::assertSelectorTextContains('.flash-success', 'Oferta została przekazana klientowi.');
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        self::assertSame(1, $entityManager->getRepository(Conversation::class)->count([]));
        self::assertSame(1, $entityManager->getRepository(Message::class)->count([]));
    }

    public function testResubmittingAnExistingOfferOpensItsConversation(): void
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $job = $entityManager->getRepository(JobRequest::class)->find(1);
        $contractor = $entityManager->getRepository(ContractorProfile::class)->findOneBy([]);
        self::assertInstanceOf(JobRequest::class, $job);
        self::assertInstanceOf(ContractorProfile::class, $contractor);
        $existingBid = (new Bid())
            ->setJob($job)
            ->setContractor($contractor)
            ->setProposedPrice('900.00')
            ->setMessage('Mogę wykonać tę pracę w uzgodnionym terminie.');
        $entityManager->persist($existingBid);
        $entityManager->flush();

        $this->loginAs('fachowiec@fixmatch.test');
        $crawler = $this->client->request('GET', '/zlecenia/1/oferta');
        $form = $crawler->selectButton('Wyślij ofertę')->form();
        $form['bid[proposedPrice]'] = '900';
        $form['bid[message]'] = 'Mogę wykonać tę pracę w uzgodnionym terminie.';
        $this->client->submit($form);

        self::assertResponseRedirects();
        self::assertMatchesRegularExpression('#^/wiadomosci/\d+$#', $this->client->getResponse()->headers->get('Location'));
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.chat-message', 'Mogę wykonać tę pracę w uzgodnionym terminie.');
        self::assertSelectorTextContains('.flash-info', 'Ta oferta została już wysłana.');
        self::assertSame(1, $entityManager->getRepository(Bid::class)->count([]));
        self::assertSame(1, $entityManager->getRepository(Conversation::class)->count([]));
        self::assertSame(1, $entityManager->getRepository(Message::class)->count([]));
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

    public function testGuestCannotOpenAccountOrAddPortfolioItems(): void
    {
        $this->client->request('GET', '/konto');
        self::assertResponseRedirects('/logowanie');

        $this->client->request('GET', '/konto/profil');
        self::assertResponseRedirects('/logowanie');

        $this->client->request('POST', '/konto/portfolio/dodaj');
        self::assertResponseRedirects('/logowanie');
    }

    public function testContractorCannotOpenClientOnlyAccountActions(): void
    {
        $this->loginAs('fachowiec@fixmatch.test');

        $this->client->request('GET', '/zlecenia/nowe');

        self::assertResponseStatusCodeSame(403);
    }

    public function testClientCannotSubmitAContractorOffer(): void
    {
        $this->loginAs('klient@fixmatch.test');
        $this->client->request('GET', '/zlecenia/1/oferta');

        self::assertResponseStatusCodeSame(403);
    }

    public function testGuestCanViewContractorDescriptionAndPortfolioPhotos(): void
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $contractor = $entityManager->getRepository(ContractorProfile::class)->findOneBy([]);
        self::assertInstanceOf(ContractorProfile::class, $contractor);
        $user = $contractor->getUser();
        $portfolioItem = $entityManager->getRepository(PortfolioItem::class)->findOneBy(['contractor' => $contractor]);
        self::assertInstanceOf(PortfolioItem::class, $portfolioItem);

        $attachment = (new Attachment())
            ->setStoragePath('uploads/portfolio/finished-room.jpg')
            ->setOriginalName('finished-room.jpg')
            ->setMimeType('image/jpeg')
            ->setUploadedBy($user);
        $portfolioAttachment = (new PortfolioAttachment())
            ->setPortfolioItem($portfolioItem)
            ->setAttachment($attachment)
            ->setSortOrder(0);
        $entityManager->persist($attachment);
        $entityManager->persist($portfolioAttachment);
        $entityManager->flush();

        $this->client->request('GET', '/fachowcy/'.$contractor->getId());

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.contractor-description', $contractor->getDescription());
        self::assertSelectorTextContains('.portfolio-card', $portfolioItem->getTitle());
        self::assertSelectorExists('img[src="/uploads/portfolio/finished-room.jpg"]');
        self::assertSelectorExists('a[href="/logowanie"]');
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
        $this->client->setServerParameter('HTTP_HOST', 'localhost:8000');
        $crawler = $this->client->request('GET', '/logowanie');
        $form = $crawler->selectButton('Zaloguj się →')->form();
        $form['_username'] = 'klient@fixmatch.test';
        $form['_password'] = 'demo1234';
        $this->client->submit($form);

        self::assertResponseRedirects('/konto/profil');
        $crawler = $this->client->followRedirect();
        self::assertSelectorTextContains('h1', 'Anna Nowak');
        self::assertSelectorTextContains('.account-name', 'Anna Nowak');

        $this->client->request('POST', '/wyloguj');
        self::assertResponseRedirects('http://localhost:8000/');

        $crawler = $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Znajdź fachowca.');
        self::assertSelectorExists('a[href="/logowanie"]');
    }

    public function testContractorCanLogInAndIsRedirectedToTheirAccount(): void
    {
        $this->client->request('GET', '/zlecenia/nowe');
        self::assertResponseRedirects('/logowanie');
        $crawler = $this->client->followRedirect();
        $form = $crawler->selectButton('Zaloguj się →')->form();
        $form['_username'] = 'fachowiec@fixmatch.test';
        $form['_password'] = 'demo1234';
        $this->client->submit($form);

        self::assertResponseRedirects('/konto/profil');
        $this->client->followRedirect();
        self::assertResponseRedirects('/fachowcy/1');
        $this->client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Marek — Fachowe Wykończenia');
        self::assertSelectorTextContains('.contractor-description', 'Kompleksowe remonty mieszkań');
    }

    public function testInvalidLoginShowsAnErrorAndKeepsTheUserOnTheLoginPage(): void
    {
        foreach ([
            ['klient@fixmatch.test', 'bledne-haslo'],
            ['nieistniejacy@fixmatch.test', 'demo1234'],
        ] as [$email, $password]) {
            $crawler = $this->client->request('GET', '/logowanie');
            $form = $crawler->selectButton('Zaloguj się →')->form();
            $form['_username'] = $email;
            $form['_password'] = $password;
            $this->client->submit($form);

            self::assertResponseRedirects('/logowanie');
            $crawler = $this->client->followRedirect();

            self::assertResponseIsSuccessful();
            self::assertSelectorTextContains('[role="alert"]', 'Nieprawidłowy e-mail lub hasło.');
            self::assertSame($email, $crawler->filter('#username')->attr('value'));
        }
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

    public function testClientCanPreviewTheirOwnProfile(): void
    {
        $this->loginAs('klient@fixmatch.test');

        $this->client->request('GET', '/konto/profil');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Anna Nowak');
        self::assertSelectorTextContains('.dashboard-panel', 'klient@fixmatch.test');
    }

    public function testContractorProfilePreviewOpensTheirPublicProfile(): void
    {
        $this->loginAs('fachowiec@fixmatch.test');

        $this->client->request('GET', '/konto/profil');

        self::assertResponseRedirects('/fachowcy/1');
        $this->client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Marek — Fachowe Wykończenia');
    }

    public function testClientCanStartADirectConversationFromAContractorProfile(): void
    {
        $this->loginAs('klient@fixmatch.test');
        $crawler = $this->client->request('GET', '/fachowcy/1');
        self::assertSelectorExists('a[href="/fachowcy/1/wiadomosci"]');
        $crawler = $this->client->click($crawler->selectLink('Napisz bez zlecenia')->link());
        self::assertResponseIsSuccessful();

        $form = $crawler->selectButton('Rozpocznij rozmowę →')->form();
        $form['message[content]'] = 'Czy podejmie się Pan remontu łazienki?';
        $this->client->submit($form);

        self::assertResponseRedirects();
        self::assertMatchesRegularExpression('#^/wiadomosci/\d+$#', $this->client->getResponse()->headers->get('Location'));
        $this->client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.chat-message', 'Czy podejmie się Pan remontu łazienki?');
        $conversation = static::getContainer()->get(EntityManagerInterface::class)
            ->getRepository(Conversation::class)->findOneBy([]);
        self::assertInstanceOf(Conversation::class, $conversation);
        self::assertNull($conversation->getJob());
        self::assertSame('klient@fixmatch.test', $conversation->getClient()->getEmail());
    }

    public function testOnlyConversationParticipantsCanReadTheChat(): void
    {
        $this->loginAs('klient@fixmatch.test');
        $crawler = $this->client->request('GET', '/fachowcy/1/wiadomosci');
        $form = $crawler->selectButton('Rozpocznij rozmowę →')->form();
        $form['message[content]'] = 'Witam, proszę o kontakt.';
        $this->client->submit($form);
        self::assertResponseRedirects();

        $conversation = static::getContainer()->get(EntityManagerInterface::class)
            ->getRepository(Conversation::class)->findOneBy([]);
        self::assertInstanceOf(Conversation::class, $conversation);

        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $otherClient = (new User())
            ->setEmail('inny-klient@example.test')
            ->setFirstName('Inny')
            ->setLastName('Klient')
            ->setRoles(['ROLE_CLIENT']);
        $otherClient->setPassword($hasher->hashPassword($otherClient, 'bezpieczne123'));
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist($otherClient);
        $entityManager->flush();

        $this->client->loginUser($otherClient);
        $this->client->request('GET', '/wiadomosci/'.$conversation->getId());

        self::assertResponseStatusCodeSame(404);
    }

    public function testUnreadMessagesShowDotsUntilTheConversationIsOpened(): void
    {
        $this->loginAs('klient@fixmatch.test');
        $crawler = $this->client->request('GET', '/fachowcy/1/wiadomosci');
        $form = $crawler->selectButton('Rozpocznij rozmowę →')->form();
        $form['message[content]'] = 'Czy jest Pan dostępny w przyszłym tygodniu?';
        $this->client->submit($form);

        $conversation = static::getContainer()->get(EntityManagerInterface::class)
            ->getRepository(Conversation::class)->findOneBy([]);
        self::assertInstanceOf(Conversation::class, $conversation);

        $this->loginAs('fachowiec@fixmatch.test');
        $this->client->request('GET', '/');
        self::assertSelectorExists('.messages-nav-link .unread-indicator');

        $this->client->request('GET', '/wiadomosci');
        self::assertSelectorExists('.conversation-preview .unread-indicator');

        $this->client->request('GET', '/wiadomosci/'.$conversation->getId());
        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('.messages-nav-link .unread-indicator');
        self::assertNotNull(static::getContainer()->get(EntityManagerInterface::class)
            ->getRepository(Message::class)->findOneBy(['conversation' => $conversation])->getReadAt());

        $this->client->request('GET', '/wiadomosci');
        self::assertSelectorNotExists('.conversation-preview .unread-indicator');
    }

    public function testContractorCanAddAPortfolioPhotoAndDescription(): void
    {
        $this->loginAs('fachowiec@fixmatch.test');
        $crawler = $this->client->request('GET', '/konto');
        self::assertSelectorExists('form[enctype="multipart/form-data"]');

        $temporaryImage = tempnam(sys_get_temp_dir(), 'fixmatch-upload-');
        self::assertNotFalse($temporaryImage);
        file_put_contents(
            $temporaryImage,
            (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC', true),
        );
        $storedImage = null;

        try {
            $form = $crawler->selectButton('Dodaj realizację')->form();
            $form['portfolio_item[title]'] = 'Kuchnia po remoncie';
            $form['portfolio_item[description]'] = 'Nowa zabudowa i wykończenie ścian.';
            $form['portfolio_item[photo]'] = new UploadedFile($temporaryImage, 'realizacja.png', 'image/png', null, true);
            $this->client->submit($form);

            self::assertResponseRedirects('/konto');
            $this->client->followRedirect();
            self::assertSelectorTextContains('[role="status"]', 'Realizacja została dodana do portfolio.');

            $entityManager = static::getContainer()->get(EntityManagerInterface::class);
            $item = $entityManager->getRepository(PortfolioItem::class)->findOneBy(['title' => 'Kuchnia po remoncie']);
            self::assertInstanceOf(PortfolioItem::class, $item);
            self::assertSame('Nowa zabudowa i wykończenie ścian.', $item->getDescription());
            self::assertSame('fachowiec@fixmatch.test', $item->getContractor()->getUser()->getEmail());

            $portfolioAttachment = $entityManager->getRepository(PortfolioAttachment::class)
                ->findOneBy(['portfolioItem' => $item]);
            self::assertInstanceOf(PortfolioAttachment::class, $portfolioAttachment);
            $attachment = $portfolioAttachment->getAttachment();
            $storedImage = dirname(__DIR__, 2).'/public/'.$attachment->getStoragePath();
            self::assertFileExists($storedImage);
        } finally {
            if ($storedImage !== null && is_file($storedImage)) {
                unlink($storedImage);
            }
            if (is_file($temporaryImage)) {
                unlink($temporaryImage);
            }
        }
    }

    public function testClientCannotAddAPortfolioPhoto(): void
    {
        $this->loginAs('klient@fixmatch.test');

        $this->client->request('POST', '/konto/portfolio/dodaj');

        self::assertResponseStatusCodeSame(403);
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
