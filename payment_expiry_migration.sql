ALTER TABLE apipay_requests ADD COLUMN expires_at_unix BIGINT UNSIGNED NULL;
ALTER TABLE deposit_orders ADD COLUMN webhook_received_at TIMESTAMP NULL;
