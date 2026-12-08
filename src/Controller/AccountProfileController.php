<?php

namespace App\Controller;

use App\Entity\ContractorProfile;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class AccountProfileController extends AbstractController
{
    #[Route('/konto/profil', name: 'app_profile_preview', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function preview(EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        if ($user->hasRole('ROLE_CONTRACTOR')) {
            $profile = $entityManager->getRepository(ContractorProfile::class)->findOneBy(['user' => $user]);
            if ($profile instanceof ContractorProfile) {
                return $this->redirectToRoute('contractor_show', ['id' => $profile->getId()]);
            }
        }

        return $this->render('account/profile_preview.html.twig', [
            'user' => $user,
            'isContractor' => $user->hasRole('ROLE_CONTRACTOR'),
        ]);
    }
}
