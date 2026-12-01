-- Stores work independently. Safe on live data: adds one optional column and fills it.
-- Run this in phpMyAdmin BEFORE pulling the new code.

-- 1) Each invoice records the store it was sold from.
ALTER TABLE `invoices`
    ADD COLUMN `store_id` INT NULL DEFAULT NULL AFTER `company_id`,
    ADD INDEX `invoices_store_id_index` (`store_id`);

-- 2) Existing invoices: use the store of the invoice's customer
--    (this is how the system decided an invoice's store until now).
UPDATE `invoices` i
JOIN `customers` c ON c.id = i.customer_id
SET i.store_id = c.store_id
WHERE i.store_id IS NULL;

-- 3) Check: invoices per store (a NULL row means invoices whose customer has no store).
SELECT s.name AS store, COUNT(*) AS invoices
FROM `invoices` i
LEFT JOIN `stores` s ON s.id = i.store_id
GROUP BY s.name;

-- 4) Check: which store each user works in. Cashiers only see this store.
--    Fix any wrong ones in Security > Users > Actions > Assign Store.
SELECT u.first_name, u.email, u.role, s.name AS store
FROM `users` u
LEFT JOIN `stores` s ON s.id = u.office_location
ORDER BY s.name, u.first_name;
