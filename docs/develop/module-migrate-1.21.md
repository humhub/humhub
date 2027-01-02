# Module Migration — Version 1.21

Breaking changes, new APIs and deprecations of the 1.21 release cycle.

- **Native `void` return type on public methods that return nothing**, e.g. `init()` of controllers, forms and widgets.
  Methods that known modules override without a return type keep their signatures, e.g. `Module::init()`,
  `Module::update()`, `ContentActiveRecord::afterSave()` and `BasePermission::init()`. A module class that overrides one
  of the typed methods adds `: void` to its override, otherwise PHP stops with a fatal error
  (`Declaration of ... must be compatible with ...`). The override with `: void` also works with older core versions.
