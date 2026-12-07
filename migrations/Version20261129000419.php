<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261129000419 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE app_user (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, roles JSON NOT NULL, password VARCHAR(255) NOT NULL, full_name VARCHAR(120) NOT NULL, phone VARCHAR(30) DEFAULT NULL, active TINYINT NOT NULL, UNIQUE INDEX UNIQ_88BDF3E9E7927C74 (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE audit_log (id INT AUTO_INCREMENT NOT NULL, actor VARCHAR(120) NOT NULL, action VARCHAR(120) NOT NULL, details LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE booking (id INT AUTO_INCREMENT NOT NULL, guest_name VARCHAR(120) NOT NULL, guest_phone VARCHAR(30) NOT NULL, guest_email VARCHAR(180) DEFAULT NULL, notes LONGTEXT DEFAULT NULL, slot_start DATETIME NOT NULL, slot_end DATETIME NOT NULL, status VARCHAR(20) NOT NULL, created_at DATETIME NOT NULL, etablissement_id INT NOT NULL, service_id INT NOT NULL, client_id INT DEFAULT NULL, UNIQUE INDEX uniq_booking_slot (etablissement_id, slot_start), INDEX IDX_E00CEDDEFF631228 (etablissement_id), INDEX IDX_E00CEDDEED5CA9E6 (service_id), INDEX IDX_E00CEDDE19EB6921 (client_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE closure (id INT AUTO_INCREMENT NOT NULL, date DATE NOT NULL, reason VARCHAR(160) DEFAULT NULL, etablissement_id INT NOT NULL, INDEX IDX_48078DD1FF631228 (etablissement_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE etablissement (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(120) NOT NULL, address VARCHAR(255) DEFAULT NULL, phone VARCHAR(80) DEFAULT NULL, whatsapp VARCHAR(80) DEFAULT NULL, opening_hours_text VARCHAR(255) DEFAULT NULL, image VARCHAR(255) DEFAULT NULL, active TINYINT NOT NULL, sort_order INT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE gift_card (id INT AUTO_INCREMENT NOT NULL, code VARCHAR(32) NOT NULL, points_value INT NOT NULL, redeemed TINYINT NOT NULL, owner_id INT DEFAULT NULL, UNIQUE INDEX UNIQ_E4696A8E77153098 (code), INDEX IDX_E4696A8E7E3C61F9 (owner_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE loyalty_account (id INT AUTO_INCREMENT NOT NULL, balance INT NOT NULL, user_id INT NOT NULL, UNIQUE INDEX UNIQ_11F7BE17A76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE loyalty_transaction (id INT AUTO_INCREMENT NOT NULL, points INT NOT NULL, reason VARCHAR(120) NOT NULL, created_at DATETIME NOT NULL, account_id INT NOT NULL, INDEX IDX_4CE4AEC19B6B5FBA (account_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE offer (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(160) NOT NULL, description LONGTEXT DEFAULT NULL, starts_at DATETIME DEFAULT NULL, ends_at DATETIME DEFAULT NULL, active TINYINT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE opening_hours (id INT AUTO_INCREMENT NOT NULL, day_of_week INT NOT NULL, opens_at VARCHAR(5) NOT NULL, closes_at VARCHAR(5) NOT NULL, closed TINYINT NOT NULL, etablissement_id INT NOT NULL, INDEX IDX_2640C10BFF631228 (etablissement_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE promo_code (id INT AUTO_INCREMENT NOT NULL, code VARCHAR(32) NOT NULL, name VARCHAR(160) NOT NULL, discount_percent INT NOT NULL, valid_from DATETIME DEFAULT NULL, valid_until DATETIME DEFAULT NULL, active TINYINT NOT NULL, UNIQUE INDEX UNIQ_3D8C939E77153098 (code), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE realisation (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(160) NOT NULL, still_image VARCHAR(255) NOT NULL, video VARCHAR(255) DEFAULT NULL, instagram_url VARCHAR(255) NOT NULL, type VARCHAR(10) NOT NULL, published TINYINT NOT NULL, sort_order INT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE reward (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(160) NOT NULL, description LONGTEXT DEFAULT NULL, points_cost INT NOT NULL, active TINYINT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE service (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(160) NOT NULL, description LONGTEXT DEFAULT NULL, price NUMERIC(10, 3) NOT NULL, duration_minutes INT NOT NULL, image VARCHAR(255) DEFAULT NULL, active TINYINT NOT NULL, category_id INT NOT NULL, INDEX IDX_E19D9AD212469DE2 (category_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE service_category (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(120) NOT NULL, description VARCHAR(255) DEFAULT NULL, image VARCHAR(255) DEFAULT NULL, active TINYINT NOT NULL, sort_order INT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE setting (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(120) NOT NULL, value LONGTEXT DEFAULT NULL, UNIQUE INDEX UNIQ_9F74B8985E237E06 (name), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE booking ADD CONSTRAINT FK_E00CEDDEFF631228 FOREIGN KEY (etablissement_id) REFERENCES etablissement (id)');
        $this->addSql('ALTER TABLE booking ADD CONSTRAINT FK_E00CEDDEED5CA9E6 FOREIGN KEY (service_id) REFERENCES service (id)');
        $this->addSql('ALTER TABLE booking ADD CONSTRAINT FK_E00CEDDE19EB6921 FOREIGN KEY (client_id) REFERENCES app_user (id)');
        $this->addSql('ALTER TABLE closure ADD CONSTRAINT FK_48078DD1FF631228 FOREIGN KEY (etablissement_id) REFERENCES etablissement (id)');
        $this->addSql('ALTER TABLE gift_card ADD CONSTRAINT FK_E4696A8E7E3C61F9 FOREIGN KEY (owner_id) REFERENCES app_user (id)');
        $this->addSql('ALTER TABLE loyalty_account ADD CONSTRAINT FK_11F7BE17A76ED395 FOREIGN KEY (user_id) REFERENCES app_user (id)');
        $this->addSql('ALTER TABLE loyalty_transaction ADD CONSTRAINT FK_4CE4AEC19B6B5FBA FOREIGN KEY (account_id) REFERENCES loyalty_account (id)');
        $this->addSql('ALTER TABLE opening_hours ADD CONSTRAINT FK_2640C10BFF631228 FOREIGN KEY (etablissement_id) REFERENCES etablissement (id)');
        $this->addSql('ALTER TABLE service ADD CONSTRAINT FK_E19D9AD212469DE2 FOREIGN KEY (category_id) REFERENCES service_category (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE booking DROP FOREIGN KEY FK_E00CEDDEFF631228');
        $this->addSql('ALTER TABLE booking DROP FOREIGN KEY FK_E00CEDDEED5CA9E6');
        $this->addSql('ALTER TABLE booking DROP FOREIGN KEY FK_E00CEDDE19EB6921');
        $this->addSql('ALTER TABLE closure DROP FOREIGN KEY FK_48078DD1FF631228');
        $this->addSql('ALTER TABLE gift_card DROP FOREIGN KEY FK_E4696A8E7E3C61F9');
        $this->addSql('ALTER TABLE loyalty_account DROP FOREIGN KEY FK_11F7BE17A76ED395');
        $this->addSql('ALTER TABLE loyalty_transaction DROP FOREIGN KEY FK_4CE4AEC19B6B5FBA');
        $this->addSql('ALTER TABLE opening_hours DROP FOREIGN KEY FK_2640C10BFF631228');
        $this->addSql('ALTER TABLE service DROP FOREIGN KEY FK_E19D9AD212469DE2');
        $this->addSql('DROP TABLE app_user');
        $this->addSql('DROP TABLE audit_log');
        $this->addSql('DROP TABLE booking');
        $this->addSql('DROP TABLE closure');
        $this->addSql('DROP TABLE etablissement');
        $this->addSql('DROP TABLE gift_card');
        $this->addSql('DROP TABLE loyalty_account');
        $this->addSql('DROP TABLE loyalty_transaction');
        $this->addSql('DROP TABLE offer');
        $this->addSql('DROP TABLE opening_hours');
        $this->addSql('DROP TABLE promo_code');
        $this->addSql('DROP TABLE realisation');
        $this->addSql('DROP TABLE reward');
        $this->addSql('DROP TABLE service');
        $this->addSql('DROP TABLE service_category');
        $this->addSql('DROP TABLE setting');
    }
}
