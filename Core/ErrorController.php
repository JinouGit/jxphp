<?php

use Core\Controller\Controller;

class ErrorController extends Controller
{

    public function __construct($route)
    {
        parent::__construct($route);
    }

    public function error($message, $code = 404, $titre = 'Page introuvable')
    {
        http_response_code($code);
        return $this->render('Error/404', ['message' => $message, 'titre' => $titre]);
    }
}
