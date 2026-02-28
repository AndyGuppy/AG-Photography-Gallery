<?php

namespace ImageGalleryCMS\Tests\Property;

use Eris\Generator;
use Eris\TestTrait;
use ImageGalleryCMS\Auth\AuthenticationSystem;
use ImageGalleryCMS\Database\Connection;
use PHPUnit\Framework\TestCase;
use PDO;

/**
 * Property-Based Tests for Password Change Validation
 * 
 * Tests universal properties that should hold true for password change operations.
 */
class PasswordChangePropertyTest extends TestCase
{
    use TestTrait;
    
    private PDO $db;
    private string $testUsername = 'test_admin';
    private string $testPassword = 'TestPassword123!';
    
    protected function setUp(): void
    {
        parent::setUp();
        $this->db = Connection::getInstance();
        
        // Clean up any existing test user
        $this->cleanupTestUser();
        
        // Create a test admin user
        $this->createTestUser();
    }
    
    protected function tearDown(): void
    {
        // Clean up test user
        $this->cleanupTestUser();
        
        // Destroy any active sessions
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        
        parent::tearDown();
    }
    
    /**
     * Create a test admin user in the database
     */
    private function createTestUser(): void
    {
        $passwordHash = AuthenticationSystem::hashPassword($this->testPassword);
        
        $stmt = $this->db->prepare(
            'INSERT INTO admin_user (username, password_hash, created_at, last_password_change) 
             VALUES (:username, :password_hash, NOW(), NOW())'
        );
        
        $stmt->execute([
            'username' => $this->testUsername,
            'password_hash' => $passwordHash
        ]);
    }
    
    /**
     * Clean up test admin user from the database
     */
    private function cleanupTestUser(): void
    {
        $stmt = $this->db->prepare('DELETE FROM admin_user WHERE username = :username');
        $stmt->execute(['username' => $this->testUsername]);
    }
    
    /**
     * @test
     * Feature: image-gallery-cms, Property 35: Password change validation
     * 
     * For any password change request, the current password must be verified before allowing the change.
     * 
     * Validates: Requirements 7A.9
     */
    public function testProperty35_PasswordChangeValidation(): void
    {
        $this->forAll(
            Generator\choose(0, 1), // 0 = invalid current password, 1 = valid current password
            Generator\string()->suchThat(function ($str) {
                // Generate valid new passwords (non-empty)
                return !empty($str) && strlen($str) >= 8;
            })
        )
            ->then(function (int $isValidCurrentPassword, string $newPassword) {
                // Reset session for each iteration
                $this->resetSession();
                
                $auth = new AuthenticationSystem($this->db);
                
                // Login first to establish authenticated session
                $loginResult = $auth->login($this->testUsername, $this->testPassword);
                $this->assertTrue($loginResult, 'Login should succeed before password change');
                
                if ($isValidCurrentPassword === 1) {
                    // Test with valid current password
                    $result = $auth->changePassword($this->testPassword, $newPassword);
                    
                    // Property: Valid current password should allow password change
                    $this->assertTrue(
                        $result,
                        'Password change should succeed with valid current password'
                    );
                    
                    // Property: After successful password change, new password should work
                    $this->resetSession();
                    $loginWithNewPassword = $auth->login($this->testUsername, $newPassword);
                    $this->assertTrue(
                        $loginWithNewPassword,
                        'Login with new password should succeed after password change'
                    );
                    
                    // Property: Old password should no longer work
                    $this->resetSession();
                    $loginWithOldPassword = $auth->login($this->testUsername, $this->testPassword);
                    $this->assertFalse(
                        $loginWithOldPassword,
                        'Login with old password should fail after password change'
                    );
                    
                    // Restore original password for next iteration
                    $this->resetSession();
                    $auth->login($this->testUsername, $newPassword);
                    $auth->changePassword($newPassword, $this->testPassword);
                    
                } else {
                    // Test with invalid current password
                    $wrongCurrentPassword = 'WrongPassword123!';
                    
                    // Ensure wrong password is different from actual password
                    if ($wrongCurrentPassword === $this->testPassword) {
                        $wrongCurrentPassword = $this->testPassword . '_modified';
                    }
                    
                    $result = $auth->changePassword($wrongCurrentPassword, $newPassword);
                    
                    // Property: Invalid current password should prevent password change
                    $this->assertFalse(
                        $result,
                        'Password change should fail with invalid current password'
                    );
                    
                    // Property: Original password should still work after failed change attempt
                    $this->resetSession();
                    $loginWithOriginalPassword = $auth->login($this->testUsername, $this->testPassword);
                    $this->assertTrue(
                        $loginWithOriginalPassword,
                        'Login with original password should still work after failed password change'
                    );
                    
                    // Property: New password should not work after failed change attempt
                    $this->resetSession();
                    $loginWithNewPassword = $auth->login($this->testUsername, $newPassword);
                    $this->assertFalse(
                        $loginWithNewPassword,
                        'Login with new password should fail after failed password change attempt'
                    );
                }
            });
    }
    
    /**
     * @test
     * Feature: image-gallery-cms, Property 35: Password change requires authentication
     * 
     * For any password change request without an authenticated session, the operation should fail.
     * 
     * Validates: Requirements 7A.9
     */
    public function testProperty35_PasswordChangeRequiresAuthentication(): void
    {
        $this->forAll(
            Generator\string()->suchThat(function ($str) {
                return !empty($str) && strlen($str) >= 8;
            }),
            Generator\string()->suchThat(function ($str) {
                return !empty($str) && strlen($str) >= 8;
            })
        )
            ->then(function (string $currentPassword, string $newPassword) {
                // Reset session to ensure no authentication
                $this->resetSession();
                
                $auth = new AuthenticationSystem($this->db);
                
                // Attempt password change without authentication
                $result = $auth->changePassword($currentPassword, $newPassword);
                
                // Property: Password change should fail without authentication
                $this->assertFalse(
                    $result,
                    'Password change should fail without authenticated session'
                );
                
                // Property: Original password should still work
                $loginResult = $auth->login($this->testUsername, $this->testPassword);
                $this->assertTrue(
                    $loginResult,
                    'Original password should still work after unauthenticated password change attempt'
                );
            });
    }
    
    /**
     * @test
     * Feature: image-gallery-cms, Property 35: Password change with empty passwords
     * 
     * For any password change request with empty current or new password, the operation should fail.
     * 
     * Validates: Requirements 7A.9
     */
    public function testProperty35_PasswordChangeWithEmptyPasswords(): void
    {
        $this->forAll(
            Generator\choose(0, 2) // 0 = empty current, 1 = empty new, 2 = both empty
        )
            ->then(function (int $emptyCase) {
                // Reset session and login
                $this->resetSession();
                $auth = new AuthenticationSystem($this->db);
                $auth->login($this->testUsername, $this->testPassword);
                
                $currentPassword = $this->testPassword;
                $newPassword = 'NewPassword123!';
                
                switch ($emptyCase) {
                    case 0:
                        $currentPassword = '';
                        break;
                    case 1:
                        $newPassword = '';
                        break;
                    case 2:
                        $currentPassword = '';
                        $newPassword = '';
                        break;
                }
                
                // Attempt password change with empty password(s)
                $result = $auth->changePassword($currentPassword, $newPassword);
                
                // Property: Password change should fail with empty passwords
                $this->assertFalse(
                    $result,
                    'Password change should fail with empty password(s)'
                );
                
                // Property: Original password should still work
                $this->resetSession();
                $loginResult = $auth->login($this->testUsername, $this->testPassword);
                $this->assertTrue(
                    $loginResult,
                    'Original password should still work after failed password change with empty password(s)'
                );
            });
    }
    
    /**
     * @test
     * Feature: image-gallery-cms, Property 35: Password change updates last_password_change timestamp
     * 
     * For any successful password change, the last_password_change timestamp should be updated.
     * 
     * Validates: Requirements 7A.9
     */
    public function testProperty35_PasswordChangeUpdatesTimestamp(): void
    {
        $this->forAll(
            Generator\string()->suchThat(function ($str) {
                return !empty($str) && strlen($str) >= 8;
            })
        )
            ->then(function (string $newPassword) {
                // Reset session and login
                $this->resetSession();
                $auth = new AuthenticationSystem($this->db);
                $auth->login($this->testUsername, $this->testPassword);
                
                // Get current timestamp before password change
                $stmt = $this->db->prepare(
                    'SELECT last_password_change FROM admin_user WHERE username = :username'
                );
                $stmt->execute(['username' => $this->testUsername]);
                $beforeChange = $stmt->fetchColumn();
                
                // Wait a moment to ensure timestamp difference
                sleep(1);
                
                // Change password
                $result = $auth->changePassword($this->testPassword, $newPassword);
                $this->assertTrue($result, 'Password change should succeed');
                
                // Get timestamp after password change
                $stmt->execute(['username' => $this->testUsername]);
                $afterChange = $stmt->fetchColumn();
                
                // Property: last_password_change should be updated
                $this->assertNotEquals(
                    $beforeChange,
                    $afterChange,
                    'last_password_change timestamp should be updated after password change'
                );
                
                $this->assertGreaterThan(
                    strtotime($beforeChange),
                    strtotime($afterChange),
                    'last_password_change timestamp should be more recent after password change'
                );
                
                // Restore original password for next iteration
                $this->resetSession();
                $auth->login($this->testUsername, $newPassword);
                $auth->changePassword($newPassword, $this->testPassword);
            });
    }
    
    /**
     * Reset session state between test iterations
     */
    private function resetSession(): void
    {
        // Clear session data
        $_SESSION = [];
        
        // If session is active, regenerate ID
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }
}
