<?php

use Core\Controller\Controller;

class ArticlesController extends Controller
{
    public function index()
    {
        $articles = $this->getModel('Articles')->findAll(
            ['published' => 1],
            ['order' => ['created_at', 'DESC']]
        );

        return $this->render('articles/index', ['articles' => $articles]);
    }
}