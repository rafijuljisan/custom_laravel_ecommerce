<?php

return [

    'currency' => [
        'code'   => 'BDT',
        'symbol' => '৳',
    ],

    /*
    | Lists below drive validation and dropdowns. Add a key here and it becomes
    | available everywhere without touching code.
    */
    'account_types' => [
        'cash'               => 'Cash',
        'bank'               => 'Bank Account',
        'mobile_wallet'      => 'Mobile Wallet (bKash / Nagad / Rocket)',
        'payment_gateway'    => 'Payment Gateway',
        'courier_receivable' => 'Courier Receivable',
        'other'              => 'Other',
        'ad_wallet'          => 'Ad Platform Wallet',
    ],

    'recurring_frequencies' => [
        'weekly'    => 'Weekly',
        'monthly'   => 'Monthly',
        'quarterly' => 'Quarterly',
        'yearly'    => 'Yearly',
    ],

    'expense_statuses' => [
        'pending'   => 'Pending Approval',
        'paid'      => 'Paid',
        'rejected'  => 'Rejected',
        'cancelled' => 'Cancelled',
        'voided'    => 'Voided',
    ],

    // Receipts live on a PRIVATE disk and are served through an authorized route.
    'attachments' => [
        'disk'      => 'local',
        'directory' => 'finance/receipts',
        'max_kb'    => 5120,
        'mimes'     => ['jpg', 'jpeg', 'png', 'webp', 'pdf'],
    ],

    // Category used for the optional fee on transfers (matched by slug).
    'transfer_fee_category_slug' => 'finance-transaction-fee',

    // Couriers you receive payouts from. Add a key here and it appears everywhere.
    // "direct" is for prepaid orders (bKash / Nagad / card) that no courier collected.
    'couriers' => [
        'steadfast' => 'Steadfast',
        'carrybee'  => 'Carrybee',
        'pathao'    => 'Pathao',
        'redx'      => 'RedX',
        'direct'    => 'Direct delivery (own team / prepaid)',
    ],

    'settlement_outcomes' => [
        'delivered' => 'Delivered',
        'partial'   => 'Partly delivered',
        'returned'  => 'Returned',
    ],

    // Expense categories (matched by slug) used for charges deducted from courier payouts.
    'courier_categories' => [
        'delivery_fee'  => 'operations-courier-fee',
        'cod_fee'       => 'operations-cod-charge',
        'return_charge' => 'operations-return-shipping-loss',
    ],

    'movement_types' => [
        'opening'        => 'Opening Stock',
        'purchase'       => 'Purchase',
        'purchase_void'  => 'Purchase Voided',
        'sale'           => 'Sale',
        'sale_reversal'  => 'Sale Reversed',
        'return_restock' => 'Return (Restocked)',
        'adjustment'     => 'Adjustment',
    ],

    'inventory' => [
        // Mirror purchases and voids on products.stock_quantity so the shop shows the new stock.
        'sync_storefront_stock'   => true,
        'write_off_category_slug' => 'operations-inventory-write-off',

        // sign: out = must be a negative quantity, in = must be positive, any = either
        'adjustment_reasons' => [
            'damaged'          => ['label' => 'Damaged',                'sign' => 'out'],
            'lost'             => ['label' => 'Lost / stolen',          'sign' => 'out'],
            'expired'          => ['label' => 'Expired',                'sign' => 'out'],
            'count_correction' => ['label' => 'Stock count correction', 'sign' => 'any'],
            'found'            => ['label' => 'Found / other gain',     'sign' => 'in'],
        ],
    ],

    /*
    | Lost / damaged / sample incidents (see StockIncidentService).
    |  kind      : order = parcel already left the warehouse, stock = goods still on the shelf
    |  counter   : order_finance_items column that tracks the written-off units
    |  category  : key in incidents.categories used for the expense
    */
    'incident_types' => [
        'courier_lost'     => ['label' => 'Lost by courier',    'kind' => 'order', 'counter' => 'qty_lost',    'claimable' => true],
        'courier_damaged'  => ['label' => 'Damaged by courier', 'kind' => 'order', 'counter' => 'qty_damaged', 'claimable' => true],
        'internal_lost'    => ['label' => 'Lost by us',         'kind' => 'stock', 'category' => 'loss',   'claimable' => false],
        'internal_damaged' => ['label' => 'Damaged by us',      'kind' => 'stock', 'category' => 'loss',   'claimable' => false],
        'sample'           => ['label' => 'Free sample',        'kind' => 'stock', 'category' => 'sample', 'claimable' => false],
    ],

    'incidents' => [
        // Mirror internal incidents on products.stock_quantity (same switch idea as purchases).
        'sync_storefront_stock' => false,

        // Expense categories, matched by slug. A missing category posts the entry uncategorised.
        'categories' => [
            'loss'   => 'operations-inventory-write-off',
            'sample' => 'marketing-free-samples',
        ],
    ],

    'purchase_statuses' => [
        'received' => 'Received',
        'voided'   => 'Voided',
    ],

    'payment_statuses' => [
        'unpaid'  => 'Unpaid',
        'partial' => 'Partly paid',
        'paid'    => 'Paid',
    ],

    'expense_types' => [
        'direct'   => 'Direct',
        'indirect' => 'Indirect',
    ],

    'pl_classes' => ['revenue', 'cogs', 'expense', 'none'],

    /*
    | Ledger entry types.
    |  pl_class         : how the entry affects profit ('variable' = chosen at posting time)
    |  requires_account : whether a financial account must be supplied
    |
    | P&L rule: revenue net = IN - OUT ; cogs / expense net = OUT - IN
    */
    'entry_types' => [
        'courier_settlement' => ['label' => 'Courier Payout', 'pl_class' => 'none', 'requires_account' => true],
        'opening_balance'  => ['label' => 'Opening Balance',      'pl_class' => 'none',     'requires_account' => true],
        'revenue'          => ['label' => 'Revenue',              'pl_class' => 'revenue',  'requires_account' => false],
        'refund'           => ['label' => 'Refund / Return',      'pl_class' => 'revenue',  'requires_account' => false],
        'cogs'             => ['label' => 'Cost of Goods Sold',   'pl_class' => 'cogs',     'requires_account' => false],
        'expense'          => ['label' => 'Expense',              'pl_class' => 'expense',  'requires_account' => false],
        'transfer'         => ['label' => 'Transfer',             'pl_class' => 'none',     'requires_account' => true],
        'purchase'         => ['label' => 'Inventory Purchase',   'pl_class' => 'none',     'requires_account' => false],
        'supplier_payment' => ['label' => 'Supplier Payment',     'pl_class' => 'none',     'requires_account' => true],
        'capital_in'       => ['label' => 'Capital / Investment', 'pl_class' => 'none',     'requires_account' => true],
        'capital_out'      => ['label' => 'Capital Withdrawal',   'pl_class' => 'none',     'requires_account' => true],
        'distribution'     => ['label' => 'Profit Distribution',  'pl_class' => 'none',     'requires_account' => true],
        'reinvestment'     => ['label' => 'Reinvestment',         'pl_class' => 'none',     'requires_account' => false],
        'reserve'          => ['label' => 'Reserve',               'pl_class' => 'none',     'requires_account' => false],
        'investor_distribution' => ['label' => 'Investor Profit Share', 'pl_class' => 'none', 'requires_account' => false],
        'adjustment'       => ['label' => 'Adjustment',           'pl_class' => 'variable', 'requires_account' => false],
    ],

    /*
    | Default values for settings stored in the finance_settings table.
    */
    'defaults' => [
        'orders_start_date' => null, // delivered orders created before this date are ignored by "awaiting payout"
        'currency_symbol'                => '৳',
        'expense_approval_threshold'     => 5000,  // 0 = every expense needs approval
        'auto_create_periods'            => true,  // create the calendar-month period on demand
        'allow_negative_balance'         => true,  // false = block payments that overdraw an account
        'allow_self_approval'            => false, // true = creators holding the approve permission can approve their own expenses
    ],

    /*
    | Finance Home widgets. Each widget is its own Livewire component and is only
    | rendered for users who hold the permission. span: normal | wide | full
    */
    'investment_basis' => [
        'gross_margin'         => 'Gross Margin (Revenue − COGS)',
        'contribution_margin'  => 'Contribution Margin (Revenue − COGS − Direct Expenses)',
    ],

    'investment_models' => [
        'investor_first' => 'Investor share first, remainder to business',
    ],

    'investment_txn_types' => [
        'investment' => 'Investment',
        'withdrawal' => 'Withdrawal',
    ],

    'investment_withdrawal_reasons' => [
        'capital_return' => 'Capital Return',
        'other'          => 'Other',
    ],

    'capital_return_modes' => [
        'none'       => 'Not specified / ongoing equity',
        'on_exit'    => 'Returned when the investor exits',
        'fixed_term' => 'Returned after a fixed term',
    ],

    'widgets' => [
        ['key' => 'investor_summary', 'component' => 'admin.finance.widgets.investor-summary', 'permission' => 'finance_investors.view', 'order' => 7, 'span' => 'full'],
        ['key' => 'owner_summary', 'component' => 'admin.finance.widgets.owner-summary', 'permission' => 'finance_owners.view', 'order' => 6, 'span' => 'full'],
        ['key' => 'net_profit', 'component' => 'admin.finance.widgets.net-profit', 'permission' => 'finance_sensitive.view_profit', 'order' => 5, 'span' => 'normal'],
        ['key' => 'marketing_spend', 'component' => 'admin.finance.widgets.marketing-spend-summary', 'permission' => 'finance_marketing.view', 'order' => 24, 'span' => 'normal'],
        ['key' => 'courier_receivable', 'component' => 'admin.finance.widgets.courier-receivable', 'permission' => 'finance_settlements.view', 'order' => 22, 'span' => 'normal'],
        ['key' => 'pending_returns',    'component' => 'admin.finance.widgets.pending-returns',    'permission' => 'finance_returns.view',     'order' => 23, 'span' => 'normal'],
        ['key' => 'payables',        'component' => 'admin.finance.widgets.payables',        'permission' => 'finance_purchases.view',    'order' => 27, 'span' => 'normal'],
        ['key' => 'inventory_value', 'component' => 'admin.finance.widgets.inventory-value', 'permission' => 'finance_sensitive.view_cost', 'order' => 28, 'span' => 'normal'],
        ['key' => 'pending_approvals',  'component' => 'admin.finance.widgets.pending-approvals',  'permission' => 'finance_expenses.approve', 'order' => 25, 'span' => 'wide'],
        ['key' => 'upcoming_recurring', 'component' => 'admin.finance.widgets.upcoming-recurring', 'permission' => 'finance_recurring.view',   'order' => 26, 'span' => 'normal'],
        ['key' => 'cash_balances', 'component' => 'admin.finance.widgets.cash-balances', 'permission' => 'finance_accounts.view', 'order' => 10, 'span' => 'wide'],
        ['key' => 'period_status', 'component' => 'admin.finance.widgets.period-status', 'permission' => 'finance_periods.view',  'order' => 20, 'span' => 'normal'],
        ['key' => 'recent_ledger', 'component' => 'admin.finance.widgets.recent-ledger', 'permission' => 'finance_ledger.view',   'order' => 30, 'span' => 'full'],
    ],
];
