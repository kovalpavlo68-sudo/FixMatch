<?php

namespace App\Controller;

use App\Entity\Bid;
use App\Entity\Category;
use App\Entity\ContractorProfile;
use App\Entity\Conversation;
use App\Entity\JobRequest;
use App\Entity\Message;
use App\Entity\PortfolioAttachment;
use App\Entity\PortfolioItem;
use App\Entity\User;
use App\Form\BidType;
use App\Form\JobRequestType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class MarketplaceController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function home(EntityManagerInterface $entityManager): Response
    {
        $jobs = $entityManager->getRepository(JobRequest::class)->findBy(
            ['status' => 'published'],
            ['createdAt' => 'DESC', 'id' => 'DESC'],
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
        $jobs = $entityManager->getRepository(JobRequest::class)->findBy(
            ['status' => 'published'],
            ['createdAt' => 'DESC', 'id' => 'DESC'],
        );

        return $this->render('marketplace/jobs.html.twig', ['jobs' => $jobs]);
    }

    #[Route('/zlecenia/nowe', name: 'job_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_CLIENT')]
    public function newJob(Request $request, EntityManagerInterface $entityManager): Response
    {
        $job = new JobRequest();
        $form = $this->createForm(JobRequestType::class, $job);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($job->getBudgetMin() !== null && $job->getBudgetMax() !== null && (float) $job->getBudgetMin() > (float) $job->getBudgetMax()) {
                $form->get('budgetMax')->addError(new \Symfony\Component\Form\FormError('Górna granica budżetu musi być większa lub równa dolnej.'));
            } else {
                $client = $this->getUser();
                if (!$client instanceof User) {
                    throw $this->createAccessDeniedException();
                }

                $job->setClient($client)->setStatus('published');
                $entityManager->persist($job);
                $entityManager->flush();

                $this->addFlash('success', 'Twoje zlecenie zostało opublikowane.');

                return $this->redirectToRoute('job_index');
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

    #[Route('/fachowcy/{id}', name: 'contractor_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function showContractor(ContractorProfile $contractor, EntityManagerInterface $entityManager): Response
    {
        $portfolio = [];
        $portfolioItems = $entityManager->getRepository(PortfolioItem::class)->findBy(
            ['contractor' => $contractor],
            ['createdAt' => 'DESC'],
        );
        $imageRepository = $entityManager->getRepository(PortfolioAttachment::class);

        foreach ($portfolioItems as $item) {
            $images = $imageRepository->findBy(['portfolioItem' => $item], ['sortOrder' => 'ASC']);
            $images = array_values(array_filter(
                $images,
                static fn (PortfolioAttachment $image): bool => str_starts_with($image->getAttachment()->getMimeType(), 'image/'),
            ));

            $portfolio[] = ['item' => $item, 'images' => $images];
        }

        return $this->render('marketplace/contractor_show.html.twig', [
            'contractor' => $contractor,
            'portfolio' => $portfolio,
        ]);
    }

    #[Route('/zlecenia/{id}/oferta', name: 'bid_new', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_CONTRACTOR')]
    public function newBid(JobRequest $job, Request $request, EntityManagerInterface $entityManager): Response
    {
        if ($job->getStatus() !== 'published') {
            throw $this->createNotFoundException('To zlecenie nie przyjmuje już ofert.');
        }

        $bid = new Bid();
        $form = $this->createForm(BidType::class, $bid);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $currentUser = $this->getUser();
            if (!$currentUser instanceof User) {
                throw $this->createAccessDeniedException();
            }
            $contractor = $entityManager->getRepository(ContractorProfile::class)->findOneBy(['user' => $currentUser]);
            if (!$contractor instanceof ContractorProfile) {
                throw new \LogicException('Konto zleceniobiorcy nie ma przypisanego profilu fachowca.');
            }
            if ($job->getClient()->getId() === $currentUser->getId()) {
                throw $this->createAccessDeniedException('Nie można składać oferty na własne zlecenie.');
            }
            $existingBid = $entityManager->getRepository(Bid::class)->findOneBy(['job' => $job, 'contractor' => $contractor]);
            if ($existingBid instanceof Bid) {
                $conversation = $this->ensureBidConversation($entityManager, $existingBid, $job, $contractor);
                $entityManager->flush();
                $this->addFlash('info', 'Ta oferta została już wysłana. Możesz kontynuować rozmowę z klientem.');

                return $this->redirectToRoute('conversation_show', ['id' => $conversation->getId()]);
            }

            $bid->setJob($job)->setContractor($contractor);
            $conversation = $this->ensureBidConversation($entityManager, $bid, $job, $contractor);
            $entityManager->persist($bid);
            $entityManager->flush();
            $this->addFlash('success', 'Oferta została przekazana klientowi.');

            return $this->redirectToRoute('conversation_show', ['id' => $conversation->getId()]);
        }

        return $this->render('marketplace/bid_new.html.twig', ['form' => $form, 'job' => $job]);
    }

    private function ensureBidConversation(
        EntityManagerInterface $entityManager,
        Bid $bid,
        JobRequest $job,
        ContractorProfile $contractor,
    ): Conversation {
        $conversation = $entityManager->getRepository(Conversation::class)->findOneBy([
            'job' => $job,
            'contractor' => $contractor,
        ]);
        $newConversation = false;
        if (!$conversation instanceof Conversation) {
            $conversation = (new Conversation())
                ->setJob($job)
                ->setClient($job->getClient())
                ->setContractor($contractor);
            $entityManager->persist($conversation);
            $newConversation = true;
        }

        $initialMessageExists = !$newConversation && $entityManager->getRepository(Message::class)->findOneBy([
            'conversation' => $conversation,
            'sender' => $contractor->getUser(),
            'content' => $bid->getMessage(),
        ]) instanceof Message;
        if (!$initialMessageExists) {
            $entityManager->persist((new Message())
                ->setConversation($conversation)
                ->setSender($contractor->getUser())
                ->setContent($bid->getMessage()));
        }

        return $conversation;
    }
}
