<?php

namespace App\Http\Controllers;

use App\Models\Finance\Expense;
use Illuminate\Support\Facades\Storage;

class FinanceAttachmentController extends Controller
{
    /** Streams a receipt from the PRIVATE disk to authorized users only. */
    public function expense(Expense $expense)
    {
        abort_unless(auth()->user()->can('finance_expenses.view'), 403);
        abort_unless($expense->attachment_path, 404);

        $disk = Storage::disk(config('finance.attachments.disk'));

        abort_unless($disk->exists($expense->attachment_path), 404);

        return $disk->response(
            $expense->attachment_path,
            $expense->attachment_name ?: basename($expense->attachment_path),
            ['X-Content-Type-Options' => 'nosniff']
        );
    }
}
