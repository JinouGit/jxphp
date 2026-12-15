<?php
class Cache
{
    public $key;

    public function setKey($key)
    {
        return $this->key = $key;
    }
    public function getCacheFileName($key)
    {
        // Générer un nom de fichier unique basé sur la clé
        return ROOT . 'var/cache/cache_' . md5($key) . '.txt';
    }

    public function isCacheValid($cacheFile, $expirationTime = 86400)
    {
        // Vérifier si le fichier de cache existe et s'il est toujours valide
        if (file_exists($cacheFile) && (time() - filemtime($cacheFile) < $expirationTime)) {
            return true;
        } elseif (file_exists($cacheFile)) {
            unlink($cacheFile);
        }
        return false;
    }

    public function getFromCache($key)
    {
        
        $cacheFile = $this->getCacheFileName($key);

        if ($this->isCacheValid($cacheFile)) {
            // Si le cache est valide, récupérer le contenu depuis le fichier
            return file_get_contents($cacheFile);
        }

        // Si le cache n'est pas valide, retourner false
        return false;
    }

    public function saveToCache($key, $content)
    {
        $cacheFile = $this->getCacheFileName($key);

        // Enregistrez le contenu dans le fichier de cache
        file_put_contents($cacheFile, $content);
    }
}
