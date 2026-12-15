# Core changes

Each version lists what `jx update` cannot do alone: the changes to make in `Src`.

## 1.1.0

- Messages after an action: `$this->flash('Article ajouté.')` in a controller.
- To do in `Src/View/Layout/base.php`: add `{{flash}}` just above `{{content}}`.

## 1.0.0

- First version.
