<?php
class SortingComponent extends Component
{

    public function __construct()
    {
        parent::__construct();
    }

    public function sortByOneLanguage($array, $search)
    {
        usort($array, function ($a, $b) use ($search) {
            // Si l'une des entrées est égale à la search, elle est placée en premier
            if (array_key_exists($search, $a)) {
                return -1;
            } elseif (array_key_exists($search, $b)) {
                return 1;
            }

            // Sinon, aucune modification dans l'ordre
            return 0;
        });

        return $array;
    }

    public function sortByTwoLanguages($array, $search)
    {
        // Vérifier si la search est présente dans le array
        foreach ($array as $key => $value) {
            if ($value === $search) {
                // Mettre la search en premier
                unset($array[$key]);
                array_unshift($array, $value);
                return $array;
            }
        }

        // Trier le array en utilisant une fonction de comparaison
        usort($array, function ($a, $b) use ($search) {
            return $this->sortByOneLanguage($a, $b, $search);
        });

        return $array;
    }

    public function sortByArray($array, $search)
    {
        usort($array, function ($a, $b) use ($search) {
            $pos_a = array_search($a, $search);
            $pos_b = array_search($b, $search);

            if ($pos_a === false && $pos_b === false) {
                return 0;
            } elseif ($pos_a === false) {
                return 1;
            } elseif ($pos_b === false) {
                return -1;
            } else {
                return $pos_a - $pos_b;
            }
        });
        return $array;
    }
}
