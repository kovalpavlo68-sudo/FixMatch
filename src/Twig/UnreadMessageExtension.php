<?php

namespace App\Twig;

use App\Entity\Message;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class UnreadMessageExtension extends AbstractExtension
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly Security $security,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('unread_message_count', $this->getUnreadMessageCount(...)),
        ];
    }

    public function getUnreadMessageCount(): int
    {
        $user = $this->security->getUser();
        if (!$user instanceof User) {
            return 0;
        }

        return (int) $this->entityManager->createQueryBuilder()
            ->select('COUNT(message.id)')
            ->from(Message::class, 'message')
            ->innerJoin('message.conversation', 'conversation')
            ->innerJoin('conversation.contractor', 'contractor')
            ->where('message.readAt IS NULL')
            ->andWhere('message.sender != :user')
            ->andWhere('(conversation.client = :user OR contractor.user = :user)')
            ->setParameter('user', $user)
            ->getQuery()
            ->getSingleScalarResult();
    }
}
