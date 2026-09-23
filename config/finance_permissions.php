<?php

/*
| Finance permissions. Merged into config('permissions') by `permissions:sync`.
| Names become "{module}.{action}", e.g. finance_accounts.view
*/
return [
    'finance_dashboard'  => ['view'],
    'finance_accounts'   => ['view', 'create', 'edit', 'archive'],
    'finance_categories' => ['view', 'create', 'edit', 'archive'],
    'finance_periods'    => ['view', 'create', 'close', 'reopen'],
    'finance_ledger'     => ['view', 'adjust', 'reverse'],
    'finance_settings'   => ['view', 'edit'],
    'finance_sensitive'  => ['view_cost', 'view_profit'],
    'finance_expenses'   => ['view', 'create', 'edit', 'approve', 'void'],
    'finance_vendors'    => ['view', 'create', 'edit', 'archive'],
    'finance_transfers'  => ['view', 'create', 'reverse'],
    'finance_recurring'  => ['view', 'create', 'edit'],
    'finance_purchases'  => ['view', 'create', 'pay', 'void'],
    'finance_inventory'  => ['view', 'adjust', 'manage_bundles'],
    'finance_settlements' => ['view', 'create', 'reverse'],
    'finance_returns'     => ['view', 'process'],
    'finance_marketing'   => ['view', 'create', 'allocate', 'reverse', 'manage_platforms'],
    'finance_owners'        => ['view', 'create', 'edit', 'archive'],
    'finance_ownership'     => ['view', 'edit'],
    'finance_profit_rules'  => ['view', 'edit'],
    'finance_distributions' => ['view', 'create', 'reverse'],
    'finance_withdrawals'   => ['view', 'create', 'reverse'],
    'finance_investors'              => ['view', 'create', 'edit', 'archive'],
    'finance_investments'            => ['view', 'manage'],
    'finance_investment_rules'       => ['view', 'edit'],
    'finance_investor_distributions' => ['view', 'create', 'reverse'],
    'finance_investor_withdrawals'   => ['view', 'create', 'reverse'],
];
