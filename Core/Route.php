<?php
class Route
{
	private $routes = [];
	private ?string $loadingModule = null;

	// The module routes are tagged with its name, so the module does not have to do it
	public function loadModule(ModuleInterface $module): void
	{
		$this->loadingModule = $module->name();
		$module->routes($this);
		$this->loadingModule = null;
	}

	// Méthode pour ajouter une route
	public function route($params)
	{
		if ($this->loadingModule !== null) {
			$params['module'] = $this->loadingModule;
		}
		$this->routes[] = $params;
	}

	public function reverseRoute($name, array $params = [])
	{
		foreach ($this->routes as $route) {
			if ($route['name'] === $name) {
				$url = $route['url'];
				foreach ($params as $key => $value) {
					$url = str_replace('{' . $key . '}', rawurlencode($value), $url);
				}
				return $url;
			}
		}
		$url = '/' . str_replace('.', '/', preg_replace('/\.index$/', '', $name));
		foreach ($params as $value) {
			$url .= '/' . rawurlencode($value);
		}
		return $url === '/home' ? '/' : $url;
	}

	private function isCsrfValid(): bool
	{
		if (in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD', 'OPTIONS'], true)) {
			return true;
		}
		return Session::isCsrfValid($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
	}

	// Méthode pour trouver et exécuter une route correspondante
	public function dispatch($url)
	{
		if (!$this->isCsrfValid()) {
			return $this->error('Votre session a expiré, rechargez la page et réessayez.', 403, 'Action refusée');
		}

		// Custom routes first, then automatic ones
		$match = $this->matchCustom($url) ?? $this->matchAuto($url);
		if ($match === null) {
			return $this->error("La page demandée n'existe pas.");
		}

		[$route, $params] = $match;
		$controllerName = $route['controller'];
		$this->loadController($route);

		$method = new ReflectionMethod($controllerName, $route['action']);

		$role = $this->findRole($method);
		if ($role !== null) {
			$auth = new Auth();
			if (!$auth->isLogged()) {
				header('Location: ' . $this->reverseRoute('users.login'));
				exit();
			}
			if (!empty($role->roles) && !$auth->hasRole(...$role->roles)) {
				return $this->error("Vous n'avez pas accès à cette page.", 403, 'Accès refusé');
			}
		}

		if ($method->getAttributes(Post::class) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
			return $this->error('Cette action doit passer par un formulaire.', 405, 'Action refusée');
		}

		$controller = new $controllerName($this);
		$controller->currentRoute = $route;
		foreach ($params as $name => $value) {
			$controller->request->query->set($name, $value);
		}
		try {
			return $controller->{$route['action']}(...array_values($params));
		} catch (UserException $error) {
			return $this->error($error->getMessage(), 409, 'Action impossible');
		}
	}

	// #[Role] on the method first, then on the controller or its parents
	private function findRole(ReflectionMethod $method): ?Role
	{
		$attributes = $method->getAttributes(Role::class);
		$class = $method->getDeclaringClass();
		while (empty($attributes) && $class) {
			$attributes = $class->getAttributes(Role::class);
			$class = $class->getParentClass();
		}
		return empty($attributes) ? null : $attributes[0]->newInstance();
	}

	private function controllerExists(array $route): bool
	{
		return empty($route['module']) ? is_file($this->controllerFile($route)) : class_exists($route['controller']);
	}

	// Module controllers are loaded by Composer
	private function loadController(array $route): void
	{
		if (empty($route['module'])) {
			include_once $this->controllerFile($route);
		}
	}

	// Routes declared in Config/routes.php
	private function matchCustom(string $url): ?array
	{
		foreach ($this->routes as $route) {
			if (preg_match($this->buildPattern($route), $url, $matches) && $this->controllerExists($route)) {
				$names = array_keys($route['params'] ?? []);
				$values = array_map('rawurldecode', array_slice($matches, 1));
				return [$route, array_combine($names, $values)];
			}
		}
		return null;
	}

	// Automatic routes: /folder/controller/action/param1/param2
	private function matchAuto(string $url): ?array
	{
		$segments = array_values(array_filter(explode('/', $url), fn($segment) => $segment !== ''));

		$folder = '';
		if (isset($segments[0]) && $this->isSlug($segments[0]) && is_dir('Src/Controller/' . ucfirst($segments[0]))) {
			$folder = array_shift($segments);
		}
		$controller = array_shift($segments) ?? 'home';
		if ($segments === ['index']) {
			return null; // /articles/index => /articles only
		}
		$action = array_shift($segments) ?? 'index';
		if (!$this->isSlug($controller) || !$this->isSlug($action)) {
			return null;
		}

		$route = [
			'name' => ltrim("$folder.$controller.$action", '.'),
			'controller' => ucfirst($this->camelCase($controller)) . 'Controller',
			'action' => $this->camelCase($action),
			'folder' => $folder,
		];
		if ($this->hasCustomRoute($route) || !is_file($this->controllerFile($route))) {
			return null;
		}
		include_once $this->controllerFile($route);

		$method = $this->findAction($route['controller'], $route['action']);
		$params = $method ? $this->readParams($method, $segments) : null;
		return $params === null ? null : [$route, $params];
	}

	// Only public methods written in the controller itself are pages
	private function findAction(string $controller, string $action): ?ReflectionMethod
	{
		if ($action === 'init' || !method_exists($controller, $action)) {
			return null;
		}
		$method = new ReflectionMethod($controller, $action);
		$isPage = $method->isPublic()
			&& !$method->isStatic()
			&& $method->getName() === $action
			&& $method->getDeclaringClass()->getName() === $controller;
		return $isPage ? $method : null;
	}

	// Matches URL values with the method parameters, null if they do not fit
	private function readParams(ReflectionMethod $method, array $values): ?array
	{
		if (count($values) < $method->getNumberOfRequiredParameters() || count($values) > $method->getNumberOfParameters()) {
			return null;
		}
		$params = [];
		foreach ($method->getParameters() as $i => $parameter) {
			if (!isset($values[$i])) break;
			$isInt = ltrim((string) $parameter->getType(), '?') === 'int';
			if ($isInt && !ctype_digit($values[$i])) {
				return null;
			}
			$params[$parameter->getName()] = $isInt ? (int) $values[$i] : rawurldecode($values[$i]);
		}
		return $params;
	}

	private function hasCustomRoute(array $auto): bool
	{
		foreach ($this->routes as $route) {
			if (
				$route['controller'] === $auto['controller']
				&& $route['action'] === $auto['action']
				&& strtolower($route['folder'] ?? '') === $auto['folder']
			) {
				return true;
			}
		}
		return false;
	}

	private function controllerFile(array $route): string
	{
		$folder = empty($route['folder']) ? '' : ucfirst($route['folder']) . '/';
		return "Src/Controller/$folder{$route['controller']}.php";
	}

	private function isSlug(string $text): bool
	{
		return preg_match('/^[a-z][a-z0-9]*(-[a-z0-9]+)*$/D', $text) === 1;
	}

	// edit-profile => editProfile
	private function camelCase(string $slug): string
	{
		return lcfirst(str_replace('-', '', ucwords($slug, '-')));
	}

	private function error(string $message, int $code = 404, string $title = 'Page introuvable')
	{
		return (new ErrorController($this))->error($message, $code, $title);
	}

	private function buildPattern($route)
	{
		$pattern = preg_quote($route['url'], '~');
		foreach ($route['params'] ?? [] as $name => $regex) {
			$pattern = str_replace('\{' . $name . '\}', '(' . $regex . ')', $pattern);
		}
		return '~^' . $pattern . '$~D';
	}
}
