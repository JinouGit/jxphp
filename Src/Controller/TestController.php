<?php
use Core\Controller\Controller;

class TestController extends Controller
{
    public function index()
    {
        return $this->render('test/index', [
            'nom' => $this->request->query->get('nom', 'Jxphp'),
        ]);
    }
}