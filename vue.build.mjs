/**
 * Zero-config Vue build for HumHub modules: compiles a module's `vue/` sources into committed ES modules in
 * `<module>/resources/js/vue/` — the entry `humhub.<id>.vue.js`, a chunk per component in `chunks/` (named by content
 * hash), sourcemaps and `manifest.json` (the components and the version of the build, `?v=` of the entry URLs).
 * `vue` and `@humhub/vue` stay bare imports, resolved by the import map of the page.
 *
 * - Every `.vue` file directly in `vue/` registers under its filename, loaded on first use
 *   (`register('LikeButton', lazy(() => import('./LikeButton.vue')))`). The name must be PascalCase with a dashed tag
 *   (`LikeButton` -> `<like-button>`), checked here.
 * - Every `.vue` file in `vue/overrides/` overrides the component of its filename (`override()`); in a theme module
 *   (one with a `themes/` directory) as the override of a theme.
 * - Other subdirectories hold internal building blocks, bundled where they are imported.
 * - A `vue/index.js` replaces the generated registrations (custom registration logic); the overrides stay.
 *
 * The build records per component what the runtime needs before it mounts one (`__hhMeta`, see
 * protected/humhub/vue/runtime/components.js `metaOf()`): the translation categories of `i18n.t()` calls and the
 * components its templates use by name, in the component and in the files it imports.
 *
 * `--module core` builds the core: the runtime (`humhub-vue.js`, what `@humhub/vue` points to) and the core component
 * set (`humhub.core.vue.js`) into protected/humhub/resources/js/vue/. `--module all` builds the core and every core
 * module with Vue sources (CI checks the committed artifacts with it, see .github/workflows/js-test.yml).
 *
 * See docs/develop/ui-js-vuejs-build.md
 *
 * Usage:
 *   node vue.build.mjs --module <all | core | core-module-id | path-to-module> [--watch] [--minify]
 */
import { build } from 'vite';
import vue from '@vitejs/plugin-vue';
import MagicString from 'magic-string';
import { existsSync, readFileSync, readdirSync, rmSync, utimesSync } from 'node:fs';
import { createHash } from 'node:crypto';
import { dirname, relative, resolve, sep } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = dirname(fileURLToPath(import.meta.url));
const coreDir = resolve(root, 'protected/humhub');
const runtimeDir = resolve(coreDir, 'vue/runtime');
const runtimeEntry = resolve(runtimeDir, 'index.js');
const args = process.argv.slice(2);

const getArg = (name) => {
    const index = args.indexOf(name);
    if (index === -1) {
        return null;
    }
    const value = args[index + 1];
    // A missing value, or the next flag mistaken for this one's value
    return value === undefined || value.startsWith('--') ? null : value;
};

// As protected/humhub/vue/runtime/components.js
const NAME_PATTERN = /^[A-Z][A-Za-z0-9]*$/;
const toTagName = (name) => name
    .replace(/([a-z0-9])([A-Z])/g, '$1-$2')
    .replace(/([A-Z])([A-Z][a-z])/g, '$1-$2')
    .toLowerCase();
const isValidName = (name) => NAME_PATTERN.test(name) && toTagName(name).includes('-');

// '\0' marks a virtual module id (Rollup convention): never written to disk, no machine paths in sourcemaps
const VIRTUAL_ENTRY_ID = '\0virtual:humhub-vue-entry';
const META = '__HUMHUB_VUE_META__';
const I18N_CALL = /\bi18n\s*\.\s*t\s*\(\s*(['"`])([^'"`]+)\1/g;
const COMPONENT_USE = /resolveComponent\(\s*"([^"]+)"/g;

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
    for (const dir of ['resources', 'resources/js', 'resources/js/vue']) {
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
function metaPlugin(modulePath) {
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
 * The generated entry (see the header) and the manifest of what the module registers.
 */
function entryOf(modulePath, isCore) {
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

    const lazyOf = (path) => `lazy(() => import(${JSON.stringify(path)}), ${META}(${JSON.stringify(relative(modulePath, path).split(sep).join('/'))}))`;
    const lines = ["import { register, override, lazy } from '@humhub/vue';"];
    let components = [];

    if (hasIndex) {
        lines.push(`import ${JSON.stringify(indexPath)};`);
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
            lines.push(`register(${JSON.stringify(name)}, ${lazyOf(resolve(vueDir, file))});`);
        });
    }

    overrides.forEach((file) => {
        const name = file.slice(0, -'.vue'.length);
        lines.push(`override(${JSON.stringify(name)}, ${lazyOf(resolve(vueDir, 'overrides', file))}${isTheme && !isCore ? ', { theme: true }' : ''});`);
    });

    return { code: lines.join('\n') + '\n', components: [...new Set(components)].sort() };
}

async function buildModule(target) {
    // `core` is the core itself (protected/humhub/vue/), not a module under protected/humhub/modules/
    const isCore = target === 'core';
    const coreModulePath = resolve(coreDir, 'modules', target);
    const modulePath = isCore ? coreDir : (existsSync(coreModulePath) ? coreModulePath : resolve(target));
    const moduleId = isCore ? 'core' : modulePath.split(/[\\/]/).filter(Boolean).pop();
    const outDir = resolve(modulePath, 'resources/js/vue');
    const entryName = `humhub.${moduleId}.vue`;
    const { code, components } = entryOf(modulePath, isCore);

    const input = isCore ? { 'humhub-vue': runtimeEntry, [entryName]: VIRTUAL_ENTRY_ID } : { [entryName]: VIRTUAL_ENTRY_ID };

    const result = await build({
        configFile: false,
        root: modulePath,
        logLevel: 'info',
        plugins: [
            vue(),
            {
                name: 'humhub-vue-virtual-entry',
                resolveId: (id) => (id === VIRTUAL_ENTRY_ID ? VIRTUAL_ENTRY_ID : null),
                load: (id) => (id === VIRTUAL_ENTRY_ID ? code : null),
            },
            metaPlugin(modulePath),
            {
                name: 'humhub-vue-manifest',
                generateBundle(options, bundle) {
                    // The file each component of the module is in: its chunk, or the entry for an eager one
                    const files = {};
                    Object.values(bundle).forEach((chunk) => {
                        const name = chunk.type === 'chunk' && chunk.facadeModuleId && chunk.facadeModuleId.endsWith('.vue')
                            ? chunk.facadeModuleId.split(/[\\/]/).pop().slice(0, -'.vue'.length) : null;
                        if (name && components.includes(name) && dirname(chunk.facadeModuleId) === resolve(modulePath, 'vue')) {
                            files[name] = chunk.fileName;
                        }
                    });
                    // The version of the build, appended to the URLs of the entries (`?v=`): chunks carry their hash
                    const hash = createHash('sha256');
                    Object.values(bundle).filter((file) => file.type === 'chunk').sort((a, b) => a.fileName.localeCompare(b.fileName))
                        .forEach((chunk) => hash.update(chunk.fileName).update(chunk.code));
                    const manifest = {
                        version: hash.digest('hex').slice(0, 12),
                        entry: `${entryName}.js`,
                        components: Object.fromEntries(components.map((name) => [name, files[name] || `${entryName}.js`])),
                    };
                    this.emitFile({ type: 'asset', fileName: 'manifest.json', source: JSON.stringify(manifest, null, 4) + '\n' });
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
        build: {
            outDir,
            emptyOutDir: true,
            sourcemap: true,
            // What import maps need anyway (Safari 16.4, Chrome 89, Firefox 108): no helpers for class fields
            target: 'es2022',
            minify: args.includes('--minify') ? 'esbuild' : false,
            watch: args.includes('--watch') ? {} : null,
            lib: {
                // Not read: `rollupOptions.input` wins (it can name the virtual entry)
                entry: input,
                formats: ['es'],
            },
            rollupOptions: {
                input,
                external: isCore ? ['vue'] : ['vue', '@humhub/vue'],
                // An entry exports what its module exports, nothing internal of a shared chunk
                preserveEntrySignatures: 'strict',
                output: {
                    // The runtime's own modules in one chunk, imported by both core entries
                    manualChunks: isCore ? (id) => (id.startsWith(runtimeDir + sep) ? 'runtime' : undefined) : undefined,
                    entryFileNames: '[name].js',
                    // A changed chunk gets a new URL: browsers keep no stale chunk next to a new entry
                    chunkFileNames: 'chunks/[name]-[hash].js',
                    // `/*!` survives minifiers. No timestamp: the artifact must be byte-reproducible
                    banner: `/*!\n * AUTO-GENERATED FILE — do not edit.\n * Compiled from ${isCore ? 'protected/humhub' : moduleId}/vue/ via \`grunt build-vue --module=${moduleId}\`.\n * See docs/develop/ui-js-vuejs-build.md\n */`,
                },
            },
        },
    });

    // The artifacts before the ES modules
    rmSync(resolve(modulePath, `resources/js/humhub.${moduleId}.vue.js`), { force: true });
    rmSync(resolve(modulePath, `resources/js/humhub.${moduleId}.vue.js.map`), { force: true });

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
    console.error('Usage: node vue.build.mjs --module <all | core | core-module-id | path-to-module> [--watch] [--minify]');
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
