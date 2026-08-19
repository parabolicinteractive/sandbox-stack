import pluginVue from 'eslint-plugin-vue'
import {
  defineConfigWithVueTs,
  vueTsConfigs,
} from '@vue/eslint-config-typescript'
import prettierConfig from '@vue/eslint-config-prettier'

export default defineConfigWithVueTs(
  pluginVue.configs['flat/essential'],
  vueTsConfigs.recommended,
  prettierConfig,
  {
    // src/training is deliberately imperfect teaching code — exercise 01's
    // own command lints it; the main gate must not trip over it.
    ignores: ['dist/**', 'node_modules/**', 'src/training/**'],
  },
)
