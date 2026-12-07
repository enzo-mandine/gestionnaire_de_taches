<?php

use App\Models\UserModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class AuthTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $namespace = 'App';

    protected $DBGroup = 'tests';

    public function testSignupCreatesUserWithHashedPasswordAndSession(): void
    {
        $response = $this->post('signup', [
            'nom'                    => 'Alice Example',
            'email'                  => 'ALICE@example.com',
            'password'               => 'StrongPassword123',
            'password_confirmation'  => 'StrongPassword123',
        ]);

        $response->assertRedirectTo('/');
        $response->assertSessionHas('user');

        $user = (new UserModel())->findByEmail('alice@example.com');

        $this->assertNotNull($user);
        $this->assertSame('Alice Example', $user['nom']);
        $this->assertNotSame('StrongPassword123', $user['password_hash']);
        $this->assertTrue(password_verify('StrongPassword123', $user['password_hash']));
        $this->assertSame((int) $user['id'], (int) $_SESSION['user']['id']);
    }

    public function testSignupValidationRejectsMismatchedPasswords(): void
    {
        $response = $this->post('signup', [
            'nom'                    => 'Alice Example',
            'email'                  => 'alice-invalid@example.com',
            'password'               => 'StrongPassword123',
            'password_confirmation'  => 'DifferentPassword123',
        ]);

        $response->assertRedirectTo('signup');
        $response->assertSessionHas('errors');
        $this->assertNull((new UserModel())->findByEmail('alice-invalid@example.com'));
    }

    public function testLoginAuthenticatesUserAndNormalizesEmail(): void
    {
        $this->createUser('login@example.com', 'StrongPassword123');

        $response = $this->post('login', [
            'email'    => ' LOGIN@EXAMPLE.COM ',
            'password' => 'StrongPassword123',
        ]);

        $response->assertRedirectTo('/');
        $response->assertSessionHas('user');
        $this->assertSame('login@example.com', $_SESSION['user']['email']);
    }

    public function testLoginRejectsIncorrectPassword(): void
    {
        $this->createUser('wrong-password@example.com', 'StrongPassword123');

        $response = $this->post('login', [
            'email'    => 'wrong-password@example.com',
            'password' => 'NotThePassword123',
        ]);

        $response->assertRedirectTo('login');
        $response->assertSessionHas('error', 'Email ou mot de passe incorrect.');
        $this->assertArrayNotHasKey('user', $_SESSION);
    }

    public function testLogoutRemovesAuthenticatedUserFromSession(): void
    {
        $this->withSession([
            'user' => [
                'id'    => 10,
                'nom'   => 'Alice Example',
                'email' => 'alice@example.com',
            ],
        ]);

        $response = $this->post('logout');

        $response->assertRedirectTo('login');
        $response->assertSessionMissing('user');
    }

    public function testAuthenticatedUserIsRedirectedAwayFromLoginAndSignup(): void
    {
        $session = [
            'user' => [
                'id'    => 10,
                'nom'   => 'Alice Example',
                'email' => 'alice@example.com',
            ],
        ];

        $this->withSession($session)->get('login')->assertRedirectTo('/');
        $this->withSession($session)->get('signup')->assertRedirectTo('/');
    }

    public function testLoginAttemptsAreThrottledForAnEmailAddress(): void
    {
        $response = null;

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $response = $this->post('login', [
                'email'    => 'throttled@example.com',
                'password' => 'WrongPassword123',
            ]);
        }

        $response->assertSessionHas('error', 'Email ou mot de passe incorrect.');

        $response = $this->post('login', [
            'email'    => 'throttled@example.com',
            'password' => 'WrongPassword123',
        ]);

        $response->assertSessionHas('error');
        $this->assertStringContainsString('Trop de tentatives', $_SESSION['error']);
    }

    private function createUser(string $email, string $password): void
    {
        (new UserModel())->insert([
            'nom'           => 'Test User',
            'email'         => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ]);
    }
}
