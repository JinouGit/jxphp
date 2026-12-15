# Core changes

Each version lists the changes to make in the websites (`Src`, `Config`...) after `composer update`.

## 1.3.0

- New website from anywhere, without Jxphp on the computer:
  `composer create-project jinougit/jxphp-skeleton my-website --repository='{"type":"git","url":"git@github.com:JinouGit/jxphp-skeleton.git"}'`
- The skeleton has its own repository: jxphp-skeleton. `bin/jx` was removed from the package.
- Nothing to change in existing websites.

## 1.2.0

- The framework is now a Composer package: `composer update` updates a website.
- `php jx` replaces `php bin/jx`, `php jx make:admin` replaces `bin/create-admin.php`.
- `Config/routes.php` no longer creates `$route`: remove `require_once 'Core/Route.php';` and `$route = new Route();`.
- `public/index.php` only calls `App::run()` (see `skeleton/public/index.php`).

## 1.1.0

- Messages after an action: `$this->flash('Article ajouté.')` in a controller.
- To do in `Src/View/Layout/base.php`: add `{{flash}}` just above `{{content}}`.

## 1.0.0

- First version.
