<?php

use Core\Controller\Controller;

#[Role('admin')]
class CategoriesController extends Controller
{
    public function index()
    {
        $items = $this->getModel('Categories')->findAll([], ['order' => ['id', 'DESC']]);

        return $this->render('Admin/Categories/index', ['items' => $items]);
    }

    public function add()
    {
        return $this->handleForm(new Categories());
    }

    public function edit(int $id)
    {
        $item = $this->getModel('Categories')->find(['id' => $id]);
        if ($item->getId() === null) {
            return $this->notFound();
        }

        return $this->handleForm($item);
    }

    #[Post]
    public function delete(int $id)
    {
        $this->getModel('Categories')->delete(['id' => $id]);
        $this->flash('Catégorie supprimé.');
        $this->redirect('admin.categories.index');
    }

    // Shared by add() and edit()
    private function handleForm(Categories $item)
    {
        if ($this->request->isMethod('POST')) {
            $item->fill($this->request->request->all());

            $isValid = $this->validate([
                'name' => ['notEmpty', 'maxLength:80', new UniqueRule('categories', 'name', $item->getId())],
                'description' => ['maxLength:16000'],
            ]);
            if ($isValid) {
                $this->flash($item->getId() ? 'Catégorie modifié.' : 'Catégorie ajouté.');
                $this->getModel('Categories')->update($item); // inserts when there is no id
                $this->redirect('admin.categories.index');
            }
        }

        return $this->render('Admin/Categories/form', ['item' => $item]);
    }
}
