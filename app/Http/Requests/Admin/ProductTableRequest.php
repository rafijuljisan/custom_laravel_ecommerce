<?php

namespace App\Http\Requests\Admin;

use App\Services\Admin\ProductListQuery;
use Illuminate\Foundation\Http\FormRequest;

class ProductTableRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Authorization is enforced by the route's `can:products.view` middleware.
        return true;
    }

    public function rules(): array
    {
        return [
            'page'        => ['nullable', 'integer', 'min:1'],
            'per_page'    => ['nullable', 'integer', 'in:10,25,50,100'],
            'search'      => ['nullable', 'string', 'max:100'],
            'status'      => ['nullable', 'in:all,published,draft,archived'],
            'stock'       => ['nullable', 'in:all,low,out,untracked'],
            'category_id' => ['nullable', 'integer'],
            'featured'    => ['nullable', 'in:0,1'],
            'flash_sale'  => ['nullable', 'boolean'],
            'sort'        => ['nullable', 'in:' . implode(',', ProductListQuery::SORTABLE)],
            'direction'   => ['nullable', 'in:asc,desc'],
        ];
    }

    public function filters(): array
    {
        $v = $this->validated();

        return [
            'search'      => $v['search'] ?? '',
            'status'      => $v['status'] ?? 'all',
            'stock'       => $v['stock'] ?? 'all',
            'category_id' => $v['category_id'] ?? null,
            'featured'    => $v['featured'] ?? null,
            'flash_sale'  => (bool) ($v['flash_sale'] ?? false),
            'sort'        => $v['sort'] ?? 'created_at',
            'direction'   => $v['direction'] ?? 'desc',
        ];
    }

    public function page(): int
    {
        return (int) ($this->validated('page') ?? 1);
    }

    public function perPage(): int
    {
        return (int) ($this->validated('per_page') ?? 25);
    }
}
