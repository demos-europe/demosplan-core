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
          :hint="importHints"
          :tooltip="importHelp"
        />
        <a
          download
          :href="exampleFile"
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
    exampleFile () {
      const extension = hasPermission('field_tag_description') ? 'xlsx' : 'csv'

      return `/files/Beispieldatei_Schlagwortimport.${extension}`
    },

    importHelp () {
      return this.translatePermitted([
        { key: 'tags.import.help' },
        { key: 'tags.import.columns.hint', permission: 'field_tag_description' },
        { key: 'tags.import.assignee.hint', permission: 'feature_tag_default_assignee' },
      ]).join(' ')
    },

    importHints () {
      return this.translatePermitted([
        { key: 'tags.import.hint' },
        { key: 'tags.import.example.hint', permission: 'field_tag_description' },
      ])
    },
  },

  methods: {
    importCSVs (file) {
      this.uploadedCSV = Object.values(file).join()
      this.uploadedFiles = file.hash
    },

    translatePermitted (texts) {
      return texts
        .filter(({ permission }) => !permission || hasPermission(permission))
        .map(({ key }) => Translator.trans(key))
    },
  },
}
</script>
