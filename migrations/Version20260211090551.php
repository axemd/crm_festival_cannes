<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260211090551 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE action (id INT AUTO_INCREMENT NOT NULL, type VARCHAR(20) NOT NULL, contenu LONGTEXT NOT NULL, effectuee TINYINT DEFAULT 0 NOT NULL, date_creation DATETIME DEFAULT NULL, vip_id INT NOT NULL, staff_id INT NOT NULL, executee_par_id INT DEFAULT NULL, INDEX IDX_47CC8C92AA4E6FD (vip_id), INDEX IDX_47CC8C92D4D57CD (staff_id), INDEX IDX_47CC8C92EFBF8D79 (executee_par_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE casting (id INT AUTO_INCREMENT NOT NULL, film_id INT NOT NULL, vip_id INT NOT NULL, INDEX IDX_D11BBA50567F5183 (film_id), INDEX IDX_D11BBA50AA4E6FD (vip_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE echange (id INT AUTO_INCREMENT NOT NULL, contenu LONGTEXT NOT NULL, date DATETIME NOT NULL, destinataire_id INT NOT NULL, expediteur_id INT NOT NULL, INDEX IDX_B577E3BFA4F84F6E (destinataire_id), INDEX IDX_B577E3BF10335F61 (expediteur_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE festival_config (id INT AUTO_INCREMENT NOT NULL, date_debut DATE NOT NULL, date_fin DATE NOT NULL, cle VARCHAR(255) NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE film (id INT AUTO_INCREMENT NOT NULL, titre VARCHAR(255) NOT NULL, annee_production VARCHAR(255) NOT NULL, annee_sortie VARCHAR(255) NOT NULL, duree INT NOT NULL, synopsis LONGTEXT NOT NULL, selection_id INT NOT NULL, realisateur_id INT NOT NULL, INDEX IDX_8244BE22E48EFE78 (selection_id), INDEX IDX_8244BE22F1D8422E (realisateur_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE hebergement (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(255) NOT NULL, adresse VARCHAR(255) NOT NULL, gerant_id INT NOT NULL, type_hebergement_id INT NOT NULL, INDEX IDX_4852DD9CA500A924 (gerant_id), INDEX IDX_4852DD9C757826F2 (type_hebergement_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE hebergement_service (hebergement_id INT NOT NULL, service_id INT NOT NULL, INDEX IDX_E2B02E023BB0F66 (hebergement_id), INDEX IDX_E2B02E0ED5CA9E6 (service_id), PRIMARY KEY (hebergement_id, service_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE jury (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(255) NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE niveau_prise_en_charge (id INT AUTO_INCREMENT NOT NULL, libelle VARCHAR(255) NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE place (id INT AUTO_INCREMENT NOT NULL, nombre_jour INT NOT NULL, nombre_place INT NOT NULL, hebergement_id INT NOT NULL, INDEX IDX_741D53CD23BB0F66 (hebergement_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE projection (id INT AUTO_INCREMENT NOT NULL, debut DATETIME NOT NULL, fin DATETIME NOT NULL, seance_id INT NOT NULL, INDEX IDX_8004C826E3797A94 (seance_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE relation (id INT AUTO_INCREMENT NOT NULL, echange_id INT NOT NULL, action_id INT NOT NULL, INDEX IDX_6289474913713818 (echange_id), INDEX IDX_628947499D32F035 (action_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE reservation (id INT AUTO_INCREMENT NOT NULL, jour_debut INT NOT NULL, jour_fin INT NOT NULL, nombre_personne INT NOT NULL, vip_id INT NOT NULL, hebergement_id INT NOT NULL, INDEX IDX_42C84955AA4E6FD (vip_id), INDEX IDX_42C8495523BB0F66 (hebergement_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE salle (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(255) NOT NULL, capacite INT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE seance (id INT AUTO_INCREMENT NOT NULL, salle_id INT NOT NULL, film_id INT NOT NULL, INDEX IDX_DF7DFD0EDC304035 (salle_id), INDEX IDX_DF7DFD0E567F5183 (film_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE selection (id INT AUTO_INCREMENT NOT NULL, libelle VARCHAR(255) NOT NULL, jury_id INT DEFAULT NULL, INDEX IDX_96A50CD7E560103C (jury_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE service (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(255) NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE type_hebergement (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(255) NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE user (id INT AUTO_INCREMENT NOT NULL, login VARCHAR(180) NOT NULL, roles JSON NOT NULL, password VARCHAR(255) NOT NULL, prenom VARCHAR(255) NOT NULL, nom VARCHAR(255) NOT NULL, photo VARCHAR(255) DEFAULT NULL, discr VARCHAR(255) NOT NULL, UNIQUE INDEX UNIQ_IDENTIFIER_LOGIN (login), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE vip (fonction VARCHAR(255) NOT NULL, nationalite VARCHAR(255) NOT NULL, coefficient_importance INT NOT NULL, niveau_prise_en_charge_id INT NOT NULL, id INT NOT NULL, INDEX IDX_4B076C222C8D23E2 (niveau_prise_en_charge_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL, available_at DATETIME NOT NULL, delivered_at DATETIME DEFAULT NULL, INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 (queue_name, available_at, delivered_at, id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE action ADD CONSTRAINT FK_47CC8C92AA4E6FD FOREIGN KEY (vip_id) REFERENCES vip (id)');
        $this->addSql('ALTER TABLE action ADD CONSTRAINT FK_47CC8C92D4D57CD FOREIGN KEY (staff_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE action ADD CONSTRAINT FK_47CC8C92EFBF8D79 FOREIGN KEY (executee_par_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE casting ADD CONSTRAINT FK_D11BBA50567F5183 FOREIGN KEY (film_id) REFERENCES film (id)');
        $this->addSql('ALTER TABLE casting ADD CONSTRAINT FK_D11BBA50AA4E6FD FOREIGN KEY (vip_id) REFERENCES vip (id)');
        $this->addSql('ALTER TABLE echange ADD CONSTRAINT FK_B577E3BFA4F84F6E FOREIGN KEY (destinataire_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE echange ADD CONSTRAINT FK_B577E3BF10335F61 FOREIGN KEY (expediteur_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE film ADD CONSTRAINT FK_8244BE22E48EFE78 FOREIGN KEY (selection_id) REFERENCES selection (id)');
        $this->addSql('ALTER TABLE film ADD CONSTRAINT FK_8244BE22F1D8422E FOREIGN KEY (realisateur_id) REFERENCES vip (id)');
        $this->addSql('ALTER TABLE hebergement ADD CONSTRAINT FK_4852DD9CA500A924 FOREIGN KEY (gerant_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE hebergement ADD CONSTRAINT FK_4852DD9C757826F2 FOREIGN KEY (type_hebergement_id) REFERENCES type_hebergement (id)');
        $this->addSql('ALTER TABLE hebergement_service ADD CONSTRAINT FK_E2B02E023BB0F66 FOREIGN KEY (hebergement_id) REFERENCES hebergement (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE hebergement_service ADD CONSTRAINT FK_E2B02E0ED5CA9E6 FOREIGN KEY (service_id) REFERENCES service (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE place ADD CONSTRAINT FK_741D53CD23BB0F66 FOREIGN KEY (hebergement_id) REFERENCES hebergement (id)');
        $this->addSql('ALTER TABLE projection ADD CONSTRAINT FK_8004C826E3797A94 FOREIGN KEY (seance_id) REFERENCES seance (id)');
        $this->addSql('ALTER TABLE relation ADD CONSTRAINT FK_6289474913713818 FOREIGN KEY (echange_id) REFERENCES echange (id)');
        $this->addSql('ALTER TABLE relation ADD CONSTRAINT FK_628947499D32F035 FOREIGN KEY (action_id) REFERENCES action (id)');
        $this->addSql('ALTER TABLE reservation ADD CONSTRAINT FK_42C84955AA4E6FD FOREIGN KEY (vip_id) REFERENCES vip (id)');
        $this->addSql('ALTER TABLE reservation ADD CONSTRAINT FK_42C8495523BB0F66 FOREIGN KEY (hebergement_id) REFERENCES hebergement (id)');
        $this->addSql('ALTER TABLE seance ADD CONSTRAINT FK_DF7DFD0EDC304035 FOREIGN KEY (salle_id) REFERENCES salle (id)');
        $this->addSql('ALTER TABLE seance ADD CONSTRAINT FK_DF7DFD0E567F5183 FOREIGN KEY (film_id) REFERENCES film (id)');
        $this->addSql('ALTER TABLE selection ADD CONSTRAINT FK_96A50CD7E560103C FOREIGN KEY (jury_id) REFERENCES jury (id)');
        $this->addSql('ALTER TABLE vip ADD CONSTRAINT FK_4B076C222C8D23E2 FOREIGN KEY (niveau_prise_en_charge_id) REFERENCES niveau_prise_en_charge (id)');
        $this->addSql('ALTER TABLE vip ADD CONSTRAINT FK_4B076C22BF396750 FOREIGN KEY (id) REFERENCES user (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE action DROP FOREIGN KEY FK_47CC8C92AA4E6FD');
        $this->addSql('ALTER TABLE action DROP FOREIGN KEY FK_47CC8C92D4D57CD');
        $this->addSql('ALTER TABLE action DROP FOREIGN KEY FK_47CC8C92EFBF8D79');
        $this->addSql('ALTER TABLE casting DROP FOREIGN KEY FK_D11BBA50567F5183');
        $this->addSql('ALTER TABLE casting DROP FOREIGN KEY FK_D11BBA50AA4E6FD');
        $this->addSql('ALTER TABLE echange DROP FOREIGN KEY FK_B577E3BFA4F84F6E');
        $this->addSql('ALTER TABLE echange DROP FOREIGN KEY FK_B577E3BF10335F61');
        $this->addSql('ALTER TABLE film DROP FOREIGN KEY FK_8244BE22E48EFE78');
        $this->addSql('ALTER TABLE film DROP FOREIGN KEY FK_8244BE22F1D8422E');
        $this->addSql('ALTER TABLE hebergement DROP FOREIGN KEY FK_4852DD9CA500A924');
        $this->addSql('ALTER TABLE hebergement DROP FOREIGN KEY FK_4852DD9C757826F2');
        $this->addSql('ALTER TABLE hebergement_service DROP FOREIGN KEY FK_E2B02E023BB0F66');
        $this->addSql('ALTER TABLE hebergement_service DROP FOREIGN KEY FK_E2B02E0ED5CA9E6');
        $this->addSql('ALTER TABLE place DROP FOREIGN KEY FK_741D53CD23BB0F66');
        $this->addSql('ALTER TABLE projection DROP FOREIGN KEY FK_8004C826E3797A94');
        $this->addSql('ALTER TABLE relation DROP FOREIGN KEY FK_6289474913713818');
        $this->addSql('ALTER TABLE relation DROP FOREIGN KEY FK_628947499D32F035');
        $this->addSql('ALTER TABLE reservation DROP FOREIGN KEY FK_42C84955AA4E6FD');
        $this->addSql('ALTER TABLE reservation DROP FOREIGN KEY FK_42C8495523BB0F66');
        $this->addSql('ALTER TABLE seance DROP FOREIGN KEY FK_DF7DFD0EDC304035');
        $this->addSql('ALTER TABLE seance DROP FOREIGN KEY FK_DF7DFD0E567F5183');
        $this->addSql('ALTER TABLE selection DROP FOREIGN KEY FK_96A50CD7E560103C');
        $this->addSql('ALTER TABLE vip DROP FOREIGN KEY FK_4B076C222C8D23E2');
        $this->addSql('ALTER TABLE vip DROP FOREIGN KEY FK_4B076C22BF396750');
        $this->addSql('DROP TABLE action');
        $this->addSql('DROP TABLE casting');
        $this->addSql('DROP TABLE echange');
        $this->addSql('DROP TABLE festival_config');
        $this->addSql('DROP TABLE film');
        $this->addSql('DROP TABLE hebergement');
        $this->addSql('DROP TABLE hebergement_service');
        $this->addSql('DROP TABLE jury');
        $this->addSql('DROP TABLE niveau_prise_en_charge');
        $this->addSql('DROP TABLE place');
        $this->addSql('DROP TABLE projection');
        $this->addSql('DROP TABLE relation');
        $this->addSql('DROP TABLE reservation');
        $this->addSql('DROP TABLE salle');
        $this->addSql('DROP TABLE seance');
        $this->addSql('DROP TABLE selection');
        $this->addSql('DROP TABLE service');
        $this->addSql('DROP TABLE type_hebergement');
        $this->addSql('DROP TABLE user');
        $this->addSql('DROP TABLE vip');
        $this->addSql('DROP TABLE messenger_messages');
    }
}
