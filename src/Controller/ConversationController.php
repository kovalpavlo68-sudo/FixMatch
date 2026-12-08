<?php

namespace App\Controller;

use App\Entity\ContractorProfile;
use App\Entity\Conversation;
use App\Entity\Message;
use App\Entity\User;
use App\Form\MessageType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class ConversationController extends AbstractController
{
    #[Route('/wiadomosci', name: 'conversation_index', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function index(EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $conversations = $entityManager->getRepository(Conversation::class)
            ->createQueryBuilder('conversation')
            ->innerJoin('conversation.contractor', 'contractor')
            ->where('conversation.client = :user OR contractor.user = :user')
            ->setParameter('user', $user)
            ->orderBy('conversation.createdAt', 'DESC')
            ->getQuery()
            ->getResult();

        $unreadByConversation = [];
        if ($conversations !== []) {
            $unreadCounts = $entityManager->createQueryBuilder()
                ->select('IDENTITY(message.conversation) AS conversationId, COUNT(message.id) AS unreadCount')
                ->from(Message::class, 'message')
                ->innerJoin('message.conversation', 'conversation')
                ->where('message.conversation IN (:conversations)')
                ->andWhere('message.readAt IS NULL')
                ->andWhere('message.sender != :user')
                ->setParameter('conversations', $conversations)
                ->setParameter('user', $user)
                ->groupBy('conversation.id')
                ->getQuery()
                ->getArrayResult();
            foreach ($unreadCounts as $unreadCount) {
                $unreadByConversation[(int) $unreadCount['conversationId']] = (int) $unreadCount['unreadCount'];
            }
        }

        return $this->render('conversation/index.html.twig', [
            'conversations' => $conversations,
            'unreadByConversation' => $unreadByConversation,
        ]);
    }

    #[Route('/wiadomosci/{id}', name: 'conversation_show', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function show(Conversation $conversation, Request $request, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }
        $this->denyUnlessParticipant($conversation, $user);

        $messages = $entityManager->getRepository(Message::class)->findBy(
            ['conversation' => $conversation],
            ['createdAt' => 'ASC', 'id' => 'ASC'],
        );
        $hasUnreadMessages = false;
        $readAt = new \DateTimeImmutable();
        foreach ($messages as $message) {
            if ($message->getSender()->getId() !== $user->getId() && $message->getReadAt() === null) {
                $message->setReadAt($readAt);
                $hasUnreadMessages = true;
            }
        }

        $form = $this->createForm(MessageType::class, new Message());
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $message = $form->getData()
                ->setConversation($conversation)
                ->setSender($user);
            $entityManager->persist($message);
            $entityManager->flush();

            return $this->redirectToRoute('conversation_show', ['id' => $conversation->getId()]);
        }

        if ($hasUnreadMessages) {
            $entityManager->flush();
        }

        return $this->render('conversation/show.html.twig', [
            'conversation' => $conversation,
            'messages' => $messages,
            'form' => $form,
            'currentUser' => $user,
        ], $form->isSubmitted() ? new Response(status: 422) : new Response());
    }

    #[Route('/fachowcy/{id}/wiadomosci', name: 'conversation_start', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_CLIENT')]
    public function startDirect(
        ContractorProfile $contractor,
        Request $request,
        EntityManagerInterface $entityManager,
    ): Response {
        $client = $this->getUser();
        if (!$client instanceof User) {
            throw $this->createAccessDeniedException();
        }
        if ($contractor->getUser()->getId() === $client->getId()) {
            throw $this->createAccessDeniedException('Nie można rozpocząć rozmowy z własnym profilem.');
        }

        $directPairKey = $client->getId().':'.$contractor->getId();
        $conversation = $entityManager->getRepository(Conversation::class)->findOneBy(['directPairKey' => $directPairKey]);
        if ($conversation instanceof Conversation) {
            return $this->redirectToRoute('conversation_show', ['id' => $conversation->getId()]);
        }

        $form = $this->createForm(MessageType::class, new Message());
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $conversation = (new Conversation())
                ->setClient($client)
                ->setContractor($contractor)
                ->setDirectPairKey($directPairKey);
            $message = $form->getData()
                ->setConversation($conversation)
                ->setSender($client);

            $entityManager->persist($conversation);
            $entityManager->persist($message);
            $entityManager->flush();

            return $this->redirectToRoute('conversation_show', ['id' => $conversation->getId()]);
        }

        return $this->render('conversation/start.html.twig', [
            'contractor' => $contractor,
            'form' => $form,
        ], $form->isSubmitted() ? new Response(status: 422) : new Response());
    }

    private function denyUnlessParticipant(Conversation $conversation, User $user): void
    {
        if (
            $conversation->getClient()->getId() !== $user->getId()
            && $conversation->getContractor()->getUser()->getId() !== $user->getId()
        ) {
            throw $this->createNotFoundException('Nie znaleziono rozmowy.');
        }
    }
}
