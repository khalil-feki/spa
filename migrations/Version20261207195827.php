<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261207195827 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE booking ADD price_at_booking NUMERIC(10, 3) DEFAULT NULL, ADD final_price NUMERIC(10, 3) DEFAULT NULL, ADD discount_percent INT NOT NULL, ADD loyalty_awarded_at DATETIME DEFAULT NULL, ADD offer_id INT DEFAULT NULL, ADD promo_code_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE booking ADD CONSTRAINT FK_E00CEDDE53C674EE FOREIGN KEY (offer_id) REFERENCES offer (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE booking ADD CONSTRAINT FK_E00CEDDE2FAE4625 FOREIGN KEY (promo_code_id) REFERENCES promo_code (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_E00CEDDE53C674EE ON booking (offer_id)');
        $this->addSql('CREATE INDEX IDX_E00CEDDE2FAE4625 ON booking (promo_code_id)');
        $this->addSql('ALTER TABLE offer ADD discount_percent INT NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE booking DROP FOREIGN KEY FK_E00CEDDE53C674EE');
        $this->addSql('ALTER TABLE booking DROP FOREIGN KEY FK_E00CEDDE2FAE4625');
        $this->addSql('DROP INDEX IDX_E00CEDDE53C674EE ON booking');
        $this->addSql('DROP INDEX IDX_E00CEDDE2FAE4625 ON booking');
        $this->addSql('ALTER TABLE booking DROP price_at_booking, DROP final_price, DROP discount_percent, DROP loyalty_awarded_at, DROP offer_id, DROP promo_code_id');
        $this->addSql('ALTER TABLE offer DROP discount_percent');
    }
}
