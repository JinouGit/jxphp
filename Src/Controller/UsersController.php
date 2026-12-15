<?php

use Core\Controller\Controller;

class UsersController extends Controller
{
    public function login()
    {
        if ($this->isLogged()) {
            $this->redirect('home.index');
        }

        if ($this->request->isMethod('POST')) {
            $isValid = $this->validate([
                'email' => ['notEmpty', 'maxLength:190'],
                'password' => ['notEmpty', 'maxLength:200'],
            ]);
            if ($isValid) {
                $auth = new Auth();
                if ($auth->login($this->request->request->get('email'), $this->request->request->get('password'))) {
                    $this->redirect('home.index');
                }
                $this->setError($auth->getError());
            }
        }

        return $this->render('users/login');
    }

    #[Post]
    public function logout()
    {
        (new Auth())->logout();
        $this->redirect('home.index');
    }
}
