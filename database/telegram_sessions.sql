-- Tabel sesi percakapan sementara Telegram Bot (TTL 60 menit)
-- Tidak mengubah tabel lama (users, sop_documents, sop_chunks, usage_events)

USE `coplan_mmtctv`;

CREATE TABLE IF NOT EXISTS `telegram_sessions` (
  `chat_id` BIGINT NOT NULL,
  `telegram_user_id` BIGINT NOT NULL,
  `last_update_id` BIGINT NOT NULL DEFAULT 0,
  `history_json` MEDIUMTEXT NULL,
  `last_message_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `expires_at` DATETIME NOT NULL,
  PRIMARY KEY (`chat_id`),
  INDEX `idx_tg_sessions_user` (`telegram_user_id`),
  INDEX `idx_tg_sessions_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
