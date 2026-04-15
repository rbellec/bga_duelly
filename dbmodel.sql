CREATE TABLE IF NOT EXISTS `duelly_card` (
  `card_id` INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `card_type` VARCHAR(20) NOT NULL,
  `card_type_arg` INT(11) NOT NULL,
  `card_location` VARCHAR(20) NOT NULL,
  `card_location_arg` INT(11) NOT NULL,
  PRIMARY KEY (`card_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 AUTO_INCREMENT=1;

CREATE TABLE IF NOT EXISTS `duelly_board` (
  `id` INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `row` TINYINT(2) NOT NULL,
  `col` TINYINT(2) NOT NULL,
  `piece_type` VARCHAR(10) NOT NULL,
  `piece_color` VARCHAR(10) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `position` (`row`, `col`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 AUTO_INCREMENT=1;

ALTER TABLE `player` ADD `saved_card_id` INT(10) DEFAULT NULL;
