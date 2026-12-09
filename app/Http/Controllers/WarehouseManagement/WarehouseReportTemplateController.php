<?php

namespace App\Http\Controllers\WarehouseManagement;

use App\Http\Controllers\Controller;
use App\Models\WarehouseReportTemplate;
use App\Services\Reports\WarehouseReportColumns;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Saved column sets ("templates") for the warehouse report, one list per user.
 */
class WarehouseReportTemplateController extends Controller
{
    /** Create a template, or replace the columns of the user's template with the same name. */
    public function store(Request $request): JsonResponse
    {
        $this->authorizeReport();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'columns' => ['required', 'array', 'min:1'],
            'columns.*' => ['string', Rule::in(array_keys(WarehouseReportColumns::all()))],
        ]);

        $template = WarehouseReportTemplate::updateOrCreate(
            ['user_id' => $request->user()->id, 'name' => trim($validated['name'])],
            ['columns' => WarehouseReportColumns::resolve($validated['columns'])],
        );

        return response()->json([
            'message' => __('Template saved.'),
            'template' => $template->only(['id', 'name', 'columns']),
        ]);
    }

    public function destroy(Request $request, WarehouseReportTemplate $template): JsonResponse
    {
        $this->authorizeReport();

        // Templates are private: someone else's template is treated as missing.
        abort_unless($template->user_id === $request->user()->id, 404);

        $template->delete();

        return response()->json(['message' => __('Template deleted.')]);
    }

    private function authorizeReport(): void
    {
        abort_unless(auth()->user()->can('warehouses_report'), 403);
    }
}
