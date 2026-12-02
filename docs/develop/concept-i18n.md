# Internationalization

HumHub uses Yii's [i18n system](https://www.yiiframework.com/doc/guide/2.0/en/tutorial-i18n) with a HumHub-specific message-category convention that auto-resolves to your module's `messages/` folder. You don't need to wire `i18n` translations into `config.php` — the resolution is automatic.

Make sure your PHP installation has the `intl` extension enabled — see [Setting Up PHP Environment](https://www.yiiframework.com/doc/guide/2.0/en/tutorial-i18n#setup-environment) for details.

## Message category convention

```php
Yii::t('ExampleModule.some_own_category', 'Translate me');
```

The category before the dot maps to your module's directory in `messages/`. Naming convention:

| Module ID       | Message category     |
|-----------------|----------------------|
| `polls`         | `PollsModule`        |
| `custom_pages`  | `CustomPagesModule`  |

The convention is `PascalCase` of the module ID with `Module` appended.

## Nouns and verbs

The English text is the key, and Yii has no translation context: one English text is one translation per category. A word that is a noun and a verb in English (`Comment`, `Post`, `Archive`, `View`, `Search`, `Share`, `Reply`, ...) therefore gets one translation, although many languages need two different words.

For new strings:

- A single word of this kind is the **noun**, the name of a thing: `Yii::t('CommentModule.base', 'Comment')`. This is also the text of a content type, see `ContentActiveRecord::getContentName()`, which is inserted into sentences ("... commented on your Post") and starts with a capital letter.
- An **action** with such a word gets an object or a context, so it is another text: `Archive Space`, `Comment ({count})`, `Share Post`.
- Unambiguous verbs (`Save`, `Edit`, `Delete`, `Cancel`) stay single words.

Do not separate a noun and a verb by the case of the key (`Comment` and `comment`), which is easy to get wrong in a translation file, or by an own message category: the project keeps the number of categories small.

### A label with a counter

Put the counter into the translated text, so every language places it as it needs, instead of appending it in code:

```php
Yii::t('CommentModule.base', 'Comment ({count})', ['count' => 3]); // "Comment (3)"
```

Without a counter (no comments) the text of the label is the translated one without the brackets: remove them with a pattern that accepts the full-width brackets of the Chinese translations, `/\s*[(（]\s*0\s*[)）]/u`, applied to the text translated with `count` 0. A script that updates the label gets both texts from the markup (`data-label` with the `{count}` placeholder and `data-label-zero`) and only picks one, see `humhub\modules\comment\widgets\CommentLink`.

The Reply link of a comment does the same in the Vue component: `i18n.t('CommentModule.base', 'Reply ({count})', { count })`, without the brackets at zero.

## Extracting messages

Generate or refresh translation files for a module:

```sh
php yii message/extract-module example
```

The command scans every `Yii::t()` call inside the module and updates the per-language `.php` files under `messages/`.

**Translated modules:** if your module's translations live on [translate.humhub.org](https://translate.humhub.org), do **not** run `extract-module` — the translation platform owns those files. See [module-git → translations](module-git.md#translations).
