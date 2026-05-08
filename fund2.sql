-- ============================================================
-- Sistema Interclasse SESI-SP 2026  |  Banco: fund2
-- Importar no phpMyAdmin: Importar > Selecionar este arquivo
-- Depois acesse: http://localhost/fund2/setup.php
-- ============================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';
SET foreign_key_checks = 0;

CREATE DATABASE IF NOT EXISTS fund2
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE fund2;

-- ============================================================
-- esportes
-- ============================================================
DROP TABLE IF EXISTS esportes;
CREATE TABLE esportes (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    nome              VARCHAR(100) NOT NULL,
    descricao         VARCHAR(255) DEFAULT NULL,
    series_permitidas VARCHAR(50)  DEFAULT '6,7,8,9'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO esportes (id, nome, descricao) VALUES
(1, 'Handebol Masculino', 'Disputa intensa dentro da quadra. Força, velocidade e trabalho em equipe.'),
(2, 'Handebol Feminino',  'Habilidade, estratégia e entrosamento em cada lance.'),
(3, 'Vôlei Misto',        'Competição mista, unindo precisão e explosão atlética.');
(4, 'Todas as Modalidades',   'Todas as modalidades disponíveis.');

-- ============================================================
-- inscricoes  (inclui coluna turma: A-E)
-- ============================================================
DROP TABLE IF EXISTS inscricao_esportes;
DROP TABLE IF EXISTS chaveamento;
DROP TABLE IF EXISTS inscricoes;

CREATE TABLE inscricoes (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    numero_inscricao VARCHAR(20)  NOT NULL UNIQUE,
    nome_aluno       VARCHAR(200) NOT NULL,
    serie            VARCHAR(10)  NOT NULL,
    turma            CHAR(1)      NOT NULL DEFAULT 'A' COMMENT 'Turma: A, B, C, D ou E',
    data_inscricao   DATETIME     DEFAULT CURRENT_TIMESTAMP,
    ip_address       VARCHAR(45)  DEFAULT NULL,
    aceite_termos    TINYINT(1)   NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- inscricao_esportes
-- ============================================================
CREATE TABLE inscricao_esportes (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    inscricao_id INT NOT NULL,
    esporte_id   INT NOT NULL,
    FOREIGN KEY (inscricao_id) REFERENCES inscricoes(id) ON DELETE CASCADE,
    FOREIGN KEY (esporte_id)   REFERENCES esportes(id)   ON DELETE CASCADE,
    UNIQUE KEY uq (inscricao_id, esporte_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- chaveamento  (manual)
-- ============================================================
CREATE TABLE chaveamento (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    esporte_id     INT          NOT NULL,
    serie          VARCHAR(10)  NOT NULL,
    fase           VARCHAR(50)  NOT NULL,
    numero_partida INT          NOT NULL DEFAULT 1,
    time1          VARCHAR(150) NOT NULL DEFAULT '',
    time2          VARCHAR(150) NOT NULL DEFAULT '',
    placar1        VARCHAR(20)  DEFAULT NULL,
    placar2        VARCHAR(20)  DEFAULT NULL,
    vencedor       VARCHAR(150) DEFAULT NULL,
    data_criacao   DATETIME     DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (esporte_id) REFERENCES esportes(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- admins
-- ============================================================
DROP TABLE IF EXISTS admins;
CREATE TABLE admins (
    id      INT AUTO_INCREMENT PRIMARY KEY,
    usuario VARCHAR(100) NOT NULL UNIQUE,
    senha   VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Senha provisória MD5 de 'senai' — execute setup.php para gerar hash bcrypt seguro
INSERT INTO admins (usuario, senha) VALUES
('admin', 'eaf6c5fe009a07fb3ec3d7f33adcb932');

-- ============================================================
-- Dados de exemplo (20 inscrições com turmas variadas)
-- ============================================================
INSERT INTO inscricoes (numero_inscricao, nome_aluno, serie, turma, data_inscricao, ip_address, aceite_termos) VALUES
('6A-2026-0001', 'Ana Carolina Silva',       '6','A','2026-05-01 08:15:00','127.0.0.1',1),
('6B-2026-0001', 'Bruno Henrique Costa',     '6','B','2026-05-01 09:22:00','127.0.0.1',1),
('6A-2026-0002', 'Carla Fernanda Souza',     '6','A','2026-05-02 10:00:00','127.0.0.1',1),
('6C-2026-0001', 'Diego Martins Alves',      '6','C','2026-05-02 11:30:00','127.0.0.1',1),
('6B-2026-0002', 'Eduarda Pereira Lima',     '6','B','2026-05-03 14:00:00','127.0.0.1',1),
('7A-2026-0001', 'Felipe Rodrigues Nunes',   '7','A','2026-05-01 08:30:00','127.0.0.1',1),
('7A-2026-0002', 'Gabriela Oliveira Pinto',  '7','A','2026-05-01 09:45:00','127.0.0.1',1),
('7B-2026-0001', 'Henrique Santos Melo',     '7','B','2026-05-02 10:15:00','127.0.0.1',1),
('7C-2026-0001', 'Isabela Torres Ramos',     '7','C','2026-05-02 13:00:00','127.0.0.1',1),
('7B-2026-0002', 'João Victor Barbosa',      '7','B','2026-05-03 15:00:00','127.0.0.1',1),
('8A-2026-0001', 'Larissa Moura Teixeira',   '8','A','2026-05-01 08:00:00','127.0.0.1',1),
('8A-2026-0002', 'Mateus Ferreira Gomes',    '8','A','2026-05-01 10:00:00','127.0.0.1',1),
('8B-2026-0001', 'Natália Cruz Carvalho',    '8','B','2026-05-02 09:00:00','127.0.0.1',1),
('8C-2026-0001', 'Otávio Nascimento Lima',   '8','C','2026-05-02 12:30:00','127.0.0.1',1),
('8B-2026-0002', 'Paula Ribeiro Andrade',    '8','B','2026-05-03 08:45:00','127.0.0.1',1),
('9A-2026-0001', 'Rafael Cardoso Vieira',    '9','A','2026-05-01 07:50:00','127.0.0.1',1),
('9A-2026-0002', 'Sabrina Mendes Freitas',   '9','A','2026-05-01 09:10:00','127.0.0.1',1),
('9B-2026-0001', 'Thiago Lopes Macedo',      '9','B','2026-05-02 11:00:00','127.0.0.1',1),
('9B-2026-0002', 'Vanessa Correia Duarte',   '9','B','2026-05-02 14:30:00','127.0.0.1',1),
('9C-2026-0001', 'William Araújo Castro',    '9','C','2026-05-03 16:00:00','127.0.0.1',1);

INSERT INTO inscricao_esportes (inscricao_id, esporte_id) VALUES
(1,1),(1,3),(2,1),(3,2),(3,3),(4,1),(5,2),
(6,1),(6,3),(7,2),(7,3),(8,1),(9,2),(10,3),
(11,2),(11,3),(12,1),(12,3),(13,2),(14,1),(15,3),
(16,1),(16,3),(17,2),(17,3),(18,1),(19,2),(20,3);

INSERT INTO chaveamento (esporte_id, serie, fase, numero_partida, time1, time2, placar1, placar2, vencedor) VALUES
(1,'8','Semifinal',1,'8ºA – Handebol Masc','8ºB – Handebol Masc','20','15','8ºA – Handebol Masc'),
(1,'8','Semifinal',2,'8ºC – Handebol Masc','8ºD – Handebol Masc','18','22','8ºD – Handebol Masc'),
(1,'8','Final',    1,'8ºA – Handebol Masc','8ºD – Handebol Masc', NULL, NULL, NULL);

SET foreign_key_checks = 1;
