<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261207193634 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add employee establishment assignments and expiring password reset requests.';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE employee_establishment (user_id INT NOT NULL, etablissement_id INT NOT NULL, INDEX IDX_AD1DC555A76ED395 (user_id), INDEX IDX_AD1DC555FF631228 (etablissement_id), PRIMARY KEY (user_id, etablissement_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE password_reset_request (id INT AUTO_INCREMENT NOT NULL, token_hash VARCHAR(64) NOT NULL, expires_at DATETIME NOT NULL, user_id INT NOT NULL, UNIQUE INDEX UNIQ_C5D0A95AB3BC57DA (token_hash), UNIQUE INDEX UNIQ_C5D0A95AA76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE employee_establishment ADD CONSTRAINT FK_AD1DC555A76ED395 FOREIGN KEY (user_id) REFERENCES app_user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE employee_establishment ADD CONSTRAINT FK_AD1DC555FF631228 FOREIGN KEY (etablissement_id) REFERENCES etablissement (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE password_reset_request ADD CONSTRAINT FK_C5D0A95AA76ED395 FOREIGN KEY (user_id) REFERENCES app_user (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE employee_establishment DROP FOREIGN KEY FK_AD1DC555A76ED395');
        $this->addSql('ALTER TABLE employee_establishment DROP FOREIGN KEY FK_AD1DC555FF631228');
        $this->addSql('ALTER TABLE password_reset_request DROP FOREIGN KEY FK_C5D0A95AA76ED395');
        $this->addSql('DROP TABLE employee_establishment');
        $this->addSql('DROP TABLE password_reset_request');
    }
}
