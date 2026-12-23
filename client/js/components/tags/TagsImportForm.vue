<template>
  <div>
    <form
      :action="Routing.generate('DemosPlan_statement_administration_tags_csv_import', { procedureId: procedureId })"
      method="POST"
      name="tag_edit"
    >
      <!-- csrf token -->
      <input
        name="_token"
        type="hidden"
        :value="dplan.csrfToken"
      >

      <fieldset class="flow-root pb-1">
        <dp-label
          :text="Translator.trans('tags.import')"
          for="uploadTags"
          :hint="[Translator.trans('tags.import.hint'), Translator.trans('tags.import.example.hint')]"
          :tooltip="importHelp"
        />
        <a
          download
          :href="availableEntity.exampleFile"
          target="_blank"
        >{{ Translator.trans('example.file') }}</a>
        <dp-upload-files
          allowed-file-types="csv"
          data-cy="uploadTagsCsv"
          :max-file-size="100 * 1024 * 1024/* 100 MiB */"
          :translations="{ dropHereOr: Translator.trans('form.button.upload.csv', { browse: '{browse}', maxUploadSize: '100 MB' }) }"
          :tus-endpoint="dplan.paths.tusEndpoint"
          @upload-success="importCSVs"
        />
        <input
          type="hidden"
          name="r_importCsv"
          :value="uploadedCSV"
        >
        <input
          type="hidden"
          name="uploadedFiles"
          :value="uploadedFiles"
        >
        <dp-button
          class="float-right mt-1"
          data-cy="listTags:tagsImport"
          name="r_import"
          :text="Translator.trans('tags.import')"
          type="submit"
        />
      </fieldset>
    </form>
  </div>
</template>

<script>
import { DpButton, DpLabel, DpUploadFiles } from '@demos-europe/demosplan-ui'
export default {
  name: 'TagsImportForm',

  components: {
    DpButton,
    DpLabel,
    DpUploadFiles,
  },

  props: {
    procedureId: {
      type: String,
      required: true,
    },
  },

  data () {
    return {
      uploadedCSV: null,
      uploadedFiles: '',
    }
  },

  computed: {
    importHelp () {
      const help = `${Translator.trans('tags.import.help')} ${Translator.trans('tags.import.columns.hint')}`

      return hasPermission('feature_tag_default_assignee') ?
        `${help} ${Translator.trans('tags.import.assignee.hint')}` :
        help
    },

    availableEntity () {
      return {
        exampleFile: '/files/Beispieldatei_Schlagwortimport.xlsx',
      }
    },
  },

  methods: {
    importCSVs (file) {
      this.uploadedCSV = Object.values(file).join()
      this.uploadedFiles = file.hash
    },
  },
}
</script>
