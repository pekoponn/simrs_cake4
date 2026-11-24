ALTER TABLE `shift_changes`
	ADD COLUMN `is_cancel` INT NULL DEFAULT NULL AFTER `reason`,
	ADD COLUMN `canceled` DATETIME NULL DEFAULT NULL AFTER `is_cancel`,
	ADD COLUMN `cancel_reason` VARCHAR(255) NULL DEFAULT NULL AFTER `canceled`;
