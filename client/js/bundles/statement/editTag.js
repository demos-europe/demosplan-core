/**
 * (c) 2010-present DEMOS plan GmbH.
 *
 * This file is part of the package demosplan,
 * for more information see the license file.
 *
 * All rights reserved
 */

/**
 * This is the entrypoint for edit_tag.html.twig
 */

import { DpEditor, DpMultiselect, DpRadio, DpTextArea, dpValidate } from '@demos-europe/demosplan-ui'
import AddonWrapper from '@DpJs/components/addon/AddonWrapper.vue'
import EditTag from '@DpJs/components/tags/EditTag.vue'
import { initialize } from '@DpJs/InitVue'

const components = { AddonWrapper, DpEditor, DpMultiselect, DpRadio, DpTextArea, EditTag }

initialize(components).then(() => {
  dpValidate()
})
