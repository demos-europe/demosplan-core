/**
 * (c) 2010-present DEMOS plan GmbH.
 *
 * This file is part of the package demosplan,
 * for more information see the license file.
 *
 * All rights reserved
 */

import DomPurify from 'dompurify'
import { inlineImageAnchors } from '@DpJs/lib/shared/inlineImageAnchors'

/**
 * Converts stored rich text into sanitized markup for display.
 * Obscured passages get the same markup as DpObscure.
 *
 * @param {String} text
 * @returns {String}
 */
export function toTextContentHtml (text) {
  // ADD_ATTR: DOMPurify strips target by default; the inline-image links need target="_blank"
  const fragment = DomPurify.sanitize(inlineImageAnchors(text), {
    ADD_TAGS: ['dp-obscure'],
    ADD_ATTR: ['target'],
    RETURN_DOM_FRAGMENT: true,
  })

  fragment.querySelectorAll('dp-obscure').forEach(element => {
    const obscured = document.createElement('span')

    obscured.className = 'u-obscure'
    obscured.title = Translator.trans('obscure.title')
    obscured.append(...element.childNodes)
    element.replaceWith(obscured)
  })

  const wrapper = document.createElement('div')

  wrapper.append(fragment)

  return wrapper.innerHTML
}
