<?php
namespace Core\Query;

use Core\Interfaces\RequestInterface;

class Query implements RequestInterface{

    private $query;

    public function __construct(){
        $this->query = $_GET;
        // $this->query = $this->escapeData();
    }
    public function get($param=null, $default=null){
        return (isset($this->query[$param])) ? $this->query[$param] : $default;
    }
    public function set($name, $value){
        $this->query[$name] = $value;
    }
    public function all(){
        return $this->query;
    }
    private function escapeData(){
        $query = $_GET;
        foreach ($query as $key => $value) {
            $query[$key] = htmlspecialchars($value);
        }
        return $query;
    }
}
?>