import pluginVue from 'eslint-plugin-vue'
import {
  defineConfigWithVueTs,
  vueTsConfigs,
} from '@vue/eslint-config-typescript'
import prettierConfig from '@vue/eslint-config-prettier'
import unusedImports from 'eslint-plugin-unused-imports'

export default defineConfigWithVueTs(
  pluginVue.configs['flat/essential'],
  vueTsConfigs.recommended,
  prettierConfig,
  {
    // House style: files import exactly what they use. This rule's --fix
    // DELETES imports that lost their last usage — on save in editors
    // wired for eslint fixAll, or via `pnpm run fix` from any editor.
    plugins: { 'unused-imports': unusedImports },
    rules: { 'unused-imports/no-unused-imports': 'error' },
  },
  {
    // src/training is deliberately imperfect teaching code — exercise 01's
    // own command lints it; the main gate must not trip over it.
    ignores: ['dist/**', 'node_modules/**', 'src/training/**'],
  },
)
