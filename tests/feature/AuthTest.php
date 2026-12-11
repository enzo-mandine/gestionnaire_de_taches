<?php

use App\Models\UserModel;
use CodeIgniter\Security\Exceptions\SecurityException;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use CodeIgniter\Test\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;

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
        $response = $this->postWithCsrf('signup', [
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

        $this->withSession($_SESSION)
            ->get('/')
            ->assertSee('Bienvenue Alice Example ! Votre compte a été créé avec succès.');
    }

    public function testSignupValidationRejectsMismatchedPasswords(): void
    {
        $response = $this->postWithCsrf('signup', [
            'nom'                    => 'Alice Example',
            'email'                  => 'alice-invalid@example.com',
            'password'               => 'StrongPassword123',
            'password_confirmation'  => 'DifferentPassword123',
        ]);

        $response->assertRedirectTo('signup');
        $response->assertSessionHas('errors');
        $this->assertNull((new UserModel())->findByEmail('alice-invalid@example.com'));

        $page = $this->withSession($_SESSION)->get('signup');
        $page->assertSee('Le formulaire contient des erreurs');
        $page->assertSee('Confirmation du mot de passe');
    }

    public function testSignupRestoresPreviousInputAfterValidationFailure(): void
    {
        $name = 'Alice "A&B" Example';
        $email = 'alice-old@example.com';

        $response = $this->postWithCsrf('signup', [
            'nom'                   => $name,
            'email'                 => $email,
            'password'              => 'StrongPassword123',
            'password_confirmation' => 'DifferentPassword123',
        ]);

        $response->assertRedirectTo('signup');
        $page = $this->withSession($_SESSION)->get('signup');
        $page->assertOK();

        $html = new DOMDocument();
        $this->assertTrue(@$html->loadHTML($page->getBody()));
        $inputs = new DOMXPath($html);

        foreach (['nom' => $name, 'email' => $email] as $field => $value) {
            $nodes = $inputs->query('//input[@name="' . $field . '"]');
            $this->assertInstanceOf(DOMNodeList::class, $nodes);
            $element = $nodes->item(0);
            $this->assertInstanceOf(DOMElement::class, $element);
            $this->assertSame($value, $element->getAttribute('value'));
        }

        foreach (['password', 'password_confirmation'] as $field) {
            $nodes = $inputs->query('//input[@name="' . $field . '"]');
            $this->assertInstanceOf(DOMNodeList::class, $nodes);
            $element = $nodes->item(0);
            $this->assertInstanceOf(DOMElement::class, $element);
            $this->assertFalse($element->hasAttribute('value'));
        }
    }

    public function testLoginAuthenticatesUserAndNormalizesEmail(): void
    {
        $this->createUser('login@example.com', 'StrongPassword123');

        $response = $this->postWithCsrf('login', [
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

        $response = $this->postWithCsrf('login', [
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

        $response = $this->postWithCsrf('logout', []);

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
            $response = $this->postWithCsrf('login', [
                'email'    => 'throttled@example.com',
                'password' => 'WrongPassword123',
            ]);
        }

        $response->assertSessionHas('error', 'Email ou mot de passe incorrect.');

        $response = $this->postWithCsrf('login', [
            'email'    => 'throttled@example.com',
            'password' => 'WrongPassword123',
        ]);

        $response->assertSessionHas('error');
        $this->assertStringContainsString('Trop de tentatives', $_SESSION['error']);
    }

    /**
     * @param array<string, string> $data
     */
    #[DataProvider('provideAuthPostsWithoutCsrfToken')]
    public function testAuthPostsWithoutCsrfTokenAreRejected(string $path, array $data): void
    {
        $this->createUser('csrf@example.com', 'StrongPassword123');

        try {
            $this->post($path, $data);
            $this->fail('Une requête sans jeton CSRF doit être rejetée.');
        } catch (SecurityException $exception) {
            $this->assertSame(403, $exception->getCode());
        }

        $this->assertArrayNotHasKey('user', $_SESSION ?? []);
        $this->assertNull((new UserModel())->findByEmail('new-csrf@example.com'));
    }

    /**
     * @return iterable<string, array{string, array<string, string>}>
     */
    public static function provideAuthPostsWithoutCsrfToken(): iterable
    {
        yield 'login' => ['login', [
            'email'    => 'csrf@example.com',
            'password' => 'StrongPassword123',
        ]];

        yield 'signup' => ['signup', [
            'nom'                   => 'Alice Example',
            'email'                 => 'new-csrf@example.com',
            'password'              => 'StrongPassword123',
            'password_confirmation' => 'StrongPassword123',
        ]];

        yield 'logout' => ['logout', []];
    }

    public function testLoginAndSignupFormsContainTheCsrfToken(): void
    {
        foreach (['login', 'signup'] as $path) {
            $page = $this->get($path);
            $page->assertOK();
            $this->assertStringContainsString(
                'name="' . csrf_token() . '"',
                $page->getBody(),
                "Le formulaire {$path} doit contenir le jeton CSRF.",
            );
        }
    }

    private function createUser(string $email, string $password): void
    {
        (new UserModel())->insert([
            'nom'           => 'Test User',
            'email'         => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ]);
    }

    private function postWithCsrf(string $path, array $data): TestResponse
    {
        $data[csrf_token()] = csrf_hash();

        return $this->post($path, $data);
    }
}
