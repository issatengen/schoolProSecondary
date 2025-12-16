<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251209104107 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            CREATE TABLE classe (id INT AUTO_INCREMENT NOT NULL, class_code VARCHAR(10) NOT NULL, class_label VARCHAR(50) DEFAULT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE credit (id INT AUTO_INCREMENT NOT NULL, value INT NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE credit_subject (credit_id INT NOT NULL, subject_id INT NOT NULL, INDEX IDX_C14A5955CE062FF9 (credit_id), INDEX IDX_C14A595523EDC87 (subject_id), PRIMARY KEY(credit_id, subject_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE mark (id INT AUTO_INCREMENT NOT NULL, subject_id INT NOT NULL, sequence_id INT NOT NULL, user_id INT NOT NULL, student_id INT NOT NULL, credit_id INT NOT NULL, value INT NOT NULL, date DATE NOT NULL, INDEX IDX_6674F27123EDC87 (subject_id), INDEX IDX_6674F27198FB19AE (sequence_id), INDEX IDX_6674F271A76ED395 (user_id), INDEX IDX_6674F271CB944F1A (student_id), INDEX IDX_6674F271CE062FF9 (credit_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE role (id INT AUTO_INCREMENT NOT NULL, role_code VARCHAR(10) NOT NULL, role_label VARCHAR(30) DEFAULT NULL, role_description VARCHAR(100) DEFAULT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE school_year (id INT AUTO_INCREMENT NOT NULL, school_year_label VARCHAR(10) NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE sequence (id INT AUTO_INCREMENT NOT NULL, term_id INT DEFAULT NULL, school_year_id INT DEFAULT NULL, sequence_code VARCHAR(10) NOT NULL, sequence_label VARCHAR(30) NOT NULL, INDEX IDX_5286D72BE2C35FC (term_id), INDEX IDX_5286D72BD2EECC3F (school_year_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE speciality (id INT AUTO_INCREMENT NOT NULL, speciality_code VARCHAR(10) NOT NULL, speciality_label VARCHAR(30) NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE speciality_classe (speciality_id INT NOT NULL, classe_id INT NOT NULL, INDEX IDX_1887C2543B5A08D7 (speciality_id), INDEX IDX_1887C2548F5EA509 (classe_id), PRIMARY KEY(speciality_id, classe_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE student (id INT AUTO_INCREMENT NOT NULL, classe_id INT NOT NULL, user_id INT DEFAULT NULL, speciality_id INT DEFAULT NULL, matricule VARCHAR(10) NOT NULL, student_name VARCHAR(50) NOT NULL, student_last_name VARCHAR(70) NOT NULL, date_of_birth DATE DEFAULT NULL, sex VARCHAR(20) NOT NULL, address VARCHAR(255) DEFAULT NULL, parent_phone INT DEFAULT NULL, parent_email VARCHAR(100) DEFAULT NULL, stdent_picture VARCHAR(100) DEFAULT NULL, status VARCHAR(10) DEFAULT NULL, INDEX IDX_B723AF338F5EA509 (classe_id), INDEX IDX_B723AF33A76ED395 (user_id), INDEX IDX_B723AF333B5A08D7 (speciality_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE subject (id INT AUTO_INCREMENT NOT NULL, subject_code VARCHAR(10) NOT NULL, subject_label VARCHAR(30) NOT NULL, subject_description VARCHAR(70) DEFAULT NULL, coefficient INT NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE subject_classe (subject_id INT NOT NULL, classe_id INT NOT NULL, INDEX IDX_79E76B123EDC87 (subject_id), INDEX IDX_79E76B18F5EA509 (classe_id), PRIMARY KEY(subject_id, classe_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE term (id INT AUTO_INCREMENT NOT NULL, term_label VARCHAR(70) NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE user (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, password VARCHAR(255) NOT NULL, user_name VARCHAR(70) NOT NULL, user_last_name VARCHAR(70) NOT NULL, phone INT NOT NULL, picture VARCHAR(100) DEFAULT NULL, status VARCHAR(10) NOT NULL, address VARCHAR(150) DEFAULT NULL, UNIQUE INDEX UNIQ_IDENTIFIER_EMAIL (email), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE user_subject (user_id INT NOT NULL, subject_id INT NOT NULL, INDEX IDX_A3C32070A76ED395 (user_id), INDEX IDX_A3C3207023EDC87 (subject_id), PRIMARY KEY(user_id, subject_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE user_role (user_id INT NOT NULL, role_id INT NOT NULL, INDEX IDX_2DE8C6A3A76ED395 (user_id), INDEX IDX_2DE8C6A3D60322AC (role_id), PRIMARY KEY(user_id, role_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)', available_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)', delivered_at DATETIME DEFAULT NULL COMMENT '(DC2Type:datetime_immutable)', INDEX IDX_75EA56E0FB7336F0 (queue_name), INDEX IDX_75EA56E0E3BD61CE (available_at), INDEX IDX_75EA56E016BA31DB (delivered_at), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE credit_subject ADD CONSTRAINT FK_C14A5955CE062FF9 FOREIGN KEY (credit_id) REFERENCES credit (id) ON DELETE CASCADE
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE credit_subject ADD CONSTRAINT FK_C14A595523EDC87 FOREIGN KEY (subject_id) REFERENCES subject (id) ON DELETE CASCADE
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE mark ADD CONSTRAINT FK_6674F27123EDC87 FOREIGN KEY (subject_id) REFERENCES subject (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE mark ADD CONSTRAINT FK_6674F27198FB19AE FOREIGN KEY (sequence_id) REFERENCES sequence (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE mark ADD CONSTRAINT FK_6674F271A76ED395 FOREIGN KEY (user_id) REFERENCES user (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE mark ADD CONSTRAINT FK_6674F271CB944F1A FOREIGN KEY (student_id) REFERENCES student (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE mark ADD CONSTRAINT FK_6674F271CE062FF9 FOREIGN KEY (credit_id) REFERENCES credit (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE sequence ADD CONSTRAINT FK_5286D72BE2C35FC FOREIGN KEY (term_id) REFERENCES term (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE sequence ADD CONSTRAINT FK_5286D72BD2EECC3F FOREIGN KEY (school_year_id) REFERENCES school_year (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE speciality_classe ADD CONSTRAINT FK_1887C2543B5A08D7 FOREIGN KEY (speciality_id) REFERENCES speciality (id) ON DELETE CASCADE
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE speciality_classe ADD CONSTRAINT FK_1887C2548F5EA509 FOREIGN KEY (classe_id) REFERENCES classe (id) ON DELETE CASCADE
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE student ADD CONSTRAINT FK_B723AF338F5EA509 FOREIGN KEY (classe_id) REFERENCES classe (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE student ADD CONSTRAINT FK_B723AF33A76ED395 FOREIGN KEY (user_id) REFERENCES user (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE student ADD CONSTRAINT FK_B723AF333B5A08D7 FOREIGN KEY (speciality_id) REFERENCES speciality (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE subject_classe ADD CONSTRAINT FK_79E76B123EDC87 FOREIGN KEY (subject_id) REFERENCES subject (id) ON DELETE CASCADE
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE subject_classe ADD CONSTRAINT FK_79E76B18F5EA509 FOREIGN KEY (classe_id) REFERENCES classe (id) ON DELETE CASCADE
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE user_subject ADD CONSTRAINT FK_A3C32070A76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE user_subject ADD CONSTRAINT FK_A3C3207023EDC87 FOREIGN KEY (subject_id) REFERENCES subject (id) ON DELETE CASCADE
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE user_role ADD CONSTRAINT FK_2DE8C6A3A76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE user_role ADD CONSTRAINT FK_2DE8C6A3D60322AC FOREIGN KEY (role_id) REFERENCES role (id) ON DELETE CASCADE
        SQL);
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            ALTER TABLE credit_subject DROP FOREIGN KEY FK_C14A5955CE062FF9
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE credit_subject DROP FOREIGN KEY FK_C14A595523EDC87
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE mark DROP FOREIGN KEY FK_6674F27123EDC87
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE mark DROP FOREIGN KEY FK_6674F27198FB19AE
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE mark DROP FOREIGN KEY FK_6674F271A76ED395
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE mark DROP FOREIGN KEY FK_6674F271CB944F1A
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE mark DROP FOREIGN KEY FK_6674F271CE062FF9
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE sequence DROP FOREIGN KEY FK_5286D72BE2C35FC
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE sequence DROP FOREIGN KEY FK_5286D72BD2EECC3F
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE speciality_classe DROP FOREIGN KEY FK_1887C2543B5A08D7
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE speciality_classe DROP FOREIGN KEY FK_1887C2548F5EA509
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE student DROP FOREIGN KEY FK_B723AF338F5EA509
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE student DROP FOREIGN KEY FK_B723AF33A76ED395
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE student DROP FOREIGN KEY FK_B723AF333B5A08D7
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE subject_classe DROP FOREIGN KEY FK_79E76B123EDC87
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE subject_classe DROP FOREIGN KEY FK_79E76B18F5EA509
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE user_subject DROP FOREIGN KEY FK_A3C32070A76ED395
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE user_subject DROP FOREIGN KEY FK_A3C3207023EDC87
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE user_role DROP FOREIGN KEY FK_2DE8C6A3A76ED395
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE user_role DROP FOREIGN KEY FK_2DE8C6A3D60322AC
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE classe
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE credit
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE credit_subject
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE mark
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE role
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE school_year
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE sequence
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE speciality
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE speciality_classe
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE student
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE subject
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE subject_classe
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE term
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE user
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE user_subject
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE user_role
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE messenger_messages
        SQL);
    }
}
