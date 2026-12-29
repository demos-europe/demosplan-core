/**
 * (c) 2010-present DEMOS plan GmbH.
 *
 * This file is part of the package demosplan,
 * for more information see the license file.
 *
 * All rights reserved
 */
import shallowMountWithGlobalMocks from '@DpJs/VueConfigLocal'
import TagsImportForm from '@DpJs/components/tags/TagsImportForm.vue'

describe('TagsImportForm', () => {
  const originalHasPermission = globalThis.hasPermission
  const originalTranslator = globalThis.Translator

  const mountWithPermissions = (permissions, props = {}) => {
    globalThis.hasPermission = permission => permissions.includes(permission)
    globalThis.Translator = { trans: key => key }

    return shallowMountWithGlobalMocks(TagsImportForm, {
      props: { procedureId: 'procedure-id', ...props },
      global: { mocks: { dplan: { csrfToken: 'token', paths: { tusEndpoint: '/tus' } } } },
    })
  }

  afterEach(() => {
    globalThis.hasPermission = originalHasPermission
    globalThis.Translator = originalTranslator
  })

  it('offers the csv example file and no description hints without the description permission', () => {
    const wrapper = mountWithPermissions([])

    expect(wrapper.find('a[download]').attributes('href')).toBe('/files/Beispieldatei_Schlagwortimport.csv')
    expect(wrapper.vm.importHints).toEqual(['tags.import.hint'])
    expect(wrapper.vm.importHelp).toBe('tags.import.help')
  })

  it('offers the xlsx example file and the description hints with the description permission', () => {
    const wrapper = mountWithPermissions(['field_tag_description'])

    expect(wrapper.find('a[download]').attributes('href')).toBe('/files/Beispieldatei_Schlagwortimport.xlsx')
    expect(wrapper.vm.importHints).toEqual(['tags.import.hint', 'tags.import.example.hint'])
    expect(wrapper.vm.importHelp).toBe('tags.import.help tags.import.columns.hint')
  })

  it('shows the columns provided by an addon instead of the core columns', () => {
    const wrapper = mountWithPermissions(['field_tag_description'], { addonColumnsHint: 'addon columns' })

    expect(wrapper.vm.importHelp).toBe('tags.import.help addon columns')
  })

  it('does not show the columns provided by an addon without the description permission', () => {
    const wrapper = mountWithPermissions([], { addonColumnsHint: 'addon columns' })

    expect(wrapper.vm.importHelp).toBe('tags.import.help')
  })

  it('shows the assignee hint independently of the description permission', () => {
    const wrapper = mountWithPermissions(['feature_tag_default_assignee'])

    expect(wrapper.vm.importHelp).toBe('tags.import.help tags.import.assignee.hint')
  })
})
