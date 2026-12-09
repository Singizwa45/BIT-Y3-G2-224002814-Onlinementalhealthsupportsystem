USE mindwell;

ALTER TABLE sessions
    MODIFY status ENUM('requested', 'confirmed', 'denied', 'completed', 'cancelled')
        NOT NULL DEFAULT 'requested',
    ADD COLUMN decision_reason VARCHAR(500) NULL AFTER notes;
