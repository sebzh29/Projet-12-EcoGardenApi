<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261030070257 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Creation des utilisateurs, conseils, mois et de leur table de liaison';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE conseil (id INT AUTO_INCREMENT NOT NULL, contenu LONGTEXT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE conseil_mois (conseil_id INT NOT NULL, mois_id INT NOT NULL, INDEX IDX_5591B2C3668A3E03 (conseil_id), INDEX IDX_5591B2C3FA0749B8 (mois_id), PRIMARY KEY (conseil_id, mois_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE mois (id INT AUTO_INCREMENT NOT NULL, numero SMALLINT NOT NULL, UNIQUE INDEX UNIQ_D6B08CB7F55AE19E (numero), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE user (id INT AUTO_INCREMENT NOT NULL, login VARCHAR(180) NOT NULL, roles JSON NOT NULL, password VARCHAR(255) NOT NULL, ville VARCHAR(100) NOT NULL, UNIQUE INDEX UNIQ_IDENTIFIER_LOGIN (login), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE conseil_mois ADD CONSTRAINT FK_5591B2C3668A3E03 FOREIGN KEY (conseil_id) REFERENCES conseil (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE conseil_mois ADD CONSTRAINT FK_5591B2C3FA0749B8 FOREIGN KEY (mois_id) REFERENCES mois (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE conseil_mois DROP FOREIGN KEY FK_5591B2C3668A3E03');
        $this->addSql('ALTER TABLE conseil_mois DROP FOREIGN KEY FK_5591B2C3FA0749B8');
        $this->addSql('DROP TABLE conseil');
        $this->addSql('DROP TABLE conseil_mois');
        $this->addSql('DROP TABLE mois');
        $this->addSql('DROP TABLE user');
    }
}
