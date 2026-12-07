<?php

namespace App\Controllers;

use App\Models\UserModel;

class Auth extends BaseController
{
    public function login()
    {
        if (session()->has('user')) {
            return redirect()->to('/');
        }

        return view('auth/login', ['title' => 'Connexion']);
    }

    public function attemptLogin()
    {
        $email = mb_strtolower(trim((string) $this->request->getPost('email')));
        $password = (string) $this->request->getPost('password');
        // 1. Validation du format
        $rules = [
            'email' => ['label' => 'Email', 'rules' => 'required|valid_email'],
            'password' => ['label' => 'Mot de passe', 'rules' => 'required'],
        ];


        if (! $this->validateData(['email' => $email, 'password' => $password], $rules)) {
            return redirect()->to('login')
                ->with('errors', $this->validator->getErrors())
                ->with('login_email', $email);
        }

        // 2. Limite par compte visé (la limite par IP est gérée par le filtre)
        $throttler = service('throttler');

        if ($throttler->check('login_email_' . md5($email), 5, MINUTE) === false) {
            $attente = max(1, $throttler->getTokenTime());

            return redirect()->to('login')
                ->with('error', "Trop de tentatives pour ce compte. Réessayez dans {$attente} seconde(s).")
                ->with('login_email', $email);
        }

        // 3. Vérification des identifiants
        $user = model(UserModel::class)->findByEmail($email);

        if ($user === null || ! password_verify($password, $user['password_hash'])) {
            return redirect()->to('login')
                ->with('error', 'Email ou mot de passe incorrect.')
                ->with('login_email', $email);
        }

        session()->regenerate();

        session()->set('user', [
            'id' => $user['id'],
            'nom' => $user['nom'],
            'email' => $user['email'],
        ]);

        $url = session('redirect_url') ?? site_url('/');
        session()->remove('redirect_url');
        
        return redirect()->to($url)->with('success', 'Bienvenue ' . $user['nom'] . '!');
    }

    public function logout()
    {
        session()->remove('user');
        session()->regenerate(true);

        return redirect()->to('login')->with('info', 'Vous êtes déconnecté.');
    }

    public function signup()
    {
        if (session()->has('user')) {
            return redirect()->to('/');
        }

        return view('auth/signup', ['title' => 'Créer un compte']);
    }

    public function attemptSignup()
    {
        $nom = trim((string) $this->request->getPost('nom'));
        $email = mb_strtolower(trim((string) $this->request->getPost('email')));
        $password = (string) $this->request->getPost('password');
        $passwordConfirmation = (string) $this->request->getPost('password_confirmation');
        // 1. Validation du format
        $rules = [
            'nom' => ['label' => 'Nom', 'rules' => 'required|min_length[2]|max_length[50]'],
            'email' => ['label' => 'Email', 'rules' => 'required|valid_email|is_unique[users.email]'],
            'password' => ['label' => 'Mot de passe', 'rules' => 'required|min_length[8]'],
            'password_confirmation' => ['label' => 'Confirmation du mot de passe', 'rules' => 'required|matches[password]'],
        ];

        if (! $this->validateData([
            'nom'                   => $nom,
            'email'                 => $email,
            'password'              => $password,
            'password_confirmation' => $passwordConfirmation,
        ], $rules)) {
            return redirect()->to('signup')
                ->with('errors', $this->validator->getErrors())
                ->with('signup_nom', $nom)
                ->with('signup_email', $email);
        }

        // 2. Création du compte
        $userModel = model(UserModel::class);
        $userId = $userModel->insert([
            'nom' => $nom,
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ]);

        if ($userId === false) {
            return redirect()->to('signup')
                ->with('error', "Une erreur est survenue lors de la création du compte.")
                ->with('signup_nom', $nom)
                ->with('signup_email', $email);
        }

        // 3. Connexion automatique après inscription
        session()->regenerate();
        session()->set('user', [
            'id' => $userId,
            'nom' => $nom,
            'email' => $email,
        ]);

        return redirect()->to('/')->with('success', "Bienvenue {$nom} ! Votre compte a été créé avec succès.");
    }
}