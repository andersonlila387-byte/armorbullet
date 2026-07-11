USE `armorbullet_host`;

-- Exact billing term in months (1/3/6/12/24). billing_cycle stays a coarse
-- monthly/yearly/onetime bucket for legacy code paths; cycle_months is the
-- precise term used for renewal dates and refund proration.
ALTER TABLE customer_services
  ADD COLUMN IF NOT EXISTS cycle_months INT UNSIGNED NULL AFTER billing_cycle;
