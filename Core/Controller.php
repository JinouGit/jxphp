<?php

namespace Core\Controller;

use Model;
use Route;
use Auth;
use DOMDocument;
use FormComponent;
use HtmlComponent;
use ValidationManager;
use Core\Request\Request;

class Controller
{

    public $controller;
    public $action;
    public $Model;
    public $root;
    public $titlePage = false;
    public $title;
    public $subTitle = '';
    public $error;
    public $env;
    public FormComponent $Form;
    public HtmlComponent $Html;
    public Request $request;
    private $data = [];
    public bool $cacheable = true;
    public $route;
    public $currentRoute;

    public function __construct($route)
    {
        $this->Form = new FormComponent();
        $this->route = $route;
        $this->Html = new HtmlComponent();
        $this->controller = get_class($this);


        $this->setTitle($this->controller);
        $this->env = env();
        $this->setSubTitle('');
        $this->request = new Request();
        $this->init();
    }

    public function init() {}

    public function isLogged(): bool
    {
        return (new Auth())->isLogged();
    }

    public function isRole(string ...$roles): bool
    {
        return (new Auth())->hasRole(...$roles);
    }


    public function setController($controller)
    {
        $this->controller = $controller;
        return $this;
    }
    public function setAction($action)
    {
        $this->action = $action;
        return $this;
    }
    public function getModel($modelName)
    {
        if (file_exists('Src/Model/' . $modelName . 'Model.php')) {
            $modelName .= 'Model';
            // Inclure le fichier du contrôleur
            require_once 'Src/Model/' . $modelName . '.php';

            if (class_exists($modelName, true)) {
                return new $modelName();
            }
        } else {

            $model = new Model();
            $model->table = Model::tableName($modelName);
            return $model;
        }
    }

    protected function validate(array $rules, array $messages = []): bool
    {
        $validator = new ValidationManager();
        $isValid = $validator->validate($this->request->request->all(), $rules, $messages);
        $this->Form->errors = $validator->getErrors();
        return $isValid;
    }

    protected function flash(string $message, string $type = 'success'): void
    {
        \Session::addFlash($type, $message);
    }

    protected function notFound(string $message = "La page demandée n'existe pas.")
    {
        return (new \ErrorController($this->route))->error($message);
    }

    public function setError($error)
    {
        $this->error = $error;
    }
    public function setSubTitle($subTitle)
    {
        $this->subTitle = ucfirst($subTitle);
    }
    public function setTitle($title)
    {
        $this->title = ucfirst($title);
    }
    public function setTitlePage($title)
    {
        $this->titlePage = ucfirst($title);
    }

    public function title()
    {
        return $this->title;
    }
    public function titlePage()
    {
        return ($this->titlePage == false) ? $this->controller : $this->titlePage;
    }
    public function subTitle()
    {
        return $this->subTitle;
    }

    public function getQuery($name = '')
    {
        $requestURI = explode('?', $_SERVER['REQUEST_URI']);
        if (count($requestURI) > 1) {
            $arrParam = explode('&', $requestURI[1]);
            $result = [];
            foreach ($arrParam as $value) {
                $param = explode('=', $value);
                $result[$param[0]] = $param[1];
            }
            if ($name != '') return $result[$name] ?? false;
            return $result;
        } else {
            return false;
        }
    }

    public function path($name, $query = [], $param = [])
    {
        $url = $this->route->reverseRoute($name, $param);
        return empty($query) ? $url : $url . '?' . http_build_query($query);
    }


    public function redirect($path, $query = [], $params = [], $statusCode = 302)
    {
        header('Location: ' . $this->path($path, $query, $params), true, $statusCode);
        exit();
    }
    public function getData()
    {
        return $this->data;
    }
    public function setData($data)
    {
        $this->data = array_merge($data, $this->data);
    }

    private function capitalizePathExceptLast($path, $index = 1)
    {
        $fragments = explode('/', $path); // Sépare le chemin en fragments
        $lastIndex = count($fragments) - $index; // Indice du dernier fragment

        // Parcours tous les fragments sauf le dernier
        for ($i = 0; $i < $lastIndex; $i++) {
            $fragments[$i] = ucfirst($fragments[$i]); // Met la première lettre en majuscule
        }

        return implode('/', $fragments); // Reconstitue le chemin modifié
    }

    public function render($path = '', $data = [])
    {
        $path = $this->capitalizePathExceptLast($path);
        $this->setData($data);
        if ($path == '') $path = $this->controller . '/' . $this->action;

        $isCacheable = $this->cacheable && \HtmlCache::isAllowed();
        if ($isCacheable && ($html = \HtmlCache::get()) !== null) {
            return $this->includes($html);
        }

        $viewfilename = \Modules::viewFile($this->currentRoute['module'] ?? null, $path);
        if (!file_exists($viewfilename)) {
            throw new \RuntimeException("View not found: $viewfilename");
        }

        ob_start();
        extract($this->data);
        include $viewfilename;
        $content = ob_get_clean();
        $layout = '';
        if (preg_match('/\A\s*{{layout\(\'?([A-Za-z0-9_\/-]+)\'?\)}}/', $content, $match)) {
            $layout = $this->layout(str_replace("'", "", $match[1]));
            $content = str_replace($match[0], '', $content);
        }
        $html = str_contains($layout, '{{content}}') ? str_replace('{{content}}', $content, $layout) : $content;

        // Scripts and styles are the same for every visitor: they go into the copy
        $html = $this->includesScripts($html);
        if ($isCacheable) \HtmlCache::save($html);
        return $this->includes($html);
    }

    public function layout($name)
    {
        ob_start();
        extract($this->data);
        include LAYOUT . $name . '.php';
        $content = ob_get_clean();
        return $content;
    }

    public function includes($data)
    {
        if (preg_match_all('/{{(csrf_token|error|flash)}}/', $data, $matches)) {
            for ($i = 0; $i < count($matches[0]); $i++) {
                ob_start();
                include CORE . 'Includes/' . $matches[1][$i] . '.php';
                $data = str_replace($matches[0][$i], ob_get_clean(), $data);
            }
        }
        return $data;
    }
    public function includesScripts($data)
    {
        if (preg_match_all('/{{(scripts)}}/', $data, $matches)) {
            for ($i = 0; $i < count($matches[0]); $i++) {
                if (!empty($this->Html->scriptsInBlock)) {
                    $content = implode("\n", $this->Html->scriptsInBlock);
                    $data = str_replace($matches[0][$i], $content, $data);
                } else {
                    $data = str_replace($matches[0][$i], '', $data);
                }
            }
        }
        if (preg_match_all('/{{(styles)}}/', $data, $matches)) {
            for ($i = 0; $i < count($matches[0]); $i++) {
                if (!empty($this->Html->stylesInBlock)) {
                    $content = implode("\n", $this->Html->stylesInBlock);
                    $data = str_replace($matches[0][$i], $content, $data);
                } else {
                    $data = str_replace($matches[0][$i], '', $data);
                }
            }
        }
        return $data;
    }
    public function template($filename, $data = [])
    {
        $filename = $this->capitalizePathExceptLast($filename, 2);
        ob_start();
        extract($data);
        include \Modules::viewFile($this->currentRoute['module'] ?? null, $filename);
        return ob_get_clean();
    }
}
