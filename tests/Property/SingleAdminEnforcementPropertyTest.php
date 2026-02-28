<?php

namespace ImageGalleryCMS\Tests\Property;

use Eris\Generator;
use Eris\TestTrait;
use ImageGalleryCMS\Auth\AuthenticationSystem;
use ImageGalleryCMS\Database\Connection;
use PHPUnit\Framework\TestCase;
use PDO;

/**
 * Property-Based Tests for Single Admin Enforcement
 * 
 * Tests that the system prevents creation of additional administrator accounts.
 */
class SingleAdminEnforcementPropertyTest extends TestCase
{
    use TestTrait;
    
    private PDO $db;
    private string $existingAdminUsername = 'existing_admin';
    private string $existingAdminPassword = 'ExistingPassword123!';
    
    protected function setUp(): void
    {
        parent::setUp();
        $this->db = Connection::getInstance();
        
        // Clean up any existing test users
        $this->cleanupAllTestUsers();
        
        // Create the single admin user
        $this->createExistingAdmin();
    }
    
    protected function tearDown(): void
    {
        // Clean up all test users
        $this->cleanupAllTestUsers();
        
        // Destroy any active sessions
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        
        parent::tearDown();
    }
    
    /**
     * Create the existing admin user in the database
     */
    private function createExistingAdmin(): void
    {
        $passwordHash = AuthenticationSystem::hashPassword($this->existingAdminPassword);
        
        $stmt = $this->db->prepare(
            'INSERT INTO admin_user (username, password_hash, created_at, last_password_change) 
             VALUES (:username, :password_hash, NOW(), NOW())'
        );
        
        $stmt->execute([
            'username' => $this->existingAdminUsername,
            'password_hash' => $passwordHash
        ]);
    }
    
    /**
     * Clean up all test admin users from the database
     */
    private function cleanupAllTestUsers(): void
    {
        // Delete all admin users (we'll recreate the single admin in setUp)
        $stmt = $this->db->prepare('DELETE FROM admin_user WHERE 1=1');
        $stmt->execute();
    }
    
    /**
     * @test
     * Feature: image-gallery-cms, Property 34: Single admin enforcement
     * 
     * For any attempt to create additional administrator accounts, the operation should fail.
     * The system should only allow exactly one administrator account to exist.
     * 
     * **Validates: Requirements 7A.7**
     */
    public function testProperty34_SingleAdminEnforcement(): void
    {
        $this->forAll(
            Generator\string()->suchThat(function ($username) {
                // Generate usernames that are different from the existing admin
                return !empty($username) && $username !== $this->existingAdminUsername;
            }),
            Generator\string()->suchThat(function ($password) {
                // Generate non-empty passwords
                return !empty($password);
            })
        )
            ->then(function (string $newUsername, string $newPassword) {
                // Count existing admin users before attempt
                $stmt = $this->db->prepare('SELECT COUNT(*) as count FROM admin_user');
                $stmt->execute();
                $beforeCount = $stmt->fetch()['count'];
                
                // Property: There should be exactly one admin user before the attempt
                $this->assertEquals(
                    1,
                    $beforeCount,
                    'There should be exactly one admin user before attempting to create another'
                );
                
                // Attempt to create a second admin user
                $passwordHash = AuthenticationSystem::hashPassword($newPassword);
                
                try {
                    $stmt = $this->db->prepare(
                        'INSERT INTO admin_user (username, password_hash, created_at, last_password_change) 
                         VALUES (:username, :password_hash, NOW(), NOW())'
                    );
                    
                    $result = $stmt->execute([
                        'username' => $newUsername,
                        'password_hash' => $passwordHash
                    ]);
                    
                    // If the insert succeeded, check the count
                    if ($result) {
                        $stmt = $this->db->prepare('SELECT COUNT(*) as count FROM admin_user');
                        $stmt->execute();
                        $afterCount = $stmt->fetch()['count'];
                        
                        // Property: The system should still have only one admin user
                        // This test will fail if the database allows multiple admins
                        $this->assertEquals(
                            1,
                            $afterCount,
                            'System should prevent creation of additional admin accounts'
                        );
                        
                        // Clean up if somehow a second admin was created
                        if ($afterCount > 1) {
                            $stmt = $this->db->prepare('DELETE FROM admin_user WHERE username = :username');
                            $stmt->execute(['username' => $newUsername]);
                        }
                    }
                } catch (\PDOException $e) {
                    // Property: If the database has constraints, the insert should fail
                    // This is acceptable behavior for enforcing single admin
                    $this->assertTrue(
                        true,
                        'Database constraint preventing multiple admins is acceptable'
                    );
                }
                
                // Verify final state: exactly one admin user exists
                $stmt = $this->db->prepare('SELECT COUNT(*) as count FROM admin_user');
                $stmt->execute();
                $finalCount = $stmt->fetch()['count'];
                
                // Property: After any attempt, there should still be exactly one admin
                $this->assertEquals(
                    1,
                    $finalCount,
                    'After any attempt to create additional admins, exactly one admin should exist'
                );
                
                // Property: The original admin should still exist
                $stmt = $this->db->prepare('SELECT username FROM admin_user WHERE username = :username');
                $stmt->execute(['username' => $this->existingAdminUsername]);
                $existingAdmin = $stmt->fetch();
                
                $this->assertNotFalse(
                    $existingAdmin,
                    'The original admin account should still exist'
                );
                
                $this->assertEquals(
                    $this->existingAdminUsername,
                    $existingAdmin['username'],
                    'The original admin username should be unchanged'
                );
            });
    }
    
    /**
     * @test
     * Feature: image-gallery-cms, Property 34: Single admin enforcement (duplicate username)
     * 
     * For any attempt to create an admin with the same username as the existing admin,
     * the operation should fail due to unique constraint.
     * 
     * **Validates: Requirements 7A.7**
     */
    public function testProperty34_DuplicateUsernameRejection(): void
    {
        $this->forAll(
            Generator\string()->suchThat(function ($password) {
                return !empty($password);
            })
        )
            ->then(function (string $newPassword) {
                // Count existing admin users
                $stmt = $this->db->prepare('SELECT COUNT(*) as count FROM admin_user');
                $stmt->execute();
                $beforeCount = $stmt->fetch()['count'];
                
                $this->assertEquals(1, $beforeCount, 'Should start with exactly one admin');
                
                // Attempt to create another admin with the same username
                $passwordHash = AuthenticationSystem::hashPassword($newPassword);
                
                $exceptionThrown = false;
                try {
                    $stmt = $this->db->prepare(
                        'INSERT INTO admin_user (username, password_hash, created_at, last_password_change) 
                         VALUES (:username, :password_hash, NOW(), NOW())'
                    );
                    
                    $stmt->execute([
                        'username' => $this->existingAdminUsername, // Same username
                        'password_hash' => $passwordHash
                    ]);
                } catch (\PDOException $e) {
                    $exceptionThrown = true;
                    
                    // Property: Duplicate username should trigger a unique constraint violation
                    $this->assertStringContainsString(
                        'Duplicate entry',
                        $e->getMessage(),
                        'Duplicate username should trigger unique constraint violation'
                    );
                }
                
                // Property: An exception should have been thrown
                $this->assertTrue(
                    $exceptionThrown,
                    'Attempting to create admin with duplicate username should throw exception'
                );
                
                // Verify count remains at 1
                $stmt = $this->db->prepare('SELECT COUNT(*) as count FROM admin_user');
                $stmt->execute();
                $afterCount = $stmt->fetch()['count'];
                
                $this->assertEquals(
                    1,
                    $afterCount,
                    'Admin count should remain at 1 after duplicate username attempt'
                );
            });
    }
    
    /**
     * @test
     * Feature: image-gallery-cms, Property 34: Single admin enforcement (no programmatic creation method)
     * 
     * The AuthenticationSystem should not provide any public method for creating
     * additional administrator accounts.
     * 
     * **Validates: Requirements 7A.7**
     */
    public function testProperty34_NoAdminCreationMethod(): void
    {
        $this->forAll(
            Generator\choose(1, 5) // Test multiple iterations
        )
            ->then(function (int $iteration) {
                $auth = new AuthenticationSystem($this->db);
                
                // Property: AuthenticationSystem should not have methods for creating admins
                $this->assertFalse(
                    method_exists($auth, 'createAdmin'),
                    'AuthenticationSystem should not have createAdmin method'
                );
                
                $this->assertFalse(
                    method_exists($auth, 'createUser'),
                    'AuthenticationSystem should not have createUser method'
                );
                
                $this->assertFalse(
                    method_exists($auth, 'registerAdmin'),
                    'AuthenticationSystem should not have registerAdmin method'
                );
                
                $this->assertFalse(
                    method_exists($auth, 'addAdmin'),
                    'AuthenticationSystem should not have addAdmin method'
                );
                
                $this->assertFalse(
                    method_exists($auth, 'register'),
                    'AuthenticationSystem should not have register method'
                );
            });
    }
    
    /**
     * @test
     * Feature: image-gallery-cms, Property 34: Single admin enforcement (database constraint)
     * 
     * The database should enforce single admin through constraints or application logic.
     * 
     * **Validates: Requirements 7A.7**
     */
    public function testProperty34_DatabaseEnforcesSingleAdmin(): void
    {
        $this->forAll(
            Generator\choose(1, 10) // Test multiple attempts
        )
            ->then(function (int $attemptNumber) {
                // Generate a unique username for each attempt
                $newUsername = 'test_admin_' . $attemptNumber . '_' . uniqid();
                $newPassword = 'TestPassword' . $attemptNumber . '!';
                
                $passwordHash = AuthenticationSystem::hashPassword($newPassword);
                
                // Count before attempt
                $stmt = $this->db->prepare('SELECT COUNT(*) as count FROM admin_user');
                $stmt->execute();
                $beforeCount = $stmt->fetch()['count'];
                
                // Attempt to insert
                try {
                    $stmt = $this->db->prepare(
                        'INSERT INTO admin_user (username, password_hash, created_at, last_password_change) 
                         VALUES (:username, :password_hash, NOW(), NOW())'
                    );
                    
                    $stmt->execute([
                        'username' => $newUsername,
                        'password_hash' => $passwordHash
                    ]);
                } catch (\PDOException $e) {
                    // Exception is acceptable - it means the database is enforcing constraints
                }
                
                // Count after attempt
                $stmt = $this->db->prepare('SELECT COUNT(*) as count FROM admin_user');
                $stmt->execute();
                $afterCount = $stmt->fetch()['count'];
                
                // Property: Count should never exceed 1
                $this->assertLessThanOrEqual(
                    1,
                    $afterCount,
                    'Admin user count should never exceed 1'
                );
                
                // Clean up if somehow a second admin was created
                if ($afterCount > 1) {
                    $stmt = $this->db->prepare('DELETE FROM admin_user WHERE username = :username');
                    $stmt->execute(['username' => $newUsername]);
                }
            });
    }
}
