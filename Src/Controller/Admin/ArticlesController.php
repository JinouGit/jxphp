<?php

use Core\Controller\Controller;

#[Role('admin')]
class ArticlesController extends Controller
{
    public function index()
    {
        $articles = $this->getModel('Articles')->findAll([], ['order' => ['id', 'DESC']]);

        return $this->render('admin/articles/index', ['articles' => $articles]);
    }

    public function add()
    {
        return $this->handleForm(new Articles());
    }

    public function edit(int $id)
    {
        $article = $this->getModel('Articles')->find(['id' => $id]);
        if ($article->getId() === null) {
            return $this->notFound("Cet article n'existe pas.");
        }

        return $this->handleForm($article);
    }

    #[Post]
    public function delete(int $id)
    {
        $this->getModel('Articles')->delete(['id' => $id]);
        $this->flash('Article supprimé.');
        $this->redirect('admin.articles.index');
    }

    // Shared by add() and edit()
    private function handleForm(Articles $article)
    {
        if ($this->request->isMethod('POST')) {
            $article->fill($this->request->request->all());

            $isValid = $this->validate([
                'title' => ['notEmpty', 'maxLength:150'],
                'published' => ['in:0,1'],
            ]);
            if ($isValid) {
                $this->flash($article->getId() ? 'Article modifié.' : 'Article ajouté.');
                $this->getModel('Articles')->update($article); // inserts when there is no id
                $this->redirect('admin.articles.index');
            }
        }

        return $this->render('admin/articles/form', ['article' => $article]);
    }
}