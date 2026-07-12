USE `armorbullet_host`;

ALTER TABLE chat_messages
  ADD COLUMN IF NOT EXISTS attachment_url VARCHAR(255) NULL AFTER body,
  ADD COLUMN IF NOT EXISTS attachment_mime VARCHAR(50) NULL AFTER attachment_url;
