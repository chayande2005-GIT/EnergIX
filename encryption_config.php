<?php
/**
 * OpenSSL Encryption Configuration
 * Used for password encryption/decryption with proper key and IV management
 * This allows for future password recovery implementation
 */

// Encryption cipher (AES-256-CBC)
define('ENCRYPTION_CIPHER', 'AES-256-CBC');

// 32-byte encryption key (CHANGE THIS to your own secure key)
// Generate a secure key: bin2hex(openssl_random_pseudo_bytes(16))
// Must be exactly 32 characters for AES-256
define('ENCRYPTION_KEY', '1a2b3c4d5e6f7g8h9i0j1k2l3m4n5o6p');

/**
 * Encrypt password using OpenSSL AES-256-CBC
 * Stores both IV and encrypted password in a single string for database storage
 * 
 * @param string $password - Plain text password
 * @return string - IV + Encrypted password (base64 encoded for storage)
 */
function encryptPassword($password) {
    $cipher = ENCRYPTION_CIPHER;
    $key = ENCRYPTION_KEY;
    
    // Generate random IV
    $iv_length = openssl_cipher_iv_length($cipher);
    $iv = openssl_random_pseudo_bytes($iv_length);
    
    // Encrypt the password
    $encrypted = openssl_encrypt($password, $cipher, $key, OPENSSL_RAW_DATA, $iv);
    
    // Combine IV and encrypted password, then base64 encode for storage
    $result = base64_encode($iv . $encrypted);
    
    return $result;
}

/**
 * Decrypt password using OpenSSL AES-256-CBC
 * Extracts IV from the stored string and decrypts
 * 
 * @param string $encryptedPassword - IV + Encrypted password (base64 encoded)
 * @return string - Decrypted plain text password
 */
function decryptPassword($encryptedPassword) {
    $cipher = ENCRYPTION_CIPHER;
    $key = ENCRYPTION_KEY;
    
    // Decode the base64 string
    $data = base64_decode($encryptedPassword);
    
    // Extract IV length
    $iv_length = openssl_cipher_iv_length($cipher);
    
    // Extract IV from the beginning of data
    $iv = substr($data, 0, $iv_length);
    
    // Extract encrypted data (everything after IV)
    $encrypted = substr($data, $iv_length);
    
    // Decrypt the password
    $decrypted = openssl_decrypt($encrypted, $cipher, $key, OPENSSL_RAW_DATA, $iv);
    
    return $decrypted;
}

/**
 * Verify password by decrypting stored password and comparing with input
 * 
 * @param string $inputPassword - Password entered by user
 * @param string $storedEncrypted - Encrypted password from database
 * @return bool - True if passwords match, false otherwise
 */
function verifyPassword($inputPassword, $storedEncrypted) {
    try {
        $decrypted = decryptPassword($storedEncrypted);
        return ($decrypted === $inputPassword);
    } catch (Exception $e) {
        return false;
    }
}

?>