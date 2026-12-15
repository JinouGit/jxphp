<?php

use Core\Controller\Controller;

#[Role('admin')]
class ProductsController extends Controller
{
    public function index()
    {
        $items = $this->getModel('Products')->findAll([], ['order' => ['id', 'DESC']]);

        return $this->render('Admin/Products/index', [
            'items' => $items,
            'categoryOptions' => $this->getModel('Categories')->options('name')
        ]);
    }

    public function add()
    {
        return $this->handleForm(new Products());
    }

    public function edit(int $id)
    {
        $item = $this->getModel('Products')->find(['id' => $id]);
        if ($item->getId() === null) {
            return $this->notFound();
        }

        return $this->handleForm($item);
    }

    #[Post]
    public function delete(int $id)
    {
        $this->getModel('Products')->delete(['id' => $id]);
        $this->flash('Produit supprimé.');
        $this->redirect('admin.products.index');
    }

    // Shared by add() and edit()
    private function handleForm(Products $item)
    {
        if ($this->request->isMethod('POST')) {
            $item->fill($this->request->request->all());

            $isValid = $this->validate([
                'name' => ['notEmpty', 'maxLength:100'],
                'price' => ['notEmpty', 'number:0,9999.99'],
                'status' => ['in:draft,published'],
                'description' => ['maxLength:16000'],
                'release_date' => ['date'],
                'category_id' => [new ExistsRule('categories')],
            ]);
            if ($isValid) {
                $this->flash($item->getId() ? 'Produit modifié.' : 'Produit ajouté.');
                $this->getModel('Products')->update($item); // inserts when there is no id
                $this->redirect('admin.products.index');
            }
        }

        return $this->render('Admin/Products/form', [
            'item' => $item,
            'categoryOptions' => $this->getModel('Categories')->options('name')
        ]);
    }
}
