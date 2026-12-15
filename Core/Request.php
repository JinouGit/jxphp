<?php
namespace Core\Request;

use Core\Query\Query;
use Core\HttpRequest\HttpRequest;

class Request{

    public $query;
    public $request;
    public function __construct()
    {
        $this->query = new Query();
        $this->request = new HttpRequest();
    }

    public function isXmlHttpRequest(){
        return (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest');
    }
    public function isMethod($method){
        return (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === strtoupper($method));
    }
}
?>