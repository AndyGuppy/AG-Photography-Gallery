<?php

namespace ImageGalleryCMS\Tests\Property;

use Eris\Generator;
use Eris\TestTrait;
use ImageGalleryCMS\Auth\AuthenticationSystem;
use ImageGalleryCMS\Database\Connection;
use PHPUnit\Framework\TestCase;
use PDO;

/**
 * Property-Based Tests for Authentication System
 * 
 * Tests universal properties that should hold true across all valid executions.
 */
class AuthenticationPropertyTest extends TestCase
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
     * Feature: image-gallery-cms, Property 31: Credential verification
     * 
     * For any login attempt, the Authentication_System should verify credentials
     * and either create a session (valid) or reject with error (invalid).
     * 
     * Validates: Requirements 7A.2, 7A.3
     */
    public function testProperty31_CredentialVerification(): void
    {
        $this->forAll(
            Generator\choose(0, 1), // 0 = invalid, 1 = valid
            Generator\string()
        )
            ->then(function (int $isValid, string $randomPassword) {
                // Reset session for each iteration
                $this->resetSession();
                
                $auth = new AuthenticationSystem($this->db);
                
                if ($isValid === 1) {
                    // Test with valid credentials
                    $result = $auth->login($this->testUsername, $this->testPassword);
                    
                    // Property: Valid credentials should result in successful login
                    $this->assertTrue(
                        $result,
                        'Valid credentials should result in successful login'
                    );
                    
                    // Property: Successful login should create a session
                    $this->assertTrue(
                        $auth->isAuthenticated(),
                        'Successful login should create an authenticated session'
                    );
                    
                    // Property: Session should contain required data
                    $this->assertTrue(
                        isset($_SESSION['authenticated']) && $_SESSION['authenticated'] === true,
                        'Session should have authenticated flag set to true'
                    );
                    
                    $this->assertEquals(
                        $this->testUsername,
                        $_SESSION['username'] ?? null,
                        'Session should contain the correct username'
                    );
                    
                } else {
                    // Test with invalid credentials (wrong password)
                    // Use random password or a known wrong password
                    $wrongPassword = empty($randomPassword) ? 'WrongPassword123!' : $randomPassword;
                    
                    // Ensure we're not accidentally using the correct password
                    if ($wrongPassword === $this->testPassword) {
                        $wrongPassword = $this->testPassword . '_modified';
                    }
                    
                    $result = $auth->login($this->testUsername, $wrongPassword);
                    
                    // Property: Invalid credentials should result in failed login
                    $this->assertFalse(
                        $result,
                        'Invalid credentials should result in failed login'
                    );
                    
                    // Property: Failed login should not create a session
                    $this->assertFalse(
                        $auth->isAuthenticated(),
                        'Failed login should not create an authenticated session'
                    );
                }
            });
    }
    
    /**
     * @test
     * Feature: image-gallery-cms, Property 31: Credential verification (non-existent user)
     * 
     * For any login attempt with a non-existent username, the system should reject the login.
     * 
     * Validates: Requirements 7A.2, 7A.3
     */
    public function testProperty31_NonExistentUserRejection(): void
    {
        $this->forAll(
            Generator\string()->suchThat(function ($username) {
                // Ensure the username is not the test username
                return $username !== $this->testUsername && !empty($username);
            }),
            Generator\string()
        )
            ->then(function (string $nonExistentUsername, string $password) {
                // Reset session for each iteration
                $this->resetSession();
                
                $auth = new AuthenticationSystem($this->db);
                
                // Attempt login with non-existent username
                $result = $auth->login($nonExistentUsername, $password);
                
                // Property: Non-existent username should result in failed login
                $this->assertFalse(
                    $result,
                    'Login with non-existent username should fail'
                );
                
                // Property: Failed login should not create a session
                $this->assertFalse(
                    $auth->isAuthenticated(),
                    'Failed login should not create an authenticated session'
                );
            });
    }
    
    /**
     * @test
     * Feature: image-gallery-cms, Property 31: Credential verification (empty credentials)
     * 
     * For any login attempt with empty username or password, the system should reject the login.
     * 
     * Validates: Requirements 7A.2, 7A.3
     */
    public function testProperty31_EmptyCredentialsRejection(): void
    {
        $this->forAll(
            Generator\choose(0, 2) // 0 = empty username, 1 = empty password, 2 = both empty
        )
            ->then(function (int $emptyCase) {
                // Reset session for each iteration
                $this->resetSession();
                
                $auth = new AuthenticationSystem($this->db);
                
                $username = $this->testUsername;
                $password = $this->testPassword;
                
                switch ($emptyCase) {
                    case 0:
                        $username = '';
                        break;
                    case 1:
                        $password = '';
                        break;
                    case 2:
                        $username = '';
                        $password = '';
                        break;
                }
                
                // Attempt login with empty credentials
                $result = $auth->login($username, $password);
                
                // Property: Empty credentials should result in failed login
                $this->assertFalse(
                    $result,
                    'Login with empty credentials should fail'
                );
                
                // Property: Failed login should not create a session
                $this->assertFalse(
                    $auth->isAuthenticated(),
                    'Failed login should not create an authenticated session'
                );
            });
    }
    
    /**
     * @test
     * Feature: image-gallery-cms, Property 31: Credential verification (case sensitivity)
     * 
     * For any login attempt, username and password should be case-sensitive.
     * 
     * Validates: Requirements 7A.2, 7A.3
     */
    public function testProperty31_CaseSensitivity(): void
    {
        $this->forAll(
            Generator\choose(0, 1) // 0 = wrong username case, 1 = wrong password case
        )
            ->then(function (int $caseType) {
                // Reset session for each iteration
                $this->resetSession();
                
                $auth = new AuthenticationSystem($this->db);
                
                if ($caseType === 0) {
                    // Test with wrong username case
                    $wrongCaseUsername = strtoupper($this->testUsername);
                    
                    // Only test if the case change actually produces a different string
                    if ($wrongCaseUsername !== $this->testUsername) {
                        $result = $auth->login($wrongCaseUsername, $this->testPassword);
                        
                        // Property: Wrong username case should result in failed login
                        $this->assertFalse(
                            $result,
                            'Login with wrong username case should fail'
                        );
                    }
                } else {
                    // Test with wrong password case
                    $wrongCasePassword = strtoupper($this->testPassword);
                    
                    // Only test if the case change actually produces a different string
                    if ($wrongCasePassword !== $this->testPassword) {
                        $result = $auth->login($this->testUsername, $wrongCasePassword);
                        
                        // Property: Wrong password case should result in failed login
                        $this->assertFalse(
                            $result,
                            'Login with wrong password case should fail'
                        );
                    }
                }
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
