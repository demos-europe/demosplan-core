/**
 * (c) 2010-present DEMOS plan GmbH.
 *
 * This file is part of the package demosplan,
 * for more information see the license file.
 *
 * All rights reserved
 */

import { DpLoading } from '@demos-europe/demosplan-ui'
import { shallowMount } from '@vue/test-utils'
import TextContentRenderer from '@DpJs/components/shared/TextContentRenderer.vue'
import { toTextContentHtml } from '@DpJs/lib/shared/textContentHtml'

describe('TextContentRenderer', () => {
  it('renders the text unchanged', () => {
    const wrapper = shallowMount(TextContentRenderer, {
      props: { text: '<p>Text {{ 7*7 }}</p>' },
    })

    expect(wrapper.find('[data-cy="textWrapper"]').text()).toBe('Text {{ 7*7 }}')
  })

  it('keeps only sanitized attributes', () => {
    const wrapper = shallowMount(TextContentRenderer, {
      props: { text: '<p><span :title="7*7" v-bind:class="\'a\'">Text</span></p>' },
    })

    expect(wrapper.html()).not.toContain('49')
    expect(wrapper.find('span').attributes()).toEqual({})
  })

  it('shows the loading indicator without text', () => {
    const wrapper = shallowMount(TextContentRenderer, {
      props: { text: '' },
    })

    expect(wrapper.findComponent(DpLoading).exists()).toBe(true)
    expect(wrapper.find('[data-cy="textWrapper"]').exists()).toBe(false)
  })
})

describe('toTextContentHtml', () => {
  it('renders obscured passages like DpObscure', () => {
    const html = toTextContentHtml('<p>Name: <dp-obscure>Max Mustermann</dp-obscure></p>')

    expect(html).toBe('<p>Name: <span class="u-obscure" title="obscure.title">Max Mustermann</span></p>')
  })

  it('removes scripts and event handlers', () => {
    const html = toTextContentHtml('<p onclick="x()">Text<script>x()</script></p>')

    expect(html).toBe('<p>Text</p>')
  })

  it('keeps the target of inline image links', () => {
    const html = toTextContentHtml('<p><a class="pdf_importer_image" href="/file/hash.jpg">Bild</a></p>')

    expect(html).toContain('target="_blank"')
    expect(html).toContain('<img')
  })
})
