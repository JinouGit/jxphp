<?php

use Core\Controller\Controller;

 #[Role('admin')]
class UsersController extends Controller
{
    
    public function index()
    {
        $users = $this->getModel('Users')->findAll([], ['order' => ['username', 'ASC']]);

        return $this->render('admin/users/index', ['users' => $users]);
    }

    
    public function add()
    {
        return $this->handleForm(new Users());
    }

    
    public function edit(int $id)
    {
        $user = $this->getModel('Users')->find(['id' => $id]);
        if ($user->getId() === null) {
            return $this->notFound("Cet utilisateur n'existe pas.");
        }

        return $this->handleForm($user);
    }

    private function handleForm(Users $user)
    {
        $isNew = $user->getId() === null;
        // Admins cannot change their own role or disable themselves: the site would have no admin left
        $isSelf = $user->getId() === (new Auth())->user()['id'];

        if ($this->request->isMethod('POST')) {
            $data = $this->request->request->all();
            if ($isSelf) {
                unset($data['role'], $data['active']);
            }
            $user->fill($data);

            $isValid = $this->validate([
                'username' => ['notEmpty', 'maxLength:100'],
                'email' => ['notEmpty', 'email', 'maxLength:190', new UniqueRule('users', 'email', $user->getId())],
                'password' => $isNew ? ['notEmpty', 'minLength:12', 'maxLength:72'] : ['minLength:12', 'maxLength:72'],
                'role' => $isSelf ? [] : ['notEmpty', 'in:' . implode(',', array_keys(config('roles')))],
                'active' => $isSelf ? [] : ['notEmpty', 'in:0,1'],
            ], ['email.unique' => 'Cet email est déjà utilisé par un autre compte.']);

            if ($isValid) {
                $password = $data['password'] ?? '';
                if (trim($password) !== '') {
                    $user->setPassword(password_hash($password, PASSWORD_DEFAULT));
                }
                $this->flash($user->getId() ? 'User modifié.' : 'User ajouté.');
                $this->getModel('Users')->update($user); // inserts when there is no id
                $this->redirect('admin.users.index');
            }
        }

        return $this->render('admin/users/form', ['user' => $user, 'isNew' => $isNew, 'isSelf' => $isSelf]);
    }
    
}
