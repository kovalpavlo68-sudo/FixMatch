<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261208125300 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Umożliwia rozmowy bez powiązanego zlecenia.';
    }

    public function isTransactional(): bool
    {
        return false;
    }

    public function up(Schema $schema): void
    {
        $this->rebuildConversationTable(true);
    }

    public function down(Schema $schema): void
    {
        $this->rebuildConversationTable(false);
    }

    private function rebuildConversationTable(bool $jobIsNullable): void
    {
        $jobColumn = $jobIsNullable ? 'INTEGER DEFAULT NULL' : 'INTEGER NOT NULL';
        $conversationCopyFilter = $jobIsNullable ? '' : ' WHERE job_id IS NOT NULL';
        $directPairColumn = $jobIsNullable
            ? 'direct_pair_key VARCHAR(100) DEFAULT NULL,'
            : '';
        $directPairConstraint = $jobIsNullable
            ? ', CONSTRAINT uniq_conversation_direct_pair UNIQUE (direct_pair_key)'
            : '';
        $conversationColumns = $jobIsNullable
            ? 'id, created_at, job_id, client_id, contractor_id, direct_pair_key'
            : 'id, created_at, job_id, client_id, contractor_id';
        $conversationValues = $jobIsNullable
            ? 'id, created_at, job_id, client_id, contractor_id, NULL'
            : 'id, created_at, job_id, client_id, contractor_id';
        $messageCopyFilter = $jobIsNullable
            ? ''
            : ' WHERE conversation_id IN (SELECT id FROM conversation_new)';

        $this->addSql('PRAGMA foreign_keys=OFF');
        $this->addSql('ALTER TABLE message RENAME TO message_old');
        $this->addSql('ALTER TABLE conversation RENAME TO conversation_old');
        $this->addSql("CREATE TABLE conversation_new (
            id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
            created_at DATETIME NOT NULL,
            job_id $jobColumn,
            client_id INTEGER NOT NULL,
            contractor_id INTEGER NOT NULL,
            $directPairColumn
            CONSTRAINT FK_8A8E26E9BE04EA9 FOREIGN KEY (job_id) REFERENCES job_request (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE,
            CONSTRAINT FK_8A8E26E919EB6921 FOREIGN KEY (client_id) REFERENCES \"user\" (id) NOT DEFERRABLE INITIALLY IMMEDIATE,
            CONSTRAINT FK_8A8E26E9B0265DC7 FOREIGN KEY (contractor_id) REFERENCES contractor_profile (id) NOT DEFERRABLE INITIALLY IMMEDIATE
            $directPairConstraint
        )");
        $this->addSql("INSERT INTO conversation_new ($conversationColumns)
            SELECT $conversationValues FROM conversation_old$conversationCopyFilter");
        $this->addSql('CREATE TABLE message_new (
            id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
            content CLOB NOT NULL,
            created_at DATETIME NOT NULL,
            read_at DATETIME DEFAULT NULL,
            conversation_id INTEGER NOT NULL,
            sender_id INTEGER NOT NULL,
            CONSTRAINT FK_B6BD307F9AC0396 FOREIGN KEY (conversation_id) REFERENCES conversation_new (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE,
            CONSTRAINT FK_B6BD307FF624B39D FOREIGN KEY (sender_id) REFERENCES "user" (id) NOT DEFERRABLE INITIALLY IMMEDIATE
        )');
        $this->addSql("INSERT INTO message_new (id, content, created_at, read_at, conversation_id, sender_id)
            SELECT id, content, created_at, read_at, conversation_id, sender_id FROM message_old$messageCopyFilter");
        $this->addSql('DROP TABLE message_old');
        $this->addSql('DROP TABLE conversation_old');
        $this->addSql('ALTER TABLE conversation_new RENAME TO conversation');
        $this->addSql('ALTER TABLE message_new RENAME TO message');
        $this->addSql('CREATE INDEX IDX_8A8E26E9BE04EA9 ON conversation (job_id)');
        $this->addSql('CREATE INDEX IDX_8A8E26E919EB6921 ON conversation (client_id)');
        $this->addSql('CREATE INDEX IDX_8A8E26E9B0265DC7 ON conversation (contractor_id)');
        $this->addSql('CREATE INDEX IDX_B6BD307F9AC0396 ON message (conversation_id)');
        $this->addSql('CREATE INDEX IDX_B6BD307FF624B39D ON message (sender_id)');
        $this->addSql('PRAGMA foreign_keys=ON');
    }
}
