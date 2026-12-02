<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/autoload.php';

try {
    // 1. Create table if it does not exist (includes token security columns)
    $createTableSql = "
        CREATE TABLE IF NOT EXISTS `admins` (
            `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
            `name` VARCHAR(120) NOT NULL DEFAULT 'AARADHANAI Admin',
            `email` VARCHAR(191) NOT NULL,
            `password` VARCHAR(255) NOT NULL,
            `status` TINYINT(1) NOT NULL DEFAULT 1,
            `auth_token` VARCHAR(64) NULL DEFAULT NULL,
            `token_fingerprint` VARCHAR(64) NULL DEFAULT NULL,
            `token_expires_at` DATETIME NULL DEFAULT NULL,
            `last_login` DATETIME NULL DEFAULT NULL,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `unique_admin_email` (`email`),
            KEY `idx_auth_token` (`auth_token`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $db->exec($createTableSql);

    // 2. If table already existed before token upgrade, safely add missing token columns
    $columnsStmt = $db->query("SHOW COLUMNS FROM `admins`");
    $existingColumns = $columnsStmt->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array('auth_token', $existingColumns, true)) {
        $db->exec("ALTER TABLE `admins` ADD COLUMN `auth_token` VARCHAR(64) NULL DEFAULT NULL AFTER `status`, ADD INDEX `idx_auth_token` (`auth_token`)");
    }
    if (!in_array('token_fingerprint', $existingColumns, true)) {
        $db->exec("ALTER TABLE `admins` ADD COLUMN `token_fingerprint` VARCHAR(64) NULL DEFAULT NULL AFTER `auth_token`");
    }
    if (!in_array('token_expires_at', $existingColumns, true)) {
        $db->exec("ALTER TABLE `admins` ADD COLUMN `token_expires_at` DATETIME NULL DEFAULT NULL AFTER `token_fingerprint`");
    }

    // 3. Seed or update default admin credentials
    $email = 'aardhanai@admin.com';
    $plainPassword = 'aardhanai2025';
    $hashedPassword = password_hash($plainPassword, PASSWORD_DEFAULT);

    $existingAdmin = getData("id", "admins", ['email' => $email]);

    if ($existingAdmin) {
        $stmt = $db->prepare("
            UPDATE `admins`
            SET `password` = :password,
                `status` = 1,
                `auth_token` = NULL,
                `token_fingerprint` = NULL,
                `token_expires_at` = NULL
            WHERE `email` = :email
        ");
        $stmt->execute([
            'password' => $hashedPassword,
            'email'    => $email,
        ]);
        echo "<h3 style='font-family:sans-serif;color:green;'>Admin account & token schema updated successfully!</h3>";
    } else {
        $stmt = $db->prepare("INSERT INTO `admins` (`name`, `email`, `password`, `status`) VALUES (:name, :email, :password, 1)");
        $stmt->execute([
            'name'     => 'AARADHANAI Admin',
            'email'    => $email,
            'password' => $hashedPassword,
        ]);
        echo "<h3 style='font-family:sans-serif;color:green;'>Admin account & token schema created successfully!</h3>";
    }

    echo "<p style='font-family:sans-serif;'><strong>Email:</strong> {$email}<br><strong>Password:</strong> {$plainPassword}</p>";
    echo "<p style='font-family:sans-serif;color:#b45309;'>Security Note: Delete <code>setup-admin.php</code> after setup, then go to <a href='" . ADMIN_URL . "/login'>Login Page</a>.</p>";
} catch (PDOException $e) {
    echo "<h3 style='font-family:sans-serif;color:red;'>Setup Error: " . htmlspecialchars($e->getMessage()) . "</h3>";
}