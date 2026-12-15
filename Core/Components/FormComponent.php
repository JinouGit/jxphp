<?php
class FormComponent extends Component
{

    public $label = '';
    private $labelPosition = "before";
    private $data;
    public array $errors = [];
    public function __construct()
    {
        parent::__construct();
    }

    public function label(string $text, array $attrs)
    {
        // Trouver les clés manquantes
        $missingKey = array_diff_key([
            'position' => 'before',
            'class' => '',
            'for' => '',
            'data' => [],
        ], $attrs);
        // Fusionner les deux tableaux pour ajouter les clés manquantes
        $attrs = array_merge($attrs, $missingKey);
        $this->labelPosition = $attrs['position'];
        $this->label = '<label class="' . $attrs['class'] . '" for="' . $attrs['for'] . '">' . e($text) . '</label>';
        return $this->label;
    }
    public function input(string $name, array $attrs = [], array $label = [])
    {
        $missingKey = array_diff_key([
            'required'  => false,
            'class' => 'form-control',
            'type' => 'text',
            'id' => $name,
            'data' => [],
        ], $attrs);
        // Fusionner les deux tableaux pour ajouter les clés manquantes
        if (($attrs['type'] ?? '') === 'password') $attrs['value'] = '';
        if (!isset($attrs['value'])) $attrs['value'] = $this->getData($name);
        $attrs = array_merge($attrs, $missingKey);
        if (!empty($label)) {
            if (!isset($label['display'])) $label['display'] = true;
            if ($label['display']) {
                $text = $label['text'] ?? $name;
                $this->label($text, $label);
            }
        }
        $dataset = '';
        foreach ($attrs['data'] as $key => $valueData) {
            $dataset .= $key . '="' . htmlspecialchars($valueData, ENT_QUOTES, 'UTF-8') . '" ';
        }
        $required = ($attrs['required']) ? 'required="true"' : '';
        $input = '<input type="' . $attrs['type'] . '" name="' . $name . '" value="' . e($attrs['value']) . '" class="' . $attrs['class'] . '" id="' . $attrs['id'] . '" ' . $required . ' ' . $dataset . '>';

        $result = $this->addLabel($input);
        $error = $this->errorMessage($name, $attrs['id']);
        if (isset($attrs['div'])) {
            $append = '';
            $prepend = '';
            if (!empty($attrs['div']['append'])) $append = $attrs['div']['append'];
            if (!empty($attrs['div']['prepend'])) $prepend = $attrs['div']['prepend'];
            $result = '<div class="' . ($attrs['div']['class'] ?? '') . '">' . "\n" . $prepend . "\n" . $result . "\n" . $append . "\n" . '</div>';
        }
        $result .= $error;
        return $result;
    }

    public function checkbox(string $name, array $attrs, array $label = [])
    {
        $missingKey = array_diff_key([
            'required'  => false,
            'class' => 'form-control',
            'id' => $name,
            'data' => [],
        ], $attrs);
        // Fusionner les deux tableaux pour ajouter les clés manquantes
        $attrs = array_merge($attrs, $missingKey);
        $dataset = '';
        foreach ($attrs['data'] as $key => $valueData) {
            $dataset .= $key . '="' . e($valueData) . '" ';
        }
        $required = ($attrs['required']) ? 'required="true"' : '';
        $result = '';

        $data = $this->getData($name);
        if (empty($data)) $data = [];

        foreach ($attrs['options']['values'] as $key => $value) {
            $this->label($value, ['class' => 'form-check-label', 'position' => 'after', 'for' => $this->slugify($attrs['id'] . '-' . $key)]);
            $input = '<input type="checkbox" ' . ((in_array($key, $data)) ? 'checked' : '') . ' name="' . $name . '[]" value="' . e($key) . '" class="' . $attrs['class'] . '" id="' . $this->slugify($attrs['id'] . '-' . $key) . '" ' . $required . ' ' . $dataset . '>';
            $inputLabel = $this->addLabel($input);
            if (isset($attrs['div'])) {
                $datasetDiv = '';
                if (isset($attrs['div']['dataset'])) {
                    foreach ($attrs['data'] as $key => $valueData) {
                        $datasetDiv .= $key . '="' . e($valueData) . '" ';
                    }
                }
                $append = '';
                $prepend = '';
                if (!empty($attrs['div']['append'])) $append = $attrs['div']['append'];
                if (!empty($attrs['div']['prepend'])) $prepend = $attrs['div']['prepend'];
                $result .= '<div class="' . ($attrs['div']['class'] ?? '') . '" ' . $datasetDiv . '>' . "\n" . $prepend . "\n" . $inputLabel . "\n" . $append . "\n" . '</div>';
            }
        }

        $error = $this->errorMessage($name, $attrs['id']);

        $result .= $error;
        return $result;
    }
    public function radio(string $name, array $attrs, array $label = [])
    {
        $missingKey = array_diff_key([
            'required'  => false,
            'class' => 'form-control',
            'id' => $name,
            'data' => [],
        ], $attrs);
        // Fusionner les deux tableaux pour ajouter les clés manquantes
        $attrs = array_merge($attrs, $missingKey);
        $dataset = '';
        foreach ($attrs['data'] as $key => $valueData) {
            $dataset .= $key . '="' . e($valueData) . '" ';
        }
        $required = ($attrs['required']) ? 'required="true"' : '';
        $result = '';

        $data = $this->getData($name);
        if (empty($data)) $data = [];

        foreach ($attrs['options']['values'] as $key => $value) {
            $this->label($value, ['class' => 'form-check-label', 'position' => 'after', 'for' => $this->slugify($attrs['id'] . '-' . $key)]);
            $input = '<input type="radio" ' . ((in_array($key, $data)) ? 'checked' : '') . ' name="' . $name . '[]" value="' . e($key) . '" class="' . $attrs['class'] . '" id="' . $this->slugify($attrs['id'] . '-' . $key) . '" ' . $required . ' ' . $dataset . '>';
            $inputLabel = $this->addLabel($input);
            if (isset($attrs['div'])) {
                $datasetDiv = '';
                if (isset($attrs['div']['dataset'])) {
                    foreach ($attrs['data'] as $key => $valueData) {
                        $datasetDiv .= $key . '="' . e($valueData) . '" ';
                    }
                }
                $append = '';
                $prepend = '';
                if (!empty($attrs['div']['append'])) $append = $attrs['div']['append'];
                if (!empty($attrs['div']['prepend'])) $prepend = $attrs['div']['prepend'];
                $result .= '<div class="' . ($attrs['div']['class'] ?? '') . '" ' . $datasetDiv . '>' . "\n" . $prepend . "\n" . $inputLabel . "\n" . $append . "\n" . '</div>';
            }
        }

        $error = $this->errorMessage($name, $attrs['id']);

        $result .= $error;
        return $result;
    }
    private function addLabel($input)
    {
        if ($this->labelPosition == 'before') {
            $result = $this->label . "\n" . $input . "\n";
        } else {
            $result = $input . "\n" . $this->label . "\n";
        }
        $this->label = '';
        return $result;
    }
    public function select(string $name, array $attrs, array $label = [])
    {
        $missingKey = array_diff_key([
            'required'  => false,
            'class' => 'form-control',
            'type' => 'text',
            'options' => ['values' => []],
            'id' => $name,
            'data' => [],
        ], $attrs);
        $attrs = array_merge($attrs, $missingKey);
        if (!isset($attrs['selected'])) {
            $attrs['selected'] = $this->getData($name);
        }
        $options = '';
        if (isset($attrs['options']['placeholder'])) {
            $options .= '<option value="" selected>' . e($attrs['options']['placeholder']) . '</option>';
        }
        $dataset = '';
        foreach ($attrs['data'] as $key => $valueData) {
            if (is_array($valueData)) {
                $valueData = trim(json_encode($valueData));
                $dataset .= $key . '="' . e($valueData) . '" ';
            } else {
                $dataset .= $key . '="' . e($valueData) . '" ';
            }
        }
        $required = ($attrs['required']) ? 'required="true"' : '';
        $select = '<select name="' . $name . '" id="' . $attrs['id'] . '" class="' . $attrs['class'] . '" ' . $required . ' ' . $dataset . '>';
        foreach ($attrs['options']['values'] as $key => $valueOption) {
            $title = (isset($attrs['options']['title']) && $attrs['options']['title'] == 'key') ? $key : $valueOption;
            $options .= '<option value="' . e($key) . '" ' . (($key == $attrs['selected']) ? 'selected' : '') . ' >' . e($title) . '</option>';
        }
        $select .= $options . "\n" . '</select>';
        return $this->addLabel($select) . $this->errorMessage($name, $attrs['id']);
    }
    
    public function textarea(string $name, array $attrs, array $label = [])
    {
        $missingKey = array_diff_key([
            'required'  => false,
            'class' => 'form-control',
            'id' => $name,
            'rows'  => '10',
            'data' => [],
        ], $attrs);
        $attrs = array_merge($attrs, $missingKey);
        $required = ($attrs['required']) ? 'required="true"' : '';
        if (!isset($attrs['value'])) $attrs['value'] = $this->getData($name);
        $textarea = '<textarea class="' . $attrs['class'] . '" name="' . $name . '" id="' . $attrs['id'] . '" rows="' . $attrs['rows'] . '" ' . $required . '>' . e($attrs['value']) . '</textarea>';
        $error = $this->errorMessage($name, $attrs['id']);

        $textarea .= $error;
        return $this->addLabel($textarea);
    }

    private function camelCase($string)
    {
        return str_replace(' ', '', ucwords(str_replace('_', ' ', str_replace('-', ' ', $string))));
    }


    private function getMethod($object, $method, $value = null)
    {
        try {

            if (method_exists($object, $method)) {
                $reflectionMethod = new ReflectionMethod($object, $method);
                $parameters = $reflectionMethod->getParameters();

                if (empty($parameters)) {
                    // Si la méthode ne prend pas de paramètre, appeler la méthode sans valeur
                    return $object->$method();
                } else {
                    // Sinon, appeler la méthode avec la valeur passée
                    return $object->$method($value);
                }
            } else {
                // Obtenez les propriétés de l'objet
                $objectProperties = get_object_vars($object);

                // Parcourez les propriétés de l'objet
                foreach ($objectProperties as $propertyName => $propertyValue) {

                    // Si la propriété est un objet, inspectez-le de manière récursive
                    if (is_object($propertyValue)) {
                        if (method_exists($propertyValue, $method)) {
                            $reflectionMethod = new ReflectionMethod($propertyValue, $method);
                            $parameters = $reflectionMethod->getParameters();

                            if (empty($parameters)) {
                                // Si la méthode ne prend pas de paramètre, appeler la méthode sans valeur
                                return $propertyValue->$method();
                            } else {
                                // Sinon, appeler la méthode avec la valeur passée
                                return $propertyValue->$method($value);
                            }
                        }
                        $this->getMethod($propertyValue, $method);
                    }
                }
            }
            return false;
        } catch (\Throwable $th) {
            return false;
        }
    }

    private function getData($name)
    {
        $levels = explode('[', str_replace(']', '', $name));
        if (count($levels) > 1) $name = $levels[0];

        $method = 'get' . $this->camelCase($name);
        if ($this->data) {
            $data = $this->getMethod($this->data, $method);
            if ($data === false) $data = '';
            if (count($levels) > 1) {
                for ($i = 1; $i < count($levels); $i++) {
                    $data = $data[$levels[$i]];
                }
            }
            return $data;
        }
    }
    public function setData($method)
    {
        if ($this->data) {
            $result = $this->getMethod($_POST, $method);
            if ($result == false) $result = '';
            return $result;
        }
    }

    public function form($data = null)
    {
        $this->data = $data;
        return $this;
    }

    private function errorMessage(string $name, string $id): string
    {
        $message = $this->errors[$name] ?? '';
        $display = $message === '' ? 'd-none' : 'd-block';
        return '<div class="' . $display . ' invalid-feedback error-message error-' . $id . '">' . e($message) . '</div>' . "\n";
    }
}
