<template>
  <div
    v-if="text"
    v-cleanhtml="html"
    class="text-wrapper w-fit"
    data-cy="textWrapper"
  />
  <dp-loading v-else />
</template>

<script>
import { CleanHtml, DpLoading } from '@demos-europe/demosplan-ui'
import { toTextContentHtml } from '@DpJs/lib/shared/textContentHtml'

export default {
  name: 'TextContentRenderer',

  components: {
    DpLoading,
  },

  directives: {
    cleanhtml: CleanHtml,
  },

  props: {
    text: {
      type: String,
      default: '',
    },
  },

  computed: {
    html () {
      return toTextContentHtml(this.text)
    },
  },
}
</script>
