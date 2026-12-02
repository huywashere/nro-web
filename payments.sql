CREATE TABLE IF NOT EXISTS deposit_orders (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  order_id VARCHAR(64) NOT NULL UNIQUE,
  account_id INT NOT NULL,
  method ENUM('momo','bank') NOT NULL,
  amount INT NOT NULL,
  status ENUM('pending','paid','rejected') NOT NULL DEFAULT 'pending',
  provider_transaction_id VARCHAR(100) NULL UNIQUE,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  paid_at TIMESTAMP NULL,
  webhook_received_at TIMESTAMP NULL,
  INDEX (account_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS apipay_requests (
  order_id VARCHAR(64) NOT NULL PRIMARY KEY,
  public_id VARCHAR(100) NOT NULL UNIQUE,
  bank_public_id VARCHAR(100) NOT NULL,
  bank_code VARCHAR(30) NOT NULL,
  account_number VARCHAR(50) NOT NULL,
  pay_url VARCHAR(500) NOT NULL,
  expires_at_unix BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
