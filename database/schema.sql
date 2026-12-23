CREATE TABLE commission_levels (
    level INT UNSIGNED PRIMARY KEY,
    percentage DECIMAL(7,4) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE rates (
    currency CHAR(3) PRIMARY KEY,
    rate DECIMAL(22,11) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE commissions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reseller_id BIGINT UNSIGNED NOT NULL,
    source_tx_id VARCHAR(128) NOT NULL,
    reseller_level INT UNSIGNED NOT NULL,
    ggr_usd DECIMAL(20,2) NOT NULL,
    percentage DECIMAL(7,4) NOT NULL,
    commission_usd DECIMAL(20,2) NOT NULL,
    payout_amount DECIMAL(20,2) NOT NULL,
    payout_currency CHAR(3) NOT NULL,
    exchange_rate DECIMAL(22,11) NOT NULL,
    UNIQUE KEY uq_reseller_tx (reseller_id, source_tx_id)
) ENGINE=InnoDB;

INSERT INTO commission_levels (level, percentage) VALUES
    (1, 5),
    (2, 3),
    (3, 2),
    (4, 1),
    (5, 0.5);

INSERT INTO rates (currency, rate) VALUES ('AMD', 0.00256410256);
