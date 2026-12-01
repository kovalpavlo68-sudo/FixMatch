<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261201000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Tworzy pełny schemat marketplace FixMatch (21 tabel).';
    }

    public function up(Schema $schema): void
    {
        $schemaSql = file_get_contents(__DIR__.'/Version20261201000000.sql');
        if ($schemaSql === false) {
            throw new \RuntimeException('Nie można odczytać definicji schematu FixMatch.');
        }

        foreach (array_filter(array_map('trim', explode(';', $schemaSql))) as $statement) {
            $this->addSql($statement);
        }
    }

    public function down(Schema $schema): void
    {
        foreach ([
            'report', 'contractor_verification', 'contract_status_history', 'job_status_history',
            'notification', 'message', 'conversation', 'review', 'contract', 'bid',
            'portfolio_attachment', 'portfolio_item', 'job_attachment', 'attachment',
            'job_request', 'service_offer_tag', 'tag', 'service_offer', 'category',
            'contractor_profile', '`user`',
        ] as $table) {
            $this->addSql('DROP TABLE '.$table);
        }
    }
}
