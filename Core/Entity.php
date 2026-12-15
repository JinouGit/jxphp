<?php

namespace Core\Entity;

use DateTime;
use ReflectionClass;
use ReflectionMethod;
use ReflectionProperty;

class Entity
{
    protected array $fillable = [];

    public function __construct($data = [])
    {
        $this->fill($data);
    }


    public function fill(array $data): static
    {
        $this->setData(array_intersect_key($data, array_flip($this->fillable)));
        return $this;
    }


    public function setData($data)
    {
        $dataReturn = [];
        if (!empty($data)) {
            $dataReturn = $this->toArray($data);
            foreach ($data as $key => $value) {
                $methodName = 'set' . str_replace(' ', '', ucwords(str_replace('_', ' ', $key)));
                if (method_exists($this, $methodName)) {
                    $typeValue = $this->reflectMethod($methodName, $value);
                    call_user_func_array([$this, $methodName], [$typeValue]);
                    unset($dataReturn[$key]);
                }
            }
            return $dataReturn;
        }
    }

    public function setEntity($data)
    {
        $this->setData($data);
        return $this;
    }

    public function getPropertiesValues()
    {
        $reflection = new ReflectionClass($this);
        $properties = $reflection->getProperties(ReflectionProperty::IS_PRIVATE);
        $values = [];

        foreach ($properties as $property) {
            $property->setAccessible(true);
            $propertyName = $property->getName();

            // Vérifier si la propriété est initialisée
            if (isset($this->$propertyName)) {
                $values[$propertyName] = $property->getValue($this);
            }
        }

        return $values;
    }

    public function getData($data)
    {
        foreach ($data as $key => $value) {
            call_user_func_array([$this, 'get' . ucfirst($key)], [$value]);
        }
    }

    public function toArray($object)
    {
        if (gettype($object) == 'array') {
            return $object;
        } else {
            return get_object_vars($object);
        }
    }
    private function reflectMethod($methodName, $value)
    {
        // Obtenir les informations sur la méthode
        $reflectionMethod = new ReflectionMethod($this, $methodName);

        // Obtenir les paramètres de la méthode
        $parameters = $reflectionMethod->getParameters();

        // Vérifier le type du premier paramètre
        if (!empty($parameters)) {
            $firstParameterType = $parameters[0]->getType();

            if ($firstParameterType !== null) {
                $parameterTypeName = $firstParameterType->getName();

                // An empty field stays empty: without this, an empty date would become today
                $isEmpty = $value === null || ($value === '' && $parameterTypeName !== 'string');
                if ($isEmpty && $firstParameterType->allowsNull()) {
                    return null;
                }
                // Faire quelque chose en fonction du type attendu
                if (strtolower($parameterTypeName) === 'datetime') {
                    // Si le premier paramètre attendu est de type DateTime
                    // Convertissez la valeur en objet DateTime
                    $isDate = is_string($value) && strtotime($value) !== false;
                    if (!$isDate && $firstParameterType->allowsNull()) return null; // the validation reports it
                    $convertedValue = new DateTime($value);
                } elseif ($parameterTypeName === 'int') {
                    // Si le premier paramètre attendu est un entier
                    // Convertissez la valeur en entier
                    $convertedValue = (int)$value;
                } elseif ($parameterTypeName === 'float') {
                    $convertedValue = is_numeric($value) ? (float) $value : 0.0;
                } elseif ($parameterTypeName === 'string' && is_array($value)) {
                    // A form can send title[]=x instead of title=x
                    $convertedValue = '';
                } elseif ($parameterTypeName === 'array') {
                    if (is_string($value)) {
                        $convertedValue = json_decode($value, true);
                    } else {
                        $convertedValue = $value;
                    }
                } else {
                    // Si le type attendu n'est pas connu, utilisez la valeur d'origine
                    $convertedValue = $value;
                }

                return $convertedValue;
            }
        }
        return $value;
    }
}
