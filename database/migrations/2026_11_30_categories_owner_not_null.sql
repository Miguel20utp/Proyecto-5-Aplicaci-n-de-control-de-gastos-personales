-- Existing-install migration. Read database/migrations/README.md first.
-- Run only after the preflight query confirms there are no NULL usuario_id rows.
-- This migration deliberately does not assign owners or delete orphan categories.
ALTER TABLE categorias
    MODIFY usuario_id BIGINT UNSIGNED NOT NULL;
