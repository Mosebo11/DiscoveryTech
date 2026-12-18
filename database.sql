-- Lokisa Software database schema
-- In InfinityFree phpMyAdmin, first select the database created in your hosting control panel.
-- Then import this file. Do not add CREATE DATABASE or USE statements here.

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS admins (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_admin_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS messages (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_messages_created_at (created_at),
    KEY idx_messages_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS services (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS projects (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    category VARCHAR(80) NOT NULL DEFAULT '',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO services (title, description)
SELECT 'Custom Software Development', 'Purpose-built websites, business systems and backend applications designed around your workflow.'
WHERE NOT EXISTS (SELECT 1 FROM services);

INSERT INTO services (title, description)
SELECT 'Cloud & Digital Infrastructure', 'Practical cloud deployment, hosting guidance, integrations and reliable digital infrastructure.'
WHERE (SELECT COUNT(*) FROM services) = 1;

INSERT INTO services (title, description)
SELECT 'Mobile Applications', 'User-friendly mobile experiences and cross-platform application development.'
WHERE (SELECT COUNT(*) FROM services) = 2;

INSERT INTO services (title, description)
SELECT 'AI & Intelligent Automation', 'AI-powered tools, chatbots, workflow automation and data-driven solutions.'
WHERE (SELECT COUNT(*) FROM services) = 3;

INSERT INTO projects (title, description, category)
SELECT 'Business Management Platform', 'A concept for streamlining business operations, records and everyday workflows.', 'Web application'
WHERE NOT EXISTS (SELECT 1 FROM projects);

INSERT INTO projects (title, description, category)
SELECT 'Analytics Dashboard', 'A data dashboard concept that turns operational information into clear business insights.', 'Data analytics'
WHERE (SELECT COUNT(*) FROM projects) = 1;

INSERT INTO projects (title, description, category)
SELECT 'AI Customer Assistant', 'An intelligent customer support concept for answering questions and improving response times.', 'Artificial intelligence'
WHERE (SELECT COUNT(*) FROM projects) = 2;
