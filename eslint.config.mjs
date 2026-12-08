/**
 * Lints the JavaScript and Vue code the browser runs against the browser floor (`browserslist` of package.json, see
 * docs/develop/browser-support.md): no ECMAScript beyond ES2023, the last edition every browser of the floor supports
 * in full. Raise it together with the floor.
 */
import esx from 'eslint-plugin-es-x';
import vueParser from 'vue-eslint-parser';

export default [
    {
        ignores: [
            // Built artifacts and libraries
            '**/*.vue.js',
            '**/*.min.js',
            'protected/humhub/resources/js/humhub.richtext.editor.js',
            'protected/humhub/resources/build/**',
            '**/node_modules/**',
            'protected/vendor/**',
            // Run by Node, not by the browser
            'protected/humhub/tests/**',
            'protected/humhub/modules/*/tests/**',
        ],
    },
    {
        ...esx.configs['flat/restrict-to-es2023'],
        files: ['protected/humhub/**/*.js', 'protected/humhub/**/*.vue'],
        languageOptions: { parser: vueParser, ecmaVersion: 'latest', sourceType: 'module' },
        // The richtext sources carry directives of their former lint setup
        linterOptions: { reportUnusedDisableDirectives: 'off' },
    },
];
