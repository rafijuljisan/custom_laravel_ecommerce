<?php

return [

    'dashboard'  => ['view', 'sales', 'orders', 'products', 'customers', 'visitors'],
    'products'   => ['view', 'create', 'edit', 'delete'],
    'categories' => ['view', 'create', 'edit', 'delete'],
    'orders' => ['view', 'edit', 'delete', 'notes', 'confirmations', 'view-incomplete', 'adjust'],
    'customers'  => ['view', 'edit', 'delete'],
    'coupons'    => ['view', 'create', 'edit', 'delete'],
    'banners'    => ['view', 'create', 'edit', 'delete'],
    'settings'   => ['view', 'edit'],
    'roles'      => ['view', 'create', 'edit', 'delete'],
    'product-reviews' => ['view', 'edit', 'delete'],
    'shipping-zone'   => ['view', 'create', 'edit', 'delete'],
    'chat'            => ['view', 'send', 'start-direct', 'create-group', 'manage-groups'],
    'stock-incidents' => ['view', 'create', 'claim', 'reverse'],
    'fraud-checker'   => ['view'],

    // Add new modules here and run: sail artisan permissions:sync
    // 'reports' => ['view', 'export'],
];
