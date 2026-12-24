-- Vaccine.Pk — old vaccine card photos attached to child/adult/travel bookings.
-- Spec: VACCINE-PICKER-SPEC.md §4. Run once BEFORE deploying the code that writes it.
-- New table only; no change to wp_child_bookings / wp_adult_bookings / wp_travel_bookings.
-- Rollback: DROP TABLE `wp_booking_cards`;

CREATE TABLE IF NOT EXISTS `wp_booking_cards` (
  `id`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_type` ENUM('child','adult','travel') NOT NULL,
  `booking_id`   BIGINT UNSIGNED NOT NULL,
  `file_path`    VARCHAR(255) NOT NULL,
  `file_size`    INT UNSIGNED NOT NULL,
  `created_at`   DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `booking` (`booking_type`, `booking_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
