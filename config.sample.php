<?php
declare(strict_types=1);
/// SecureSpace Private Configuration
// Store outside htdocs.
// Location: C:\secure-private\config.php
// Set SECURESPACE_CONFIG to its absolute path.

// ========================================
// DATABASE CONFIGURATION
// ========================================

const DB_HOST = '127.0.0.1';
const DB_PORT = '3306';
const DB_NAME = 'securespace_it107_db';
const DB_USER = 'replace_with_database_user';
const DB_PASSWORD = 'replace_with_private_password';

// ========================================
// APPLICATION CONFIGURATION
// ========================================

const APP_TIMEZONE = 'Asia/Manila';
const APP_NAME = 'SecureSpace';

// ========================================
// STUDENT PARAMETERS
// ========================================

// Student number ends in 46.
const STUDENT_D1 = 4;
const STUDENT_D2 = 6;

// Registration validation
const USERNAME_MIN = 7;
const USERNAME_MAX = 17;
const PASSWORD_MIN = 10;
const NAME_MAX = 26;

// Show Forgot Password after 2 failures
const FORGOT_LINK_AFTER = 2;

// ========================================
// UPDATED ACCOUNT LOCKOUT SETTINGS
// ========================================

// Tier 1: 3 failed logins = 15 seconds
const LOCKOUT_TIER_1_SECONDS = 15;

// Tier 2: 6 failed logins = 30 seconds
const LOCKOUT_TIER_2_SECONDS = 30;

// Tier 3: 9 failed logins = 60 seconds
const LOCKOUT_TIER_3_SECONDS = 60;

// ========================================
// EMAIL OTP SETTINGS
// ========================================

// OTP expires after 5 minutes
const OTP_EXPIRY_MINUTES = 5;

// ========================================
// SESSION SECURITY
// ========================================

// Idle session timeout: 15 minutes
// 15 minutes = 900 seconds
const SESSION_IDLE_SECONDS = 900;

// ========================================
// IP BLOCKING AND RATE LIMITING
// ========================================

// Block after 10 failed attempts
// across any accounts within 10 minutes
const IP_BLOCK_THRESHOLD = 10;

// IP block duration: 10 minutes
const IP_BLOCK_MINUTES = 10;

// Failed login monitoring window
const LOGIN_WINDOW_MINUTES = 10;

// Existing account throttling parameter
const LOGIN_MAX_PER_ACCOUNT = 7;

// Updated to match the new IP threshold
const LOGIN_MAX_PER_IP = 10;

// ========================================
// SMTP EMAIL CONFIGURATION
// ========================================

const SMTP_HOST = 'smtp.example.invalid';
const SMTP_PORT = 587;
const SMTP_USER = 'replace_me';
const SMTP_PASSWORD = 'replace_me';

// ========================================
// AES-256 ENCRYPTION
// ========================================

// Must contain your existing valid
// Base64-encoded 32-byte encryption key.
const ENCRYPTION_KEY_BASE64 =
    'replace_with_32_random_bytes_base64';