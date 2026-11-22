CREATE TABLE IF NOT EXISTS ct_summary_batches (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    input_file_id VARCHAR(128) DEFAULT NULL,
    openai_batch_id VARCHAR(128) DEFAULT NULL,
    status VARCHAR(24) NOT NULL DEFAULT 'preparing',
    completed_requests SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    message VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    finished_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS ct_summary_batch_cakes (
    batch_id INT UNSIGNED NOT NULL,
    cake_id BIGINT UNSIGNED NOT NULL,
    slug VARCHAR(255) NOT NULL,
    title TEXT NOT NULL,
    photo VARCHAR(255) DEFAULT NULL,
    status VARCHAR(16) NOT NULL,
    message VARCHAR(255) DEFAULT NULL,
    PRIMARY KEY (batch_id, cake_id),
    KEY ct_summary_batch_cake (cake_id),
    CONSTRAINT ct_summary_batch_cakes_batch
        FOREIGN KEY (batch_id) REFERENCES ct_summary_batches (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
