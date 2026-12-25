<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StashImport;

class StashImportItemsController extends Controller
{
    public function show(StashImport $import)
    {
        return response()->json([
            'import' => $import,
            'items' => $import->items,
        ]);
    }
}
