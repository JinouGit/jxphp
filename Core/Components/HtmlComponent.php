<?php

class HtmlComponent extends Component
{

    public $stylesInBlock = [];
    public $scriptsInBlock = [];

    public function __construct()
    {
        parent::__construct();
    }

    public function setPlural($string)
    {
        return $string . 's';
    }
    public function isPlural($string, $count)
    {

        return ($count > 1) ? $this->setPlural($string) : $string;
    }

    public function img($filename, $absolute = false)
    {
        if ($absolute) {
            return ROOT . 'public/img/' . $filename;
        }
        return WEBROOT . 'img/' . $filename;
    }
    public function setStylesInBlock($filename)
    {
        $this->stylesInBlock[] = $filename;
    }
    public function setScriptsInBlock($filename)
    {
        $this->scriptsInBlock[] = $filename;
    }
    public function css($filename, $inBlock = false)
    {
        $filename .= (str_ends_with($filename, '.css'))? '' : '.css';
        if ($inBlock) {
            $this->setStylesInBlock('<link rel="stylesheet" href="' . WEBROOT . 'css/' . $filename . '">');
        } else {
            return '<link rel="stylesheet" href="' . WEBROOT . 'css/' . $filename . '">';
        }
    }
    public function js($filename, $inBlock = false, $defer = false)
    {
        $filename .= (str_ends_with($filename, '.js'))? '' : '.js';
        $deferAttr = ($defer) ? 'defer' : '';
        if ($inBlock) {
            if (filter_var($filename, FILTER_VALIDATE_URL)) {
                $this->setScriptsInBlock('<script src="' . $filename . '" ' . $deferAttr . '></script>');
            } else {
                $this->setScriptsInBlock('<script src="' . WEBROOT . 'js/' . $filename . '" ' . $deferAttr . '></script>');
            }
        } else {
            return '<script src="' . WEBROOT . 'js/' . $filename . '" ' . $deferAttr . '></script>';
        }
    }
    public function addJsInline($code, $inBlock = false)
    {
        if ($inBlock) {
            $this->setScriptsInBlock($code);
        } else {
            return $code;
        }
    }
    public function script($content)
    {
        $this->setScriptsInBlock($content);
    }

    function sanitizeString($string)
    {
        // Convertit la chaîne en minuscules
        $string = strtolower($string);

        // Remplace les caractères accentués par leur équivalent non accentué
        $unwanted_array = array(
            'à' => 'a',
            'á' => 'a',
            'â' => 'a',
            'ã' => 'a',
            'ä' => 'a',
            'å' => 'a',
            'è' => 'e',
            'é' => 'e',
            'ê' => 'e',
            'ë' => 'e',
            'ì' => 'i',
            'í' => 'i',
            'î' => 'i',
            'ï' => 'i',
            'ò' => 'o',
            'ó' => 'o',
            'ô' => 'o',
            'õ' => 'o',
            'ö' => 'o',
            'ø' => 'o',
            'ù' => 'u',
            'ú' => 'u',
            'û' => 'u',
            'ü' => 'u',
            'ý' => 'y',
            'ÿ' => 'y',
            'ç' => 'c',
            'ñ' => 'n'
        );

        $string = strtr($string, $unwanted_array);

        // Supprime les caractères spéciaux
        $string = preg_replace('/[^a-z0-9]/', '', $string);

        return $string;
    }

    public function link($urlname)
    {
        if (!(strpos($urlname, 'https://') === 0 || strpos($urlname, 'http://') === 0)) {
            $urlname = 'https://' . $urlname;
        }
        return $urlname;
    }
}
