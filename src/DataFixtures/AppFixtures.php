<?php

namespace App\DataFixtures;

use App\Entity\Category;
use App\Entity\ContractorProfile;
use App\Entity\JobRequest;
use App\Entity\PortfolioItem;
use App\Entity\ServiceOffer;
use App\Entity\ServiceOfferTag;
use App\Entity\Tag;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(private readonly UserPasswordHasherInterface $passwordHasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        $client = (new User())
            ->setEmail('klient@fixmatch.test')
            ->setFirstName('Anna')
            ->setLastName('Nowak')
            ->setRoles(['ROLE_CLIENT']);
        $client->setPassword($this->passwordHasher->hashPassword($client, 'demo1234'));
        $contractor = (new User())
            ->setEmail('fachowiec@fixmatch.test')
            ->setFirstName('Marek')
            ->setLastName('Kowalski')
            ->setRoles(['ROLE_CONTRACTOR']);
        $contractor->setPassword($this->passwordHasher->hashPassword($contractor, 'demo1234'));

        $manager->persist($client);
        $manager->persist($contractor);

        $categories = [];
        foreach ([
            ['Remonty i wykończenia', 'remonty'],
            ['Hydraulika', 'hydraulika'],
            ['Elektryka', 'elektryka'],
            ['IT i programowanie', 'it'],
            ['Sprzątanie', 'sprzatanie'],
        ] as [$name, $slug]) {
            $category = (new Category())->setName($name)->setSlug($slug);
            $manager->persist($category);
            $categories[$slug] = $category;
        }

        $profile = (new ContractorProfile())
            ->setUser($contractor)
            ->setDisplayName('Marek — Fachowe Wykończenia')
            ->setDescription('Kompleksowe remonty mieszkań, układanie podłóg i precyzyjne prace wykończeniowe. Wycena bez zobowiązań.')
            ->setCity('Warszawa');
        $manager->persist($profile);

        $offer = (new ServiceOffer())
            ->setContractor($profile)
            ->setCategory($categories['remonty'])
            ->setTitle('Układanie paneli i podłóg')
            ->setDescription('Precyzyjny montaż paneli podłogowych, listew i wykończeń.')
            ->setPriceFrom('55.00');
        $manager->persist($offer);

        foreach ([
            ['Układanie paneli', 'ukladanie-paneli'],
            ['Prace wykończeniowe', 'wykonczenia'],
            ['Montaż listew', 'montaz-listew'],
        ] as [$name, $slug]) {
            $tag = (new Tag())->setName($name)->setSlug($slug);
            $manager->persist($tag);
            $manager->persist(new ServiceOfferTag($offer, $tag));
        }

        $manager->persist((new PortfolioItem())
            ->setContractor($profile)
            ->setTitle('Jasna podłoga w mieszkaniu')
            ->setDescription('Montaż paneli i listew w salonie oraz przedpokoju.'));

        $examples = [
            ['Wymiana paneli podłogowych w salonie', 'Szukam fachowca do demontażu starych paneli i ułożenia nowych na powierzchni około 25 m². Materiał kupię we własnym zakresie.', 'remonty', 1200, 2200, 'Warszawa', 'soon'],
            ['Naprawa cieknącego kranu w kuchni', 'Kran kapie przy podstawie i wymaga sprawdzenia uszczelki lub wymiany baterii. Zależy mi na sprawnej wizycie.', 'hydraulika', 150, 450, 'Piaseczno', 'urgent'],
            ['Montaż dodatkowego oświetlenia', 'Potrzebuję montażu trzech punktów świetlnych w mieszkaniu. Instalacja jest przygotowana, proszę o wycenę robocizny.', 'elektryka', 300, 700, 'Warszawa', 'flexible'],
        ];
        foreach ($examples as [$title, $description, $category, $min, $max, $city, $urgency]) {
            $job = (new JobRequest())
                ->setClient($client)
                ->setCategory($categories[$category])
                ->setTitle($title)
                ->setDescription($description)
                ->setBudgetMin((string) $min)
                ->setBudgetMax((string) $max)
                ->setNegotiable(true)
                ->setLocationCity($city)
                ->setUrgency($urgency);
            $manager->persist($job);
        }

        $manager->flush();
    }
}
