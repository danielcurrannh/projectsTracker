ALTER TABLE tickets
    ADD COLUMN status ENUM('Open', 'Closed') NOT NULL DEFAULT 'Open' AFTER title,
    ADD COLUMN branch_created_at DATETIME NULL AFTER github_branch,
    ADD COLUMN closed_at DATETIME NULL AFTER branch_created_at,
    ADD INDEX idx_tickets_status (status);

UPDATE tickets
SET branch_created_at = created_at
WHERE github_branch IS NOT NULL
  AND github_branch <> ''
  AND branch_created_at IS NULL;

CREATE TABLE ticket_commit_snapshots (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ticket_id INT UNSIGNED NOT NULL,
    sha VARCHAR(80) NOT NULL,
    message TEXT NULL,
    author_name VARCHAR(190) NULL,
    author_email VARCHAR(190) NULL,
    committed_at DATETIME NULL,
    html_url VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_ticket_commit_snapshots_ticket FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE,
    UNIQUE KEY uniq_ticket_commit_snapshots_ticket_sha (ticket_id, sha),
    INDEX idx_ticket_commit_snapshots_ticket_id (ticket_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
