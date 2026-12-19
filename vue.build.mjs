/**
 * Zero-config Vue build for HumHub modules: compiles a module's `vue/` sources into one committed ES module,
 * `<module>/resources/js/humhub.<id>.vue.js`, with its sourcemap and its manifest `humhub.<id>.vue.json` (the
 * components, the overrides and the version of the build, `?v=` of the bundle's URL). `vue` and `@humhub/vue` stay bare imports, resolved by the import
 * map of the page. One file per module: the runtime loads it when one of its components is used first.
 *
 * - Every `.vue` file directly in `vue/` registers under its filename (`register('LikeButton', LikeButton)`). The name
 *   must be PascalCase with a dashed tag (`LikeButton` -> `<like-button>`), checked here.
 * - Every `.vue` file in `vue/overrides/` overrides the component of its filename (`override()`); in a theme module
 *   (one with a `themes/` directory) as the override of a theme.
 * - Other subdirectories hold internal building blocks, bundled where they are imported.
 * - A `vue/index.js` replaces the generated registrations (custom registration logic); the overrides stay.
 *
 * The build records per component what the runtime needs before it mounts one (`__hhMeta`, see
 * protected/humhub/vue/runtime/components.js `metaOf()`): the translation categories of `i18n.t()` calls and the
 * components its templates use by name, in the component and in the files it imports.
 *
 * `--module core` builds the core into protected/humhub/resources/js/humhub.core.vue.js: the runtime from
 * protected/humhub/vue/runtime/ and the core component set, what `@humhub/vue` points to. `--module all` builds the
 * core and every core module with Vue sources (CI checks the committed artifacts with it, see
 * .github/workflows/js-test.yml).
 *
 * See docs/develop/ui-js-vuejs-build.md
 *
 * Usage:
 *   node vue.build.mjs --module <all | core | core-module-id | path-to-module> [--watch] [--no-minify]
 */
import { build, transformWithEsbuild } from 'vite';
import browserslist from 'browserslist';
import browserslistToEsbuild from 'browserslist-to-esbuild';
import vue from '@vitejs/plugin-vue';
import * as vueCompiler from 'vue/compiler-sfc';
import MagicString from 'magic-string';
import { existsSync, readFileSync, readdirSync, utimesSync } from 'node:fs';
import { createHash } from 'node:crypto';
import { dirname, relative, resolve, sep } from 'node:path';
import { fileURLToPath } from 'node:url';
import { isValidName, toTagName } from './protected/humhub/vue/runtime/names.mjs';

const root = dirname(fileURLToPath(import.meta.url));
const coreDir = resolve(root, 'protected/humhub');
const runtimeDir = resolve(coreDir, 'vue/runtime');
const runtimeEntry = resolve(runtimeDir, 'index.js');
const args = process.argv.slice(2);
// The browser floor (`browserslist` of package.json), as esbuild targets: what the output may use
const esbuildTargets = browserslistToEsbuild(browserslist.loadConfig({ path: root }));

const getArg = (name) => {
    const index = args.indexOf(name);
    if (index === -1) {
        return null;
    }
    const value = args[index + 1];
    // A missing value, or the next flag mistaken for this one's value
    return value === undefined || value.startsWith('--') ? null : value;
};


// '\0' marks a virtual module id (Rollup convention): never written to disk, no machine paths in sourcemaps
const VIRTUAL_ENTRY_ID = '\0virtual:humhub-vue-entry';
const META = '__HUMHUB_VUE_META__';
// `i18n.t('Module.Category', …)`: the category a string literal, the only form the message extraction reads too
const I18N_CALL = /\bi18n\s*\.\s*t\s*\(\s*(['"`])([^'"`$]+)\1/g;
// Every other use of `i18n.t` (a category in a variable, a destructured or passed on `t`) fails the build
const I18N_USE = /\bi18n\s*\.\s*t\b/g;
const I18N_DESTRUCTURED = /\{[^{}]*\bt\b[^{}]*\}\s*=\s*i18n\b/;
// A component a template uses by name; one chosen at runtime (`<component :is>`) is not seen
const COMPONENT_USE = /resolveComponent\(\s*"([^"]+)"/g;
// The registrations the data of a page names, under a literal key: the runtime loads the bundle for them
const REGISTRATIONS = {
    filterType: /\bregisterFilterType\(\s*(['"`])([^'"`$]+)\1/g,
    pickerSource: /\bregisterPickerSource\(\s*(['"`])([^'"`$]+)\1/g,
    pickerImage: /\bregisterPickerImage\(\s*(['"`])([^'"`$]+)\1/g,
};

const stripComments = (code) => code
    .replace(/\/\*[\s\S]*?\*\//g, '')
    // Not `https://` or `'//cdn…'`
    .replace(/(^|[^:\\'"`])\/\/.*$/gm, '$1');

const vueFilesOf = (dir) => (existsSync(dir)
    ? readdirSync(dir, { withFileTypes: true })
        .filter((dirent) => dirent.isFile() && dirent.name.endsWith('.vue'))
        .map((dirent) => dirent.name)
        .sort()
    : []);

const hasVueSources = (modulePath) => {
    const vueDir = resolve(modulePath, 'vue');

    return existsSync(resolve(vueDir, 'index.js')) || vueFilesOf(vueDir).length > 0;
};

/**
 * The core first (its components are what module islands nest), then every core module with Vue sources.
 */
function discoverBuildTargets() {
    const modulesDir = resolve(coreDir, 'modules');
    const moduleIds = readdirSync(modulesDir, { withFileTypes: true })
        .filter((dirent) => dirent.isDirectory() && hasVueSources(resolve(modulesDir, dirent.name)))
        .map((dirent) => dirent.name)
        .sort();

    return [...(hasVueSources(coreDir) ? ['core'] : []), ...moduleIds];
}

/**
 * Yii keys a published asset directory off its source directory's path and mtime, not its files: without this a
 * rebuilt artifact is served stale.
 */
function touchResourcesDirs(modulePath) {
    const now = new Date();
    for (const dir of ['resources', 'resources/js']) {
        try {
            utimesSync(resolve(modulePath, dir), now, now);
        } catch {
            // Not there (yet)
        }
    }
}

/**
 * Records `__hhMeta` (see the header): appended to every component, and filled in once the module graph is known.
 */
function metaPlugin(modulePath, registrations) {
    const relativeId = (id) => relative(modulePath, id).split(sep).join('/');
    const ownModule = (id) => id.startsWith(modulePath + sep) && !id.startsWith(runtimeDir + sep) && !id.includes(`${sep}node_modules${sep}`);
    const tagOf = (name) => (name.includes('-') ? name.toLowerCase() : toTagName(name));

    const metaOf = (context, startId) => {
        const i18n = new Set();
        const uses = new Set();
        const seen = new Set();
        const visit = (id) => {
            if (seen.has(id) || !ownModule(id)) {
                return;
            }
            seen.add(id);
            const info = context.getModuleInfo(id);
            if (!info || !info.code) {
                return;
            }
            for (const match of info.code.matchAll(I18N_CALL)) {
                i18n.add(match[2]);
            }
            for (const match of info.code.matchAll(COMPONENT_USE)) {
                uses.add(tagOf(match[1]));
            }
            [...info.importedIds, ...info.dynamicallyImportedIds].forEach(visit);
        };
        visit(startId);

        return { i18n: [...i18n].sort(), uses: [...uses].sort() };
    };

    return {
        name: 'humhub-vue-meta',
        enforce: 'post',
        buildStart() {
            Object.keys(registrations).forEach((kind) => delete registrations[kind]);
        },
        moduleParsed(info) {
            if (!ownModule(info.id) || !info.code) {
                return;
            }
            const code = stripComments(info.code);
            Object.entries(REGISTRATIONS).forEach(([kind, pattern]) => {
                for (const match of code.matchAll(pattern)) {
                    (registrations[kind] ??= new Set()).add(match[2]);
                }
            });
            if ([...code.matchAll(I18N_USE)].length !== [...code.matchAll(I18N_CALL)].length || I18N_DESTRUCTURED.test(code)) {
                this.error(
                    `${relativeId(info.id)}: call i18n.t() with the category as a string literal, i18n.t('Module.Category', `
                    + "'Message'): only that form is found by the message extraction, and by the build, which preloads "
                    + 'the categories of a component before it mounts.',
                );
            }
        },
        transform(code, id) {
            const index = id.endsWith('.vue') ? code.lastIndexOf('\nexport default ') : -1;
            if (index === -1) {
                return null;
            }
            const s = new MagicString(code);
            s.overwrite(index + 1, index + 1 + 'export default '.length, 'const __hhComponent = ');
            s.append(`\n;__hhComponent.__hhMeta = ${META}(${JSON.stringify(relativeId(id))});\nexport default __hhComponent;\n`);

            return { code: s.toString(), map: s.generateMap({ hires: true }) };
        },
        renderChunk(code) {
            if (!code.includes(META)) {
                return null;
            }
            const s = new MagicString(code);
            for (const match of code.matchAll(new RegExp(`${META}\\("([^"]+)"\\)`, 'g'))) {
                s.overwrite(match.index, match.index + match[0].length, JSON.stringify(metaOf(this, resolve(modulePath, match[1]))));
            }

            return { code: s.toString(), map: s.generateMap({ hires: true }) };
        },
    };
}

/**
 * Minifies the bundle: what the browser loads; its sourcemap leads to the sources, `--no-minify` keeps the output
 * readable. Not Vite's `build.minify` and not in `renderChunk`: Vite keeps the whitespace of an ES library for the
 * bundlers that would consume it, and prints the chunk again after the plugins' `renderChunk`. Before the manifest,
 * whose version is the hash of the code. The header stays in place (`legalComments: 'inline'`).
 */
function minifyPlugin() {
    return {
        name: 'humhub-vue-minify',
        async generateBundle(options, bundle) {
            if (args.includes('--no-minify')) {
                return;
            }
            for (const chunk of Object.values(bundle).filter((file) => file.type === 'chunk')) {
                const mapName = `${chunk.fileName}.map`;
                const code = chunk.code.replace(/\n\/\/# sourceMappingURL=\S+\s*$/, '\n');
                const result = await transformWithEsbuild(code, chunk.fileName, {
                    minify: true,
                    format: 'esm',
                    target: esbuildTargets,
                    legalComments: 'inline',
                    sourcemap: true,
                }, chunk.map);

                chunk.code = `${result.code}//# sourceMappingURL=${mapName.split('/').pop()}\n`;
                if (bundle[mapName]) {
                    bundle[mapName].source = JSON.stringify({ ...result.map, file: chunk.fileName.split('/').pop() });
                }
            }
        },
    };
}

/**
 * The generated entry (see the header) and the manifest of what the module registers.
 */
function entryOf(modulePath, isCore, moduleId) {
    const vueDir = resolve(modulePath, 'vue');
    const indexPath = resolve(vueDir, 'index.js');
    const files = vueFilesOf(vueDir);
    const overrides = vueFilesOf(resolve(vueDir, 'overrides'));
    const isTheme = existsSync(resolve(modulePath, 'themes'));

    const invalid = [...files, ...overrides].map((file) => file.slice(0, -'.vue'.length)).filter((name) => !isValidName(name));
    if (invalid.length) {
        throw new Error(
            `Invalid Vue component file name(s) in ${vueDir}: ${invalid.join(', ')}. A .vue file directly in vue/ (or in `
            + 'vue/overrides/) registers under its filename, which must be PascalCase with a dashed tag form '
            + '(LikeButton.vue -> <like-button>). Move internal components into a subdirectory of vue/.',
        );
    }

    const hasIndex = existsSync(indexPath);
    if (!hasIndex && !files.length && !overrides.length) {
        throw new Error(`Nothing to build in ${vueDir}: no vue/index.js and no .vue file directly in vue/`);
    }

    // In the core, the bundle is `@humhub/vue` itself: it exports the API of the runtime
    const imports = [
        ...(isCore ? [`export * from ${JSON.stringify(runtimeEntry)};`] : []),
        "import { register, override } from '@humhub/vue';",
    ];
    const calls = [];
    const importOf = (path) => {
        const local = `__hhImport${imports.length}`;
        imports.push(`import ${local} from ${JSON.stringify(path)};`);
        return local;
    };
    let components = [];
    // Which module registers or overrides: with it, the runtime follows the order of the JS config, see
    // humhub\components\VueRuntime
    const options = JSON.stringify({ module: moduleId });

    if (hasIndex) {
        imports.push(`import ${JSON.stringify(indexPath)};`);
        // What index.js registers under a literal name, and the files it registers by filename
        const source = readFileSync(indexPath, 'utf8');
        components = [...source.matchAll(/\bregister\(\s*['"]([A-Za-z0-9]+)['"]/g)].map((match) => match[1]);
        if (source.includes('import.meta.glob(')) {
            components.push(...files.map((file) => file.slice(0, -'.vue'.length)));
        }
    } else {
        files.forEach((file) => {
            const name = file.slice(0, -'.vue'.length);
            components.push(name);
            calls.push(`register(${JSON.stringify(name)}, ${importOf(resolve(vueDir, file))}, ${options});`);
        });
    }

    const themeOverrides = isTheme && !isCore;
    overrides.forEach((file) => {
        const name = file.slice(0, -'.vue'.length);
        const overrideOptions = themeOverrides ? JSON.stringify({ module: moduleId, theme: true }) : options;
        calls.push(`override(${JSON.stringify(name)}, ${importOf(resolve(vueDir, 'overrides', file))}, ${overrideOptions});`);
    });

    return {
        code: [...imports, ...calls].join('\n') + '\n',
        components: [...new Set(components)].sort(),
        overrides: overrides.map((file) => file.slice(0, -'.vue'.length)),
        theme: themeOverrides && overrides.length > 0,
    };
}

async function buildModule(target) {
    // `core` is the core itself (protected/humhub/vue/), not a module under protected/humhub/modules/
    const isCore = target === 'core';
    const coreModulePath = resolve(coreDir, 'modules', target);
    const modulePath = isCore ? coreDir : (existsSync(coreModulePath) ? coreModulePath : resolve(target));
    const moduleId = isCore ? 'core' : modulePath.split(/[\\/]/).filter(Boolean).pop();
    const outDir = resolve(modulePath, 'resources/js');
    const entryName = `humhub.${moduleId}.vue`;
    const { code, components, overrides, theme } = entryOf(modulePath, isCore, moduleId);
    // Filled by metaPlugin(): kind -> the keys the module registers
    const registrations = {};

    const input = { [entryName]: VIRTUAL_ENTRY_ID };

    const result = await build({
        configFile: false,
        root: modulePath,
        logLevel: 'info',
        plugins: [
            // The core's compiler: the plugin would take one of a module's own node_modules first, and the bundle would
            // differ from the one CI builds (vue-build workflow)
            vue({ compiler: vueCompiler }),
            {
                name: 'humhub-vue-virtual-entry',
                resolveId: (id) => (id === VIRTUAL_ENTRY_ID ? VIRTUAL_ENTRY_ID : null),
                load: (id) => (id === VIRTUAL_ENTRY_ID ? code : null),
            },
            metaPlugin(modulePath, registrations),
            minifyPlugin(),
            {
                name: 'humhub-vue-manifest',
                generateBundle(options, bundle) {
                    const chunks = Object.values(bundle).filter((file) => file.type === 'chunk');
                    if (chunks.length !== 1) {
                        this.error(`A module's Vue code builds into one file, not ${chunks.length}: ${chunks.map((chunk) => chunk.fileName).join(', ')}`);
                    }
                    const manifest = {
                        // The version of the build, appended to the URL of the bundle (`?v=`)
                        version: createHash('sha256').update(chunks[0].code).digest('hex').slice(0, 12),
                        components,
                        // The components of other modules it overrides (`vue/overrides/`), as a theme's overrides
                        ...(overrides.length ? { overrides } : {}),
                        ...(theme ? { theme } : {}),
                        // The keys of the filter types, picker sources and images it registers
                        ...(Object.keys(registrations).length ? {
                            registrations: Object.fromEntries(Object.keys(registrations).sort().map((kind) => [kind, [...registrations[kind]].sort()])),
                        } : {}),
                    };
                    this.emitFile({ type: 'asset', fileName: `${entryName}.json`, source: JSON.stringify(manifest, null, 4) + '\n' });
                },
            },
        ],
        resolve: {
            // In the core build, `@humhub/vue` is the runtime itself; modules leave it to the import map
            alias: isCore ? [{ find: /^@humhub\/vue$/, replacement: runtimeEntry }] : [],
        },
        define: {
            'process.env.NODE_ENV': JSON.stringify('production'),
        },
        // A module's `public/` is no asset of the build
        publicDir: false,
        build: {
            outDir,
            // Shared with the module's other scripts: the build overwrites its own three files only
            emptyOutDir: false,
            sourcemap: true,
            // The browser floor (`browserslist` of package.json)
            target: esbuildTargets,
            // See minifyPlugin()
            minify: false,
            watch: args.includes('--watch') ? {} : null,
            lib: {
                // Not read: `rollupOptions.input` wins (it can name the virtual entry)
                entry: input,
                formats: ['es'],
            },
            rollupOptions: {
                input,
                external: isCore ? ['vue'] : ['vue', '@humhub/vue'],
                // The bundle exports what its entry exports: in the core the API of `@humhub/vue`
                preserveEntrySignatures: 'strict',
                output: {
                    entryFileNames: '[name].js',
                    // One file: an `import()` in a module's code is bundled in, not split off
                    inlineDynamicImports: true,
                    // `/*!` survives minifiers. No timestamp: the artifact must be byte-reproducible
                    banner: `/*!\n * AUTO-GENERATED FILE — do not edit.\n * Compiled from ${isCore ? 'protected/humhub' : moduleId}/vue/ via \`grunt build-vue --module=${moduleId}\`.\n * See docs/develop/ui-js-vuejs-build.md\n */`,
                },
            },
        },
    });

    if (args.includes('--watch')) {
        result.on('event', (event) => {
            if (event.code === 'END') {
                touchResourcesDirs(modulePath);
            }
        });
    } else {
        touchResourcesDirs(modulePath);
    }
}

const moduleArg = getArg('--module');
if (!moduleArg) {
    console.error('Usage: node vue.build.mjs --module <all | core | core-module-id | path-to-module> [--watch] [--no-minify]');
    process.exit(1);
}

try {
    if (moduleArg === 'all') {
        if (args.includes('--watch')) {
            throw new Error('--watch builds one module; run `--module all` once and then watch the module you are working on.');
        }
        const targets = discoverBuildTargets();
        console.log(`Building ${targets.length} Vue artifact set(s): ${targets.join(', ')}`);
        for (const target of targets) {
            await buildModule(target);
        }
    } else {
        await buildModule(moduleArg);
    }
} catch (error) {
    console.error(error.message);
    process.exit(1);
}
