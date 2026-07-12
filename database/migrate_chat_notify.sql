USE `armorbullet_host`;

-- Anti-spam throttle: last time we emailed support about this thread while it
-- was waiting on a human. Cleared whenever an admin acts (reply/take/transfer)
-- so the next customer message re-arms exactly one notification.
ALTER TABLE chat_threads
  ADD COLUMN IF NOT EXISTS support_notified_at DATETIME NULL AFTER assigned_admin_id;
