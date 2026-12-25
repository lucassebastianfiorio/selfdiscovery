<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

final class Schema
{
    public static function migrate(PDO $pdo): void
    {
        // Rename legacy test_variants -> test_modalities BEFORE CREATE TABLE IF NOT EXISTS to avoid FK name collision
        $hasModalities = (bool)$pdo->query("SHOW TABLES LIKE 'test_modalities'")->fetch();
        $hasVariants   = (bool)$pdo->query("SHOW TABLES LIKE 'test_variants'")->fetch();
        if (!$hasModalities && $hasVariants) {
            $pdo->exec('RENAME TABLE test_variants TO test_modalities');
        }

        $statements = [
            // 1. users
            "CREATE TABLE IF NOT EXISTS users (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                email VARCHAR(255) NOT NULL,
                password_hash VARCHAR(255) NOT NULL,
                first_name VARCHAR(100) NOT NULL,
                last_name VARCHAR(100) NOT NULL DEFAULT '',
                lang ENUM('en','es') NOT NULL DEFAULT 'en',
                role ENUM('user','admin') NOT NULL DEFAULT 'user',
                email_verified_at DATETIME NULL DEFAULT NULL,
                reset_token_hash VARCHAR(64) NULL DEFAULT NULL,
                reset_expiry DATETIME NULL DEFAULT NULL,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                deleted_at DATETIME NULL DEFAULT NULL,
                last_login_at DATETIME NULL DEFAULT NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_users_email (email),
                KEY idx_users_role_active (role, is_active),
                KEY idx_users_reset_token (reset_token_hash)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            // 2. user_consents
            "CREATE TABLE IF NOT EXISTS user_consents (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                user_id BIGINT UNSIGNED NOT NULL,
                consent_type VARCHAR(50) NOT NULL,
                consent_version VARCHAR(20) NOT NULL DEFAULT '1.0',
                ip_hash VARCHAR(64) NOT NULL,
                accepted_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                KEY idx_consents_user_type (user_id, consent_type),
                CONSTRAINT fk_consents_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            // 3. settings
            "CREATE TABLE IF NOT EXISTS settings (
                option_key VARCHAR(100) NOT NULL,
                option_value LONGTEXT NULL,
                is_encrypted TINYINT(1) NOT NULL DEFAULT 0,
                updated_at DATETIME NOT NULL,
                PRIMARY KEY (option_key)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            // 4. cache_store
            "CREATE TABLE IF NOT EXISTS cache_store (
                cache_key VARCHAR(120) NOT NULL,
                cache_value LONGTEXT NULL,
                expires_at DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (cache_key),
                KEY idx_cache_expires (expires_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            // 5. audit_logs
            "CREATE TABLE IF NOT EXISTS audit_logs (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                actor_user_id BIGINT UNSIGNED NULL DEFAULT NULL,
                action VARCHAR(80) NOT NULL,
                entity_type VARCHAR(50) NOT NULL,
                entity_id BIGINT UNSIGNED NULL DEFAULT NULL,
                ip_hash VARCHAR(64) NOT NULL,
                metadata_json JSON NULL DEFAULT NULL,
                created_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                KEY idx_audit_action_date (action, created_at),
                KEY idx_audit_entity (entity_type, entity_id),
                CONSTRAINT fk_audit_actor FOREIGN KEY (actor_user_id) REFERENCES users(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            // 6. tests
            "CREATE TABLE IF NOT EXISTS tests (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                slug VARCHAR(100) NOT NULL,
                is_active TINYINT(1) NOT NULL DEFAULT 0,
                is_featured TINYINT(1) NOT NULL DEFAULT 0,
                supports_partner TINYINT(1) NOT NULL DEFAULT 0,
                result_template VARCHAR(50) NOT NULL DEFAULT 'dimensions_donut',
                theme_preset VARCHAR(50) NOT NULL DEFAULT 'coral',
                active_version_id BIGINT UNSIGNED NULL DEFAULT NULL,
                ab_mode ENUM('fixed','split') NOT NULL DEFAULT 'fixed',
                sort_order INT NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_tests_slug (slug),
                KEY idx_tests_active_sort (is_active, sort_order)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            // 7. test_versions
            "CREATE TABLE IF NOT EXISTS test_versions (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                test_id BIGINT UNSIGNED NOT NULL,
                version_number INT NOT NULL,
                status ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
                scoring_algorithm VARCHAR(60) NOT NULL DEFAULT 'dimension_percentage',
                scoring_config_json JSON NULL DEFAULT NULL,
                published_at DATETIME NULL DEFAULT NULL,
                created_by BIGINT UNSIGNED NULL DEFAULT NULL,
                created_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_test_version (test_id, version_number),
                KEY idx_test_version_status (test_id, status),
                CONSTRAINT fk_tv_test FOREIGN KEY (test_id) REFERENCES tests(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            // 8. test_translations
            "CREATE TABLE IF NOT EXISTS test_translations (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                test_version_id BIGINT UNSIGNED NOT NULL,
                lang ENUM('en','es') NOT NULL,
                title VARCHAR(200) NOT NULL,
                subtitle VARCHAR(300) NOT NULL DEFAULT '',
                h1 VARCHAR(200) NOT NULL DEFAULT '',
                seo_title VARCHAR(160) NOT NULL DEFAULT '',
                seo_description VARCHAR(320) NOT NULL DEFAULT '',
                intro_html TEXT NULL,
                benefits_json JSON NULL,
                faq_json JSON NULL,
                cta_label VARCHAR(100) NOT NULL DEFAULT '',
                hero_image VARCHAR(255) NULL DEFAULT NULL,
                disclaimer_text TEXT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_tt_version_lang (test_version_id, lang),
                CONSTRAINT fk_tt_version FOREIGN KEY (test_version_id) REFERENCES test_versions(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            // 9. test_dimensions
            "CREATE TABLE IF NOT EXISTS test_dimensions (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                test_version_id BIGINT UNSIGNED NOT NULL,
                code VARCHAR(20) NOT NULL,
                color_hex VARCHAR(7) NOT NULL DEFAULT '#FD4439',
                icon_svg TEXT NULL,
                name_en VARCHAR(120) NOT NULL,
                name_es VARCHAR(120) NOT NULL,
                short_label_en VARCHAR(60) NOT NULL,
                short_label_es VARCHAR(60) NOT NULL,
                teaser_en TEXT NULL,
                teaser_es TEXT NULL,
                full_report_json_en JSON NULL,
                full_report_json_es JSON NULL,
                sort_order INT NOT NULL DEFAULT 0,
                PRIMARY KEY (id),
                UNIQUE KEY uq_td_version_code (test_version_id, code),
                CONSTRAINT fk_td_version FOREIGN KEY (test_version_id) REFERENCES test_versions(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            // 10. test_modalities
            "CREATE TABLE IF NOT EXISTS test_modalities (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                test_version_id BIGINT UNSIGNED NOT NULL,
                modality_code VARCHAR(30) NOT NULL DEFAULT 'short',
                access_policy ENUM('free','paid') NOT NULL DEFAULT 'free',
                availability_status ENUM('draft','active','inactive','scheduled') NOT NULL DEFAULT 'active',
                available_from DATETIME NULL DEFAULT NULL,
                available_until DATETIME NULL DEFAULT NULL,
                estimated_minutes_min TINYINT UNSIGNED NOT NULL DEFAULT 3,
                estimated_minutes_max TINYINT UNSIGNED NOT NULL DEFAULT 5,
                question_limit INT UNSIGNED NULL DEFAULT NULL,
                scoring_algorithm VARCHAR(60) NULL DEFAULT NULL,
                scoring_config_json JSON NULL DEFAULT NULL,
                evaluated_dimensions_json JSON NULL DEFAULT NULL,
                result_template VARCHAR(50) NOT NULL DEFAULT 'summary_card',
                commercial_copy_json_en JSON NULL DEFAULT NULL,
                commercial_copy_json_es JSON NULL DEFAULT NULL,
                slug VARCHAR(40) NOT NULL,
                name VARCHAR(100) NOT NULL,
                stem_en VARCHAR(255) NULL DEFAULT NULL,
                stem_es VARCHAR(255) NULL DEFAULT NULL,
                interstitial_every INT NOT NULL DEFAULT 0,
                shuffle_questions TINYINT(1) NOT NULL DEFAULT 1,
                is_default TINYINT(1) NOT NULL DEFAULT 0,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                sort_order INT NOT NULL DEFAULT 0,
                PRIMARY KEY (id),
                UNIQUE KEY uq_tvar_version_slug (test_version_id, slug),
                CONSTRAINT fk_tvar_version FOREIGN KEY (test_version_id) REFERENCES test_versions(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            // 11. test_questions
            "CREATE TABLE IF NOT EXISTS test_questions (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                variant_id BIGINT UNSIGNED NOT NULL,
                external_id INT NOT NULL,
                question_type ENUM('single_choice','multiple_choice','scale','binary','weighted') NOT NULL DEFAULT 'single_choice',
                is_required TINYINT(1) NOT NULL DEFAULT 1,
                text_en TEXT NULL,
                text_es TEXT NULL,
                config_json JSON NULL,
                condition_json JSON NULL,
                sort_order INT NOT NULL DEFAULT 0,
                PRIMARY KEY (id),
                KEY idx_tq_variant_sort (variant_id, sort_order),
                CONSTRAINT fk_tq_variant FOREIGN KEY (variant_id) REFERENCES test_modalities(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            // 12. test_options
            "CREATE TABLE IF NOT EXISTS test_options (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                question_id BIGINT UNSIGNED NOT NULL,
                option_label VARCHAR(10) NOT NULL,
                text_en TEXT NOT NULL,
                text_es TEXT NOT NULL,
                dimension_code VARCHAR(20) NULL DEFAULT NULL,
                weight DECIMAL(6,2) NOT NULL DEFAULT 1.00,
                weights_json JSON NULL,
                sort_order INT NOT NULL DEFAULT 0,
                PRIMARY KEY (id),
                KEY idx_to_question_sort (question_id, sort_order),
                CONSTRAINT fk_to_question FOREIGN KEY (question_id) REFERENCES test_questions(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            // 13. test_recommendations
            "CREATE TABLE IF NOT EXISTS test_recommendations (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                source_test_id BIGINT UNSIGNED NOT NULL,
                recommended_test_id BIGINT UNSIGNED NOT NULL,
                reason_en VARCHAR(255) NOT NULL DEFAULT '',
                reason_es VARCHAR(255) NOT NULL DEFAULT '',
                sort_order INT NOT NULL DEFAULT 0,
                PRIMARY KEY (id),
                UNIQUE KEY uq_rec_pair (source_test_id, recommended_test_id),
                CONSTRAINT fk_rec_source FOREIGN KEY (source_test_id) REFERENCES tests(id) ON DELETE CASCADE,
                CONSTRAINT fk_rec_target FOREIGN KEY (recommended_test_id) REFERENCES tests(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            // 14. test_attempts
            "CREATE TABLE IF NOT EXISTS test_attempts (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                attempt_uuid CHAR(36) NOT NULL,
                user_id BIGINT UNSIGNED NULL DEFAULT NULL,
                guest_session_hash VARCHAR(64) NULL DEFAULT NULL,
                test_id BIGINT UNSIGNED NOT NULL,
                test_version_id BIGINT UNSIGNED NOT NULL,
                variant_id BIGINT UNSIGNED NOT NULL,
                lang ENUM('en','es') NOT NULL DEFAULT 'en',
                status ENUM('started','in_progress','completed','abandoned') NOT NULL DEFAULT 'started',
                current_question_index INT NOT NULL DEFAULT 0,
                question_order_json JSON NULL,
                is_admin_test TINYINT(1) NOT NULL DEFAULT 0,
                started_at DATETIME NOT NULL,
                last_activity_at DATETIME NOT NULL,
                completed_at DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_attempt_uuid (attempt_uuid),
                KEY idx_attempt_user_test (user_id, test_id),
                KEY idx_attempt_guest (guest_session_hash),
                KEY idx_attempt_stats (test_id, status, started_at),
                CONSTRAINT fk_ta_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
                CONSTRAINT fk_ta_test FOREIGN KEY (test_id) REFERENCES tests(id),
                CONSTRAINT fk_ta_version FOREIGN KEY (test_version_id) REFERENCES test_versions(id),
                CONSTRAINT fk_ta_variant FOREIGN KEY (variant_id) REFERENCES test_modalities(id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            // 15. attempt_answers
            "CREATE TABLE IF NOT EXISTS attempt_answers (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                attempt_id BIGINT UNSIGNED NOT NULL,
                question_id BIGINT UNSIGNED NOT NULL,
                option_id BIGINT UNSIGNED NULL DEFAULT NULL,
                selected_options_json JSON NULL,
                numeric_value DECIMAL(8,2) NULL DEFAULT NULL,
                answered_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_aa_attempt_question (attempt_id, question_id),
                CONSTRAINT fk_aa_attempt FOREIGN KEY (attempt_id) REFERENCES test_attempts(id) ON DELETE CASCADE,
                CONSTRAINT fk_aa_question FOREIGN KEY (question_id) REFERENCES test_questions(id),
                CONSTRAINT fk_aa_option FOREIGN KEY (option_id) REFERENCES test_options(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            // 16. test_results
            "CREATE TABLE IF NOT EXISTS test_results (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                result_token VARCHAR(64) NOT NULL,
                attempt_id BIGINT UNSIGNED NOT NULL,
                user_id BIGINT UNSIGNED NULL DEFAULT NULL,
                guest_session_hash VARCHAR(64) NULL DEFAULT NULL,
                test_id BIGINT UNSIGNED NOT NULL,
                test_version_id BIGINT UNSIGNED NOT NULL,
                lang ENUM('en','es') NOT NULL DEFAULT 'en',
                algorithm_used VARCHAR(60) NOT NULL,
                scores_json JSON NOT NULL,
                percentages_json JSON NOT NULL,
                primary_code VARCHAR(20) NOT NULL,
                secondary_code VARCHAR(20) NULL DEFAULT NULL,
                interpretation_snapshot_json JSON NOT NULL,
                created_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_result_token (result_token),
                UNIQUE KEY uq_result_attempt (attempt_id),
                KEY idx_result_user_test (user_id, test_id, created_at),
                KEY idx_result_guest (guest_session_hash),
                CONSTRAINT fk_tr_attempt FOREIGN KEY (attempt_id) REFERENCES test_attempts(id),
                CONSTRAINT fk_tr_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
                CONSTRAINT fk_tr_test FOREIGN KEY (test_id) REFERENCES tests(id),
                CONSTRAINT fk_tr_version FOREIGN KEY (test_version_id) REFERENCES test_versions(id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            // 17. products
            "CREATE TABLE IF NOT EXISTS products (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                slug VARCHAR(100) NOT NULL,
                product_type ENUM('single_test','bundle','all_access','couple_report','guide','program') NOT NULL,
                name_en VARCHAR(180) NOT NULL,
                name_es VARCHAR(180) NOT NULL,
                description_en TEXT NULL,
                description_es TEXT NULL,
                price_usd DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                local_currency VARCHAR(3) NOT NULL DEFAULT 'ARS',
                price_local DECIMAL(10,2) NULL DEFAULT NULL,
                compare_at_usd DECIMAL(10,2) NULL DEFAULT NULL,
                duration_days INT NULL DEFAULT NULL,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                sort_order INT NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_products_slug (slug),
                KEY idx_products_type_active (product_type, is_active)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            // 18. product_items
            "CREATE TABLE IF NOT EXISTS product_items (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                product_id BIGINT UNSIGNED NOT NULL,
                item_type ENUM('test_full_report','couple_report','guide','program','all_tests') NOT NULL,
                target_id BIGINT UNSIGNED NULL DEFAULT NULL,
                duration_days_override INT NULL DEFAULT NULL,
                PRIMARY KEY (id),
                KEY idx_pi_product (product_id),
                KEY idx_pi_target (item_type, target_id),
                CONSTRAINT fk_pi_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            // 19. orders
            "CREATE TABLE IF NOT EXISTS orders (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                order_number VARCHAR(32) NOT NULL,
                user_id BIGINT UNSIGNED NOT NULL,
                currency VARCHAR(3) NOT NULL,
                subtotal DECIMAL(10,2) NOT NULL,
                owned_credit_deduction DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                discount_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                total_amount DECIMAL(10,2) NOT NULL,
                gateway ENUM('stripe','mercadopago','bank_transfer','manual') NOT NULL,
                status ENUM('pending','paid','failed','cancelled','refunded','partially_refunded') NOT NULL DEFAULT 'pending',
                context_result_id BIGINT UNSIGNED NULL DEFAULT NULL,
                created_at DATETIME NOT NULL,
                paid_at DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_order_number (order_number),
                KEY idx_orders_user_status (user_id, status),
                KEY idx_orders_created (created_at),
                CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            // 20. order_items
            "CREATE TABLE IF NOT EXISTS order_items (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                order_id BIGINT UNSIGNED NOT NULL,
                product_id BIGINT UNSIGNED NULL DEFAULT NULL,
                product_snapshot_json JSON NOT NULL,
                unit_price DECIMAL(10,2) NOT NULL,
                credit_applied DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                final_price DECIMAL(10,2) NOT NULL,
                PRIMARY KEY (id),
                KEY idx_oi_order (order_id),
                CONSTRAINT fk_oi_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
                CONSTRAINT fk_oi_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            // 21. payments
            "CREATE TABLE IF NOT EXISTS payments (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                order_id BIGINT UNSIGNED NOT NULL,
                gateway ENUM('stripe','mercadopago','bank_transfer','manual') NOT NULL,
                external_session_id VARCHAR(150) NULL DEFAULT NULL,
                external_payment_id VARCHAR(150) NULL DEFAULT NULL,
                idempotency_key VARCHAR(100) NOT NULL,
                amount DECIMAL(10,2) NOT NULL,
                currency VARCHAR(3) NOT NULL,
                status ENUM('initiated','pending','approved','rejected','refunded') NOT NULL DEFAULT 'initiated',
                raw_event_id VARCHAR(150) NULL DEFAULT NULL,
                refunded_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_payments_idempotency (idempotency_key),
                KEY idx_payments_ext_id (external_payment_id),
                KEY idx_payments_event (raw_event_id),
                KEY idx_payments_order_status (order_id, status),
                CONSTRAINT fk_pay_order FOREIGN KEY (order_id) REFERENCES orders(id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            // 22. user_entitlements
            "CREATE TABLE IF NOT EXISTS user_entitlements (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                user_id BIGINT UNSIGNED NOT NULL,
                entitlement_type ENUM('test_full_report','couple_report','guide','program','all_tests') NOT NULL,
                target_id BIGINT UNSIGNED NULL DEFAULT NULL,
                source_order_id BIGINT UNSIGNED NULL DEFAULT NULL,
                granted_by ENUM('purchase','bundle','admin_grant','promo') NOT NULL DEFAULT 'purchase',
                granted_by_admin_id BIGINT UNSIGNED NULL DEFAULT NULL,
                status ENUM('active','revoked','expired') NOT NULL DEFAULT 'active',
                starts_at DATETIME NOT NULL,
                expires_at DATETIME NULL DEFAULT NULL,
                revoked_reason VARCHAR(255) NULL DEFAULT NULL,
                created_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                KEY idx_ent_lookup (user_id, entitlement_type, target_id, status),
                KEY idx_ent_expires (expires_at),
                CONSTRAINT fk_ent_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                CONSTRAINT fk_ent_order FOREIGN KEY (source_order_id) REFERENCES orders(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            // 23. partner_invitations
            "CREATE TABLE IF NOT EXISTS partner_invitations (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                token_hash VARCHAR(64) NOT NULL,
                inviter_user_id BIGINT UNSIGNED NOT NULL,
                inviter_result_id BIGINT UNSIGNED NOT NULL,
                test_id BIGINT UNSIGNED NOT NULL,
                invitee_email VARCHAR(255) NULL DEFAULT NULL,
                status ENUM('pending','accepted','declined','expired','revoked') NOT NULL DEFAULT 'pending',
                expires_at DATETIME NOT NULL,
                accepted_by_user_id BIGINT UNSIGNED NULL DEFAULT NULL,
                accepted_at DATETIME NULL DEFAULT NULL,
                created_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_pi_token (token_hash),
                KEY idx_pi_inviter (inviter_user_id, status),
                CONSTRAINT fk_pinv_inviter FOREIGN KEY (inviter_user_id) REFERENCES users(id) ON DELETE CASCADE,
                CONSTRAINT fk_pinv_result FOREIGN KEY (inviter_result_id) REFERENCES test_results(id) ON DELETE CASCADE,
                CONSTRAINT fk_pinv_test FOREIGN KEY (test_id) REFERENCES tests(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            // 24. couple_links
            "CREATE TABLE IF NOT EXISTS couple_links (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                invitation_id BIGINT UNSIGNED NOT NULL,
                test_id BIGINT UNSIGNED NOT NULL,
                user_a_id BIGINT UNSIGNED NOT NULL,
                result_a_id BIGINT UNSIGNED NOT NULL,
                user_b_id BIGINT UNSIGNED NOT NULL,
                result_b_id BIGINT UNSIGNED NOT NULL,
                consent_a TINYINT(1) NOT NULL DEFAULT 1,
                consent_b TINYINT(1) NOT NULL DEFAULT 1,
                compatibility_snapshot_json JSON NOT NULL,
                status ENUM('active','unlinked') NOT NULL DEFAULT 'active',
                created_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_cl_invitation (invitation_id),
                KEY idx_cl_user_a (user_a_id, status),
                KEY idx_cl_user_b (user_b_id, status),
                CONSTRAINT fk_cl_inv FOREIGN KEY (invitation_id) REFERENCES partner_invitations(id) ON DELETE CASCADE,
                CONSTRAINT fk_cl_test FOREIGN KEY (test_id) REFERENCES tests(id),
                CONSTRAINT fk_cl_ua FOREIGN KEY (user_a_id) REFERENCES users(id) ON DELETE CASCADE,
                CONSTRAINT fk_cl_ub FOREIGN KEY (user_b_id) REFERENCES users(id) ON DELETE CASCADE,
                CONSTRAINT fk_cl_ra FOREIGN KEY (result_a_id) REFERENCES test_results(id),
                CONSTRAINT fk_cl_rb FOREIGN KEY (result_b_id) REFERENCES test_results(id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            // 25. content_items
            "CREATE TABLE IF NOT EXISTS content_items (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                test_id BIGINT UNSIGNED NULL DEFAULT NULL,
                dimension_code VARCHAR(20) NULL DEFAULT NULL,
                content_type ENUM('guide','program_day','daily_task') NOT NULL,
                lang ENUM('en','es') NOT NULL DEFAULT 'en',
                day_or_week INT NOT NULL DEFAULT 1,
                category VARCHAR(50) NULL DEFAULT NULL,
                title VARCHAR(200) NOT NULL DEFAULT '',
                body_html LONGTEXT NOT NULL,
                sort_order INT NOT NULL DEFAULT 0,
                PRIMARY KEY (id),
                KEY idx_ci_lookup (test_id, content_type, lang, dimension_code),
                CONSTRAINT fk_ci_test FOREIGN KEY (test_id) REFERENCES tests(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            // 26. analytics_events
            "CREATE TABLE IF NOT EXISTS analytics_events (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                event_name VARCHAR(60) NOT NULL,
                session_hash VARCHAR(64) NOT NULL,
                user_id BIGINT UNSIGNED NULL DEFAULT NULL,
                test_id BIGINT UNSIGNED NULL DEFAULT NULL,
                variant_id BIGINT UNSIGNED NULL DEFAULT NULL,
                product_id BIGINT UNSIGNED NULL DEFAULT NULL,
                gateway VARCHAR(30) NULL DEFAULT NULL,
                lang ENUM('en','es') NOT NULL DEFAULT 'en',
                metadata_json JSON NULL,
                created_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                KEY idx_ae_name_date (event_name, created_at),
                KEY idx_ae_test_event (test_id, event_name, created_at),
                KEY idx_ae_session (session_hash)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            // 27. articles
            "CREATE TABLE IF NOT EXISTS articles (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                slug VARCHAR(150) NOT NULL,
                lang ENUM('en','es') NOT NULL DEFAULT 'en',
                title VARCHAR(200) NOT NULL,
                seo_description VARCHAR(320) NOT NULL DEFAULT '',
                body_html LONGTEXT NOT NULL,
                related_test_id BIGINT UNSIGNED NULL DEFAULT NULL,
                status ENUM('draft','published') NOT NULL DEFAULT 'draft',
                published_at DATETIME NULL DEFAULT NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_articles_slug_lang (slug, lang),
                CONSTRAINT fk_art_test FOREIGN KEY (related_test_id) REFERENCES tests(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        ];

        foreach ($statements as $sql) {
            $pdo->exec($sql);
        }

        // Idempotent upgrade for V4 (Freemium Modalities, Dynamic Pricing/Promos, Multi-Currency Payments, Price History, Audit Diffs)
        self::upgradeToV4($pdo);
        // Idempotent upgrade for V5 (Categorized Catalog Metadata + Bank Transfer Requests)
        self::upgradeToV5($pdo);
        // Idempotent upgrade for V5.2 (Security & Performance indexes + password_changed_at)
        self::upgradeToV52($pdo);
        // Idempotent upgrade for V5.3 (Couple link order binding + catalog quality gate to draft)
        self::upgradeToV53($pdo);
        // Idempotent upgrade for V5.5 (Versioned Dynamic Interpretation Engine tables)
        self::upgradeToV55($pdo);
    }

    private static function addColumnIfMissing(PDO $pdo, string $table, string $column, string $definition): void
    {
        $exists = $pdo->query("SHOW COLUMNS FROM `{$table}` LIKE '{$column}'")->fetch();
        if (!$exists) {
            $pdo->exec("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
        }
    }

    private static function addIndexIfMissing(PDO $pdo, string $table, string $indexName, string $definition): void
    {
        $stmt = $pdo->prepare(
            'SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ? LIMIT 1'
        );
        $stmt->execute([$table, $indexName]);
        if (!$stmt->fetchColumn()) {
            try {
                $pdo->exec("ALTER TABLE `{$table}` ADD {$definition}");
            } catch (\Throwable $e) {
                error_log("Schema index {$table}.{$indexName} skipped: " . $e->getMessage());
            }
        }
    }

    public static function upgradeToV4(PDO $pdo): void
    {
        // 1. Rename test_variants -> test_modalities if upgrading from earlier version
        $hasModalities = (bool)$pdo->query("SHOW TABLES LIKE 'test_modalities'")->fetch();
        $hasVariants   = (bool)$pdo->query("SHOW TABLES LIKE 'test_variants'")->fetch();
        if (!$hasModalities && $hasVariants) {
            $pdo->exec('RENAME TABLE test_variants TO test_modalities');
        }

        // 2. tests availability columns
        self::addColumnIfMissing($pdo, 'tests', 'availability_status', "ENUM('draft','active','inactive','scheduled') NOT NULL DEFAULT 'active' AFTER is_active");
        self::addColumnIfMissing($pdo, 'tests', 'available_from', 'DATETIME NULL DEFAULT NULL AFTER availability_status');
        self::addColumnIfMissing($pdo, 'tests', 'available_until', 'DATETIME NULL DEFAULT NULL AFTER available_from');

        // 3. test_translations comparison_json
        self::addColumnIfMissing($pdo, 'test_translations', 'comparison_json', 'JSON NULL DEFAULT NULL AFTER faq_json');

        // 4. test_modalities Freemium & commercial copy columns
        self::addColumnIfMissing($pdo, 'test_modalities', 'modality_code', "VARCHAR(30) NOT NULL DEFAULT 'short' AFTER test_version_id");
        self::addColumnIfMissing($pdo, 'test_modalities', 'access_policy', "ENUM('free','paid') NOT NULL DEFAULT 'free' AFTER modality_code");
        self::addColumnIfMissing($pdo, 'test_modalities', 'availability_status', "ENUM('draft','active','inactive','scheduled') NOT NULL DEFAULT 'active' AFTER access_policy");
        self::addColumnIfMissing($pdo, 'test_modalities', 'available_from', 'DATETIME NULL DEFAULT NULL AFTER availability_status');
        self::addColumnIfMissing($pdo, 'test_modalities', 'available_until', 'DATETIME NULL DEFAULT NULL AFTER available_from');
        self::addColumnIfMissing($pdo, 'test_modalities', 'estimated_minutes_min', 'TINYINT UNSIGNED NOT NULL DEFAULT 3 AFTER available_until');
        self::addColumnIfMissing($pdo, 'test_modalities', 'estimated_minutes_max', 'TINYINT UNSIGNED NOT NULL DEFAULT 5 AFTER estimated_minutes_min');
        self::addColumnIfMissing($pdo, 'test_modalities', 'question_limit', 'INT UNSIGNED NULL DEFAULT NULL AFTER estimated_minutes_max');
        self::addColumnIfMissing($pdo, 'test_modalities', 'scoring_algorithm', 'VARCHAR(60) NULL DEFAULT NULL AFTER question_limit');
        self::addColumnIfMissing($pdo, 'test_modalities', 'scoring_config_json', 'JSON NULL DEFAULT NULL AFTER scoring_algorithm');
        self::addColumnIfMissing($pdo, 'test_modalities', 'evaluated_dimensions_json', 'JSON NULL DEFAULT NULL AFTER scoring_config_json');
        self::addColumnIfMissing($pdo, 'test_modalities', 'result_template', "VARCHAR(50) NOT NULL DEFAULT 'summary_card' AFTER evaluated_dimensions_json");
        self::addColumnIfMissing($pdo, 'test_modalities', 'commercial_copy_json_en', 'JSON NULL DEFAULT NULL AFTER result_template');
        self::addColumnIfMissing($pdo, 'test_modalities', 'commercial_copy_json_es', 'JSON NULL DEFAULT NULL AFTER commercial_copy_json_en');
        self::addColumnIfMissing($pdo, 'test_modalities', 'is_default', 'TINYINT(1) NOT NULL DEFAULT 0 AFTER shuffle_questions');
        self::addColumnIfMissing($pdo, 'test_modalities', 'sort_order', 'INT NOT NULL DEFAULT 0 AFTER is_active');

        // Backfill modality_code & access_policy from slug if empty/default
        $pdo->exec("UPDATE test_modalities SET modality_code = slug WHERE modality_code = 'short' AND slug != 'short'");
        $pdo->exec("UPDATE test_modalities SET access_policy = 'paid', result_template = 'dimensions_donut', estimated_minutes_min = 8, estimated_minutes_max = 15, sort_order = 2 WHERE modality_code = 'full' AND access_policy = 'free'");
        $pdo->exec("UPDATE test_modalities SET access_policy = 'free', result_template = 'summary_card', estimated_minutes_min = 2, estimated_minutes_max = 4, sort_order = 1 WHERE modality_code = 'short'");

        // Ensure at least one default modality per version
        $pdo->exec("UPDATE test_modalities tm
            INNER JOIN (
                SELECT test_version_id, MIN(id) AS first_id
                FROM test_modalities
                WHERE is_active = 1
                GROUP BY test_version_id
                HAVING SUM(is_default) = 0
            ) t ON t.first_id = tm.id
            SET tm.is_default = 1");

        // 5. test_questions.is_enabled
        self::addColumnIfMissing($pdo, 'test_questions', 'is_enabled', 'TINYINT(1) NOT NULL DEFAULT 1 AFTER is_required');

        // 6. test_attempts & test_results modality_code + share_token
        self::addColumnIfMissing($pdo, 'test_attempts', 'modality_code', "VARCHAR(30) NOT NULL DEFAULT 'short' AFTER variant_id");
        self::addColumnIfMissing($pdo, 'test_results', 'modality_id', 'BIGINT UNSIGNED NULL DEFAULT NULL AFTER test_version_id');
        self::addColumnIfMissing($pdo, 'test_results', 'modality_code', "VARCHAR(30) NOT NULL DEFAULT 'short' AFTER modality_id");
        self::addColumnIfMissing($pdo, 'test_results', 'share_token', 'VARCHAR(32) NULL DEFAULT NULL AFTER result_token');

        // 7. products promotions & availability
        self::addColumnIfMissing($pdo, 'products', 'promo_price_usd', 'DECIMAL(10,2) NULL DEFAULT NULL AFTER price_usd');
        self::addColumnIfMissing($pdo, 'products', 'promo_price_local', 'DECIMAL(10,2) NULL DEFAULT NULL AFTER price_local');
        self::addColumnIfMissing($pdo, 'products', 'promo_starts_at', 'DATETIME NULL DEFAULT NULL AFTER promo_price_local');
        self::addColumnIfMissing($pdo, 'products', 'promo_ends_at', 'DATETIME NULL DEFAULT NULL AFTER promo_starts_at');
        self::addColumnIfMissing($pdo, 'products', 'promo_active', 'TINYINT(1) NOT NULL DEFAULT 0 AFTER promo_ends_at');
        self::addColumnIfMissing($pdo, 'products', 'availability_status', "ENUM('active','inactive','scheduled') NOT NULL DEFAULT 'active' AFTER is_active");

        // 8. product_items.modality_code
        self::addColumnIfMissing($pdo, 'product_items', 'modality_code', 'VARCHAR(30) NULL DEFAULT NULL AFTER target_id');
        $pdo->exec("UPDATE product_items SET modality_code = 'full' WHERE item_type = 'test_full_report' AND modality_code IS NULL");

        // 9. payments multi-currency tracking
        self::addColumnIfMissing($pdo, 'payments', 'original_amount', 'DECIMAL(10,2) NULL DEFAULT NULL AFTER idempotency_key');
        self::addColumnIfMissing($pdo, 'payments', 'original_currency', 'VARCHAR(3) NULL DEFAULT NULL AFTER original_amount');
        self::addColumnIfMissing($pdo, 'payments', 'charged_amount', 'DECIMAL(10,2) NULL DEFAULT NULL AFTER original_currency');
        self::addColumnIfMissing($pdo, 'payments', 'charged_currency', 'VARCHAR(3) NULL DEFAULT NULL AFTER charged_amount');
        self::addColumnIfMissing($pdo, 'payments', 'transaction_at', 'DATETIME NULL DEFAULT NULL AFTER refunded_amount');
        $pdo->exec('UPDATE payments SET original_amount = amount, original_currency = currency, charged_amount = amount, charged_currency = currency, transaction_at = created_at WHERE original_amount IS NULL');

        // 10. user_entitlements modality_code + test_full_access support
        self::addColumnIfMissing($pdo, 'user_entitlements', 'modality_code', 'VARCHAR(30) NULL DEFAULT NULL AFTER target_id');
        $pdo->exec("ALTER TABLE user_entitlements MODIFY COLUMN entitlement_type ENUM('test_full_report','test_full_access','couple_report','guide','program','all_tests') NOT NULL");

        // 11. analytics_events modality_code + promo_applied
        self::addColumnIfMissing($pdo, 'analytics_events', 'modality_code', 'VARCHAR(30) NULL DEFAULT NULL AFTER variant_id');
        self::addColumnIfMissing($pdo, 'analytics_events', 'promo_applied', 'TINYINT(1) NOT NULL DEFAULT 0 AFTER gateway');

        // 12. audit_logs old_values_json + new_values_json
        self::addColumnIfMissing($pdo, 'audit_logs', 'old_values_json', 'JSON NULL DEFAULT NULL AFTER metadata_json');
        self::addColumnIfMissing($pdo, 'audit_logs', 'new_values_json', 'JSON NULL DEFAULT NULL AFTER old_values_json');

        // 13. price_history table
        $pdo->exec("CREATE TABLE IF NOT EXISTS price_history (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            product_id BIGINT UNSIGNED NOT NULL,
            actor_user_id BIGINT UNSIGNED NULL DEFAULT NULL,
            change_type ENUM('base_price','promotion_created','promotion_updated','promotion_disabled') NOT NULL,
            old_price_usd DECIMAL(10,2) NULL DEFAULT NULL,
            new_price_usd DECIMAL(10,2) NULL DEFAULT NULL,
            old_price_local DECIMAL(10,2) NULL DEFAULT NULL,
            new_price_local DECIMAL(10,2) NULL DEFAULT NULL,
            promo_snapshot_json JSON NULL DEFAULT NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY idx_ph_product_date (product_id, created_at),
            CONSTRAINT fk_ph_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
            CONSTRAINT fk_ph_actor FOREIGN KEY (actor_user_id) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // 14. Seed default commercial copy for Love Language SHORT and FULL if not yet populated
        $shortEn = json_encode([
            'name'        => 'Free Assessment',
            'description' => 'Discover your primary love language in just a few minutes.',
            'badge'       => 'FREE',
            'cta_label'   => 'Start Free',
            'features'    => ['Primary love language profile', 'Clear summary explanation', 'Shareable result card'],
        ], JSON_UNESCAPED_UNICODE);
        $shortEs = json_encode([
            'name'        => 'Test gratuito',
            'description' => 'Descubre tu perfil principal en pocos minutos.',
            'badge'       => 'GRATIS',
            'cta_label'   => 'Comenzar gratis',
            'features'    => ['Identificación de tu lenguaje predominante', 'Explicación general clara', 'Tarjeta compartible del resultado'],
        ], JSON_UNESCAPED_UNICODE);

        $fullEn = json_encode([
            'name'               => 'Complete Analysis',
            'description'        => 'Deep 5-dimension profile with personalized strengths, blind spots, and relationship guidance.',
            'badge'              => 'COMPLETE ANALYSIS',
            'cta_label'          => 'Unlock Complete Analysis',
            'conversion_message' => 'Go beyond your primary result with a complete breakdown of all 5 dimensions, actionable tips, and permanent access.',
            'features'           => ['All 5 love languages weighted', 'Detailed strengths & growth areas', 'Practical relationship recommendations', 'Daily practice ideas & printable report', 'Permanent access + unlimited retakes'],
        ], JSON_UNESCAPED_UNICODE);
        $fullEs = json_encode([
            'name'               => 'Análisis completo',
            'description'        => 'Conoce en profundidad tus 5 dimensiones y descubre recomendaciones personalizadas.',
            'badge'              => 'ANÁLISIS COMPLETO',
            'cta_label'          => 'Desbloquear análisis completo',
            'conversion_message' => 'Profundiza más allá de tu resultado principal con las 5 dimensiones ponderadas, fortalezas, dificultades y acceso permanente.',
            'features'           => ['Distribución completa de los 5 lenguajes', 'Fortalezas y aspectos a mejorar', 'Recomendaciones prácticas para tus relaciones', 'Práctica diaria e informe imprimible/PDF', 'Acceso permanente y re-ejecuciones ilimitadas'],
        ], JSON_UNESCAPED_UNICODE);

        $pdo->prepare("UPDATE test_modalities SET commercial_copy_json_en = ?, commercial_copy_json_es = ? WHERE modality_code = 'short' AND commercial_copy_json_en IS NULL")
            ->execute([$shortEn, $shortEs]);
        $pdo->prepare("UPDATE test_modalities SET commercial_copy_json_en = ?, commercial_copy_json_es = ? WHERE modality_code = 'full' AND commercial_copy_json_en IS NULL")
            ->execute([$fullEn, $fullEs]);
    }

    public static function upgradeToV5(PDO $pdo): void
    {
        // 1. Catalog categories, icons, age gate, and clinical warning flags on tests
        self::addColumnIfMissing($pdo, 'tests', 'category', "VARCHAR(60) NOT NULL DEFAULT 'personality' AFTER slug");
        self::addColumnIfMissing($pdo, 'tests', 'icon_name', "VARCHAR(40) NOT NULL DEFAULT 'sparkles' AFTER category");
        self::addColumnIfMissing($pdo, 'tests', 'requires_age_gate', 'TINYINT(1) NOT NULL DEFAULT 0 AFTER supports_partner');
        self::addColumnIfMissing($pdo, 'tests', 'clinical_warning', 'TINYINT(1) NOT NULL DEFAULT 0 AFTER requires_age_gate');

        // 2. Objective and instructions on test_translations
        self::addColumnIfMissing($pdo, 'test_translations', 'objective_text', 'TEXT NULL DEFAULT NULL AFTER intro_html');
        self::addColumnIfMissing($pdo, 'test_translations', 'instructions_text', 'TEXT NULL DEFAULT NULL AFTER objective_text');

        // 3. Bank transfer requests (manual payment approval workflow)
        $pdo->exec("CREATE TABLE IF NOT EXISTS bank_transfer_requests (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            order_id BIGINT UNSIGNED NOT NULL,
            user_id BIGINT UNSIGNED NOT NULL,
            reference_code VARCHAR(120) NOT NULL DEFAULT '',
            payer_name VARCHAR(150) NOT NULL DEFAULT '',
            transfer_date DATE NULL DEFAULT NULL,
            amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            currency VARCHAR(3) NOT NULL DEFAULT 'ARS',
            receipt_path VARCHAR(255) NOT NULL,
            receipt_mime VARCHAR(80) NOT NULL,
            receipt_size INT UNSIGNED NOT NULL DEFAULT 0,
            status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
            admin_notes TEXT NULL DEFAULT NULL,
            rejection_reason TEXT NULL DEFAULT NULL,
            reviewed_by BIGINT UNSIGNED NULL DEFAULT NULL,
            reviewed_at DATETIME NULL DEFAULT NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uq_btr_order (order_id),
            KEY idx_btr_status_created (status, created_at),
            KEY idx_btr_user (user_id, status),
            CONSTRAINT fk_btr_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
            CONSTRAINT fk_btr_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            CONSTRAINT fk_btr_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public static function upgradeToV52(PDO $pdo): void
    {
        // 1. Track password changes so older sessions are invalidated automatically
        self::addColumnIfMissing($pdo, 'users', 'password_changed_at', 'DATETIME NULL DEFAULT NULL AFTER email_verified_at');

        // 2. Ensure payments multi-currency columns are never NULL so sargable range indexes work
        $pdo->exec('UPDATE payments SET transaction_at = created_at WHERE transaction_at IS NULL');
        $pdo->exec('UPDATE payments SET charged_currency = currency WHERE charged_currency IS NULL');
        $pdo->exec('UPDATE payments SET charged_amount = amount WHERE charged_amount IS NULL');

        // 3. High-impact composite & covering indexes
        self::addIndexIfMissing($pdo, 'test_results', 'idx_tr_share_token', 'KEY idx_tr_share_token (share_token)');
        self::addIndexIfMissing($pdo, 'test_results', 'idx_tr_user_test_id', 'KEY idx_tr_user_test_id (user_id, test_id, id)');
        self::addIndexIfMissing($pdo, 'test_results', 'idx_tr_guest_test_id', 'KEY idx_tr_guest_test_id (guest_session_hash, user_id, test_id, id)');
        self::addIndexIfMissing($pdo, 'analytics_events', 'idx_ae_created', 'KEY idx_ae_created (created_at)');
        self::addIndexIfMissing($pdo, 'analytics_events', 'idx_ae_event_promo_date', 'KEY idx_ae_event_promo_date (event_name, promo_applied, created_at)');
        self::addIndexIfMissing($pdo, 'payments', 'idx_pay_status_tx_curr', 'KEY idx_pay_status_tx_curr (status, transaction_at, charged_currency)');
        self::addIndexIfMissing($pdo, 'payments', 'uq_pay_raw_event', 'UNIQUE KEY uq_pay_raw_event (raw_event_id)');
        self::addIndexIfMissing($pdo, 'orders', 'idx_orders_dup_check', 'KEY idx_orders_dup_check (user_id, status, gateway, created_at)');
        self::addIndexIfMissing($pdo, 'orders', 'idx_orders_context_result', 'KEY idx_orders_context_result (context_result_id)');
        self::addIndexIfMissing($pdo, 'test_attempts', 'idx_ta_resume_user', 'KEY idx_ta_resume_user (user_id, test_id, test_version_id, variant_id, status)');
        self::addIndexIfMissing($pdo, 'test_attempts', 'idx_ta_resume_guest', 'KEY idx_ta_resume_guest (guest_session_hash, test_id, status)');
        self::addIndexIfMissing($pdo, 'test_questions', 'idx_tq_variant_enabled_sort', 'KEY idx_tq_variant_enabled_sort (variant_id, is_enabled, sort_order)');
        self::addIndexIfMissing($pdo, 'audit_logs', 'idx_audit_actor_date', 'KEY idx_audit_actor_date (actor_user_id, created_at)');
    }

    public static function upgradeToV53(PDO $pdo): void
    {
        // 1. Bind couple_report orders to a specific couple_links.id so both partners receive access
        self::addColumnIfMissing($pdo, 'orders', 'context_couple_link_id', 'BIGINT UNSIGNED NULL DEFAULT NULL AFTER context_result_id');
        self::addIndexIfMissing($pdo, 'orders', 'idx_orders_couple_link', 'KEY idx_orders_couple_link (context_couple_link_id)');

        // 2. Non-destructively move template-generated catalog tests to draft so only validated
        //    assessments (love-language, enneagram) remain publicly active until curated.
        //    Historical results, attempts, versions, and questions are preserved intact.
        $now = gmdate('Y-m-d H:i:s');
        $stmt = $pdo->prepare(
            "UPDATE tests
             SET is_active = 0, availability_status = 'draft', updated_at = ?
             WHERE slug NOT IN ('love-language', 'enneagram')
               AND (is_active = 1 OR availability_status = 'active')"
        );
        $stmt->execute([$now]);
    }

    public static function upgradeToV55(PDO $pdo): void
    {
        // 1. Band-based interpretations per dimension (versioned)
        $pdo->exec("CREATE TABLE IF NOT EXISTS test_dimension_bands (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            test_version_id BIGINT UNSIGNED NOT NULL,
            dimension_code VARCHAR(40) NOT NULL,
            min_pct TINYINT UNSIGNED NOT NULL DEFAULT 0,
            max_pct TINYINT UNSIGNED NOT NULL DEFAULT 100,
            level_code ENUM('low','moderate','high') NOT NULL DEFAULT 'moderate',
            title_es VARCHAR(180) NOT NULL DEFAULT '',
            title_en VARCHAR(180) NOT NULL DEFAULT '',
            summary_es TEXT NULL,
            summary_en TEXT NULL,
            daily_examples_json_es JSON NULL,
            daily_examples_json_en JSON NULL,
            strengths_json_es JSON NULL,
            strengths_json_en JSON NULL,
            frictions_json_es JSON NULL,
            frictions_json_en JSON NULL,
            recommendations_json_es JSON NULL,
            recommendations_json_en JSON NULL,
            sort_order SMALLINT NOT NULL DEFAULT 0,
            PRIMARY KEY (id),
            KEY idx_tdb_ver_dim (test_version_id, dimension_code, min_pct, max_pct),
            CONSTRAINT fk_tdb_version FOREIGN KEY (test_version_id) REFERENCES test_versions(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // 2. Pairwise dimension combination rules (versioned)
        $pdo->exec("CREATE TABLE IF NOT EXISTS test_combination_rules (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            test_version_id BIGINT UNSIGNED NOT NULL,
            dim_a_code VARCHAR(40) NOT NULL,
            min_a TINYINT UNSIGNED NOT NULL DEFAULT 0,
            max_a TINYINT UNSIGNED NOT NULL DEFAULT 100,
            dim_b_code VARCHAR(40) NOT NULL,
            min_b TINYINT UNSIGNED NOT NULL DEFAULT 0,
            max_b TINYINT UNSIGNED NOT NULL DEFAULT 100,
            priority SMALLINT NOT NULL DEFAULT 10,
            title_es VARCHAR(180) NOT NULL DEFAULT '',
            title_en VARCHAR(180) NOT NULL DEFAULT '',
            interpretation_es TEXT NULL,
            interpretation_en TEXT NULL,
            strengths_json_es JSON NULL,
            strengths_json_en JSON NULL,
            frictions_json_es JSON NULL,
            frictions_json_en JSON NULL,
            recommendations_json_es JSON NULL,
            recommendations_json_en JSON NULL,
            PRIMARY KEY (id),
            KEY idx_tcr_ver_prio (test_version_id, priority),
            CONSTRAINT fk_tcr_version FOREIGN KEY (test_version_id) REFERENCES test_versions(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // 3. Dynamic general profiles (versioned)
        $pdo->exec("CREATE TABLE IF NOT EXISTS test_profile_archetypes (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            test_version_id BIGINT UNSIGNED NOT NULL,
            slug VARCHAR(80) NOT NULL,
            priority SMALLINT NOT NULL DEFAULT 10,
            conditions_json JSON NOT NULL,
            name_es VARCHAR(180) NOT NULL DEFAULT '',
            name_en VARCHAR(180) NOT NULL DEFAULT '',
            description_es TEXT NULL,
            description_en TEXT NULL,
            traits_json_es JSON NULL,
            traits_json_en JSON NULL,
            needs_json_es JSON NULL,
            needs_json_en JSON NULL,
            friction_triggers_json_es JSON NULL,
            friction_triggers_json_en JSON NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uq_tpa_ver_slug (test_version_id, slug),
            KEY idx_tpa_ver_prio (test_version_id, priority),
            CONSTRAINT fk_tpa_version FOREIGN KEY (test_version_id) REFERENCES test_versions(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // 4. Contextual recommendations & 7-day action plan items (versioned)
        $pdo->exec("CREATE TABLE IF NOT EXISTS test_action_items (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            test_version_id BIGINT UNSIGNED NOT NULL,
            dimension_code VARCHAR(40) NULL DEFAULT NULL,
            trigger_level ENUM('any','low','moderate','high') NOT NULL DEFAULT 'any',
            day_number TINYINT UNSIGNED NULL DEFAULT NULL,
            priority SMALLINT NOT NULL DEFAULT 10,
            est_minutes TINYINT UNSIGNED NOT NULL DEFAULT 10,
            goal_es VARCHAR(200) NOT NULL DEFAULT '',
            goal_en VARCHAR(200) NOT NULL DEFAULT '',
            activity_es TEXT NULL,
            activity_en TEXT NULL,
            explanation_es TEXT NULL,
            explanation_en TEXT NULL,
            observe_es VARCHAR(255) NOT NULL DEFAULT '',
            observe_en VARCHAR(255) NOT NULL DEFAULT '',
            reflection_es VARCHAR(255) NOT NULL DEFAULT '',
            reflection_en VARCHAR(255) NOT NULL DEFAULT '',
            PRIMARY KEY (id),
            KEY idx_tai_ver_dim (test_version_id, dimension_code, trigger_level, priority),
            CONSTRAINT fk_tai_version FOREIGN KEY (test_version_id) REFERENCES test_versions(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public static function seedLoveLanguage(PDO $pdo, string $rootDir): void
    {
        $exists = $pdo->query("SELECT id FROM tests WHERE slug = 'love-language' LIMIT 1")->fetchColumn();
        if ($exists) {
            return;
        }

        $now = gmdate('Y-m-d H:i:s');

        // 1. Insert root test
        $pdo->prepare(
            "INSERT INTO tests (slug, is_active, is_featured, supports_partner, result_template, theme_preset, ab_mode, sort_order, created_at, updated_at)
             VALUES ('love-language', 1, 1, 1, 'dimensions_donut', 'coral', 'fixed', 1, ?, ?)"
        )->execute([$now, $now]);
        $testId = (int)$pdo->lastInsertId();

        // 2. Insert v1 published
        $pdo->prepare(
            "INSERT INTO test_versions (test_id, version_number, status, scoring_algorithm, scoring_config_json, published_at, created_at)
             VALUES (?, 1, 'published', 'dimension_percentage', ?, ?, ?)"
        )->execute([
            $testId,
            json_encode(['normalize_to_100' => true, 'tie_breaker' => 'order']),
            $now,
            $now,
        ]);
        $versionId = (int)$pdo->lastInsertId();

        $pdo->prepare('UPDATE tests SET active_version_id = ? WHERE id = ?')->execute([$versionId, $testId]);

        // 3. Translations (EN & ES)
        $trStmt = $pdo->prepare(
            'INSERT INTO test_translations (test_version_id, lang, title, subtitle, h1, seo_title, seo_description, intro_html, benefits_json, faq_json, cta_label, disclaimer_text)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $trStmt->execute([
            $versionId, 'en',
            'The Love Language Test',
            'Discover how you naturally express and receive love across five core dimensions.',
            'Discover Your Primary Love Language',
            'The Love Language Test — Free Insight & Full Relationship Report',
            'Take The Love Language assessment to uncover your primary love language for free, then unlock your complete 5-dimension profile and partner compatibility guide.',
            '<p>Understanding how you feel most appreciated transforms communication, reduces friction, and deepens emotional closeness. Complete this assessment to see your primary love language immediately for free.</p>',
            json_encode([
                'Instant free primary love language insight',
                'Full 5-dimension percentage breakdown',
                'Actionable strengths, blind spots, and relationship tips',
                'Optional consent-based partner compatibility comparison',
            ]),
            json_encode([
                ['q' => 'Is the primary result really free?', 'a' => 'Yes. Right after finishing the test you see your primary love language and a concise summary at no cost.'],
                ['q' => 'Do I have to pay a monthly subscription?', 'a' => 'No. Unlocking your full report is a single one-time payment with permanent access in your account.'],
                ['q' => 'Can I compare results with my partner?', 'a' => 'Yes. You can send a private invitation link; results are linked only after explicit consent.'],
            ]),
            'Start the Assessment',
            'This assessment is intended for self-reflection and educational purposes and is not a clinical diagnosis.',
        ]);

        $trStmt->execute([
            $versionId, 'es',
            'Test de los Lenguajes del Amor',
            'Descubre cómo expresas y recibes amor en cinco dimensiones fundamentales.',
            'Descubre tu Lenguaje del Amor Principal',
            'Test de los Lenguajes del Amor — Resultado Gratis e Informe Completo',
            'Realiza el Test de los Lenguajes del Amor, descubre gratis tu lenguaje principal al instante y desbloquea tu perfil completo permanente con compatibilidad de pareja.',
            '<p>Comprender qué te hace sentir verdaderamente valorado/a mejora la comunicación, reduce malentendidos y fortalece tus vínculos. Completa esta evaluación y conoce tu lenguaje principal gratis.</p>',
            json_encode([
                'Resultado principal gratuito al instante',
                'Desglose completo de las 5 dimensiones con porcentajes exactos',
                'Fortalezas, aspectos a trabajar y recomendaciones prácticas',
                'Invitación opcional a pareja con consentimiento explícito',
            ]),
            json_encode([
                ['q' => '¿El resultado principal es realmente gratis?', 'a' => 'Sí. Al finalizar el test verás tu lenguaje del amor principal y una introducción útil sin costo.'],
                ['q' => '¿Hay suscripción mensual?', 'a' => 'No. El informe completo se desbloquea con un pago único y queda guardado para siempre en tu cuenta.'],
                ['q' => '¿Puedo compararlo con mi pareja?', 'a' => 'Sí. Puedes enviar una invitación privada; la vinculación solo ocurre con consentimiento explícito de ambos.'],
            ]),
            'Comenzar Evaluación',
            'Esta evaluación tiene fines de autoconocimiento y reflexión personal; no constituye un diagnóstico clínico ni psicológico.',
        ]);

        // 4. Dimensions (W, Q, S, T, G)
        $dimensions = [
            [
                'code' => 'W', 'color' => '#FD4439', 'sort' => 1,
                'icon' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>',
                'name_en' => 'Words of Affirmation', 'name_es' => 'Palabras de Afirmación',
                'short_en' => 'Words', 'short_es' => 'Palabras',
                'teaser_en' => 'For you, sincere words carry immense weight. Unsolicited compliments, verbal encouragement, and explicit appreciation make you feel deeply valued.',
                'teaser_es' => 'Para ti, las palabras sinceras tienen un peso enorme. Los elogios espontáneos, el aliento verbal y el reconocimiento explícito te hacen sentir profundamente valorado/a.',
                'full_en' => [
                    'overview' => 'Words of Affirmation are your primary channel for feeling loved. Specific, genuine verbal expressions nourish your emotional security far more than silent assumptions.',
                    'strengths' => ['High sensitivity to emotional tone and encouragement', 'Ability to uplift others with thoughtful communication', 'Strong appreciation for honesty and clarity'],
                    'growth_areas' => ['Harsh or careless criticism can linger longer than intended', 'Avoid expecting partners to read your need for verbal reassurance without sharing it'],
                    'recommendations' => ['Tell your partner which specific phrases make you feel most supported', 'Practice naming one thing you appreciate daily', 'Clarify intentions calmly when tone feels abrupt'],
                ],
                'full_es' => [
                    'overview' => 'Las Palabras de Afirmación son tu canal principal para sentirte amado/a. Las expresiones verbales específicas y genuinas nutren tu seguridad emocional mucho más que dar las cosas por sentadas.',
                    'strengths' => ['Alta sensibilidad al tono emocional y al aliento', 'Capacidad para motivar y sostener a otros mediante la palabra', 'Fuerte valoración de la honestidad y la claridad'],
                    'growth_areas' => ['Las críticas bruscas o descuidadas pueden impactarte más profundamente', 'Evita esperar que tu entorno adivine cuándo necesitas refuerzo verbal'],
                    'recommendations' => ['Comparte con tu pareja qué frases específicas te hacen sentir valorado/a', 'Practica reconocer verbalmente un detalle concreto cada día', 'Pide claridad con calma cuando un mensaje suene frío'],
                ],
            ],
            [
                'code' => 'Q', 'color' => '#3B82F6', 'sort' => 2,
                'icon' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15 15"/></svg>',
                'name_en' => 'Quality Time', 'name_es' => 'Tiempo de Calidad',
                'short_en' => 'Time', 'short_es' => 'Tiempo',
                'teaser_en' => 'Nothing speaks louder to you than undivided attention. Sharing distraction-free conversations and meaningful moments makes you feel truly connected.',
                'teaser_es' => 'Nada habla más fuerte para ti que la atención plena. Compartir conversaciones sin distracciones y momentos significativos te hace sentir realmente conectado/a.',
                'full_en' => [
                    'overview' => 'Quality Time centers on presence, active listening, and shared experiences. Being in the same room while distracted does not fill your emotional tank—focused attention does.',
                    'strengths' => ['Deep capacity for presence and attentive listening', 'Creates memorable shared rituals and conversations', 'Values emotional depth over surface interaction'],
                    'growth_areas' => ['Cancellations or phone distractions can feel like personal rejection', 'Balance the desire for togetherness with healthy personal space'],
                    'recommendations' => ['Schedule short, device-free check-ins during busy weeks', 'Communicate clearly when you need focused conversation vs. casual company', 'Plan shared activities that invite curiosity and dialogue'],
                ],
                'full_es' => [
                    'overview' => 'El Tiempo de Calidad se centra en la presencia real, la escucha activa y las experiencias compartidas. Estar físicamente cerca pero distraído no llena tu tanque emocional; la atención genuina sí.',
                    'strengths' => ['Gran capacidad de presencia y escucha profunda', 'Facilidad para construir rituales y recuerdos significativos', 'Valoración de la conexión auténtica por encima de lo superficial'],
                    'growth_areas' => ['Las cancelaciones o el uso del celular durante una charla pueden sentirse como rechazo', 'Equilibra el deseo de cercanía con el respeto por los espacios individuales'],
                    'recommendations' => ['Acuerda espacios breves sin pantallas durante semanas ocupadas', 'Expresa cuándo necesitas una conversación enfocada vs. compañía tranquila', 'Propón actividades compartidas que inviten al diálogo'],
                ],
            ],
            [
                'code' => 'S', 'color' => '#01B67A', 'sort' => 3,
                'icon' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 9V5a3 3 0 0 0-3-3l-4 9v11h11.28a2 2 0 0 0 2-1.7l1.38-9a2 2 0 0 0-2-2.3zM7 22H4a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h3"/></svg>',
                'name_en' => 'Acts of Service', 'name_es' => 'Actos de Servicio',
                'short_en' => 'Service', 'short_es' => 'Servicio',
                'teaser_en' => 'For you, love is demonstrated through action. When someone lightens your load without being asked, it communicates care more clearly than words alone.',
                'teaser_es' => 'Para ti, el amor se demuestra con hechos. Cuando alguien aligera tu carga sin que se lo pidas, comunica cuidado más claramente que las palabras.',
                'full_en' => [
                    'overview' => 'Acts of Service translate care into tangible reliability. Thoughtful follow-through, shared responsibility, and proactive help build deep trust for you.',
                    'strengths' => ['Highly dependable, practical, and supportive', 'Shows love through consistent everyday actions', 'Notices real-world needs before others mention them'],
                    'growth_areas' => ['Unkept promises or uneven effort can quickly create resentment', 'Avoid over-giving silently while hoping others reciprocate automatically'],
                    'recommendations' => ['Make clear, specific requests instead of hinting', 'Acknowledge the effort behind imperfect help', 'Define shared routines fairly so support feels mutual'],
                ],
                'full_es' => [
                    'overview' => 'Los Actos de Servicio traducen el cariño en confiabilidad tangible. Cumplir lo prometido, compartir responsabilidades y ayudar con iniciativa construye tu confianza.',
                    'strengths' => ['Persona sumamente confiable, práctica y resolutiva', 'Demuestra afecto mediante acciones cotidianas consistentes', 'Detecta necesidades concretas antes de que otros las expresen'],
                    'growth_areas' => ['Las promesas incumplidas o la falta de colaboración generan frustración rápida', 'Evita sobrecargarte en silencio esperando que los demás lo noten solos'],
                    'recommendations' => ['Pide ayuda de forma clara y específica en lugar de insinuarla', 'Reconoce la intención detrás de la ayuda aunque no sea perfecta', 'Acuerda rutinas compartidas para que el apoyo sea equilibrado'],
                ],
            ],
            [
                'code' => 'T', 'color' => '#8B5CF6', 'sort' => 4,
                'icon' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 11V6a2 2 0 0 0-4 0v5M14 10V4a2 2 0 0 0-4 0v6M10 10.5V2a2 2 0 0 0-4 0v9M6 14v-1.5a2 2 0 0 0-4 0V16c0 4.4 3.6 8 8 8h3a8 8 0 0 0 8-8v-3.5a2 2 0 0 0-4 0V14"/></svg>',
                'name_en' => 'Physical Touch', 'name_es' => 'Contacto Físico',
                'short_en' => 'Touch', 'short_es' => 'Contacto',
                'teaser_en' => 'Physical warmth and closeness ground your sense of connection. Hugs, holding hands, and reassuring touch communicate safety and belonging immediately.',
                'teaser_es' => 'La calidez y la cercanía física sostienen tu sensación de vínculo. Los abrazos, tomarse de la mano y el contacto afectuoso comunican seguridad al instante.',
                'full_en' => [
                    'overview' => 'Physical Touch is a direct, non-verbal anchor of emotional closeness for you. Everyday affectionate gestures reinforce warmth and security throughout the day.',
                    'strengths' => ['Natural warmth and grounding emotional presence', 'Communicates comfort and reassurance without needing many words', 'Strong appreciation for everyday affectionate rituals'],
                    'growth_areas' => ['Extended physical distance can feel emotionally isolating', 'Respect differences in personal comfort zones and sensory boundaries'],
                    'recommendations' => ['Create simple greeting and goodbye rituals (a hug or touch on the shoulder)', 'Share what kinds of everyday touch feel most comforting', 'Stay connected verbally during periods of physical distance'],
                ],
                'full_es' => [
                    'overview' => 'El Contacto Físico es un ancla directa y no verbal de cercanía emocional para ti. Los gestos cotidianos de afecto refuerzan la calidez y seguridad durante el día.',
                    'strengths' => ['Calidez natural y presencia reconfortante', 'Transmite contención y afecto sin necesidad de muchas palabras', 'Gran valoración de los pequeños gestos diarios de cercanía'],
                    'growth_areas' => ['La distancia física prolongada puede sentirse como desconexión emocional', 'Respetar los ritmos y límites sensoriales distintos de tu pareja'],
                    'recommendations' => ['Construye rituales simples al saludarse o despedirse', 'Comunica qué gestos cotidianos te resultan más reconfortantes', 'Mantén puentes de conexión verbal cuando haya distancia física'],
                ],
            ],
            [
                'code' => 'G', 'color' => '#F59E0B', 'sort' => 5,
                'icon' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13M5 12v7a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-7"/><path d="M7.5 8a2.5 2.5 0 0 1 0-5C11 3 12 8 12 8s1-5 4.5-5a2.5 2.5 0 0 1 0 5"/></svg>',
                'name_en' => 'Receiving Gifts', 'name_es' => 'Recibir Regalos',
                'short_en' => 'Gifts', 'short_es' => 'Regalos',
                'teaser_en' => 'To you, thoughtful gifts are visible symbols of care. What matters is not the price tag, but the feeling that someone thought of you and knew what you would love.',
                'teaser_es' => 'Para ti, los detalles pensados son símbolos visibles de cariño. No importa el costo, sino sentir que alguien pensó en ti y recordó lo que te alegra.',
                'full_en' => [
                    'overview' => 'Receiving Gifts reflects appreciation for thoughtfulness and symbolism. A small handwritten note, favorite snack, or meaningful keepsake carries lasting emotional meaning.',
                    'strengths' => ['Remembers meaningful milestones and personal details', 'Expresses generosity through thoughtful gestures', 'Treasures tangible reminders of shared memories'],
                    'growth_areas' => ['Forgotten dates or rushed gestures can feel deeply disappointing', 'Help others understand that meaning matters far more than expense'],
                    'recommendations' => ['Share small everyday things that brighten your week', 'Celebrate milestones intentionally together', 'Express clearly why a thoughtful gesture meant so much to you'],
                ],
                'full_es' => [
                    'overview' => 'Recibir Regalos refleja cuánto valoras la consideración y el simbolismo. Una nota escrita a mano, tu bebida favorita o un recuerdo significativo tienen un valor emocional duradero.',
                    'strengths' => ['Recuerda fechas importantes y gustos personales con facilidad', 'Expresa generosidad a través de gestos bien pensados', 'Atesora recuerdos tangibles de momentos compartidos'],
                    'growth_areas' => ['Las fechas olvidadas o los detalles improvisados pueden decepcionarte', 'Ayuda a tu pareja a entender que importa el significado, no el precio'],
                    'recommendations' => ['Comparte pequeños detalles cotidianos que te alegran la semana', 'Celebren fechas especiales con intención', 'Expresa por qué un gesto específico te resultó significativo'],
                ],
            ],
        ];

        $dimStmt = $pdo->prepare(
            'INSERT INTO test_dimensions (test_version_id, code, color_hex, icon_svg, name_en, name_es, short_label_en, short_label_es, teaser_en, teaser_es, full_report_json_en, full_report_json_es, sort_order)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        foreach ($dimensions as $d) {
            $dimStmt->execute([
                $versionId, $d['code'], $d['color'], $d['icon'],
                $d['name_en'], $d['name_es'], $d['short_en'], $d['short_es'],
                $d['teaser_en'], $d['teaser_es'],
                json_encode($d['full_en'], JSON_UNESCAPED_UNICODE),
                json_encode($d['full_es'], JSON_UNESCAPED_UNICODE),
                $d['sort'],
            ]);
        }

        // 5. Modalities (SHORT free default + FULL paid)
        $varStmt = $pdo->prepare(
            "INSERT INTO test_modalities (test_version_id, modality_code, access_policy, availability_status, estimated_minutes_min, estimated_minutes_max, result_template, slug, name, stem_en, stem_es, interstitial_every, shuffle_questions, is_default, is_active, sort_order)
             VALUES (?, ?, ?, 'active', ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, 1, ?)"
        );
        $varStmt->execute([$versionId, 'short', 'free', 2, 4, 'summary_card', 'short', 'Free Assessment', null, null, 0, 1, 1]);
        $shortVarId = (int)$pdo->lastInsertId();

        $varStmt->execute([$versionId, 'full', 'paid', 8, 15, 'dimensions_donut', 'full', 'Complete Analysis', 'I feel most loved when my partner…', 'Me siento más amado/a cuando mi pareja…', 20, 0, 2]);
        $fullVarId = (int)$pdo->lastInsertId();

        $qStmt = $pdo->prepare(
            'INSERT INTO test_questions (variant_id, external_id, question_type, is_required, text_en, text_es, sort_order)
             VALUES (?, ?, \'single_choice\', 1, ?, ?, ?)'
        );
        $oStmt = $pdo->prepare(
            'INSERT INTO test_options (question_id, option_label, text_en, text_es, dimension_code, weight, sort_order)
             VALUES (?, ?, ?, ?, ?, 1.00, ?)'
        );

        // Seed 15 Qs
        $en15 = json_decode((string)@file_get_contents($rootDir . '/content/seed/en-15.json'), true) ?: [];
        $es15 = json_decode((string)@file_get_contents($rootDir . '/content/seed/es-15.json'), true) ?: [];
        foreach ($en15 as $idx => $qEn) {
            $qEs = $es15[$idx] ?? $qEn;
            $qStmt->execute([$shortVarId, (int)$qEn['id'], (string)$qEn['question'], (string)$qEs['question'], $idx + 1]);
            $qId = (int)$pdo->lastInsertId();
            foreach ($qEn['options'] as $oi => $optEn) {
                $optEs = $qEs['options'][$oi] ?? $optEn;
                $oStmt->execute([$qId, chr(65 + $oi), (string)$optEn['text'], (string)$optEs['text'], strtoupper((string)$optEn['code']), $oi + 1]);
            }
        }

        // Seed 100 Qs
        $en100 = json_decode((string)@file_get_contents($rootDir . '/content/seed/en.json'), true) ?: [];
        $es100 = json_decode((string)@file_get_contents($rootDir . '/content/seed/es.json'), true) ?: [];
        foreach ($en100 as $idx => $qEn) {
            $qEs = $es100[$idx] ?? $qEn;
            $qStmt->execute([$fullVarId, (int)$qEn['id'], '', '', $idx + 1]);
            $qId = (int)$pdo->lastInsertId();
            $oStmt->execute([$qId, 'A', (string)$qEn['optionA']['text'], (string)$qEs['optionA']['text'], strtoupper((string)$qEn['optionA']['code']), 1]);
            $oStmt->execute([$qId, 'B', (string)$qEn['optionB']['text'], (string)$qEs['optionB']['text'], strtoupper((string)$qEn['optionB']['code']), 2]);
        }

        // 6. Seed Default Products (Single Full Report + Couple Compatibility Report + All-Access Pass)
        $prodStmt = $pdo->prepare(
            'INSERT INTO products (slug, product_type, name_en, name_es, description_en, description_es, price_usd, local_currency, price_local, compare_at_usd, duration_days, is_active, sort_order, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?, ?)'
        );
        $piStmt = $pdo->prepare(
            'INSERT INTO product_items (product_id, item_type, target_id, duration_days_override) VALUES (?, ?, ?, ?)'
        );

        // Product 1: Full Love Language Report (Permanent)
        $prodStmt->execute([
            'love-language-full-report', 'single_test',
            'Love Language Full Report', 'Informe Completo: Lenguajes del Amor',
            'Permanent access to all 5 dimensions, detailed insights, strengths, growth areas, and actionable relationship tips.',
            'Acceso permanente a tus 5 dimensiones, explicaciones detalladas, fortalezas, áreas de mejora y recomendaciones prácticas.',
            9.90, 'ARS', 9900.00, 19.00, null, 1, $now, $now,
        ]);
        $pSingleId = (int)$pdo->lastInsertId();
        $piStmt->execute([$pSingleId, 'test_full_report', $testId, null]);

        // Product 2: Couple Compatibility Report (Permanent)
        $prodStmt->execute([
            'love-language-couple-report', 'couple_report',
            'Couple Compatibility Report', 'Informe Conjunto de Compatibilidad',
            'Side-by-side comparison of both partners with tailored communication strategies and permanent access.',
            'Comparación detallada de ambos perfiles con estrategias personalizadas de comunicación y acceso permanente.',
            12.90, 'ARS', 12900.00, 24.00, null, 2, $now, $now,
        ]);
        $pCoupleId = (int)$pdo->lastInsertId();
        $piStmt->execute([$pCoupleId, 'couple_report', $testId, null]);

        // Product 3: Complete Discovery All-Access (Permanent)
        $prodStmt->execute([
            'complete-discovery-pass', 'all_access',
            'Complete Discovery — All Assessments', 'Descubrimiento Completo — Todos los Tests',
            'Unlock full permanent reports for every assessment currently available on the platform.',
            'Desbloquea informes completos permanentes para todas las evaluaciones disponibles en la plataforma.',
            24.90, 'ARS', 24900.00, 49.00, null, 3, $now, $now,
        ]);
        $pAllId = (int)$pdo->lastInsertId();
        $piStmt->execute([$pAllId, 'all_tests', null, null]);

        self::seedLoveLanguageContent($pdo);
    }

    /**
     * Idempotently seeds Love Language daily challenges (EN & ES) migrated from tll-plugin into content_items.
     */
    public static function seedLoveLanguageContent(PDO $pdo): void
    {
        $testId = (int)$pdo->query("SELECT id FROM tests WHERE slug = 'love-language' LIMIT 1")->fetchColumn();
        if ($testId <= 0) {
            return;
        }

        $count = (int)$pdo->query("SELECT COUNT(*) FROM content_items WHERE test_id = {$testId} AND content_type = 'daily_task'")->fetchColumn();
        if ($count > 0) {
            return;
        }

        $tasks = [
            'en' => [
                'morning' => [
                    'Make coffee the way they like it before they ask',
                    'Start their car on a cold morning so it is warm when they get in',
                    'Send a good morning text with something specific and warm',
                ],
                'hard_week' => [
                    'Handle an errand they mentioned they were stressed about',
                    'Order dinner from their favorite place so they do not have to think about food',
                    'Ask what one thing would make their day easier, then do it',
                ],
                'everyday' => [
                    'Fill their gas tank when you borrow their car',
                    'Notice something that needs doing and do it before it becomes an ask',
                    'Handle a bill or admin task they find draining',
                ],
                'connection' => [
                    'Ask what they have been carrying lately, then help with one specific thing',
                    'Notice they are overwhelmed before they say it, and act',
                    'Say yes to a request without negotiating or sighing',
                ],
            ],
            'es' => [
                'morning' => [
                    'Prepara el café como a tu pareja le gusta antes de que lo pida',
                    'Enciende su coche en una mañana fría para que esté caliente cuando suba',
                    'Envía un mensaje de buenos días con algo específico y cariñoso',
                ],
                'hard_week' => [
                    'Encárgate de un recado que haya mencionado que le estresa',
                    'Pide cena de su lugar favorito para que no tenga que pensar en la comida',
                    'Pregúntale qué detalle haría su día más fácil, y luego hazlo',
                ],
                'everyday' => [
                    'Llena el tanque de gasolina cuando pidas prestado su coche',
                    'Nota algo que necesite hacerse y hazlo antes de que te lo pida',
                    'Encárgate de una factura o tarea administrativa que le resulte agotadora',
                ],
                'connection' => [
                    'Pregúntale qué carga emocional lleva últimamente y ayúdale con algo específico',
                    'Nota si se siente abrumado/a antes de que lo diga, y actúa',
                    'Di sí a una petición sin negociaciones ni quejas',
                ],
            ],
        ];

        $stmt = $pdo->prepare(
            "INSERT INTO content_items (test_id, dimension_code, content_type, lang, day_or_week, category, title, body_html, sort_order)
             VALUES (?, NULL, 'daily_task', ?, 1, ?, '', ?, ?)"
        );

        foreach ($tasks as $lang => $cats) {
            $order = 1;
            foreach ($cats as $cat => $items) {
                foreach ($items as $text) {
                    $stmt->execute([$testId, $lang, $cat, $text, $order++]);
                }
            }
        }
    }
}

