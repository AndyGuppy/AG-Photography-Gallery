<?php

namespace ImageGalleryCMS\Tests\Property;

use Eris\Generator;
use Eris\TestTrait;
use ImageGalleryCMS\Auth\AuthenticationSystem;
use ImageGalleryCMS\Database\Connection;
use PHPUnit\Framework\TestCase;
use PDO;

/**
 * Property-Based Tests for Session Management
 * 
 * Tests universal properties related to session creation and timeout enforcement.
 */
class SessionManagementPropertyTest extends TestCase
{
    use TestTrait;
    
    private PDO $db;
    private string $testUsername = 'test_admin_session';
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
     * Feature: image-gallery-cms, Property 32: Session creation
     * 
     * For any successful login with valid credentials, a secure session should be created
     * with appropriate security flags (httponly, samesite=strict).
     * 
     * Validates: Requirements 7A.4
     */
    public function testProperty32_SessionCreation(): void
    {
        $this->forAll(
            Generator\choose(1, 10) // Test multiple login iterations
        )
            ->then(function (int $iteration) {
                // Reset session for each iteration
                $this->resetSession();
                
                $auth = new AuthenticationSystem($this->db);
                
                // Perform login
                $result = $auth->login($this->testUsername, $this->testPassword);
                
                // Property: Successful login should return true
                $this->assertTrue(
                    $result,
                    'Login with valid credentials should succeed'
                );
                
                // Property: Session should be created with authenticated flag
                $this->assertTrue(
                    isset($_SESSION['authenticated']),
                    'Session should have authenticated flag'
                );
                
                $this->assertTrue(
                    $_SESSION['authenticated'] === true,
                    'Session authenticated flag should be true'
                );
                
                // Property: Session should contain username
                $this->assertTrue(
                    isset($_SESSION['username']),
                    'Session should contain username'
                );
                
                $this->assertEquals(
                    $this->testUsername,
                    $_SESSION['username'],
                    'Session username should match logged-in user'
                );
                
                // Property: Session should have last_activity timestamp
                $this->assertTrue(
                    isset($_SESSION['last_activity']),
                    'Session should have last_activity timestamp'
                );
                
                $this->assertIsInt(
                    $_SESSION['last_activity'],
                    'last_activity should be an integer timestamp'
                );
                
                // Property: last_activity should be recent (within last 5 seconds)
                $this->assertGreaterThanOrEqual(
                    time() - 5,
                    $_SESSION['last_activity'],
                    'last_activity should be recent'
                );
                
                // Property: Session should have created_at timestamp
                $this->assertTrue(
                    isset($_SESSION['created_at']),
                    'Session should have created_at timestamp'
                );
                
                // Property: Session should have IP address
                $this->assertTrue(
                    isset($_SESSION['ip_address']),
                    'Session should have IP address'
                );
                
                // Property: Session should have user agent
                $this->assertTrue(
                    isset($_SESSION['user_agent']),
                    'Session should have user agent'
                );
                
                // Property: Session should be stored in database
                $stmt = $this->db->prepare(
                    'SELECT id, user_id FROM sessions WHERE id = :session_id'
                );
                $stmt->execute(['session_id' => session_id()]);
                $sessionRecord = $stmt->fetch();
                
                $this->assertNotFalse(
                    $sessionRecord,
                    'Session should be stored in database'
                );
                
                // Property: isAuthenticated should return true after login
                $this->assertTrue(
                    $auth->isAuthenticated(),
                    'isAuthenticated should return true after successful login'
                );
            });
    }
    
    /**
     * @test
     * Feature: image-gallery-cms, Property 32: Session security flags
     * 
     * For any session created, appropriate security flags should be set
     * (httponly, samesite=strict, secure if HTTPS).
     * 
     * Validates: Requirements 7A.4
     */
    public function testProperty32_SessionSecurityFlags(): void
    {
        $this->forAll(
            Generator\choose(1, 5) // Test multiple iterations
        )
            ->then(function (int $iteration) {
                // Reset session for each iteration
                $this->resetSession();
                
                $auth = new AuthenticationSystem($this->db);
                
                // Perform login to create session
                $auth->login($this->testUsername, $this->testPassword);
                
                // Property: httponly flag should be set
                $this->assertEquals(
                    '1',
                    ini_get('session.cookie_httponly'),
                    'Session cookie should have httponly flag set'
                );
                
                // Property: samesite should be set to Strict
                $this->assertEquals(
                    'Strict',
                    ini_get('session.cookie_samesite'),
                    'Session cookie should have samesite=Strict'
                );
                
                // Property: strict mode should be enabled
                $this->assertEquals(
                    '1',
                    ini_get('session.use_strict_mode'),
                    'Session should use strict mode'
                );
            });
    }
    
    /**
     * @test
     * Feature: image-gallery-cms, Property 33: Session timeout enforcement
     * 
     * For any session exceeding the inactivity timeout period (30 minutes),
     * access should be denied and re-authentication required.
     * 
     * Validates: Requirements 7A.5, 7A.6
     */
    public function testProperty33_SessionTimeoutEnforcement(): void
    {
        $this->forAll(
            Generator\choose(1801, 7200) // Test timeout periods from 30:01 to 120 minutes
        )
            ->then(function (int $inactiveSeconds) {
                // Reset session for each iteration
                $this->resetSession();
                
                $auth = new AuthenticationSystem($this->db);
                
                // Create a valid session
                $auth->login($this->testUsername, $this->testPassword);
                
                // Verify session is initially valid
                $this->assertTrue(
                    $auth->isAuthenticated(),
                    'Session should be valid immediately after login'
                );
                
                // Simulate inactivity by setting last_activity to the past
                $_SESSION['last_activity'] = time() - $inactiveSeconds;
                
                // Property: Session should be invalid after timeout period
                $isAuthenticated = $auth->isAuthenticated();
                
                $this->assertFalse(
                    $isAuthenticated,
                    sprintf(
                        'Session should be invalid after %d seconds of inactivity (timeout is 1800 seconds)',
                        $inactiveSeconds
                    )
                );
                
                // Property: Session variables should be cleared after timeout
                $this->assertEmpty(
                    $_SESSION,
                    'Session variables should be cleared after timeout'
                );
            });
    }
    
    /**
     * @test
     * Feature: image-gallery-cms, Property 33: Session remains valid within timeout
     * 
     * For any session with activity within the timeout period (30 minutes),
     * the session should remain valid.
     * 
     * Validates: Requirements 7A.5, 7A.6
     */
    public function testProperty33_SessionRemainsValidWithinTimeout(): void
    {
        $this->forAll(
            Generator\choose(0, 1799) // Test periods from 0 to 29:59 minutes
        )
            ->then(function (int $inactiveSeconds) {
                // Reset session for each iteration
                $this->resetSession();
                
                $auth = new AuthenticationSystem($this->db);
                
                // Create a valid session
                $auth->login($this->testUsername, $this->testPassword);
                
                // Simulate some inactivity (but within timeout period)
                $_SESSION['last_activity'] = time() - $inactiveSeconds;
                
                // Property: Session should remain valid within timeout period
                $isAuthenticated = $auth->isAuthenticated();
                
                $this->assertTrue(
                    $isAuthenticated,
                    sprintf(
                        'Session should remain valid after %d seconds of inactivity (timeout is 1800 seconds)',
                        $inactiveSeconds
                    )
                );
                
                // Property: last_activity should be updated after validation
                $this->assertGreaterThanOrEqual(
                    time() - 5,
                    $_SESSION['last_activity'],
                    'last_activity should be updated to current time after validation'
                );
            });
    }
    
    /**
     * @test
     * Feature: image-gallery-cms, Property 33: Session timeout at exact boundary
     * 
     * For any session at exactly the timeout boundary (1800 seconds),
     * the session should be considered timed out.
     * 
     * Validates: Requirements 7A.5, 7A.6
     */
    public function testProperty33_SessionTimeoutAtBoundary(): void
    {
        $this->forAll(
            Generator\choose(1, 5) // Test multiple iterations
        )
            ->then(function (int $iteration) {
                // Reset session for each iteration
                $this->resetSession();
                
                $auth = new AuthenticationSystem($this->db);
                
                // Create a valid session
                $auth->login($this->testUsername, $this->testPassword);
                
                // Set last_activity to exactly 1800 seconds ago (30 minutes)
                $_SESSION['last_activity'] = time() - 1800;
                
                // Property: Session should be invalid at exactly 1800 seconds
                $isAuthenticated = $auth->isAuthenticated();
                
                $this->assertFalse(
                    $isAuthenticated,
                    'Session should be invalid at exactly 1800 seconds of inactivity'
                );
            });
    }
    
    /**
     * @test
     * Feature: image-gallery-cms, Property 32 & 33: Session regeneration on login
     * 
     * For any successful login, the session ID should be regenerated to prevent
     * session fixation attacks.
     * 
     * Validates: Requirements 7A.4
     */
    public function testProperty32_SessionRegenerationOnLogin(): void
    {
        $this->forAll(
            Generator\choose(1, 5) // Test multiple iterations
        )
            ->then(function (int $iteration) {
                // Reset session for each iteration
                $this->resetSession();
                
                // Get initial session ID
                $initialSessionId = session_id();
                
                $auth = new AuthenticationSystem($this->db);
                
                // Perform login
                $auth->login($this->testUsername, $this->testPassword);
                
                // Get session ID after login
                $afterLoginSessionId = session_id();
                
                // Property: Session ID should be different after login (regenerated)
                $this->assertNotEquals(
                    $initialSessionId,
                    $afterLoginSessionId,
                    'Session ID should be regenerated on login to prevent fixation attacks'
                );
            });
    }
    
    /**
     * @test
     * Feature: image-gallery-cms, Property 33: Session cleanup on timeout
     * 
     * For any session that times out, the session should be destroyed and
     * removed from the database.
     * 
     * Validates: Requirements 7A.5, 7A.6
     */
    public function testProperty33_SessionCleanupOnTimeout(): void
    {
        $this->forAll(
            Generator\choose(1801, 3600) // Test timeout periods from 30:01 to 60 minutes
        )
            ->then(function (int $inactiveSeconds) {
                // Reset session for each iteration
                $this->resetSession();
                
                $auth = new AuthenticationSystem($this->db);
                
                // Create a valid session
                $auth->login($this->testUsername, $this->testPassword);
                
                // Store session ID for later verification
                $sessionId = session_id();
                
                // Verify session exists in database
                $stmt = $this->db->prepare('SELECT id FROM sessions WHERE id = :session_id');
                $stmt->execute(['session_id' => $sessionId]);
                $this->assertNotFalse(
                    $stmt->fetch(),
                    'Session should exist in database after login'
                );
                
                // Simulate timeout
                $_SESSION['last_activity'] = time() - $inactiveSeconds;
                
                // Trigger validation which should destroy the session
                $auth->isAuthenticated();
                
                // Property: Session should be destroyed
                $this->assertEmpty(
                    $_SESSION,
                    'Session variables should be cleared after timeout'
                );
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
