<?php

namespace App\Controller;

use App\Entity\ContractorProfile;
use App\Entity\Attachment;
use App\Entity\JobRequest;
use App\Entity\PortfolioAttachment;
use App\Entity\PortfolioItem;
use App\Entity\User;
use App\Form\Model\RegistrationData;
use App\Form\PortfolioItemType;
use App\Form\RegistrationType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

final class AccountController extends AbstractController
{
    #[Route('/rejestracja', name: 'app_register', methods: ['GET', 'POST'])]
    public function register(
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher,
    ): Response {
        if ($this->getUser() !== null) {
            return $this->redirectToRoute('app_dashboard');
        }

        $data = new RegistrationData();
        $form = $this->createForm(RegistrationType::class, $data);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($data->accountType === 'contractor' && trim($data->displayName) === '') {
                $form->get('displayName')->addError(new \Symfony\Component\Form\FormError('Podaj nazwę fachowca lub firmy.'));
            }
            if ($data->accountType === 'contractor' && trim($data->description) === '') {
                $form->get('description')->addError(new \Symfony\Component\Form\FormError('Podaj opis usług.'));
            }
            if ($data->accountType === 'contractor' && trim($data->city) === '') {
                $form->get('city')->addError(new \Symfony\Component\Form\FormError('Podaj miasto działania.'));
            }

            $email = mb_strtolower(trim($data->email));
            if ($entityManager->getRepository(User::class)->findOneBy(['email' => $email]) instanceof User) {
                $form->get('email')->addError(new \Symfony\Component\Form\FormError('Konto z tym adresem e-mail już istnieje.'));
            }

            if (count($form->getErrors(true)) === 0) {
                $user = (new User())
                    ->setEmail($email)
                    ->setFirstName(trim($data->firstName))
                    ->setLastName(trim($data->lastName))
                    ->setRoles([$data->accountType === 'contractor' ? 'ROLE_CONTRACTOR' : 'ROLE_CLIENT']);
                $user->setPassword($passwordHasher->hashPassword($user, (string) $form->get('plainPassword')->getData()));
                $entityManager->persist($user);

                if ($data->accountType === 'contractor') {
                    $profile = (new ContractorProfile())
                        ->setUser($user)
                        ->setDisplayName(trim($data->displayName))
                        ->setCity(trim($data->city))
                        ->setDescription(trim($data->description));
                    $entityManager->persist($profile);
                }

                $entityManager->flush();

                $this->addFlash('success', 'Konto utworzone. Zaloguj się, aby kontynuować.');

                return $this->redirectToRoute('app_login');
            }
        }

        return $this->render('account/register.html.twig', ['form' => $form]);
    }

    #[Route('/logowanie', name: 'app_login', methods: ['GET', 'POST'])]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        if ($this->getUser() !== null) {
            return $this->redirectToRoute('app_profile_preview');
        }

        return $this->render('account/login.html.twig', [
            'last_username' => $authenticationUtils->getLastUsername(),
            'login_error' => $authenticationUtils->getLastAuthenticationError() ? 'Nieprawidłowy e-mail lub hasło.' : null,
        ]);
    }

    #[Route('/konto', name: 'app_dashboard', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function dashboard(EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $isClient = $user->hasRole('ROLE_CLIENT');
        $jobs = $isClient
            ? $entityManager->getRepository(JobRequest::class)->findBy(
                ['client' => $user],
                ['createdAt' => 'DESC'],
                5,
            )
            : [];
        $profile = $user->hasRole('ROLE_CONTRACTOR')
            ? $entityManager->getRepository(ContractorProfile::class)->findOneBy(['user' => $user])
            : null;
        $portfolioForm = $profile instanceof ContractorProfile
            ? $this->createForm(PortfolioItemType::class, (new PortfolioItem())->setContractor($profile))->createView()
            : null;

        return $this->render('account/dashboard.html.twig', [
            'user' => $user,
            'isClient' => $isClient,
            'jobs' => $jobs,
            'profile' => $profile,
            'portfolioForm' => $portfolioForm,
        ]);
    }

    #[Route('/konto/portfolio/dodaj', name: 'app_portfolio_add', methods: ['POST'])]
    #[IsGranted('ROLE_CONTRACTOR')]
    public function addPortfolioItem(Request $request, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $contractor = $entityManager->getRepository(ContractorProfile::class)->findOneBy(['user' => $user]);
        if (!$contractor instanceof ContractorProfile) {
            throw new \LogicException('Konto zleceniobiorcy nie ma przypisanego profilu fachowca.');
        }

        $item = (new PortfolioItem())->setContractor($contractor);
        $form = $this->createForm(PortfolioItemType::class, $item);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $photo = $form->get('photo')->getData();
            if (!$photo instanceof UploadedFile) {
                throw new \LogicException('Poprawny formularz realizacji musi zawierać zdjęcie.');
            }

            $mimeType = (string) $photo->getMimeType();
            $extension = match ($mimeType) {
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
                default => throw new \LogicException('Nieobsługiwany typ zdjęcia po walidacji formularza.'),
            };
            $storedName = bin2hex(random_bytes(16)).'.'.$extension;
            $uploadDirectory = $this->getParameter('kernel.project_dir').'/public/uploads/portfolio';
            if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
                throw new \RuntimeException('Nie udało się utworzyć katalogu na zdjęcia realizacji.');
            }

            $sizeBytes = (int) $photo->getSize();
            $originalName = mb_substr($photo->getClientOriginalName(), 0, 255);
            $photo->move($uploadDirectory, $storedName);

            $attachment = (new Attachment())
                ->setStoragePath('uploads/portfolio/'.$storedName)
                ->setOriginalName($originalName)
                ->setMimeType($mimeType)
                ->setSizeBytes($sizeBytes)
                ->setUploadedBy($user);
            $entityManager->persist($item);
            $entityManager->persist($attachment);
            $entityManager->persist((new PortfolioAttachment())
                ->setPortfolioItem($item)
                ->setAttachment($attachment));
            $entityManager->flush();

            $this->addFlash('success', 'Realizacja została dodana do portfolio.');

            return $this->redirectToRoute('app_dashboard');
        }

        return $this->render('account/dashboard.html.twig', [
            'user' => $user,
            'isClient' => false,
            'jobs' => [],
            'profile' => $contractor,
            'portfolioForm' => $form->createView(),
        ]);
    }

    #[Route('/wyloguj', name: 'app_logout', methods: ['POST'])]
    public function logout(): void
    {
        throw new \LogicException('Ta trasa jest obsługiwana przez mechanizm wylogowania Symfony.');
    }
}
