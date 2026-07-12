USE `armorbullet_host`;

ALTER TABLE chat_messages
  MODIFY COLUMN sender_type ENUM('admin','customer','ai') NOT NULL;

ALTER TABLE chat_threads
  ADD COLUMN IF NOT EXISTS mode ENUM('ai','human') NOT NULL DEFAULT 'ai' AFTER status,
  ADD COLUMN IF NOT EXISTS last_message_at DATETIME NULL AFTER updated_at;
