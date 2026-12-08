<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261208130400 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Tworzy rozmowy i pierwsze wiadomości dla wcześniej wysłanych ofert.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('INSERT INTO conversation (created_at, job_id, client_id, contractor_id, direct_pair_key)
            SELECT bid.created_at, bid.job_id, job_request.client_id, bid.contractor_id, NULL
            FROM bid
            INNER JOIN job_request ON job_request.id = bid.job_id
            WHERE NOT EXISTS (
                SELECT 1 FROM conversation
                WHERE conversation.job_id = bid.job_id
                  AND conversation.contractor_id = bid.contractor_id
            )');
        $this->addSql('INSERT INTO message (content, created_at, read_at, conversation_id, sender_id)
            SELECT bid.message, bid.created_at, NULL, conversation.id, contractor_profile.user_id
            FROM bid
            INNER JOIN conversation
                ON conversation.job_id = bid.job_id
               AND conversation.contractor_id = bid.contractor_id
            INNER JOIN contractor_profile ON contractor_profile.id = bid.contractor_id
            WHERE NOT EXISTS (
                SELECT 1 FROM message
                WHERE message.conversation_id = conversation.id
                  AND message.sender_id = contractor_profile.user_id
                  AND message.content = bid.message
            )');
    }

    public function down(Schema $schema): void
    {
    }
}
