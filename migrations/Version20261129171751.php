<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261129171751 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        if ($schema->getTable('booking')->hasIndex('uniq_booking_slot')) {
            $this->addSql('DROP INDEX uniq_booking_slot ON booking');
        }
    }

    public function down(Schema $schema): void
    {
        if (!$schema->getTable('booking')->hasIndex('uniq_booking_slot')) {
            $this->addSql('CREATE UNIQUE INDEX uniq_booking_slot ON booking (etablissement_id, slot_start)');
        }
    }
}
