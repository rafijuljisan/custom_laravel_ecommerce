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
        'adjustment'       => ['label' => 'Adjustment',           'pl_class' => 'variable', 'requires_account' => false],
    ],

    /*
    | Default values for settings stored in the finance_settings table.
    */
    'defaults' => [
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
    'widgets' => [
        ['key' => 'pending_approvals',  'component' => 'admin.finance.widgets.pending-approvals',  'permission' => 'finance_expenses.approve', 'order' => 25, 'span' => 'wide'],
        ['key' => 'upcoming_recurring', 'component' => 'admin.finance.widgets.upcoming-recurring', 'permission' => 'finance_recurring.view',   'order' => 26, 'span' => 'normal'],
        ['key' => 'cash_balances', 'component' => 'admin.finance.widgets.cash-balances', 'permission' => 'finance_accounts.view', 'order' => 10, 'span' => 'wide'],
        ['key' => 'period_status', 'component' => 'admin.finance.widgets.period-status', 'permission' => 'finance_periods.view',  'order' => 20, 'span' => 'normal'],
        ['key' => 'recent_ledger', 'component' => 'admin.finance.widgets.recent-ledger', 'permission' => 'finance_ledger.view',   'order' => 30, 'span' => 'full'],
    ],
];
