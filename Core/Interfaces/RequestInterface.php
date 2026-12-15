<?php
namespace Core\Interfaces;

interface RequestInterface{

    public function get($param, $default);

    public function all();

}
?>