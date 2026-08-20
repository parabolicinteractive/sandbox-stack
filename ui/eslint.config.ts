import prettierConfig from '@vue/eslint-config-prettier'
import {
    defineConfigWithVueTs,
    vueTsConfigs,
} from '@vue/eslint-config-typescript'
import simpleImportSort from 'eslint-plugin-simple-import-sort'
import unusedImports from 'eslint-plugin-unused-imports'
import pluginVue from 'eslint-plugin-vue'

export default defineConfigWithVueTs(
    pluginVue.configs['flat/essential'],
    vueTsConfigs.recommended,
    prettierConfig,
    {
        // House style: files import exactly what they use. This rule's --fix
        // DELETES imports that lost their last usage — on save in editors
        // wired for eslint fixAll, or via `pnpm run fix` from any editor.
        plugins: {
            'simple-import-sort': simpleImportSort,
            'unused-imports': unusedImports,
        },
        rules: {
            // One deterministic import order, enforced by --fix — identical in
            // every editor's eslint integration and in `pnpm run fix`, unlike
            // editor-native organize-imports which each IDE sorts differently.
            'simple-import-sort/imports': 'error',
            'simple-import-sort/exports': 'error',
            'unused-imports/no-unused-imports': 'error',
        },
    },
    {
        // src/training is deliberately imperfect teaching code — exercise 01's
        // own command lints it; the main gate must not trip over it.
        ignores: ['dist/**', 'node_modules/**', 'src/training/**'],
    },
)
