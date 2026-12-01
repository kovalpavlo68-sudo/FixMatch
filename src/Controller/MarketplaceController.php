<?php

namespace App\Controller;

use App\Entity\Bid;
use App\Entity\Category;
use App\Entity\ContractorProfile;
use App\Entity\JobRequest;
use App\Entity\User;
use App\Form\BidType;
use App\Form\JobRequestType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class MarketplaceController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function home(EntityManagerInterface $entityManager): Response
    {
        $jobs = $entityManager->getRepository(JobRequest::class)->findBy(
            ['status' => 'published'],
            ['createdAt' => 'DESC'],
            3,
        );
        $categories = $entityManager->getRepository(Category::class)->findBy(['active' => true], ['name' => 'ASC']);

        return $this->render('marketplace/home.html.twig', [
            'jobs' => $jobs,
            'categories' => $categories,
            'contractorCount' => $entityManager->getRepository(ContractorProfile::class)->count([]),
        ]);
    }

    #[Route('/zlecenia', name: 'job_index', methods: ['GET'])]
    public function jobs(EntityManagerInterface $entityManager): Response
    {
        $jobs = $entityManager->getRepository(JobRequest::class)->findBy(['status' => 'published'], ['createdAt' => 'DESC']);

        return $this->render('marketplace/jobs.html.twig', ['jobs' => $jobs]);
    }

    #[Route('/zlecenia/nowe', name: 'job_new', methods: ['GET', 'POST'])]
    public function newJob(Request $request, EntityManagerInterface $entityManager): Response
    {
        $job = new JobRequest();
        $form = $this->createForm(JobRequestType::class, $job);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($job->getBudgetMin() !== null && $job->getBudgetMax() !== null && (float) $job->getBudgetMin() > (float) $job->getBudgetMax()) {
                $form->get('budgetMax')->addError(new \Symfony\Component\Form\FormError('Górna granica budżetu musi być większa lub równa dolnej.'));
            } else {
                $client = $entityManager->getRepository(User::class)->findOneBy(['email' => 'klient@fixmatch.test']);
                if (!$client instanceof User) {
                    throw new \LogicException('Brak użytkownika demonstracyjnego. Uruchom fixtures:load.');
                }

                $job->setClient($client);
                $entityManager->persist($job);
                $entityManager->flush();

                $this->addFlash('success', 'Twoje zlecenie zostało opublikowane.');

                return $this->redirectToRoute('job_show', ['id' => $job->getId()]);
            }
        }

        return $this->render('marketplace/job_new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/zlecenia/{id}', name: 'job_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function showJob(JobRequest $job): Response
    {
        if ($job->getStatus() !== 'published') {
            throw $this->createNotFoundException('To zlecenie nie jest już dostępne.');
        }

        return $this->render('marketplace/job_show.html.twig', ['job' => $job]);
    }

    #[Route('/fachowcy', name: 'contractor_index', methods: ['GET'])]
    public function contractors(EntityManagerInterface $entityManager): Response
    {
        return $this->render('marketplace/contractors.html.twig', [
            'contractors' => $entityManager->getRepository(ContractorProfile::class)->findBy([], ['displayName' => 'ASC']),
        ]);
    }

    #[Route('/zlecenia/{id}/oferta', name: 'bid_new', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function newBid(JobRequest $job, Request $request, EntityManagerInterface $entityManager): Response
    {
        if ($job->getStatus() !== 'published') {
            throw $this->createNotFoundException('To zlecenie nie przyjmuje już ofert.');
        }

        $bid = new Bid();
        $form = $this->createForm(BidType::class, $bid);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $contractor = $entityManager->createQueryBuilder()
                ->select('profile')
                ->from(ContractorProfile::class, 'profile')
                ->join('profile.user', 'user')
                ->where('user.email = :email')
                ->setParameter('email', 'fachowiec@fixmatch.test')
                ->getQuery()
                ->getOneOrNullResult();
            if (!$contractor instanceof ContractorProfile) {
                throw new \LogicException('Brak fachowca demonstracyjnego. Uruchom fixtures:load.');
            }
            if ($job->getClient()->getId() === $contractor->getUser()->getId()) {
                throw $this->createAccessDeniedException('Nie można składać oferty na własne zlecenie.');
            }
            if ($entityManager->getRepository(Bid::class)->findOneBy(['job' => $job, 'contractor' => $contractor])) {
                $form->addError(new \Symfony\Component\Form\FormError('Złożyłeś już ofertę na to zlecenie.'));

                return $this->render('marketplace/bid_new.html.twig', ['form' => $form, 'job' => $job]);
            }

            $bid->setJob($job)->setContractor($contractor);
            $entityManager->persist($bid);
            $entityManager->flush();
            $this->addFlash('success', 'Oferta została przekazana klientowi.');

            return $this->redirectToRoute('job_show', ['id' => $job->getId()]);
        }

        return $this->render('marketplace/bid_new.html.twig', ['form' => $form, 'job' => $job]);
    }
}
