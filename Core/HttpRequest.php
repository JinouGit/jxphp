<?php

namespace Core\HttpRequest;

use Core\Interfaces\RequestInterface;

class HttpRequest implements RequestInterface
{

    private $data;

    public function __construct()
    {
        $this->data = $_POST;
        // $this->data = $this->escapeData($_POST);
    }
    public function get($param = null, $default = null)
    {
        return (isset($this->data[$param])) ? $this->data[$param] : $default;
    }
    public function all()
    {
        return $this->data;
    }

    private function escapeData($data)
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                // Si la valeur est un tableau, appeler récursivement la fonction sur ce tableau
                $data[$key] = $this->escapeData($value);
            } else {
                // Si la valeur n'est pas un tableau, échapper la valeur directement
                $data[$key] = htmlspecialchars($value);
            }
        }
        return $data;
    }

}
