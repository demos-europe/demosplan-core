/**
 * (c) 2010-present DEMOS plan GmbH.
 *
 * This file is part of the package demosplan,
 * for more information see the license file.
 *
 * All rights reserved
 */

/**
 * This is the entrypoint for list_statements.html.twig
 */

import AssessmentTableStore from '@DpJs/store/statement/AssessmentTable'
import FilterFlyoutStore from '@DpJs/store/procedure/FilterFlyout'
import FragmentStore from '@DpJs/store/statement/Fragment'
import { initialize } from '@DpJs/InitVue'
import ListOriginalStatements from '@DpJs/components/statement/listOriginalStatements/ListOriginalStatements.vue'
import ListStatements from '@DpJs/components/statement/listStatements/ListStatements.vue'
import VersionHistorySlidebarStore from '@DpJs/store/statement/VersionHistorySlidebar'

const components = {
  ListStatements,
  ListOriginalStatements,
}
const apiStores = ['AssignableUser', 'OriginalStatement', 'ScheduledExport', 'Statement']
const stores = {
  AssessmentTable: AssessmentTableStore,
  FilterFlyout: FilterFlyoutStore,
  Fragment: FragmentStore,
  VersionHistorySlidebar: VersionHistorySlidebarStore,
}

/**
 * Use API Platform 3.0 for the Statement list on this page
 */
const pageSpecificApi3Modules = {
  Statement: [
    'list',
    'get',
  ],
}

initialize(components, stores, apiStores, {}, () => {}, pageSpecificApi3Modules)
