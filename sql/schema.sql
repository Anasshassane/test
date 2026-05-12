-- schema.sql — Base de données Budget App
-- Compatible MySQL 5.7+ / MariaDB 10.3+

CREATE DATABASE IF NOT EXISTS budget_app
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE budget_app;

-- ── Table users ──────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS users (
  id            INT            AUTO_INCREMENT PRIMARY KEY,
  first_name    VARCHAR(50)    NOT NULL,
  last_name     VARCHAR(50)    NOT NULL,
  email         VARCHAR(255)   NOT NULL UNIQUE,
  password_hash VARCHAR(255)   NOT NULL,
  currency      VARCHAR(5)     NOT NULL DEFAULT 'EUR',
  created_at    TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Table categories ─────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS categories (
  id         INT          AUTO_INCREMENT PRIMARY KEY,
  name       VARCHAR(100) NOT NULL,
  color      CHAR(7)      NOT NULL DEFAULT '#cccccc',
  icon       VARCHAR(100) DEFAULT NULL,
  user_id    INT          NOT NULL,
  created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_categories_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Table transactions ───────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS transactions (
  id          INT            AUTO_INCREMENT PRIMARY KEY,
  amount      DECIMAL(12,2)  NOT NULL,
  type        ENUM('income','expense') NOT NULL,
  date        DATE           NOT NULL,
  note        VARCHAR(255)   DEFAULT NULL,
  category_id INT            DEFAULT NULL,
  user_id     INT            NOT NULL,
  created_at  TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
  FOREIGN KEY (user_id)     REFERENCES users(id)      ON DELETE CASCADE,
  INDEX idx_transactions_user_date (user_id, date),
  INDEX idx_transactions_category  (category_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Table savings_goals ─────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS savings_goals (
  id           INT            AUTO_INCREMENT PRIMARY KEY,
  name         VARCHAR(100)   NOT NULL,
  target_amount DECIMAL(12,2) NOT NULL,
  current_amount DECIMAL(12,2) DEFAULT 0,
  deadline     DATE           DEFAULT NULL,
  icon         VARCHAR(50)    DEFAULT '🎯',
  user_id      INT            NOT NULL,
  created_at   TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_savings_goals_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ── Table budgets ────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS budgets (
  id           INT           AUTO_INCREMENT PRIMARY KEY,
  limit_amount DECIMAL(12,2) NOT NULL,
  period_start DATE          NOT NULL,
  period_end   DATE          NOT NULL,
  category_id  INT           DEFAULT NULL,
  user_id      INT           NOT NULL,
  created_at   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
  FOREIGN KEY (user_id)     REFERENCES users(id)      ON DELETE CASCADE,
  INDEX idx_budgets_user   (user_id),
  INDEX idx_budgets_period (period_start, period_end)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
